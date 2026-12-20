<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Jobs\RefreshStatusChecksJob;

class FazzStatus extends Command
{
    protected $signature = 'fazz:status';

    protected $description = 'Perbarui status komponen pada status page FazzLab';

    public function handle(): int
    {
        dispatch(new RefreshStatusChecksJob())->onQueue('standard');
        $this->info('Pemeriksaan status selesai dijadwalkan.');

        return self::SUCCESS;
    }
}
