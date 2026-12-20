<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('servers')) {
            Schema::table('servers', function (Blueprint $table) {
                if (!Schema::hasColumn('servers', 'bandwidth_limit_bytes')) {
                    $table->unsignedBigInteger('bandwidth_limit_bytes')->nullable()->after('backup_limit');
                }
                if (!Schema::hasColumn('servers', 'bandwidth_used_bytes')) {
                    $table->unsignedBigInteger('bandwidth_used_bytes')->default(0)->after('bandwidth_limit_bytes');
                }
                if (!Schema::hasColumn('servers', 'bandwidth_last_rx')) {
                    $table->unsignedBigInteger('bandwidth_last_rx')->nullable()->after('bandwidth_used_bytes');
                }
                if (!Schema::hasColumn('servers', 'bandwidth_last_tx')) {
                    $table->unsignedBigInteger('bandwidth_last_tx')->nullable()->after('bandwidth_last_rx');
                }
                if (!Schema::hasColumn('servers', 'bandwidth_reset_at')) {
                    $table->timestamp('bandwidth_reset_at')->nullable()->after('bandwidth_last_tx');
                }
            });
        }

        if (Schema::hasTable('store_settings') && !Schema::hasColumn('store_settings', 'bandwidth_price_per_gb')) {
            Schema::table('store_settings', function (Blueprint $table) {
                $table->decimal('bandwidth_price_per_gb', 10, 2)->default(1000);
            });
            DB::table('store_settings')->where('id', 1)->update(['bandwidth_price_per_gb' => 1000]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('servers')) {
            Schema::table('servers', function (Blueprint $table) {
                foreach (['bandwidth_reset_at', 'bandwidth_last_tx', 'bandwidth_last_rx', 'bandwidth_used_bytes', 'bandwidth_limit_bytes'] as $column) {
                    if (Schema::hasColumn('servers', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
        if (Schema::hasTable('store_settings') && Schema::hasColumn('store_settings', 'bandwidth_price_per_gb')) {
            Schema::table('store_settings', function (Blueprint $table) {
                $table->dropColumn('bandwidth_price_per_gb');
            });
        }
    }
};
