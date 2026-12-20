<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use RuntimeException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Backup dan restore panel Pterodactyl itu sendiri: database, .env, dan storage/app.
 *
 * Arsip dienkripsi AES-256-CBC dengan passphrase dari FAZZ_PANEL_BACKUP_PASSPHRASE (.env).
 * Passphrase tidak pernah disimpan di database maupun ditampilkan di UI.
 */
class PanelBackupService
{
    private const VERSION = 1;

    /**
     * Daftar backup yang tersedia, diambil dari indeks lokal.
     */
    public function backups(): array
    {
        return $this->readIndex();
    }

    /**
     * Buat satu arsip panel terenkripsi.
     */
    public function createBackup(int $keep = 7): array
    {
        $passphrase = $this->passphrase();
        $directory = $this->backupDirectory();
        File::ensureDirectoryExists($directory, 0700);

        $token = now()->format('Ymd-His') . '-' . Str::lower(Str::random(6));
        $name = 'panel-' . $token . '.tar.gz.enc';
        $encrypted = $directory . DIRECTORY_SEPARATOR . $name;
        $archive = $directory . DIRECTORY_SEPARATOR . '.tmp-' . $token . '.tar.gz';
        $temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fazz-panel-' . Str::random(12);
        File::ensureDirectoryExists($temp, 0700);

        try {
            $database = $this->databaseConfig();

            $this->dumpDatabase($temp . DIRECTORY_SEPARATOR . 'database.sql', $database);

            $envPath = base_path('.env');
            if (!is_file($envPath)) {
                throw new RuntimeException('File .env tidak ditemukan.');
            }
            File::copy($envPath, $temp . DIRECTORY_SEPARATOR . '.env');

            $this->copyStorage($temp . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app');

            File::put($temp . DIRECTORY_SEPARATOR . 'manifest.json', json_encode([
                'version' => self::VERSION,
                'created_at' => now()->toIso8601String(),
                'php' => PHP_VERSION,
                'database' => (string) $database['database'],
                'app_key_fingerprint' => hash('sha256', (string) config('app.key')),
                'files' => ['database.sql', '.env', 'storage/app', 'manifest.json'],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            $this->run([
                'tar', '-czf', $archive, '-C', $temp, '.',
            ], 900);

            $this->encryptFile($archive, $encrypted, $passphrase);

            $entry = [
                'name' => $name,
                'created_at' => now()->toIso8601String(),
                'bytes' => (int) filesize($encrypted),
                'sha256' => hash_file('sha256', $encrypted),
                'app_key_fingerprint' => hash('sha256', (string) config('app.key')),
                'database' => (string) $database['database'],
            ];

            $index = $this->readIndex();
            $index[] = $entry;
            $this->writeIndex($index);
            $this->prune(max(1, min(90, $keep)), $index);

            return $entry;
        } finally {
            File::delete($archive);
            File::deleteDirectory($temp);
        }
    }

    /**
     * Pulihkan panel dari arsip. File saat ini diamankan lebih dulu.
     */
    public function restore(?string $file = null): array
    {
        $passphrase = $this->passphrase();
        $path = $this->resolvePath($file);
        if ($path === null) {
            throw new RuntimeException('Arsip backup panel tidak ditemukan.');
        }

        $database = $this->databaseConfig();
        $envPath = base_path('.env');
        $token = now()->format('Ymd-His') . '-' . Str::lower(Str::random(6));
        $decrypted = dirname($path) . DIRECTORY_SEPARATOR . '.tmp-restore-' . $token . '.tar.gz';
        $temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fazz-restore-' . Str::random(12);
        File::ensureDirectoryExists($temp, 0700);

        try {
            $this->run([
                'openssl', 'enc', '-d', '-aes-256-cbc', '-salt', '-pbkdf2', '-iter', '200000',
                '-in', $path, '-out', $decrypted, '-pass', 'env:FAZZ_PANEL_BACKUP_PASSPHRASE',
            ], 900, ['FAZZ_PANEL_BACKUP_PASSPHRASE' => $passphrase]);

            $this->run(['tar', '-xzf', $decrypted, '-C', $temp], 900);

            $manifestPath = $temp . DIRECTORY_SEPARATOR . 'manifest.json';
            $sqlPath = $temp . DIRECTORY_SEPARATOR . 'database.sql';
            $archivedEnv = $temp . DIRECTORY_SEPARATOR . '.env';

            if (!is_file($manifestPath) || !is_file($sqlPath) || !is_file($archivedEnv)) {
                throw new RuntimeException('Isi arsip tidak lengkap. Pastikan passphrase dan file backup benar.');
            }

            $manifest = json_decode((string) File::get($manifestPath), true);
            if (!is_array($manifest) || (int) ($manifest['version'] ?? 0) !== self::VERSION) {
                throw new RuntimeException('Versi arsip backup tidak didukung.');
            }

            // Amankan database dan .env saat ini sebelum menimpa apa pun.
            $safety = dirname($path) . DIRECTORY_SEPARATOR . '.pre-restore-' . $token . '.sql.enc';
            $rawDump = $temp . DIRECTORY_SEPARATOR . 'current.sql';
            try {
                $this->dumpDatabase($rawDump, $database);
                $this->encryptFile($rawDump, $safety, $passphrase);
            } catch (Throwable $exception) {
                report($exception);
            }
            File::delete($rawDump);

            $envBackup = $envPath . '.pre-restore-' . $token;
            if (is_file($envPath)) {
                File::copy($envPath, $envBackup);
            }

            $this->importDatabase($sqlPath, $database);

            $merged = $this->mergeEnv((string) File::get($archivedEnv), $database);
            File::put($envPath, $merged);

            $archivedStorage = $temp . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app';
            if (is_dir($archivedStorage)) {
                $this->restoreStorage($archivedStorage);
            }

            $warnings = [];
            foreach ([
                ['migrate', '--force'],
                ['config:clear'],
                ['cache:clear'],
                ['view:clear'],
                ['route:clear'],
                ['queue:restart'],
            ] as $command) {
                try {
                    $this->run(array_merge([PHP_BINARY, base_path('artisan')], $command), 600);
                } catch (Throwable $exception) {
                    $warnings[] = implode(' ', $command) . ' gagal';
                    report($exception);
                }
            }

            return [
                'file' => basename($path),
                'database' => (string) $database['database'],
                'env_backup' => basename($envBackup),
                'database_backup' => basename($safety),
                'warnings' => $warnings,
                'restored_at' => now()->toIso8601String(),
            ];
        } finally {
            File::delete($decrypted);
            File::deleteDirectory($temp);
        }
    }

    /**
     * Hapus satu arsip dari direktori dan indeks.
     */
    public function deleteBackup(string $name): bool
    {
        $path = $this->resolvePath($name);
        if ($path === null) {
            return false;
        }

        File::delete($path);
        $index = array_values(array_filter(
            $this->readIndex(),
            static fn (array $item): bool => ($item['name'] ?? null) !== basename($path)
        ));
        $this->writeIndex($index);

        return true;
    }

    private function passphrase(): string
    {
        $value = env('FAZZ_PANEL_BACKUP_PASSPHRASE');

        if (!is_string($value) || trim($value) === '') {
            throw new RuntimeException('Set FAZZ_PANEL_BACKUP_PASSPHRASE di file .env server terlebih dahulu.');
        }

        return trim($value);
    }

    private function backupDirectory(): string
    {
        return storage_path('app/panel-backups');
    }

    private function indexFile(): string
    {
        return $this->backupDirectory() . DIRECTORY_SEPARATOR . 'index.json';
    }

    private function readIndex(): array
    {
        $path = $this->indexFile();
        if (!is_file($path)) {
            return [];
        }

        $data = json_decode((string) File::get($path), true);

        return is_array($data) ? array_values($data) : [];
    }

    private function writeIndex(array $items): void
    {
        File::ensureDirectoryExists($this->backupDirectory(), 0700);
        File::put($this->indexFile(), json_encode(array_values($items), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function prune(int $keep, array $index): void
    {
        if (count($index) <= $keep) {
            return;
        }

        usort($index, static function (array $a, array $b): int {
            return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
        });

        foreach (array_slice($index, $keep) as $old) {
            $name = basename((string) ($old['name'] ?? ''));
            if ($name !== '' && $name !== 'index.json') {
                File::delete($this->backupDirectory() . DIRECTORY_SEPARATOR . $name);
            }
        }
    }

    private function resolvePath(?string $name): ?string
    {
        if ($name === null || trim($name) === '') {
            $index = $this->readIndex();
            usort($index, static function (array $a, array $b): int {
                return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
            });
            $name = (string) ($index[0]['name'] ?? '');
        }

        $base = basename(trim($name));
        if ($base === '' || $base === '.' || $base === '..' || $base === 'index.json') {
            return null;
        }

        $path = $this->backupDirectory() . DIRECTORY_SEPARATOR . $base;

        return is_file($path) ? $path : null;
    }

    private function databaseConfig(): array
    {
        $connection = config('database.default');
        $config = config('database.connections.' . $connection);

        if (!is_array($config) || ($config['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException('Backup panel hanya mendukung koneksi MySQL/MariaDB.');
        }

        return $config;
    }

    private function dumpDatabase(string $path, array $database): void
    {
        $command = sprintf(
            'mysqldump --single-transaction --routines --triggers --hex-blob --host=%s --port=%s --user=%s %s > %s',
            escapeshellarg((string) ($database['host'] ?? '127.0.0.1')),
            escapeshellarg((string) ($database['port'] ?? '3306')),
            escapeshellarg((string) ($database['username'] ?? '')),
            escapeshellarg((string) $database['database']),
            escapeshellarg($path)
        );

        $this->runShell($command, ['MYSQL_PWD' => (string) ($database['password'] ?? '')], 900);
    }

    private function importDatabase(string $path, array $database): void
    {
        $command = sprintf(
            'mysql --host=%s --port=%s --user=%s %s < %s',
            escapeshellarg((string) ($database['host'] ?? '127.0.0.1')),
            escapeshellarg((string) ($database['port'] ?? '3306')),
            escapeshellarg((string) ($database['username'] ?? '')),
            escapeshellarg((string) $database['database']),
            escapeshellarg($path)
        );

        $this->runShell($command, ['MYSQL_PWD' => (string) ($database['password'] ?? '')], 900);
    }

    private function encryptFile(string $source, string $target, string $passphrase): void
    {
        $this->run([
            'openssl', 'enc', '-aes-256-cbc', '-salt', '-pbkdf2', '-iter', '200000',
            '-in', $source, '-out', $target, '-pass', 'env:FAZZ_PANEL_BACKUP_PASSPHRASE',
        ], 900, ['FAZZ_PANEL_BACKUP_PASSPHRASE' => $passphrase]);
    }

    private function copyStorage(string $target): void
    {
        File::ensureDirectoryExists($target, 0700);
        $source = storage_path('app');
        if (!is_dir($source)) {
            return;
        }

        foreach (File::allFiles($source) as $file) {
            $relative = $file->getRelativePathname();
            if (str_starts_with($relative, 'panel-backups' . DIRECTORY_SEPARATOR)) {
                continue;
            }

            $destination = $target . DIRECTORY_SEPARATOR . $relative;
            File::ensureDirectoryExists(dirname($destination), 0700);
            File::copy($file->getPathname(), $destination);
        }
    }

    private function restoreStorage(string $source): void
    {
        foreach (File::allFiles($source) as $file) {
            $relative = $file->getRelativePathname();
            if (str_starts_with($relative, 'panel-backups' . DIRECTORY_SEPARATOR)) {
                continue;
            }

            $destination = storage_path('app' . DIRECTORY_SEPARATOR . $relative);
            File::ensureDirectoryExists(dirname($destination), 0700);
            File::copy($file->getPathname(), $destination);
        }
    }

    /**
     * Kunci koneksi database/Redis berasal dari VPS baru; sisanya dari arsip.
     */
    private function mergeEnv(string $archived, array $database): string
    {
        $overrides = [
            'DB_HOST' => (string) ($database['host'] ?? '127.0.0.1'),
            'DB_PORT' => (string) ($database['port'] ?? '3306'),
            'DB_DATABASE' => (string) $database['database'],
            'DB_USERNAME' => (string) ($database['username'] ?? ''),
            'DB_PASSWORD' => (string) ($database['password'] ?? ''),
        ];

        foreach (['REDIS_HOST', 'REDIS_PASSWORD', 'REDIS_PORT'] as $key) {
            $value = env($key);
            if ($value !== null && $value !== '') {
                $overrides[$key] = (string) $value;
            }
        }

        $lines = preg_split('/\R/u', $archived) ?: [];
        $seen = [];
        $output = [];

        foreach ($lines as $line) {
            if (preg_match('/^\s*([A-Z0-9_]+)\s*=/', $line, $matches) === 1) {
                $key = $matches[1];
                $seen[$key] = true;
                if (array_key_exists($key, $overrides)) {
                    $line = $key . '="' . str_replace(['\\', '"'], ['\\\\', '\\"'], $overrides[$key]) . '"';
                }
            }
            $output[] = $line;
        }

        foreach ($overrides as $key => $value) {
            if (!isset($seen[$key])) {
                $output[] = $key . '="' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
            }
        }

        return rtrim(implode(PHP_EOL, $output)) . PHP_EOL;
    }

    private function run(array $command, int $timeout, array $environment = []): void
    {
        $process = new Process($command, base_path(), $environment, null, $timeout);
        $process->mustRun();
    }

    private function runShell(string $command, array $environment = [], int $timeout = 900): void
    {
        $process = Process::fromShellCommandline($command, base_path(), $environment, null, $timeout);
        $process->mustRun();
    }
}
