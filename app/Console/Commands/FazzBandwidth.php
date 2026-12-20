<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Jobs\ProcessBandwidthSyncJob;

class FazzBandwidth extends Command
{
    protected $signature = 'fazz:bandwidth';

    protected $description = 'Sinkronkan meteran bandwidth server dari Wings';

    public function handle(): int
    {
        dispatch(new ProcessBandwidthSyncJob())->onQueue('standard');

        return self::SUCCESS;
    }
}
