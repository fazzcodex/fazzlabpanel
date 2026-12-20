<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Carbon\CarbonImmutable;
use Pterodactyl\Models\Backup;
use Pterodactyl\Models\BackupSchedule;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Backups\InitiateBackupService;
use Pterodactyl\Services\Backups\DeleteBackupService;
use Pterodactyl\Services\Store\TelegramNotificationService;

/**
 * Backup Vault: jadwal otomatis, retensi harian/mingguan/bulanan, dan preview.
 */
class BackupVaultService
{
    public function __construct(
        private InitiateBackupService $initiate,
        private DeleteBackupService $deleter,
        private FazzActivityService $activity,
        private TelegramNotificationService $telegram,
        private FileHistoryService $files
    ) {
    }

    public function configure(Server $server, array $data): BackupSchedule
    {
        $schedule = BackupSchedule::query()->firstOrNew(['server_id' => $server->id]);

        $frequency = in_array($data['frequency'] ?? 'daily', BackupSchedule::FREQUENCIES, true)
            ? $data['frequency']
            : 'daily';

        $schedule->fill([
            'user_id' => $server->owner_id,
            'frequency' => $frequency,
            'retention_days' => max(1, min(365, (int) ($data['retention_days'] ?? 7))),
            'keep_daily' => max(1, min(90, (int) ($data['keep_daily'] ?? 7))),
            'keep_weekly' => max(0, min(52, (int) ($data['keep_weekly'] ?? 4))),
            'keep_monthly' => max(0, min(36, (int) ($data['keep_monthly'] ?? 3))),
            'enabled' => (bool) ($data['enabled'] ?? false),
            'next_run_at' => $schedule->next_run_at ?? now(),
        ])->save();

        return $schedule;
    }

    /**
     * Ringkasan konfigurasi retensi untuk UI.
     */
    public function state(Server $server): array
    {
        $schedule = BackupSchedule::query()->where('server_id', $server->id)->first();

        return [
            'enabled' => (bool) ($schedule->enabled ?? false),
            'frequency' => $schedule->frequency ?? 'daily',
            'retention_days' => (int) ($schedule->retention_days ?? 7),
            'keep_daily' => (int) ($schedule->keep_daily ?? 7),
            'keep_weekly' => (int) ($schedule->keep_weekly ?? 4),
            'keep_monthly' => (int) ($schedule->keep_monthly ?? 3),
            'next_run_at' => $schedule?->next_run_at?->toIso8601String(),
            'last_run_at' => $schedule?->last_run_at?->toIso8601String(),
        ];
    }

    /**
     * Preview isi backup tanpa mengubah server.
     */
    public function preview(Server $server, int $backupId, string $prefix = ''): array
    {
        $backup = Backup::query()
            ->where('id', $backupId)
            ->where('server_id', $server->id)
            ->where('is_successful', 1)
            ->whereNotNull('completed_at')
            ->firstOrFail();

        $listing = $this->files->files($backup, $prefix);
        $files = array_values(array_filter(
            $listing['files'] ?? [],
            static fn ($file): bool => is_array($file) && empty($file['directory'])
        ));

        return [
            'backup' => [
                'id' => (int) $backup->id,
                'uuid' => $backup->uuid,
                'name' => $backup->name,
                'bytes' => (int) $backup->bytes,
                'created_at' => $backup->completed_at?->toIso8601String(),
            ],
            'prefix' => $prefix,
            'files' => $files,
            'total' => count($files),
            'truncated' => (bool) ($listing['truncated'] ?? false),
            'restore_limit_mb' => 10,
            'note' => 'Pulihkan satu file max 10 MB. Untuk seluruh isi, gunakan restore penuh dari menu Backup.',
        ];
    }

    /**
     * Jalankan semua jadwal yang sudah jatuh tempo.
     */
    public function processDue(): array
    {
        $result = ['created' => 0, 'pruned' => 0, 'failed' => 0];

        BackupSchedule::query()->with('server')->due()->chunkById(50, function ($schedules) use (&$result) {
            foreach ($schedules as $schedule) {
                $server = $schedule->server;
                if (!$server || $server->isSuspended() || !$server->isInstalled()) {
                    $schedule->forceFill(['next_run_at' => $this->nextRun($schedule->frequency)])->save();

                    continue;
                }

                try {
                    $this->initiate->handle($server, 'vault-' . now()->format('Ymd-His'));
                    $result['created']++;

                    $this->prune($server, $schedule, $result);

                    $schedule->forceFill([
                        'last_run_at' => CarbonImmutable::now(),
                        'next_run_at' => $this->nextRun($schedule->frequency),
                    ])->save();

                    $this->activity->log(
                        $server->user,
                        'backup.created',
                        'Backup otomatis dibuat',
                        sprintf('Backup Vault %s', $server->name),
                        ['server_id' => $server->id, 'frequency' => $schedule->frequency],
                        Server::class,
                        $server->id
                    );
                } catch (Throwable $exception) {
                    $result['failed']++;
                    report($exception);
                    $schedule->forceFill(['next_run_at' => now()->addHour()])->save();
                }
            }
        });

        if ($result['created'] > 0) {
            $this->telegram->send('backup.vault', sprintf('Backup Vault selesai: %d backup dibuat, %d dihapus.', $result['created'], $result['pruned']));
        }

        return $result;
    }

    private function prune(Server $server, BackupSchedule $schedule, array &$result): void
    {
        $cutoff = now()->subDays((int) $schedule->retention_days);
        $backups = Backup::query()
            ->where('server_id', $server->id)
            ->orderByDesc('created_at')
            ->get(['id', 'uuid', 'is_locked', 'is_successful', 'created_at']);

        $keepIds = $this->tierKeepIds(
            $backups,
            (int) $schedule->keep_daily,
            (int) $schedule->keep_weekly,
            (int) $schedule->keep_monthly
        );

        foreach ($backups as $backup) {
            if ((bool) $backup->is_locked || in_array((int) $backup->id, $keepIds, true)) {
                continue;
            }
            if ($backup->created_at?->gte($cutoff)) {
                continue;
            }

            try {
                $this->deleter->handle($backup);
                $result['pruned']++;
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    /**
     * Pilih backup terbaru per tier harian, mingguan, dan bulanan.
     *
     * @return array<int, int>
     */
    private function tierKeepIds($backups, int $daily, int $weekly, int $monthly): array
    {
        $seen = ['daily' => [], 'weekly' => [], 'monthly' => []];
        $limits = ['daily' => $daily, 'weekly' => $weekly, 'monthly' => $monthly];
        $kept = [];

        foreach ($backups as $backup) {
            if (!(bool) $backup->is_successful) {
                continue;
            }

            $date = $backup->created_at;
            if (!$date) {
                continue;
            }

            $keys = [
                'daily' => $date->format('Y-m-d'),
                'weekly' => $date->format('oW'),
                'monthly' => $date->format('Y-m'),
            ];

            foreach ($keys as $tier => $key) {
                if ($limits[$tier] <= 0 || count($seen[$tier]) >= $limits[$tier] || in_array($key, $seen[$tier], true)) {
                    continue;
                }
                $seen[$tier][] = $key;
                $kept[(int) $backup->id] = (int) $backup->id;
            }
        }

        return array_values($kept);
    }

    private function nextRun(string $frequency): CarbonImmutable
    {
        return match ($frequency) {
            'weekly' => CarbonImmutable::now()->addWeek(),
            'monthly' => CarbonImmutable::now()->addMonth(),
            'every_15_days' => CarbonImmutable::now()->addDays(15),
            default => CarbonImmutable::now()->addDay(),
        };
    }
}
