<?php

namespace Pterodactyl\Jobs;

use Throwable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Pterodactyl\Services\Fazz\PanelBackupService;

class ProcessPanelBackupJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public function __construct(public int $keep = 7)
    {
    }

    public function handle(PanelBackupService $service): void
    {
        try {
            $service->createBackup($this->keep);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
