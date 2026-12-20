<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Services\Fazz\ServerMigrationService;

class FazzUnlockBackups extends Command
{
    protected $signature = 'fazz:unlock-backups';

    protected $description = 'Buka kunci backup setelah masa tunggu 14 hari selesai';

    public function handle(ServerMigrationService $service): int
    {
        $count = $service->unlockExpired();
        $this->info(sprintf('%d backup dibuka kembali.', $count));

        return self::SUCCESS;
    }
}
