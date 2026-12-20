<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Jobs\ProcessExamModesJob;
use Pterodactyl\Jobs\ProcessPowerSchedulesJob;

class FazzPower extends Command
{
    protected $signature = 'fazz:power';

    protected $description = 'Proses jadwal ON/OFF server dan Mode Ujian';

    public function handle(): int
    {
        dispatch(new ProcessPowerSchedulesJob())->onQueue('standard');
        dispatch(new ProcessExamModesJob())->onQueue('standard');

        return self::SUCCESS;
    }
}
