<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    private const COLUMNS = [
        'power_schedule_enabled',
        'health_score_enabled',
        'bandwidth_enabled',
        'file_history_enabled',
        'pooling_enabled',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('store_settings')) {
            return;
        }

        Schema::table('store_settings', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                if (!Schema::hasColumn('store_settings', $column)) {
                    $table->unsignedTinyInteger($column)->default(1);
                }
            }
        });

        DB::table('store_settings')->where('id', 1)->update(array_merge(
            array_fill_keys(self::COLUMNS, 1),
            ['updated_at' => now()]
        ));
    }

    public function down(): void
    {
        if (!Schema::hasTable('store_settings')) {
            return;
        }

        Schema::table('store_settings', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                if (Schema::hasColumn('store_settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
