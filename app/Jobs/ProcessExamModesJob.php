<?php

namespace Pterodactyl\Jobs;

use Throwable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Pterodactyl\Services\Fazz\ExamModeService;

class ProcessExamModesJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public function handle(ExamModeService $service): void
    {
        try {
            $service->processExpired();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
