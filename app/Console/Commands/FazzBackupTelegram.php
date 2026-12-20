<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Jobs\ProcessBackupTelegramJob;

class FazzBackupTelegram extends Command
{
    protected $signature = 'fazz:backup-telegram';

    protected $description = 'Kirim berkas backup ke Telegram sesuai jadwal tiap 15 hari';

    public function handle(): int
    {
        dispatch(new ProcessBackupTelegramJob())->onQueue('standard');
        $this->info('Pengiriman backup Telegram selesai dijadwalkan.');

        return self::SUCCESS;
    }
}
