<?php

namespace Pterodactyl\Console\Commands;

use Throwable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Services\Servers\ServerExpiryService;
use Pterodactyl\Services\Store\CustomerNotificationService;
use Pterodactyl\Services\Store\TelegramNotificationService;

/**
 * Kirim pengingat masa aktif habis sebelum server disuspend.
 *
 * Berlaku untuk SEMUA pesanan aktif (auto-renew maupun manual), berbeda dari
 * store:auto-renew yang hanya memproses langganan dengan auto_renew aktif.
 * Notifikasi dikirim ke email/WhatsApp pelanggan dan Telegram owner.
 */
class SendStoreExpiryReminders extends Command
{
    protected $signature = 'store:expiry-reminders {--dry-run : Tampilkan saja yang akan dikirim}';

    protected $description = 'Kirim pengingat masa aktif habis ke pelanggan sebelum server ditangguhkan.';

    public function handle(ServerExpiryService $expiry, CustomerNotificationService $customer): int
    {
        $dryRun = (bool) $this->option('dry-run');

        // Jendela pengingat: default 3 hari sebelum kedaluwarsa.
        $reminderDays = max(1, min(30, (int) StoreSetting::value('renewal_reminder_days', 3)));
        $now = now();
        $windowEnd = (clone $now)->addDays($reminderDays);

        // Server aktif yang akan habis dalam jendela pengingat.
        $servers = Server::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', $now)
            ->where('expires_at', '<=', $windowEnd)
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhere('status', '!=', Server::STATUS_SUSPENDED);
            })
            ->get();

        if ($servers->isEmpty()) {
            $this->info('Tidak ada server yang mendekati masa aktif habis.');

            return self::SUCCESS;
        }

        $expiry->preload($servers);

        $sent = 0;
        $skipped = 0;

        foreach ($servers as $server) {
            // Lewati server yang sudah melewati batas suspend (sudah habis masa tenggang).
            if ($expiry->isSuspensionDue($server)) {
                continue;
            }

            $orderId = (int) $server->store_order_id;
            if ($orderId <= 0) {
                continue;
            }

            $order = StoreOrder::query()->find($orderId);
            if (!$order instanceof StoreOrder) {
                continue;
            }

            // Jangan kirim ulang dalam 24 jam terakhir (idempoten per harian).
            $recent = \Pterodactyl\Models\StoreNotificationLog::query()
                ->where('event', 'expiry_reminder')
                ->where('order_id', $order->id)
                ->where('channel', 'email')
                ->where('created_at', '>=', now()->subDay())
                ->exists();

            if ($recent) {
                $skipped++;

                continue;
            }

            $date = $order->expires_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-';
            $daysLeft = (int) round($now->diffInDays($order->expires_at, false));

            if ($dryRun) {
                $this->line(sprintf(
                    'Akan kirim: server %s (order %s) habis dalam %d hari.',
                    $server->name,
                    $order->reference,
                    max(0, $daysLeft)
                ));

                continue;
            }

            $message = sprintf(
                "Halo,\n\nMasa aktif server FazzLab \"%s\" akan berakhir pada %s (%d hari lagi).\n"
                ."Perpanjang sekarang agar server tidak ditangguhkan:\n"
                ."https://pnl.fazzlab.cloud/orders\n\n"
                ."Jika tidak diperpanjang, server akan ditangguhkan setelah masa tenggang habis.\n\n"
                ."FazzLab",
                $server->name,
                $date,
                max(0, $daysLeft)
            );

            try {
                $customer->notifyUser(
                    $order->user,
                    'expiry_reminder',
                    'Pengingat: masa aktif server FazzLab segera habis',
                    $message,
                    $order->id
                );
                $sent++;
            } catch (Throwable $exception) {
                Log::warning('Gagal mengirim pengingat masa aktif.', [
                    'order_id' => $order->id,
                    'error' => get_class($exception),
                ]);
                $skipped++;

                continue;
            }

            // Salinan ke owner via Telegram (tidak fatal bila gagal).
            if (class_exists(TelegramNotificationService::class)) {
                try {
                    app(TelegramNotificationService::class)->send(
                        'expiry_reminder',
                        sprintf(
                            'Pengingat: server %s (order %s) habis pada %s.',
                            $server->name,
                            $order->reference,
                            $date
                        ),
                        $order->user_id,
                        $order->id
                    );
                } catch (Throwable) {
                    // Telegram tidak boleh menggagalkan alur email.
                }
            }
        }

        $this->info(sprintf('Pengingat masa aktif: %d dikirim, %d dilewati.', $sent, $skipped));

        if ($dryRun) {
            $this->comment('Mode simulasi: tidak ada notifikasi yang dikirim.');
        }

        return self::SUCCESS;
    }
}
