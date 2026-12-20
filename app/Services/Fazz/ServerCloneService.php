<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use Pterodactyl\Models\ServerClone;
use Pterodactyl\Models\ServerVariable;
use Pterodactyl\Models\ServerSubdomain;
use Pterodactyl\Models\Objects\DeploymentObject;
use Pterodactyl\Services\Servers\ServerCreationService;
use Pterodactyl\Services\Servers\ServerDeletionService;
use Pterodactyl\Services\Subdomains\CloudflareTunnelService;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;
use Pterodactyl\Repositories\Wings\DaemonPowerRepository;
use Pterodactyl\Services\Store\TelegramNotificationService;

/**
 * Membuat dan mempromosikan server staging dari server produksi.
 */
class ServerCloneService
{
    public function __construct(
        private ServerCreationService $creationService,
        private CloudflareTunnelService $tunnelService,
        private DaemonServerRepository $daemonServer,
        private DaemonPowerRepository $daemonPower,
        private ServerDeletionService $deletionService,
        private FazzActivityService $activityService,
        private TelegramNotificationService $telegram
    ) {
    }

    /**
     * Duplikat konfigurasi server ke staging dengan subdomain otomatis.
     */
    public function createFrom(Server $source, User $user): ServerClone
    {
        $clone = ServerClone::query()->create([
            'user_id' => $user->id,
            'source_server_id' => $source->id,
            'status' => 'creating',
        ]);

        $environment = $this->environmentOf($source);

        $image = $source->image;
        if (empty($image) && is_array($source->egg?->docker_images)) {
            $image = reset($source->egg->docker_images);
        }

        $data = [
            'owner_id' => $user->id,
            'name' => sprintf('Staging - %s', $source->name),
            'description' => sprintf('Staging dari server #%d', $source->id),
            'nest_id' => $source->nest_id,
            'egg_id' => $source->egg_id,
            'cpu' => $source->cpu,
            'memory' => $source->memory,
            'disk' => $source->disk,
            'swap' => $source->swap,
            'io' => $source->io,
            'threads' => $source->threads,
            'startup' => $source->startup,
            'image' => $image,
            'environment' => $environment,
            'skip_scripts' => true,
            'oom_disabled' => (bool) $source->oom_disabled,
            'start_on_completion' => false,
            'allocation_limit' => $source->allocation_limit,
            'database_limit' => $source->database_limit,
            'backup_limit' => $source->backup_limit,
            '_store_provision' => true,
        ];

        $deployment = (new DeploymentObject())
            ->setDedicated(false)
            ->setLocations([])
            ->setPorts([]);

        $staging = $this->creationService->handle($data, $deployment);

        $domain = null;
        try {
            $domain = $this->tunnelService->ensure($staging)->fqdn;
        } catch (Throwable $exception) {
            // Subdomain gagal tidak membatalkan staging.
            report($exception);
        }

        $clone->forceFill([
            'staging_server_id' => $staging->id,
            'status' => 'active',
            'domain' => $domain,
        ])->save();

        $this->activityService->log(
            $user,
            'staging.created',
            'Server staging dibuat',
            sprintf('Staging dari %s', $source->name),
            ['source_server_id' => $source->id, 'staging_server_id' => $staging->id],
            ServerClone::class,
            $clone->id
        );

        $this->telegram->send('staging.created', 'Server staging berhasil dibuat untuk ' . $user->username, $user->id);

        return $clone;
    }

    /**
     * Promosi: salin konfigurasi staging ke produksi, lalu hapus staging.
     */
    public function promote(ServerClone $clone): Server
    {
        $source = $clone->source;
        $staging = $clone->staging;

        if (!$source || !$staging) {
            throw new \RuntimeException('Server staging tidak ditemukan.');
        }

        foreach ($staging->variables as $variable) {
            ServerVariable::query()
                ->where('server_id', $source->id)
                ->where('variable_id', $variable->id)
                ->update(['variable_value' => $variable->server_value ?? $variable->default_value ?? '']);
        }

        foreach ($staging->secrets()->where('is_active', 1)->get() as $secret) {
            ServerSecretSync::sync($source, $secret->key, (string) $secret->value);
        }

        $source->forceFill([
            'startup' => $staging->startup,
            'image' => $staging->image,
            'cpu' => $staging->cpu,
            'memory' => $staging->memory,
            'disk' => $staging->disk,
            'swap' => $staging->swap,
            'io' => $staging->io,
        ])->save();

        try {
            $this->daemonServer->setServer($source)->sync();
            $this->daemonPower->setServer($source)->send('restart');
        } catch (Throwable $exception) {
            report($exception);
        }

        $stagingId = $staging->id;
        $this->cleanup($clone, $staging);

        $clone->forceFill([
            'status' => 'promoted',
            'promoted_at' => now(),
            'staging_server_id' => null,
        ])->save();

        $this->activityService->log(
            $clone->user,
            'staging.promoted',
            'Staging dipromosikan',
            sprintf('Konfigurasi staging diterapkan ke %s', $source->name),
            ['source_server_id' => $source->id, 'staging_server_id' => $stagingId],
            ServerClone::class,
            $clone->id
        );

        return $source;
    }

    /**
     * Hapus server staging beserta subdomainnya.
     */
    public function destroy(ServerClone $clone): void
    {
        $staging = $clone->staging;

        if ($staging) {
            $this->cleanup($clone, $staging);
        }

        $clone->forceFill(['status' => 'deleted', 'staging_server_id' => null])->save();

        $this->activityService->log(
            $clone->user,
            'staging.deleted',
            'Server staging dihapus',
            null,
            ['staging_server_id' => $clone->getOriginal('staging_server_id')],
            ServerClone::class,
            $clone->id
        );
    }

    private function cleanup(ServerClone $clone, Server $staging): void
    {
        ServerSubdomain::query()->where('server_id', $staging->id)->delete();

        try {
            $this->deletionService->withForce()->handle($staging);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Ambil environment lengkap: variabel egg + rahasia aktif dari vault.
     */
    private function environmentOf(Server $server): array
    {
        $environment = [];

        foreach ($server->variables as $variable) {
            $environment[$variable->env_variable] = $variable->server_value ?? $variable->default_value ?? '';
        }

        foreach ($server->secrets()->where('is_active', 1)->get() as $secret) {
            $environment[$secret->key] = (string) $secret->value;
        }

        return $environment;
    }

    public function ensureActive(ServerClone $clone): void
    {
        if (!in_array($clone->status, ['active', 'creating'], true)) {
            throw new \RuntimeException('Staging ini sudah tidak aktif.');
        }
    }
}
