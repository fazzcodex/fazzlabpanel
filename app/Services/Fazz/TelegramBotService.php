<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Backups\InitiateBackupService;
use Pterodactyl\Services\Store\TelegramNotificationService;
use Pterodactyl\Repositories\Wings\DaemonPowerRepository;

/**
 * Perintah bot Telegram: /start, /status, /backup, /sewa, /stop.
 * Chat harus terdaftar sebagai owner panel atau Chat ID-nya ditautkan di halaman Tagihan.
 */
class TelegramBotService
{
    public function __construct(
        private TelegramNotificationService $telegram,
        private DaemonPowerRepository $power,
        private InitiateBackupService $backups
    ) {
    }

    /**
     * @param array<string, mixed> $update Payload Update Telegram Bot API.
     */
    public function handle(array $update): void
    {
        $message = $update['message'] ?? $update['edited_message'] ?? null;
        if (!is_array($message)) {
            return;
        }

        $chat = $message['chat'] ?? null;
        $text = $message['text'] ?? null;
        if (!is_array($chat) || !is_string($text)) {
            return;
        }

        $chatId = trim((string) ($chat['id'] ?? ''));
        if ($chatId === '') {
            return;
        }

        if (!preg_match('/^\/([a-zA-Z_]+)(?:@[A-Za-z0-9_]+)?\s*(.*)$/us', trim($text), $matches)) {
            return;
        }

        $command = strtolower($matches[1]);
        $argument = trim($matches[2] ?? '');

        $user = User::query()->where('telegram_chat_id', $chatId)->first();
        $isOwner = in_array($chatId, $this->telegram->ownerChatIds(), true);

        if (!$user instanceof User && !$isOwner) {
            $this->reply($chatId, 'Chat ini belum terhubung. Simpan Chat ID kamu di menu Tagihan panel, lalu ulangi perintah.', null);

            return;
        }

        switch ($command) {
            case 'start':
                if ($argument === '') {
                    $this->help($chatId, $user);

                    return;
                }
                $this->power($chatId, $user, 'start', $argument);

                return;
            case 'status':
                $this->status($chatId, $user, $isOwner);

                return;
            case 'backup':
                $this->backup($chatId, $user, $argument);

                return;
            case 'sewa':
                $this->rental($chatId, $user);

                return;
            case 'stop':
                $this->power($chatId, $user, 'stop', $argument);

                return;
            default:
                $this->help($chatId, $user);
        }
    }

    private function help(string $chatId, ?User $user): void
    {
        $lines = [
            'FazzLab Bot',
            '/status — lihat server dan masa aktif',
            '/sewa — lihat paket dan harga',
            '/backup <id|uuid> — buat backup server',
            '/start <id|uuid> — nyalakan server',
            '/stop <id|uuid> — matikan server',
        ];

        if (!$user instanceof User) {
            $lines[] = 'Tautkan Chat ID di halaman Tagihan panel untuk mengontrol server kamu.';
        }

        $this->reply($chatId, implode("\n", $lines), $user?->id);
    }

    private function status(string $chatId, ?User $user, bool $isOwner): void
    {
        if (!$user instanceof User) {
            if (!$isOwner) {
                return;
            }

            $total = Server::query()->count();
            $active = Server::query()->whereNull('status')->count();
            $orders = StoreOrder::query()->whereIn('status', [
                StoreOrder::STATUS_PAID,
                StoreOrder::STATUS_PROCESSING,
                StoreOrder::STATUS_PROVISIONED,
            ])->count();

            $this->reply($chatId, sprintf("Ringkasan FazzLab\npesanan aktif: %d\nserver: %d (aktif %d)", $orders, $total, $active), null);

            return;
        }

        $servers = $this->servers($user)->get();
        if ($servers->isEmpty()) {
            $this->reply($chatId, 'Kamu belum punya server. Lihat paket dengan /sewa.', $user->id);

            return;
        }

        $lines = ['Server kamu:'];
        foreach ($servers as $server) {
            $lines[] = sprintf(
                '#%d %s — %s%s',
                $server->id,
                $server->name,
                $server->status ?? 'aktif',
                $server->expires_at ? ' s/d ' . $server->expires_at->format('d M Y') : ''
            );
        }

        $this->reply($chatId, implode("\n", $lines), $user->id);
    }

    private function rental(string $chatId, ?User $user): void
    {
        $plans = StorePlan::query()->where('active', 1)->orderBy('sort_order')->orderBy('price')->get();
        $lines = ['Paket FazzLab:'];

        if ($plans->isEmpty()) {
            $lines[] = 'Belum ada paket aktif.';
        } else {
            foreach ($plans as $plan) {
                $lines[] = sprintf('%s — Rp%s / %d hari', $plan->name, number_format((float) $plan->price, 0, ',', '.'), (int) $plan->duration_days);
            }
        }

        $lines[] = 'Beli/perpanjang: ' . rtrim((string) config('app.url'), '/') . '/pricing';

        if ($user instanceof User) {
            $orders = StoreOrder::query()
                ->where('user_id', $user->id)
                ->whereIn('status', [StoreOrder::STATUS_PAID, StoreOrder::STATUS_PROCESSING, StoreOrder::STATUS_PROVISIONED])
                ->whereNotNull('expires_at')
                ->orderBy('expires_at')
                ->get();
            foreach ($orders as $order) {
                $lines[] = sprintf('Aktif: %s s/d %s', $order->reference, optional($order->expires_at)->format('d M Y'));
            }
        }

        $this->reply($chatId, implode("\n", $lines), $user?->id);
    }

    private function backup(string $chatId, ?User $user, string $argument): void
    {
        if (!$user instanceof User) {
            $this->reply($chatId, 'Tautkan Chat ID di halaman Tagihan panel untuk membuat backup.', null);

            return;
        }

        $query = $this->servers($user);
        if ($argument === '') {
            $lines = ['Kirim /backup <id|uuid> untuk salah satu server ini:'];
            foreach ($query->get() as $server) {
                $lines[] = sprintf('#%d %s (%s)', $server->id, $server->name, $server->uuidShort);
            }
            $this->reply($chatId, implode("\n", $lines), $user->id);

            return;
        }

        $server = $this->findServer($user, $argument);
        if (!$server instanceof Server) {
            $this->reply($chatId, 'Server tidak ditemukan.', $user->id);

            return;
        }

        try {
            $this->backups->handle($server, 'telegram-' . now()->format('Ymd-His'));
            $this->reply($chatId, sprintf('Backup server "%s" sedang dibuat.', $server->name), $user->id);
        } catch (Throwable) {
            $this->reply($chatId, 'Backup gagal dibuat. Kuota backup mungkin penuh atau Wings sedang tidak terhubung.', $user->id);
        }
    }

    private function power(string $chatId, ?User $user, string $action, string $argument): void
    {
        if (!$user instanceof User) {
            $this->reply($chatId, 'Tautkan Chat ID di halaman Tagihan panel untuk mengontrol server.', null);

            return;
        }

        if ($argument === '') {
            $label = $action === 'start' ? 'nyalakan' : 'matikan';
            $this->reply($chatId, sprintf('Kirim /%s <id|uuid> untuk %s server.', $action, $label), $user->id);

            return;
        }

        $server = $this->findServer($user, $argument);
        if (!$server instanceof Server) {
            $this->reply($chatId, 'Server tidak ditemukan.', $user->id);

            return;
        }

        if ($server->status !== null) {
            $this->reply($chatId, 'Server sedang tidak aktif atau dalam proses lain.', $user->id);

            return;
        }

        try {
            $this->power->setServer($server)->send($action);
            $this->reply($chatId, sprintf('Perintah %s dikirim ke server "%s".', $action, $server->name), $user->id);
        } catch (Throwable) {
            $this->reply($chatId, 'Gagal menghubungi Wings. Coba lagi beberapa saat.', $user->id);
        }
    }

    private function servers(User $user)
    {
        $query = Server::query();
        if (!$user->root_admin) {
            $query->where('owner_id', $user->id);
        }

        return $query->orderBy('id');
    }

    private function findServer(User $user, string $argument): ?Server
    {
        $query = $this->servers($user);
        if (ctype_digit($argument)) {
            return $query->where('id', (int) $argument)->first();
        }

        return $query->where('uuid', 'like', $argument . '%')->first();
    }

    private function reply(string $chatId, string $message, ?int $userId): void
    {
        try {
            $this->telegram->reply($chatId, mb_substr($message, 0, 3500), $userId);
        } catch (Throwable) {
            // Balasan gagal tidak boleh mengganggu webhook.
        }
    }
}
