<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Tambahkan kolom pendukung verifikasi email dan masa aktif server toko.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('email');
            }

            if (!Schema::hasColumn('users', 'email_verification_token')) {
                $table->string('email_verification_token', 64)->nullable();
            }

            if (!Schema::hasColumn('users', 'store_locked')) {
                $table->unsignedTinyInteger('store_locked')->default(0);
            }
        });

        Schema::table('servers', function (Blueprint $table) {
            if (!Schema::hasColumn('servers', 'expires_at')) {
                $table->timestamp('expires_at')->nullable();
            }

            if (!Schema::hasColumn('servers', 'store_order_id')) {
                $table->unsignedBigInteger('store_order_id')->nullable();
            }
        });
    }

    /**
     * Hapus hanya kolom yang ditambahkan pada migrasi ini.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['store_locked', 'email_verification_token', 'email_verified_at'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('servers', function (Blueprint $table) {
            foreach (['store_order_id', 'expires_at'] as $column) {
                if (Schema::hasColumn('servers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
