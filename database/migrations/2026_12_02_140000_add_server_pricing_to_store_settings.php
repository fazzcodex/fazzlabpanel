<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    private const COLUMNS = [
        'server_price_cpu' => [12, 4],
        'server_price_memory' => [12, 4],
        'server_price_disk' => [12, 4],
        'server_price_minimum' => [12, 2],
        'server_price_round' => [12, 2],
        'server_price_general_multiplier' => [8, 4],
        'server_price_vps_multiplier' => [8, 4],
    ];

    public function up(): void
    {
        if (!Schema::hasTable('store_settings')) {
            return;
        }

        $missing = [];
        foreach (array_keys(self::COLUMNS) as $name) {
            if (!Schema::hasColumn('store_settings', $name)) {
                $missing[$name] = self::COLUMNS[$name];
            }
        }

        if ($missing === []) {
            return;
        }

        Schema::table('store_settings', function (Blueprint $table) use ($missing) {
            foreach ($missing as $name => [$precision, $scale]) {
                $table->decimal($name, $precision, $scale)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('store_settings')) {
            return;
        }

        $existing = [];
        foreach (array_keys(self::COLUMNS) as $name) {
            if (Schema::hasColumn('store_settings', $name)) {
                $existing[] = $name;
            }
        }

        if ($existing === []) {
            return;
        }

        Schema::table('store_settings', function (Blueprint $table) use ($existing) {
            $table->dropColumn($existing);
        });
    }
};
