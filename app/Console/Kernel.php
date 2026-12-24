<?php

namespace Pterodactyl\Console;

use Ramsey\Uuid\Uuid;
use Pterodactyl\Models\ActivityLog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Console\PruneCommand;
use Pterodactyl\Repositories\Eloquent\SettingsRepository;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Pterodactyl\Services\Telemetry\TelemetryCollectionService;
use Pterodactyl\Console\Commands\Schedule\ProcessRunnableCommand;
use Pterodactyl\Console\Commands\DrawGiveaways;
use Pterodactyl\Console\Commands\ProcessStoreAutoRenewals;
use Pterodactyl\Console\Commands\SendStoreExpiryReminders;
use Pterodactyl\Console\Commands\SuspendExpiredStoreServers;
use Pterodactyl\Console\Commands\Maintenance\PruneOrphanedBackupsCommand;
use Pterodactyl\Console\Commands\Maintenance\CleanServiceBackupFilesCommand;

class Kernel extends ConsoleKernel
{
    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');
    }

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // https://laravel.com/docs/10.x/upgrade#redis-cache-tags
        $schedule->command('cache:prune-stale-tags')->hourly();

        // Execute scheduled commands for servers every minute, as if there was a normal cron running.
        $schedule->command(ProcessRunnableCommand::class)->everyMinute()->withoutOverlapping();
        $schedule->command(CleanServiceBackupFilesCommand::class)->daily();
        $schedule->command(DrawGiveaways::class)->everyMinute()->withoutOverlapping();
        $schedule->command(SuspendExpiredStoreServers::class)->everyFiveMinutes()->withoutOverlapping();
        $schedule->command(ProcessStoreAutoRenewals::class)->hourly()->withoutOverlapping();
        $schedule->command(SendStoreExpiryReminders::class)->hourly()->withoutOverlapping();
        $schedule->command('fazz:autoheal')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('fazz:backups')->hourly()->withoutOverlapping();
        $schedule->command('fazz:backup-telegram')->hourly()->withoutOverlapping();
        $schedule->command('fazz:unlock-backups')->daily()->withoutOverlapping();
        $schedule->command('fazz:status')->everyTenMinutes()->withoutOverlapping();
        $schedule->command('fazz:power')->everyMinute()->withoutOverlapping();
        $schedule->command('fazz:health')->everyFifteenMinutes()->withoutOverlapping();
        $schedule->command('fazz:bandwidth')->everyFifteenMinutes()->withoutOverlapping();
        $schedule->command('fazz:domain-check')->everyFifteenMinutes()->withoutOverlapping();

        // Backup panel otomatis hanya bila diaktifkan lewat FAZZ_PANEL_BACKUP_AUTO di .env.
        if (filter_var(env('FAZZ_PANEL_BACKUP_AUTO', false), FILTER_VALIDATE_BOOLEAN)) {
            $schedule->command('fazz:panel-backup')->dailyAt('03:30')->withoutOverlapping();
        }

        if (config('backups.prune_age')) {
            // Every 30 minutes, run the backup pruning command so that any abandoned backups can be deleted.
            $schedule->command(PruneOrphanedBackupsCommand::class)->everyThirtyMinutes();
        }

        if (config('activity.prune_days')) {
            $schedule->command(PruneCommand::class, ['--model' => [ActivityLog::class]])->daily();
        }

        if (config('pterodactyl.telemetry.enabled')) {
            $this->registerTelemetry($schedule);
        }
    }

    /**
     * I wonder what this does.
     *
     * @throws \Pterodactyl\Exceptions\Model\DataValidationException
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    private function registerTelemetry(Schedule $schedule): void
    {
        $settingsRepository = app()->make(SettingsRepository::class);

        $uuid = $settingsRepository->get('app:telemetry:uuid');
        if (is_null($uuid)) {
            $uuid = Uuid::uuid4()->toString();
            $settingsRepository->set('app:telemetry:uuid', $uuid);
        }

        // Calculate a fixed time to run the data push at, this will be the same time every day.
        $time = hexdec(str_replace('-', '', substr($uuid, 27))) % 1440;
        $hour = floor($time / 60);
        $minute = $time % 60;

        // Run the telemetry collector.
        $schedule->call(app()->make(TelemetryCollectionService::class))->description('Collect Telemetry')->dailyAt("$hour:$minute");
    }
}
