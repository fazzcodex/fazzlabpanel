<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Tambahkan penanda maintenance khusus server (terpisah dari maintenance node).
     */
    public function up(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            if (!Schema::hasColumn('servers', 'maintenance_mode')) {
                $table->boolean('maintenance_mode')->nullable()->default(false)->after('status');
            }

            if (!Schema::hasColumn('servers', 'maintenance_reason')) {
                $table->string('maintenance_reason', 500)->nullable()->after('maintenance_mode');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            foreach (['maintenance_reason', 'maintenance_mode'] as $column) {
                if (Schema::hasColumn('servers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
