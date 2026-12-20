<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Tambahkan dukungan langganan otomatis, upgrade, dan metode pembayaran tersimpan.
     */
    public function up(): void
    {
        // Tabel metode pembayaran dibuat lebih dulu agar foreign key di store_orders valid.
        if (!Schema::hasTable('store_payment_methods')) {
            Schema::create('store_payment_methods', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->string('gateway', 32);
                $table->string('token', 255);
                $table->string('brand', 64)->nullable();
                $table->string('last4', 4)->nullable();
                $table->unsignedTinyInteger('expiry_month')->nullable();
                $table->unsignedSmallInteger('expiry_year')->nullable();
                $table->unsignedTinyInteger('is_default')->default(0);
                $table->unsignedTinyInteger('active')->default(1);
                $table->timestamps();

                $table->index(['user_id', 'is_default']);
            });
        }

        if (Schema::hasTable('store_orders')) {
            Schema::table('store_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('store_orders', 'type')) {
                    $table->string('type', 16)->default('new');
                }

                if (!Schema::hasColumn('store_orders', 'base_order_id')) {
                    $table->unsignedBigInteger('base_order_id')->nullable();
                    $table->foreign('base_order_id')->references('id')->on('store_orders')->nullOnDelete();
                }

                if (!Schema::hasColumn('store_orders', 'payment_method_id') && Schema::hasTable('store_payment_methods')) {
                    $table->unsignedBigInteger('payment_method_id')->nullable();
                    $table->foreign('payment_method_id')->references('id')->on('store_payment_methods')->nullOnDelete();
                }

                if (!Schema::hasColumn('store_orders', 'auto_renew')) {
                    $table->unsignedTinyInteger('auto_renew')->default(0);
                }

                if (!Schema::hasIndex('store_orders', ['type', 'auto_renew', 'expires_at'])) {
                    $table->index(['type', 'auto_renew', 'expires_at'], 'store_orders_type_renewal_index');
                }
            });
        }

        if (Schema::hasTable('store_settings')) {
            Schema::table('store_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('store_settings', 'auto_renew_enabled')) {
                    $table->unsignedTinyInteger('auto_renew_enabled')->default(1);
                }

                if (!Schema::hasColumn('store_settings', 'renewal_reminder_days')) {
                    $table->unsignedInteger('renewal_reminder_days')->default(3);
                }
            });
        }
    }

    /**
     * Hapus hanya kolom, indeks, dan foreign key yang ditambahkan pada migrasi ini.
     */
    public function down(): void
    {
        if (Schema::hasTable('store_orders')) {
            $foreignKeys = Schema::getForeignKeys('store_orders');
            $indexes = Schema::getIndexes('store_orders');

            Schema::table('store_orders', function (Blueprint $table) use ($foreignKeys, $indexes) {
                foreach ($indexes as $index) {
                    if (($index['columns'] ?? []) === ['type', 'auto_renew', 'expires_at']) {
                        $table->dropIndex($index['name']);

                        break;
                    }
                }

                foreach (['base_order_id', 'payment_method_id', 'auto_renew', 'type'] as $column) {
                    if (!Schema::hasColumn('store_orders', $column)) {
                        continue;
                    }

                    foreach ($foreignKeys as $foreignKey) {
                        if (in_array($column, $foreignKey['columns'] ?? [], true)) {
                            $table->dropForeign($foreignKey['name']);

                            break;
                        }
                    }

                    $table->dropColumn($column);
                }
            });
        }

        if (Schema::hasTable('store_settings')) {
            Schema::table('store_settings', function (Blueprint $table) {
                foreach (['renewal_reminder_days', 'auto_renew_enabled'] as $column) {
                    if (Schema::hasColumn('store_settings', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        Schema::dropIfExists('store_payment_methods');
    }
};
