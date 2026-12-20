<?php

namespace Pterodactyl\Services\Fazz;

use PharData;
use Throwable;
use RecursiveIteratorIterator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Models\Backup;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use Pterodactyl\Models\ServerFileHistory;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;
use Pterodactyl\Services\Backups\DownloadLinkService;

/**
 * Riwayat pemulihan file dan restore satu file dari arsip Backup Vault.
 *
 * Arsip diunduh dari Wings/S3 lalu hanya entri yang diminta yang dibaca. Panel tidak
 * menyimpan isi backup atau file di database.
 */
class FileHistoryService
{
    private const MAX_LIST = 1000;

    private const MAX_RESTORE_BYTES = 10 * 1024 * 1024;

    public function __construct(
        private DownloadLinkService $downloadLinks,
        private DaemonFileRepository $daemonFiles,
        private FazzActivityService $activity
    ) {
    }

    /**
     * @return array{backups: array<int,array<string,mixed>>, restores: array<int,array<string,mixed>>}
     */
    public function history(Server $server): array
    {
        $backups = Backup::query()
            ->where('server_id', $server->id)
            ->where('is_successful', 1)
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->limit(20)
            ->get()
            ->map(static fn (Backup $backup) => [
                'id' => $backup->id,
                'name' => $backup->name,
                'bytes' => (int) $backup->bytes,
                'created_at' => $backup->completed_at?->toIso8601String(),
            ])
            ->all();

        $restores = ServerFileHistory::query()
            ->where('server_id', $server->id)
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(static fn (ServerFileHistory $item) => [
                'id' => $item->id,
                'path' => $item->path,
                'action' => $item->action,
                'details' => $item->details ?? [],
                'created_at' => $item->created_at?->toIso8601String(),
            ])
            ->all();

        return ['backups' => $backups, 'restores' => $restores];
    }

    /**
     * Daftar file di dalam sebuah backup (di-cache satu jam).
     *
     * @return array{files: array<int,array<string,mixed>>, truncated: bool}
     */
    public function files(Backup $backup, string $prefix = ''): array
    {
        $key = 'fazz:backup-files:' . $backup->uuid . ':' . sha1($prefix);

        return Cache::remember($key, now()->addHour(), fn () => $this->readArchive($backup, $prefix));
    }

    /**
     * Pulihkan satu file dari backup ke server.
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function restore(Server $server, User $user, array $data): array
    {
        $backup = $this->backup($server, (int) ($data['backup_id'] ?? 0));
        $source = $this->normalize((string) ($data['path'] ?? ''));
        $target = $this->normalize((string) ($data['target'] ?? $source));

        if ($source === '' || $target === '') {
            throw ValidationException::withMessages(['path' => 'Lokasi file tidak valid.']);
        }

        [$archivePath, $tempPath] = $this->download($backup, $user);

        try {
            $archive = new PharData($archivePath);
            $entry = null;
            $base = 'phar://' . $archivePath . '/';

            foreach (new RecursiveIteratorIterator($archive) as $item) {
                if ($item->isDir() || $item->isLink()) {
                    continue;
                }
                if ($this->entryPath($item->getPathname(), $base) === $source) {
                    $entry = $item;
                    break;
                }
            }

            if ($entry === null) {
                throw ValidationException::withMessages(['path' => 'File tidak ditemukan di dalam backup ini.']);
            }
            if ((int) $entry->getSize() > self::MAX_RESTORE_BYTES) {
                throw ValidationException::withMessages(['path' => 'File terlalu besar untuk restore per-file (maksimal 10 MB).']);
            }

            $content = $entry->getContent();
            $this->daemonFiles->setServer($server)->putContent($target, $content);
        } finally {
            @unlink($archivePath);
            @unlink($tempPath);
        }

        ServerFileHistory::query()->create([
            'server_id' => $server->id,
            'user_id' => $user->id,
            'backup_id' => $backup->id,
            'path' => $target,
            'action' => 'restore',
            'details' => [
                'source' => $source,
                'backup_uuid' => $backup->uuid,
                'bytes' => strlen($content ?? ''),
            ],
        ]);

        $this->activity->log(
            $user,
            'file.restored',
            'File dipulihkan dari backup',
            sprintf('%s &middot; %s', $target, $backup->name),
            ['server_id' => $server->id, 'backup_id' => $backup->id],
            Server::class,
            $server->id
        );

        return [
            'success' => true,
            'path' => $target,
            'source' => $source,
            'bytes' => strlen($content ?? ''),
        ];
    }

    /**
     * Ekstrak arsip yang sudah ada di file manager server lewat Wings.
     * Memakai endpoint /files/decompress (bukan /files/extract yang tidak tersedia).
     *
     * @return array<string,mixed>
     */
    public function decompress(Server $server, User $user, string $root, string $file): array
    {
        $root = $root !== '' ? $root : '/';
        $this->daemonFiles->setServer($server)->decompressFile($root, $file);

        ServerFileHistory::query()->create([
            'server_id' => $server->id,
            'user_id' => $user->id,
            'path' => $this->normalize($root . '/' . $file),
            'action' => 'decompress',
            'details' => ['root' => $root, 'file' => $file],
        ]);

        $this->activity->log(
            $user,
            'file.decompressed',
            'Arsip diekstrak',
            sprintf('%s/%s', $root, $file),
            ['server_id' => $server->id],
            Server::class,
            $server->id
        );

        return ['success' => true, 'path' => $this->normalize($root . '/' . $file)];
    }

    private function backup(Server $server, int $backupId): Backup
    {
        $backup = Backup::query()
            ->where('id', $backupId)
            ->where('server_id', $server->id)
            ->where('is_successful', 1)
            ->whereNotNull('completed_at')
            ->first();

        if (!$backup instanceof Backup) {
            throw ValidationException::withMessages(['backup_id' => 'Backup tidak ditemukan atau belum selesai.']);
        }

        return $backup;
    }

    /**
     * @return array{0:string,1:string} archive path and temp path
     */
    private function download(Backup $backup, User $user): array
    {
        $temp = tempnam(sys_get_temp_dir(), 'fazz-file-history-');
        if ($temp === false) {
            throw ValidationException::withMessages(['backup_id' => 'Gagal menyiapkan berkas sementara.']);
        }

        $archive = $temp . '.tar.gz';
        @rename($temp, $archive);
        $temp = file_exists($archive) ? $archive : $temp;

        try {
            $url = $this->downloadLinks->handle($backup, $user);
            $response = Http::timeout(180)->get($url);
            if (!$response->successful() || file_put_contents($archive, $response->body()) === false) {
                throw ValidationException::withMessages(['backup_id' => 'Gagal mengunduh arsip backup.']);
            }
        } catch (ValidationException $exception) {
            @unlink($archive);
            @unlink($temp);
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            @unlink($archive);
            @unlink($temp);
            throw ValidationException::withMessages(['backup_id' => 'Gagal mengunduh arsip backup.']);
        }

        return [$archive, $archive === $temp ? '' : $temp];
    }

    /**
     * @return array{files: array<int,array<string,mixed>>, truncated: bool}
     */
    private function readArchive(Backup $backup, string $prefix): array
    {
        $user = $backup->server->user;
        if ($user === null) {
            return ['files' => [], 'truncated' => false];
        }

        [$archivePath, $tempPath] = $this->download($backup, $user);
        $needle = $this->normalize($prefix);

        try {
            $archive = new PharData($archivePath);
            $base = 'phar://' . $archivePath . '/';
            $files = [];
            $truncated = false;

            foreach (new RecursiveIteratorIterator($archive) as $item) {
                if ($item->isDir() || $item->isLink()) {
                    continue;
                }

                $path = $this->entryPath($item->getPathname(), $base);
                if ($path === '' || str_contains($path, '..')) {
                    continue;
                }
                if ($needle !== '' && !str_starts_with($path, $needle)) {
                    continue;
                }
                if (count($files) >= self::MAX_LIST) {
                    $truncated = true;
                    break;
                }

                $files[] = ['path' => $path, 'size' => (int) $item->getSize()];
            }

            usort($files, static fn (array $a, array $b): int => strcmp($a['path'], $b['path']));

            return ['files' => $files, 'truncated' => $truncated];
        } catch (Throwable $exception) {
            report($exception);

            return ['files' => [], 'truncated' => false];
        } finally {
            @unlink($archivePath);
            if ($tempPath !== '') {
                @unlink($tempPath);
            }
        }
    }

    private function entryPath(string $pathname, string $base): string
    {
        $relative = str_starts_with($pathname, $base) ? substr($pathname, strlen($base)) : $pathname;

        return $this->normalize($relative);
    }

    private function normalize(string $path): string
    {
        $path = str_replace(['\\', "\0"], ['/', ''], trim($path));
        $parts = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($parts);
                continue;
            }
            $parts[] = $segment;
        }

        return implode('/', $parts);
    }
}
