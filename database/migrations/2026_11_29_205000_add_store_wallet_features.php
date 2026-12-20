<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Tambahkan fondasi wallet, referral, dan trial 24 jam.
     */
    public function up(): void
    {
        if (!Schema::hasTable('store_wallets')) {
            Schema::create('store_wallets', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id')->unique();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->decimal('balance', 12, 2)->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('store_wallet_transactions')) {
            Schema::create('store_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('wallet_id');
                $table->foreign('wallet_id')->references('id')->on('store_wallets')->cascadeOnDelete();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->foreign('order_id')->references('id')->on('store_orders')->nullOnDelete();
                $table->string('type', 16);
                $table->decimal('amount', 12, 2);
                $table->string('description', 191);
                $table->timestamps();

                $table->index(['wallet_id', 'created_at'], 'store_wallet_transactions_wallet_created_index');
            });
        }

        if (!Schema::hasTable('store_trials')) {
            Schema::create('store_trials', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id')->unique();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->foreign('order_id')->references('id')->on('store_orders')->nullOnDelete();
                $table->timestamp('used_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'referral_code')) {
                    $table->string('referral_code', 32)->nullable()->unique();
                }

                if (!Schema::hasColumn('users', 'referred_by')) {
                    $table->unsignedInteger('referred_by')->nullable();
                    $table->foreign('referred_by')->references('id')->on('users')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('store_orders')) {
            Schema::table('store_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('store_orders', 'wallet_amount')) {
                    $table->decimal('wallet_amount', 12, 2)->default(0);
                }

                if (!Schema::hasColumn('store_orders', 'charge_attempts')) {
                    $table->unsignedTinyInteger('charge_attempts')->default(0);
                }

                if (!Schema::hasColumn('store_orders', 'last_charge_attempt_at')) {
                    $table->timestamp('last_charge_attempt_at')->nullable();
                }
            });
        }
    }

    /**
     * Hapus perubahan fondasi wallet, referral, dan trial.
     */
    public function down(): void
    {
        if (Schema::hasTable('store_orders')) {
            Schema::table('store_orders', function (Blueprint $table) {
                foreach (['last_charge_attempt_at', 'charge_attempts', 'wallet_amount'] as $column) {
                    if (Schema::hasColumn('store_orders', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('users')) {
            $foreignKeys = Schema::getForeignKeys('users');
            $indexes = Schema::getIndexes('users');

            Schema::table('users', function (Blueprint $table) use ($foreignKeys, $indexes) {
                if (Schema::hasColumn('users', 'referred_by')) {
                    foreach ($foreignKeys as $foreignKey) {
                        if (in_array('referred_by', $foreignKey['columns'] ?? [], true)) {
                            $table->dropForeign($foreignKey['name']);

                            break;
                        }
                    }

                    $table->dropColumn('referred_by');
                }

                if (Schema::hasColumn('users', 'referral_code')) {
                    foreach ($indexes as $index) {
                        if (($index['columns'] ?? []) === ['referral_code'] && ($index['unique'] ?? false)) {
                            $table->dropUnique($index['name']);

                            break;
                        }
                    }

                    $table->dropColumn('referral_code');
                }
            });
        }

        Schema::dropIfExists('store_trials');
        Schema::dropIfExists('store_wallet_transactions');
        Schema::dropIfExists('store_wallets');
    }
};
