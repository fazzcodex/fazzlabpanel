<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Jobs\ProcessServerHealthJob;

class FazzHealth extends Command
{
    protected $signature = 'fazz:health';

    protected $description = 'Hitung ulang Health Score seluruh server';

    public function handle(): int
    {
        dispatch(new ProcessServerHealthJob())->onQueue('standard');

        return self::SUCCESS;
    }
}
