<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Pterodactyl\Models\Backup;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerDomain;
use Pterodactyl\Models\ServerMigration;
use Pterodactyl\Models\ServerSecret;
use Pterodactyl\Models\ServerSubdomain;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\User;
use Pterodactyl\Repositories\Wings\DaemonBackupRepository;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;
use Pterodactyl\Services\Backups\DownloadLinkService;
use Pterodactyl\Services\Servers\SuspensionService;
use Pterodactyl\Services\Store\TelegramNotificationService;
use Pterodactyl\Services\Subdomains\CloudflareTunnelService;
use Pterodactyl\Services\Subdomains\CustomDomainService;

/**
 * Pindah VPS / Recovery VPS: periksa kondisi lama, pulihkan data,
 * pindahkan domain dan rahasia, lalu arsipkan server lama.
 */
class ServerMigrationService
{
    public function __construct(
        private DownloadLinkService $downloadLinks,
        private DaemonBackupRepository $daemonBackups,
        private DaemonServerRepository $daemonServer,
        private CustomDomainService $domains,
        private CloudflareTunnelService $tunnels,
        private SuspensionService $suspension,
        private TelegramNotificationService $telegram,
        private FazzActivityService $activity
    ) {
    }

    /**
     * Pemeriksaan kondisi server lama sebelum pengguna memilih paket baru.
     */
    public function check(StoreOrder $order): array
    {
        $server = $this->sourceServer($order);

        $backup = $server
            ? Backup::query()
                ->where('server_id', $server->id)
                ->where('is_successful', 1)
                ->whereNotNull('completed_at')
                ->orderByDesc('completed_at')
                ->first()
            : null;

        $wingsReachable = false;
        if ($server) {
            try {
                $this->daemonServer->setServer($server)->getDetails();
                $wingsReachable = true;
            } catch (Throwable) {
                $wingsReachable = false;
            }
        }

        $domainRows = $server
            ? ServerDomain::query()->where('server_id', $server->id)->get(['domain', 'status'])
            : collect();
        $subdomain = $server ? ServerSubdomain::query()->where('server_id', $server->id)->first() : null;
        $secretsCount = $server
            ? ServerSecret::query()->where('server_id', $server->id)->where('is_active', 1)->count()
            : 0;

        $mode = $backup ? ServerMigration::MODE_RESTORE : ServerMigration::MODE_FRESH;

        return [
            'server' => $server,
            'old_server_exists' => $server !== null,
            'wings_reachable' => $wingsReachable,
            'backup' => $backup,
            'can_restore' => $backup !== null,
            'mode' => $mode,
            'domains' => $domainRows->pluck('domain')->all(),
            'subdomain' => $subdomain?->fqdn,
            'secrets_count' => (int) $secretsCount,
            'expired' => $order->expires_at !== null && $order->expires_at->isPast(),
            'message' => $backup
                ? 'Backup terakhir masih tersedia. Data akan dipulihkan ke VPS baru.'
                : 'Backup tidak ditemukan. VPS baru akan dibuat bersih; data lama tidak bisa dipulihkan.',
        ];
    }

    /**
     * Catat rencana migrasi yang nanti diproses setelah pesanan baru lunas.
     */
    public function createMigration(
        StoreOrder $baseOrder,
        StoreOrder $newOrder,
        array $check,
        ?string $note = null
    ): ServerMigration {
        /** @var ServerMigration $migration */
        $migration = ServerMigration::query()->create([
            'user_id' => (int) $baseOrder->user_id,
            'base_order_id' => (int) $baseOrder->id,
            'order_id' => (int) $newOrder->id,
            'source_server_id' => $check['server']?->id,
            'plan_id' => (int) $newOrder->plan_id,
            'backup_id' => $check['backup']?->id,
            'mode' => $check['mode'],
            'status' => ServerMigration::STATUS_PENDING,
            'domains_count' => count($check['domains']),
            'secrets_count' => (int) $check['secrets_count'],
            'message' => $note,
        ]);

        return $migration;
    }

    /**
     * Selesaikan pemindahan setelah server baru aktif.
     */
    public function complete(ServerMigration $migration): void
    {
        $migration->forceFill(['status' => ServerMigration::STATUS_PROVISIONING, 'error' => null])->save();

        $user = User::query()->find($migration->user_id);
        $target = Server::query()->find($migration->target_server_id);
        $source = $migration->source_server_id ? Server::query()->find($migration->source_server_id) : null;

        if (!$user || !$target) {
            $this->fail($migration, 'Server tujuan atau pemilik tidak ditemukan.');

            return;
        }

        $warnings = [];

        if ($migration->mode === ServerMigration::MODE_RESTORE && $migration->backup_id) {
            try {
                $this->restore($migration, $target, $source, $user);
            } catch (Throwable $exception) {
                $warnings[] = 'Restore gagal: ' . mb_substr($exception->getMessage(), 0, 160);
                report($exception);
            }
        }

        if ($source) {
            $this->copySecrets($source, $target, $user);
            $this->copySettings($source, $target);
            $this->moveDomains($source, $target);
            $this->archive($source);
        }

        $migration->forceFill([
            'status' => ServerMigration::STATUS_COMPLETED,
            'message' => $warnings ? implode(' ', $warnings) : 'Pindah VPS selesai.',
        ])->save();

        $this->activity->log(
            $user,
            'migration.completed',
            'Pindah VPS selesai',
            sprintf('%s → %s', $source?->name ?? 'server lama', $target->name),
            ['migration_id' => $migration->id, 'source_server_id' => $source?->id, 'target_server_id' => $target->id],
            Server::class,
            $target->id
        );

        $chat = $this->telegram->resolveChatId((int) $user->id);
        if ($chat !== null) {
            $this->telegram->sendToChat(
                $chat,
                'migration.completed',
                sprintf('Pindah VPS selesai. Server baru: <b>%s</b>.%s', e($target->name), $warnings ? ' Catatan: ' . e(implode(' ', $warnings)) : ''),
                (int) $user->id
            );
        }
    }

    private function restore(ServerMigration $migration, Server $target, ?Server $source, User $user): void
    {
        $backup = Backup::query()->find($migration->backup_id);
        if (!$backup instanceof Backup || !$backup->is_successful || $backup->completed_at === null) {
            throw new \RuntimeException('Backup tidak tersedia atau belum selesai.');
        }

        // Kunci backup selama grace period agar tidak terhapus saat proses restore.
        if ($source) {
            Backup::query()->where('server_id', $source->id)->update(['is_locked' => 1]);
        }

        $downloadUrl = $this->downloadLinks->handle($backup, $user);
        $target->forceFill(['status' => Server::STATUS_RESTORING_BACKUP])->save();
        $this->daemonBackups->setServer($target)->restore($backup, $downloadUrl, true);
    }

    private function copySecrets(Server $source, Server $target, User $user): void
    {
        foreach (ServerSecret::query()->where('server_id', $source->id)->where('is_active', 1)->get() as $secret) {
            $value = (string) $secret->value;

            ServerSecret::query()->create([
                'server_id' => $target->id,
                'user_id' => $user->id,
                'key' => $secret->key,
                'value' => $value,
                'version' => 1,
                'is_active' => 1,
                'note' => 'Dipindahkan dari server lama',
            ]);

            ServerSecretSync::sync($target, $secret->key, $value);
        }
    }

    private function copySettings(Server $source, Server $target): void
    {
        if ($source->autoheal) {
            $source->autoheal->replicate()->fill([
                'server_id' => $target->id,
                'user_id' => $target->owner_id,
                'restarts_count' => 0,
                'last_restarted_at' => null,
            ])->save();
        }
    }

    private function moveDomains(Server $source, Server $target): void
    {
        ServerDomain::query()->where('server_id', $source->id)->update(['server_id' => $target->id]);

        try {
            $this->domains->verify($target);
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            $this->tunnels->delete($source);
            $this->tunnels->ensure($target);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function archive(Server $source): void
    {
        if ($source->status === Server::STATUS_SUSPENDED) {
            return;
        }

        try {
            $this->suspension->toggle($source, SuspensionService::ACTION_SUSPEND);
        } catch (Throwable $exception) {
            report($exception);
            $source->forceFill(['status' => Server::STATUS_SUSPENDED])->save();
        }
    }

    /**
     * Kunci backup saat server kedaluwarsa selama 14 hari.
     */
    public function lockBackups(Server $server): void
    {
        if ($server->backup_lock_until === null || $server->backup_lock_until->isPast()) {
            $server->forceFill(['backup_lock_until' => now()->addDays(14)])->save();
        }

        Backup::query()->where('server_id', $server->id)->update(['is_locked' => 1]);
    }

    /**
     * Buka kunci backup yang sudah melewati masa tunggu.
     */
    public function unlockExpired(): int
    {
        $unlocked = 0;

        Server::query()
            ->whereNotNull('backup_lock_until')
            ->where('backup_lock_until', '<=', now())
            ->chunkById(50, function ($servers) use (&$unlocked) {
                foreach ($servers as $server) {
                    $unlocked += Backup::query()
                        ->where('server_id', $server->id)
                        ->where('is_locked', 1)
                        ->update(['is_locked' => 0]);

                    $server->forceFill(['backup_lock_until' => null])->save();
                }
            });

        return $unlocked;
    }

    private function sourceServer(StoreOrder $order): ?Server
    {
        if (!empty($order->server_id)) {
            $server = Server::query()->find($order->server_id);
            if ($server instanceof Server) {
                return $server;
            }
        }

        $server = Server::query()->where('store_order_id', $order->id)->first();

        return $server instanceof Server ? $server : null;
    }

    private function fail(ServerMigration $migration, string $message): void
    {
        $migration->forceFill([
            'status' => ServerMigration::STATUS_FAILED,
            'error' => mb_substr($message, 0, 255),
        ])->save();
    }
}
