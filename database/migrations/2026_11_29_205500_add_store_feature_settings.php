<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Tambah pengaturan global untuk fitur toko lanjutan.
     */
    public function up(): void
    {
        if (!Schema::hasTable('store_settings')) {
            return;
        }

        Schema::table('store_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('store_settings', 'wallet_enabled')) {
                $table->unsignedTinyInteger('wallet_enabled')->default(1)->after('renewal_reminder_days');
            }
            if (!Schema::hasColumn('store_settings', 'referral_enabled')) {
                $table->unsignedTinyInteger('referral_enabled')->default(1)->after('wallet_enabled');
            }
            if (!Schema::hasColumn('store_settings', 'referral_credit')) {
                $table->decimal('referral_credit', 10, 2)->default(2000)->after('referral_enabled');
            }
            if (!Schema::hasColumn('store_settings', 'trial_enabled')) {
                $table->unsignedTinyInteger('trial_enabled')->default(1)->after('referral_credit');
            }
            if (!Schema::hasColumn('store_settings', 'addons_enabled')) {
                $table->unsignedTinyInteger('addons_enabled')->default(1)->after('trial_enabled');
            }
            if (!Schema::hasColumn('store_settings', 'renewal_retry_limit')) {
                $table->unsignedTinyInteger('renewal_retry_limit')->default(3)->after('addons_enabled');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('store_settings')) {
            return;
        }

        Schema::table('store_settings', function (Blueprint $table) {
            foreach ([
                'wallet_enabled',
                'referral_enabled',
                'referral_credit',
                'trial_enabled',
                'addons_enabled',
                'renewal_retry_limit',
            ] as $column) {
                if (Schema::hasColumn('store_settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
