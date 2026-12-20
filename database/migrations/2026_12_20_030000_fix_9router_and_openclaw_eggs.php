<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Memperbaiki egg "9router AI" agar memakai image FazzLab yang sudah berisi
 * 9router dan berjalan di port alokasi server, serta menyiapkan blueprint
 * OpenClaw bila egg OpenClaw sudah tersedia.
 *
 * Aman dijalankan berulang (idempotent).
 */
return new class () extends Migration {
    private const ROUTER_IMAGE = 'fazzlab/9router:latest';
    private const ROUTER_STARTUP = 'echo "FazzLab 9router siap digunakan"';
    private const OPENCLAW_STARTUP = 'echo "FazzLab OpenClaw siap digunakan"';

    public function up(): void
    {
        if (!Schema::hasTable('eggs')) {
            return;
        }

        $router = DB::table('eggs')->where('name', '9router AI')->orderBy('id')->first();
        if ($router !== null) {
            $this->fixRouterEgg($router);
            $this->fixRouterServers((int) $router->id);
            $this->fixRouterBlueprints($router);
        }

        $openclaw = DB::table('eggs')->where('name', 'OpenClaw')->orderBy('id')->first();
        if ($openclaw !== null && Schema::hasTable('server_blueprints')) {
            $this->ensureOpenClawBlueprint($openclaw);
        }
    }

    private function fixRouterEgg(object $egg): void
    {
        DB::table('eggs')->where('id', $egg->id)->update([
            'description' => 'Gateway AI multi-provider dengan endpoint kompatibel OpenAI. Dashboard dan API berjalan otomatis di port alokasi server; data tersimpan di /home/container/.9router.',
            'docker_images' => json_encode(['FazzLab 9router' => self::ROUTER_IMAGE]),
            'startup' => self::ROUTER_STARTUP,
            'config_startup' => json_encode(['done' => ['regex:FazzLab']]),
            'config_stop' => 'exit',
            'updated_at' => now(),
        ]);

        // Variabel PORT lama tidak lagi dipakai: entrypoint mengikuti
        // SERVER_PORT dari alokasi Pterodactyl.
        $oldPortVariables = DB::table('egg_variables')
            ->where('egg_id', $egg->id)
            ->where('env_variable', 'PORT')
            ->pluck('id');

        if ($oldPortVariables->isNotEmpty()) {
            if (Schema::hasTable('server_variables')) {
                DB::table('server_variables')
                    ->whereIn('variable_id', $oldPortVariables)
                    ->delete();
            }
            DB::table('egg_variables')->whereIn('id', $oldPortVariables)->delete();
        }
    }

    private function fixRouterServers(int $eggId): void
    {
        if (!Schema::hasTable('servers')) {
            return;
        }

        DB::table('servers')->where('egg_id', $eggId)->update([
            'image' => self::ROUTER_IMAGE,
            'startup' => self::ROUTER_STARTUP,
            'updated_at' => now(),
        ]);
    }

    private function fixRouterBlueprints(object $egg): void
    {
        if (!Schema::hasTable('server_blueprints')) {
            return;
        }

        $variables = DB::table('egg_variables')->where('egg_id', $egg->id)->get();
        $defaults = $variables->mapWithKeys(
            fn ($variable) => [$variable->env_variable => $variable->default_value]
        )->all();

        $blueprints = DB::table('server_blueprints')->where('egg_id', $egg->id)->get();
        foreach ($blueprints as $blueprint) {
            $environment = [];
            $decoded = json_decode((string) $blueprint->environment, true);
            if (is_array($decoded)) {
                foreach ($defaults as $key => $default) {
                    $environment[$key] = $decoded[$key] ?? $default;
                }
            } else {
                $environment = $defaults;
            }

            $update = [
                'startup' => self::ROUTER_STARTUP,
                'environment' => json_encode($environment),
                'updated_at' => now(),
            ];

            if ($blueprint->user_id === null && $blueprint->name === '9router AI') {
                $update['description'] = 'Gateway AI multi-provider dengan endpoint OpenAI. Dashboard dan API berjalan otomatis di port alokasi server.';
                $update['limits'] = json_encode(['cpu' => 100, 'memory' => 1024, 'disk' => 2048, 'swap' => 0, 'io' => 500]);
            }

            DB::table('server_blueprints')->where('id', $blueprint->id)->update($update);
        }
    }

    private function ensureOpenClawBlueprint(object $egg): void
    {
        $variables = DB::table('egg_variables')->where('egg_id', $egg->id)->get();
        $environment = $variables->mapWithKeys(
            fn ($variable) => [$variable->env_variable => $variable->default_value]
        )->all();
        $limits = ['cpu' => 200, 'memory' => 2048, 'disk' => 4096, 'swap' => 0, 'io' => 500];

        $existing = DB::table('server_blueprints')
            ->whereNull('user_id')
            ->where('is_official', 1)
            ->where('name', 'OpenClaw')
            ->first();

        if ($existing === null) {
            DB::table('server_blueprints')->insert([
                'user_id' => null,
                'name' => 'OpenClaw',
                'description' => 'Gateway AI OpenClaw lengkap dengan CLI, plugin, dan Control UI. Membutuhkan minimal 2 GB RAM.',
                'egg_id' => $egg->id,
                'nest_id' => $egg->nest_id,
                'startup' => self::OPENCLAW_STARTUP,
                'environment' => json_encode($environment),
                'limits' => json_encode($limits),
                'is_official' => 1,
                'is_public' => 1,
                'sort_order' => 8,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return;
        }

        DB::table('server_blueprints')->where('id', $existing->id)->update([
            'description' => 'Gateway AI OpenClaw lengkap dengan CLI, plugin, dan Control UI. Membutuhkan minimal 2 GB RAM.',
            'egg_id' => $egg->id,
            'nest_id' => $egg->nest_id,
            'startup' => self::OPENCLAW_STARTUP,
            'environment' => json_encode($environment),
            'limits' => json_encode($limits),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Perbaikan egg dan blueprint tidak dibalik.
    }
};
