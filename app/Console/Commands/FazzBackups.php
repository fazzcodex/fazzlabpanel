<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Jobs\ProcessBackupSchedulesJob;

class FazzBackups extends Command
{
    protected $signature = 'fazz:backups';

    protected $description = 'Jalankan Backup Vault sesuai jadwal dan terapkan retensi';

    public function handle(): int
    {
        dispatch(new ProcessBackupSchedulesJob())->onQueue('standard');
        $this->info('Backup Vault selesai dijadwalkan.');

        return self::SUCCESS;
    }
}
