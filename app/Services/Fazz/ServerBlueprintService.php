<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use Pterodactyl\Models\EggVariable;
use Pterodactyl\Models\ServerVariable;
use Pterodactyl\Models\ServerBlueprint;
use Pterodactyl\Models\Objects\DeploymentObject;
use Pterodactyl\Services\Servers\ServerCreationService;
use Pterodactyl\Services\Subdomains\CloudflareTunnelService;
use Pterodactyl\Services\Store\TelegramNotificationService;
use Pterodactyl\Models\ServerSubdomain;

/**
 * Simpan dan pakai ulang konfigurasi server (blueprint).
 */
class ServerBlueprintService
{
    public function __construct(
        private ServerCreationService $creationService,
        private CloudflareTunnelService $tunnelService,
        private FazzActivityService $activityService,
        private TelegramNotificationService $telegram
    ) {
    }

    /**
     * Rekam konfigurasi server menjadi blueprint milik user.
     */
    public function capture(Server $server, User $user, string $name, ?string $description = null): ServerBlueprint
    {
        $environment = [];
        foreach ($server->variables as $variable) {
            // Jangan pernah menyimpan nilai variabel sensitif ke blueprint.
            if ($this->isSensitiveKey($variable->env_variable)) {
                continue;
            }
            $environment[$variable->env_variable] = $variable->server_value ?? $variable->default_value ?? '';
        }

        return ServerBlueprint::query()->create([
            'user_id' => $user->id,
            'name' => $name,
            'description' => $description,
            'egg_id' => $server->egg_id,
            'nest_id' => $server->nest_id,
            'startup' => $server->startup,
            'environment' => $environment,
            'ports' => [$server->allocation?->port],
            'domain' => ($subdomain = ServerSubdomain::query()->where('server_id', $server->id)->first())
                ? ['fqdn' => $subdomain->fqdn]
                : null,
            'limits' => [
                'cpu' => $server->cpu,
                'memory' => $server->memory,
                'disk' => $server->disk,
                'swap' => $server->swap,
                'io' => $server->io,
            ],
        ]);
    }

    /**
     * Buat server baru dari blueprint.
     */
    public function deploy(ServerBlueprint $blueprint, User $user): Server
    {
        $egg = $blueprint->egg;
        if (!$egg) {
            throw new \RuntimeException('Egg pada blueprint tidak ditemukan.');
        }

        $images = $egg->docker_images;
        $image = is_array($images) ? reset($images) : null;
        if (empty($image)) {
            throw new \RuntimeException('Egg pada blueprint belum memiliki image Docker.');
        }

        $limits = is_array($blueprint->limits) ? $blueprint->limits : [];
        $environment = is_array($blueprint->environment) ? $blueprint->environment : [];

        $data = [
            'owner_id' => $user->id,
            'name' => $blueprint->name,
            'description' => $blueprint->description,
            'nest_id' => $blueprint->nest_id ?? $egg->nest_id,
            'egg_id' => $egg->id,
            'startup' => $blueprint->startup ?: $egg->startup,
            'image' => $image,
            'cpu' => $limits['cpu'] ?? 100,
            'memory' => $limits['memory'] ?? 512,
            'disk' => $limits['disk'] ?? 1024,
            'swap' => $limits['swap'] ?? 0,
            'io' => $limits['io'] ?? 500,
            'environment' => $environment,
            'skip_scripts' => true,
            'start_on_completion' => false,
            '_store_provision' => true,
        ];

        $deployment = (new DeploymentObject())
            ->setDedicated(false)
            ->setLocations([])
            ->setPorts([]);

        $server = $this->creationService->handle($data, $deployment);

        try {
            $this->tunnelService->ensure($server);
        } catch (Throwable $exception) {
            report($exception);
        }

        $this->activityService->log(
            $user,
            'blueprint.deployed',
            'Blueprint digunakan',
            sprintf('Server dibuat dari blueprint %s', $blueprint->name),
            ['blueprint_id' => $blueprint->id, 'server_id' => $server->id],
            ServerBlueprint::class,
            $blueprint->id
        );

        $this->telegram->send('blueprint.deployed', 'Blueprint ' . $blueprint->name . ' digunakan oleh ' . $user->username, $user->id);

        return $server;
    }

    /**
     * Template resmi FazzLab: Minecraft, Node, PHP, Python, Hytale, VPS Debian,
     * 9router AI, dan OpenClaw.
     */
    public function seedOfficial(): int
    {
        $defaultLimits = ['cpu' => 100, 'memory' => 512, 'disk' => 1024, 'swap' => 0, 'io' => 500];

        $templates = [
            ['Minecraft Paper', 'Server Minecraft Paper dengan Java 21.', ['Minecraft Paper', 'Paper', 'Minecraft'], null],
            ['Node.js', 'Aplikasi Node.js siap jalan dengan npm.', ['Node.js by FazzLab', 'Node.js 20', 'Node.js'], null],
            ['PHP', 'Server PHP bawaan untuk aplikasi web ringan.', ['PHP by FazzLab', 'PHP'], null],
            ['Python', 'Aplikasi Python dengan file utama yang bisa diubah.', ['Python by FazzLab', 'Python'], null],
            ['Hytale', 'Server Hytale dengan Java 21.', ['Hytale'], null],
            ['VPS Debian', 'VPS Debian 12 dengan apt, sudo, compiler, Node.js, Python, PHP, Ruby, Go, Java, Rust, dan .NET untuk pengembangan aplikasi.', ['VPS Debian', 'VPS Mini'], null],
            ['9router AI', 'Gateway AI multi-provider dengan endpoint OpenAI. Dashboard dan API berjalan otomatis di port alokasi server.', ['9router AI'], ['cpu' => 100, 'memory' => 1024, 'disk' => 2048, 'swap' => 0, 'io' => 500]],
            ['OpenClaw', 'Gateway AI OpenClaw lengkap dengan CLI, plugin, dan Control UI. Membutuhkan minimal 2 GB RAM.', ['OpenClaw'], ['cpu' => 200, 'memory' => 2048, 'disk' => 4096, 'swap' => 0, 'io' => 500]],
        ];

        $count = 0;
        foreach ($templates as $template) {
            $egg = null;
            foreach ($template[2] as $eggName) {
                $egg = \Pterodactyl\Models\Egg::query()
                    ->where('name', $eggName)
                    ->orderBy('id')
                    ->first();
                if ($egg) {
                    break;
                }
            }

            if (!$egg) {
                continue;
            }

            $environment = [];
            foreach ($egg->variables as $variable) {
                $environment[$variable->env_variable] = $variable->default_value ?? '';
            }

            $limits = $template[3] ?? $defaultLimits;

            // Satu template resmi per nama, agar perubahan nama egg tidak membuat duplikat.
            $existing = ServerBlueprint::query()
                ->whereNull('user_id')
                ->where('is_official', 1)
                ->where('name', $template[0])
                ->first();

            if ($existing) {
                // Perbarui template resmi tanpa menghapus nilai environment yang
                // masih valid dan bukan rahasia.
                $current = is_array($existing->environment) ? $existing->environment : [];
                foreach ($current as $key => $value) {
                    if (array_key_exists($key, $environment) && !$this->isSensitiveKey((string) $key)) {
                        $environment[$key] = $value;
                    }
                }

                $update = [
                    'description' => $template[1],
                    'egg_id' => $egg->id,
                    'nest_id' => $egg->nest_id,
                    'startup' => $egg->startup,
                    'environment' => $environment,
                    'is_official' => 1,
                    'is_public' => 1,
                ];
                if (!empty($template[3])) {
                    $update['limits'] = $limits;
                }

                $existing->update($update);
                continue;
            }

            ServerBlueprint::query()->create([
                'user_id' => null,
                'name' => $template[0],
                'description' => $template[1],
                'egg_id' => $egg->id,
                'nest_id' => $egg->nest_id,
                'startup' => $egg->startup,
                'environment' => $environment,
                'limits' => $limits,
                'is_official' => 1,
                'is_public' => 1,
                'sort_order' => $count + 1,
            ]);
            $count++;
        }

        return $count;
    }

    private function isSensitiveKey(string $key): bool
    {
        return (bool) preg_match('/(PASS|TOKEN|SECRET|KEY|PASSWORD)/i', $key);
    }
}
