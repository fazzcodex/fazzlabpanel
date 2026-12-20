<?php

namespace Pterodactyl\Console\Commands;

use Throwable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Services\Fazz\ServerMigrationService;
use Pterodactyl\Services\Servers\ServerExpiryService;
use Pterodactyl\Services\Servers\SuspensionService;
use Pterodactyl\Services\Store\TelegramNotificationService;

class SuspendExpiredStoreServers extends Command
{
    protected $signature = 'store:suspend-expired {--dry-run : Tampilkan saja perubahan}';

    protected $description = 'Menangguhkan server toko yang masa aktifnya sudah habis.';

    /**
     * Tangguhkan server yang sudah melewati tanggal kedaluwarsanya.
     */
    public function handle(SuspensionService $suspension, ServerExpiryService $expiry): int
    {
        $candidates = Server::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            // Status normal server di database adalah NULL, bukan string kosong.
            // Tanpa cabang whereNull, perbandingan "!= suspended" mengabaikan
            // semua server yang belum pernah disuspend.
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhere('status', '!=', Server::STATUS_SUSPENDED);
            })
            ->get();

        $expiry->preload($candidates);

        // Server trial/giveaway berakhir tepat waktu; server berbayar mendapat masa tenggang.
        $servers = $candidates
            ->filter(fn (Server $server) => $expiry->isSuspensionDue($server))
            ->values();

        if ($servers->isEmpty()) {
            $this->info('Tidak ada server kedaluwarsa yang perlu ditangguhkan.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->table(
                ['ID Server', 'Pemilik', 'Kedaluwarsa', 'Batas Suspend'],
                $servers->map(fn (Server $server) => [
                    $server->id,
                    $server->owner_id,
                    $server->expires_at?->format('Y-m-d H:i:s') ?? '-',
                    $expiry->suspensionDueAt($server)?->format('Y-m-d H:i:s') ?? '-',
                ])->all()
            );

            $this->comment('Mode simulasi: tidak ada perubahan yang disimpan.');

            return self::SUCCESS;
        }

        $now = now();
        foreach ($servers as $server) {
            try {
                $suspension->toggle($server, SuspensionService::ACTION_SUSPEND);
            } catch (Throwable $exception) {
                Log::warning('Gagal menangguhkan server toko yang kedaluwarsa.', [
                    'server_id' => $server->id,
                    'error' => $exception->getMessage(),
                ]);

                continue;
            }

            Log::info('Server toko ditangguhkan karena masa aktif sudah habis.', [
                'server_id' => $server->id,
                'owner_id' => $server->owner_id,
                'expires_at' => $server->expires_at?->toDateTimeString(),
                'suspension_due_at' => $expiry->suspensionDueAt($server)?->toDateTimeString(),
                'grace_days' => $expiry->graceDays(),
            ]);

            // Backup dikunci 14 hari agar pelanggan masih bisa pindah VPS / recovery.
            try {
                app(ServerMigrationService::class)->lockBackups($server);
            } catch (Throwable $exception) {
                Log::warning('Gagal mengunci backup server kedaluwarsa.', [
                    'server_id' => $server->id,
                    'error' => get_class($exception),
                ]);
            }

            if (!empty($server->store_order_id)) {
                StoreOrder::query()
                    ->whereKey($server->store_order_id)
                    ->where('status', StoreOrder::STATUS_PROVISIONED)
                    ->whereNotNull('expires_at')
                    ->where('expires_at', '<=', $now)
                    ->update(['status' => StoreOrder::STATUS_EXPIRED]);

                $order = StoreOrder::query()->find($server->store_order_id);
                if ($order instanceof StoreOrder && class_exists(TelegramNotificationService::class)) {
                    try {
                        app(TelegramNotificationService::class)->serverExpired($order);
                    } catch (Throwable $exception) {
                        Log::warning('Notifikasi Telegram server kedaluwarsa gagal.', [
                            'server_id' => $server->id,
                            'order_id' => $order->id,
                            'error' => get_class($exception),
                        ]);
                    }
                }
            }
        }

        $this->info(sprintf('Selesai: %d server kedaluwarsa berhasil ditangguhkan.', $servers->count()));

        return self::SUCCESS;
    }
}
