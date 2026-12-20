<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Jobs\ProcessPanelBackupJob;

class FazzPanelBackup extends Command
{
    protected $signature = 'fazz:panel-backup {--keep=7 : Jumlah arsip terbaru yang disimpan}';

    protected $description = 'Buat arsip panel terenkripsi (database, .env, storage/app)';

    public function handle(): int
    {
        dispatch(new ProcessPanelBackupJob((int) $this->option('keep')))->onQueue('standard');
        $this->info('Backup panel selesai dijadwalkan.');

        return self::SUCCESS;
    }
}
