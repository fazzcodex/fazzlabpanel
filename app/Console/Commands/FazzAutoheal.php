<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Jobs\ProcessAutohealJob;

class FazzAutoheal extends Command
{
    protected $signature = 'fazz:autoheal';

    protected $description = 'Periksa server yang aktif menjalankan autoheal dan restart bila perlu';

    public function handle(): int
    {
        dispatch(new ProcessAutohealJob())->onQueue('standard');
        $this->info('Autoheal selesai dijadwalkan.');

        return self::SUCCESS;
    }
}
