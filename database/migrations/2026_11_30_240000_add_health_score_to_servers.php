<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('servers')) {
            return;
        }

        Schema::table('servers', function (Blueprint $table) {
            if (!Schema::hasColumn('servers', 'health_score')) {
                $table->unsignedTinyInteger('health_score')->nullable()->after('status');
            }
            if (!Schema::hasColumn('servers', 'health_checked_at')) {
                $table->timestamp('health_checked_at')->nullable()->after('health_score');
            }
            if (!Schema::hasColumn('servers', 'health_details')) {
                $table->json('health_details')->nullable()->after('health_checked_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('servers')) {
            return;
        }

        Schema::table('servers', function (Blueprint $table) {
            foreach (['health_details', 'health_checked_at', 'health_score'] as $column) {
                if (Schema::hasColumn('servers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
