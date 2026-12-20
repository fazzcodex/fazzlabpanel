<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Servers\ServerSshService;

class FazzSshKeys extends Command
{
    protected $signature = 'fazz:ssh-keys {--sync : Sinkronkan ulang kunci untuk server yang sudah punya akses}';

    protected $description = 'Siapkan atau sinkronkan kunci SSH untuk semua server VPS FazzLab.';

    public function handle(ServerSshService $sshService): int
    {
        if (!config('fazzlab.ssh_enabled', false)) {
            $this->warn('Fitur SSH VPS diarsipkan. Aktifkan FAZZLAB_SSH_ENABLED=true untuk memakai command ini.');

            return self::SUCCESS;
        }

        $created = 0;
        $synced = 0;
        $skipped = 0;

        Server::query()->with(['egg', 'node', 'allocation', 'sshAccess'])->chunkById(50, function ($servers) use (
            $sshService,
            &$created,
            &$synced,
            &$skipped
        ) {
            foreach ($servers as $server) {
                if (!$sshService->isSupported($server)) {
                    $skipped++;

                    continue;
                }

                if ($server->sshAccess === null) {
                    $sshService->provision($server);
                    $created++;
                    $this->line("Dibuat: #{$server->id} {$server->name}");

                    continue;
                }

                if ($this->option('sync')) {
                    $sshService->sync($server);
                    $synced++;
                    $this->line("Disinkronkan: #{$server->id} {$server->name}");
                }
            }
        });

        $this->info("Selesai. Dibuat: {$created}, disinkronkan: {$synced}, bukan VPS: {$skipped}.");

        return self::SUCCESS;
    }
}
