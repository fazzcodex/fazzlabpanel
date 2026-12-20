<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyatukan egg VPS lama menjadi satu "VPS Debian" yang lengkap.
 *
 * - "VPS Mini" diubah menjadi "VPS Debian" dengan image universal.
 * - "VPS Docker" diarsipkan/dihapus karena Docker-in-Docker tidak aman dan
 *   tidak tersedia pada node Wings biasa (tidak ada socket Docker).
 * - Server dan blueprint lama dipindahkan ke egg VPS Debian agar tidak ada
 *   server yang tertinggal pada egg yang sudah tidak tersedia.
 */
return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('eggs')) {
            return;
        }

        $debian = DB::table('eggs')
            ->whereIn('name', ['VPS Debian', 'VPS Mini'])
            ->orderByRaw("CASE WHEN name = 'VPS Debian' THEN 0 ELSE 1 END")
            ->first();

        $docker = DB::table('eggs')->where('name', 'VPS Docker')->first();

        if ($debian === null && $docker === null) {
            return;
        }

        if ($debian !== null) {
            DB::table('eggs')->where('id', $debian->id)->update([
                'name' => 'VPS Debian',
                'description' => 'VPS Debian 12 dengan apt, sudo, compiler, Git, Node.js 22, Python, PHP, Ruby, Go, Java, Rust, .NET, R, dan tool pengembangan lain. Akses lewat Konsol web.',
                'docker_images' => json_encode(['FazzLab Debian 12' => 'fazzlab/vps-debian:12']),
                'startup' => 'echo "FazzLab VPS siap digunakan"',
                'config_startup' => json_encode(['done' => ['regex:FazzLab']]),
                'config_stop' => 'exit',
                'updated_at' => now(),
            ]);

            DB::table('egg_variables')
                ->where('egg_id', $debian->id)
                ->where('env_variable', 'BOOTSTRAP')
                ->delete();

            $debian->name = 'VPS Debian';
        }

        if ($docker !== null && $debian !== null && (int) $docker->id !== (int) $debian->id) {
            $this->moveServers($docker->id, $debian->id);
            $this->moveBlueprints($docker->id, $debian->id);
            $this->removeDockerEgg($docker->id, $debian->id);
        }

        $this->normalizeBlueprints($debian);
    }

    private function moveServers(int $fromEggId, int $toEggId): void
    {
        if (!Schema::hasTable('servers')) {
            return;
        }

        $serverIds = DB::table('servers')->where('egg_id', $fromEggId)->pluck('id');
        if ($serverIds->isEmpty()) {
            return;
        }

        DB::table('servers')->whereIn('id', $serverIds)->update([
            'egg_id' => $toEggId,
            'image' => 'fazzlab/vps-debian:12',
            'startup' => 'echo "FazzLab VPS siap digunakan"',
            'updated_at' => now(),
        ]);

        if (!Schema::hasTable('server_variables')) {
            return;
        }

        $oldVariableIds = DB::table('egg_variables')->where('egg_id', $fromEggId)->pluck('id');
        $newVariables = DB::table('egg_variables')->where('egg_id', $toEggId)->get();

        foreach ($serverIds as $serverId) {
            if ($oldVariableIds->isNotEmpty()) {
                DB::table('server_variables')
                    ->where('server_id', $serverId)
                    ->whereIn('variable_id', $oldVariableIds)
                    ->delete();
            }

            foreach ($newVariables as $variable) {
                DB::table('server_variables')->updateOrInsert(
                    ['server_id' => $serverId, 'variable_id' => $variable->id],
                    ['variable_value' => $variable->default_value]
                );
            }
        }
    }

    private function moveBlueprints(int $fromEggId, int $toEggId): void
    {
        if (!Schema::hasTable('server_blueprints')) {
            return;
        }

        $variables = DB::table('egg_variables')->where('egg_id', $toEggId)->get();
        $environment = $variables->mapWithKeys(
            fn ($variable) => [$variable->env_variable => $variable->default_value]
        )->all();

        // Blueprint pengguna tetap dipertahankan, hanya dipindahkan ke egg baru.
        DB::table('server_blueprints')->where('egg_id', $fromEggId)->update([
            'egg_id' => $toEggId,
            'startup' => 'echo "FazzLab VPS siap digunakan"',
            'environment' => json_encode($environment),
            'updated_at' => now(),
        ]);

        // Blueprint resmi lama "VPS Docker" menjadi "VPS Debian"; duplikat
        // akan dirapikan oleh normalizeBlueprints().
        DB::table('server_blueprints')
            ->whereNull('user_id')
            ->where('name', 'VPS Docker')
            ->update(['name' => 'VPS Debian', 'updated_at' => now()]);
    }

    private function removeDockerEgg(int $dockerId, int $debianId): void
    {
        if (Schema::hasTable('server_requests')) {
            DB::table('server_requests')->where('egg_id', $dockerId)->update(['egg_id' => $debianId]);
        }

        // Jangan hapus egg jika masih dipakai paket store. Pada instalasi ini
        // biasanya tidak ada, tetapi pengecekan menjaga data dagang tetap aman.
        $stillUsedByPlan = Schema::hasTable('store_plans')
            && DB::table('store_plans')->where('egg_id', $dockerId)->exists();

        if ($stillUsedByPlan) {
            DB::table('eggs')->where('id', $dockerId)->update([
                'description' => 'Arsip. Docker-in-Docker tidak didukung pada node Wings biasa. Gunakan egg VPS Debian.',
                'updated_at' => now(),
            ]);

            return;
        }

        $variableIds = DB::table('egg_variables')->where('egg_id', $dockerId)->pluck('id');

        if (Schema::hasTable('server_variables') && $variableIds->isNotEmpty()) {
            DB::table('server_variables')->whereIn('variable_id', $variableIds)->delete();
        }

        if (Schema::hasTable('egg_mount')) {
            DB::table('egg_mount')->where('egg_id', $dockerId)->delete();
        }

        DB::table('egg_variables')->where('egg_id', $dockerId)->delete();
        DB::table('eggs')->where('id', $dockerId)->delete();
    }

    private function normalizeBlueprints(?object $debian): void
    {
        if ($debian === null || !Schema::hasTable('server_blueprints')) {
            return;
        }

        $variables = DB::table('egg_variables')->where('egg_id', $debian->id)->get();
        $environment = $variables->mapWithKeys(
            fn ($variable) => [$variable->env_variable => $variable->default_value]
        )->all();

        $official = DB::table('server_blueprints')
            ->whereNull('user_id')
            ->where(function ($query) {
                $query->where('name', 'VPS Mini')->orWhere('name', 'VPS Debian');
            })
            ->orderByRaw("CASE WHEN name = 'VPS Debian' THEN 0 ELSE 1 END")
            ->first();

        if ($official === null) {
            return;
        }

        // Hapus duplikat lama setelah satu blueprint resmi dipilih.
        DB::table('server_blueprints')
            ->whereNull('user_id')
            ->whereIn('name', ['VPS Mini', 'VPS Debian'])
            ->where('id', '!=', $official->id)
            ->delete();

        DB::table('server_blueprints')->where('id', $official->id)->update([
            'name' => 'VPS Debian',
            'description' => 'VPS Debian 12 dengan apt, sudo, compiler, Node.js, Python, PHP, Ruby, Go, Java, Rust, dan .NET untuk pengembangan aplikasi.',
            'egg_id' => $debian->id,
            'nest_id' => $debian->nest_id ?? null,
            'startup' => 'echo "FazzLab VPS siap digunakan"',
            'environment' => json_encode($environment),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Pemindahan server dan penghapusan egg arsip tidak dibalik.
    }
};
