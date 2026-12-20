<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class FazzPanelBackupSetup extends Command
{
    protected $signature = 'fazz:panel-backup:setup {--auto : Aktifkan juga backup panel otomatis harian}';

    protected $description = 'Buat passphrase backup panel di .env tanpa menampilkannya di layar';

    public function handle(): int
    {
        $path = base_path('.env');
        if (!is_file($path)) {
            $this->error('File .env tidak ditemukan.');

            return self::FAILURE;
        }

        $content = (string) File::get($path);
        if (preg_match('/^\s*FAZZ_PANEL_BACKUP_PASSPHRASE\s*=/m', $content) === 1) {
            $this->info('FAZZ_PANEL_BACKUP_PASSPHRASE sudah terisi di .env.');
        } else {
            $passphrase = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
            File::append($path, PHP_EOL . 'FAZZ_PANEL_BACKUP_PASSPHRASE=' . $passphrase . PHP_EOL);
            $content = (string) File::get($path);
            $_ENV['FAZZ_PANEL_BACKUP_PASSPHRASE'] = $passphrase;
            putenv('FAZZ_PANEL_BACKUP_PASSPHRASE=' . $passphrase);

            $this->info('Passphrase backup panel dibuat dan disimpan di .env.');
            $this->warn('Jangan bagikan passphrase ini. Simpan salinan .env di tempat aman untuk restore.');
        }

        if ($this->option('auto')) {
            if (preg_match('/^\s*FAZZ_PANEL_BACKUP_AUTO\s*=/m', $content) === 1) {
                $content = preg_replace('/^\s*FAZZ_PANEL_BACKUP_AUTO\s*=.*$/m', 'FAZZ_PANEL_BACKUP_AUTO=true', $content) ?? $content;
                File::put($path, $content);
            } else {
                File::append($path, PHP_EOL . 'FAZZ_PANEL_BACKUP_AUTO=true' . PHP_EOL);
            }
            $this->info('Backup panel otomatis diaktifkan (03:30 harian).');
        }

        $this->line('Jalankan: php artisan config:clear && php artisan queue:restart && php artisan fazz:panel-backup');
        $this->warn('Worker queue harus direstart agar membaca passphrase baru.');

        return self::SUCCESS;
    }
}
