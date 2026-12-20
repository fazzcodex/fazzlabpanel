<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Banner console khas per paket toko.
     */
    public function up(): void
    {
        if (!Schema::hasTable('store_plans') || Schema::hasColumn('store_plans', 'console_banner')) {
            return;
        }

        Schema::table('store_plans', function (Blueprint $table) {
            $table->text('console_banner')->nullable()->after('features');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('store_plans') && Schema::hasColumn('store_plans', 'console_banner')) {
            Schema::table('store_plans', function (Blueprint $table) {
                $table->dropColumn('console_banner');
            });
        }
    }
};
