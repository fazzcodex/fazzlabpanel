<?php

namespace Pterodactyl\Console\Commands;

use Throwable;
use Illuminate\Console\Command;
use Pterodactyl\Services\Fazz\PanelBackupService;

class FazzPanelRestore extends Command
{
    protected $signature = 'fazz:panel-restore {file? : Nama arsip; kosongkan untuk yang terbaru} {--yes : Lewati konfirmasi}';

    protected $description = 'Pulihkan panel dari arsip terenkripsi ke VPS ini';

    public function handle(PanelBackupService $service): int
    {
        $file = $this->argument('file');

        if (!$this->option('yes') && !$this->confirm('Ini akan menimpa database dan .env pada panel ini. Lanjutkan?', false)) {
            $this->warn('Dibatalkan.');

            return self::FAILURE;
        }

        try {
            $result = $service->restore(is_string($file) && $file !== '' ? $file : null);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Panel berhasil dipulihkan dari ' . $result['file'] . '.');
        $this->line('Database: ' . $result['database']);
        $this->line('Cadangan .env: ' . $result['env_backup']);
        $this->line('Cadangan database: ' . $result['database_backup']);

        foreach ($result['warnings'] ?? [] as $warning) {
            $this->warn($warning . ' — periksa manual setelah restore.');
        }

        return self::SUCCESS;
    }
}
