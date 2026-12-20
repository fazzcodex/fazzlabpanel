<?php

namespace Pterodactyl\Jobs;

use Throwable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerMigration;
use Pterodactyl\Services\Fazz\ServerMigrationService;

class ProcessServerMigrationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 20;

    public function __construct(public int $migrationId)
    {
    }

    public function handle(ServerMigrationService $service): void
    {
        $migration = ServerMigration::query()->find($this->migrationId);
        if (!$migration instanceof ServerMigration || $migration->status === ServerMigration::STATUS_COMPLETED) {
            return;
        }

        $target = Server::query()->find($migration->target_server_id);
        if (!$target instanceof Server) {
            $migration->forceFill([
                'status' => ServerMigration::STATUS_FAILED,
                'error' => 'Server tujuan tidak ditemukan.',
            ])->save();

            return;
        }

        // Tunggu sampai install Wings selesai sebelum menyalin atau memulihkan data.
        if ($target->status !== null) {
            $this->release(30);

            return;
        }

        $service->complete($migration);
    }

    public function failed(Throwable $exception): void
    {
        ServerMigration::query()->whereKey($this->migrationId)->update([
            'status' => ServerMigration::STATUS_FAILED,
            'error' => mb_substr($exception->getMessage(), 0, 255),
        ]);
    }
}
