<?php

namespace Pterodactyl\Console\Commands;

use Throwable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Services\Store\StoreSubscriptionService;

class ProcessStoreAutoRenewals extends Command
{
    protected $signature = 'store:auto-renew {--dry-run : Tampilkan saja}';

    protected $description = 'Membuat dan memproses perpanjangan otomatis pesanan toko.';

    /**
     * Perbarui langganan yang mendekati kedaluwarsa.
     */
    public function handle(StoreSubscriptionService $subscriptions): int
    {
        $dryRun = (bool) $this->option('dry-run');

        try {
            $result = $subscriptions->processAutoRenewals($dryRun);
        } catch (Throwable $exception) {
            Log::warning('Perpanjangan otomatis gagal dijalankan.', [
                'error' => get_class($exception),
            ]);

            $this->error('Perpanjangan otomatis gagal. Silakan coba lagi nanti.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Perpanjangan otomatis: %d diperiksa, %d dibuat, %d berhasil dibayar, %d gagal, %d dicoba ulang, %d dilewati.',
            $result['scanned'] ?? 0,
            $result['created'] ?? 0,
            $result['charged'] ?? 0,
            $result['failed'] ?? 0,
            $result['retry'] ?? 0,
            $result['skipped'] ?? 0
        ));

        if ($dryRun) {
            $this->comment('Mode simulasi: tidak ada pesanan yang dibuat atau dibayar.');
        }

        return self::SUCCESS;
    }
}
