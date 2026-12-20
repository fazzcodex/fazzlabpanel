<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Jobs\ProcessDomainChecksJob;

class FazzDomainCheck extends Command
{
    protected $signature = 'fazz:domain-check';

    protected $description = 'Periksa DNS/TLS domain server FazzLab secara berkala';

    public function handle(): int
    {
        dispatch(new ProcessDomainChecksJob())->onQueue('standard');
        $this->info('Pemeriksaan domain dijadwalkan.');

        return self::SUCCESS;
    }
}
