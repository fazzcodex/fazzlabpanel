<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Illuminate\Support\Facades\Http;
use Pterodactyl\Models\Backup;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\BackupTelegramDelivery;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Services\Backups\DownloadLinkService;
use Pterodactyl\Services\Store\TelegramNotificationService;

/**
 * Kirim berkas backup ke Telegram tiap 15 hari (default).
 *
 * Token bot dan isi berkas tidak pernah disimpan di database atau ditampilkan di UI.
 */
class BackupTelegramService
{
    /** Batas unggah dokumen bot Telegram adalah 50 MB. */
    private const MAX_UPLOAD_BYTES = 45 * 1024 * 1024;

    public function __construct(
        private DownloadLinkService $downloadLinks,
        private TelegramNotificationService $telegram,
        private FazzActivityService $activity
    ) {
    }

    /**
     * Pengaturan pengiriman untuk satu server.
     */
    public function forServer(Server $server): BackupTelegramDelivery
    {
        $delivery = BackupTelegramDelivery::query()->firstOrNew(['server_id' => $server->id]);

        if (!$delivery->exists) {
            $delivery->fill([
                'user_id' => $server->owner_id,
                'enabled' => false,
                'interval_days' => 15,
                'next_send_at' => now(),
            ]);
        }

        return $delivery;
    }

    /**
     * Simpan pengaturan dari panel pengguna.
     */
    public function configure(Server $server, array $data): BackupTelegramDelivery
    {
        $delivery = $this->forServer($server);
        $enabled = (bool) ($data['enabled'] ?? false);
        $chatId = trim((string) ($data['chat_id'] ?? ''));
        $interval = (int) ($data['interval_days'] ?? 15);

        $delivery->fill([
            'user_id' => $server->owner_id,
            'enabled' => $enabled,
            'chat_id' => $chatId !== '' ? $chatId : null,
            'interval_days' => max(1, min(90, $interval)),
            'next_send_at' => $enabled && $delivery->next_send_at === null ? now() : $delivery->next_send_at,
            'last_error' => null,
        ])->save();

        return $delivery;
    }

    /**
     * Proses semua pengiriman yang sudah jatuh tempo.
     */
    public function dispatchDue(): array
    {
        $result = ['sent' => 0, 'skipped' => 0, 'failed' => 0];

        if (!filter_var(StoreSetting::value('telegram_backup_enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            return $result;
        }

        BackupTelegramDelivery::query()->with('server')->due()->chunkById(50, function ($deliveries) use (&$result) {
            foreach ($deliveries as $delivery) {
                $server = $delivery->server;
                if (!$server) {
                    $result['skipped']++;

                    continue;
                }

                try {
                    if ($this->sendFor($delivery, $server)) {
                        $result['sent']++;
                    } else {
                        $result['failed']++;
                    }
                } catch (Throwable $exception) {
                    $result['failed']++;
                    report($exception);
                }
            }
        });

        return $result;
    }

    /**
     * Kirim sekarang juga lewat tombol di panel.
     */
    public function sendNow(Server $server): bool
    {
        $delivery = $this->forServer($server);
        if (!$delivery->exists) {
            $delivery->save();
        }

        return $this->sendFor($delivery, $server);
    }

    private function sendFor(BackupTelegramDelivery $delivery, Server $server): bool
    {
        $chatId = $delivery->chat_id ?: $this->telegram->resolveChatId((int) $server->owner_id);
        if ($chatId === null || $chatId === '') {
            $this->fail($delivery, 'Chat ID Telegram belum diatur.');

            return false;
        }

        /** @var Backup|null $backup */
        $backup = Backup::query()
            ->where('server_id', $server->id)
            ->where('is_successful', 1)
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->first();

        if (!$backup) {
            $this->fail($delivery, 'Belum ada backup yang selesai.');

            return false;
        }

        $user = $server->user;
        if (!$user) {
            $this->fail($delivery, 'Pemilik server tidak ditemukan.');

            return false;
        }

        $caption = sprintf(
            'Backup FazzLab &middot; <b>%s</b> &middot; %s',
            e($server->name),
            optional($backup->completed_at)->format('d M Y H:i')
        );

        // Backup besar dikirim sebagai tautan unduh singkat, bukan unggahan bot 50 MB.
        if ((int) $backup->bytes > self::MAX_UPLOAD_BYTES) {
            $url = $this->downloadLinks->handle($backup, $user);
            $sent = $this->telegram->sendToChat(
                $chatId,
                'backup.telegram_link',
                $caption . "\n" . 'Ukuran melebihi batas bot, unduh: ' . e($url),
                (int) $server->owner_id
            );
        } else {
            $sent = $this->deliverFile($delivery, $server, $backup, $user, $chatId, $caption);
        }

        if (!$sent) {
            $this->fail($delivery, 'Pengiriman Telegram gagal. Periksa token bot dan Chat ID.');

            return false;
        }

        $delivery->forceFill([
            'last_sent_at' => now(),
            'last_backup_id' => $backup->id,
            'last_error' => null,
            'next_send_at' => now()->addDays((int) $delivery->interval_days),
        ])->save();

        $this->activity->log(
            $user,
            'backup.delivered',
            'Backup dikirim ke Telegram',
            sprintf('%s &middot; %s', $server->name, (string) $delivery->interval_days . ' hari'),
            ['server_id' => $server->id, 'backup_id' => $backup->id],
            Server::class,
            $server->id
        );

        return true;
    }

    private function deliverFile(
        BackupTelegramDelivery $delivery,
        Server $server,
        Backup $backup,
        $user,
        string $chatId,
        string $caption
    ): bool {
        $path = tempnam(sys_get_temp_dir(), 'fazz-backup-');
        if ($path === false) {
            return false;
        }

        try {
            $url = $this->downloadLinks->handle($backup, $user);
            $response = \Illuminate\Support\Facades\Http::timeout(180)->get($url);
            if (!$response->successful()) {
                return false;
            }

            if (file_put_contents($path, $response->body()) === false) {
                return false;
            }

            return $this->telegram->sendDocument(
                $chatId,
                'backup.telegram',
                $path,
                $server->uuid . '-' . $backup->uuid . '.tar.gz',
                $caption,
                (int) $server->owner_id
            );
        } catch (Throwable $exception) {
            report($exception);

            return false;
        } finally {
            @unlink($path);
        }
    }

    private function fail(BackupTelegramDelivery $delivery, string $message): void
    {
        $delivery->forceFill([
            'last_error' => mb_substr($message, 0, 255),
            'next_send_at' => now()->addDay(),
        ])->save();
    }
}
