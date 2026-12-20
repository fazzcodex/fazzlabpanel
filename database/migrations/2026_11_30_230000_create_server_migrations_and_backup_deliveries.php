<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Pindah VPS / Recovery VPS dan pengiriman berkas backup otomatis ke Telegram.
     */
    public function up(): void
    {
        if (!Schema::hasTable('server_migrations')) {
            Schema::create('server_migrations', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->unsignedBigInteger('base_order_id');
                $table->unsignedBigInteger('order_id')->nullable();
                $table->unsignedInteger('source_server_id')->nullable();
                $table->unsignedInteger('target_server_id')->nullable();
                $table->unsignedInteger('plan_id')->nullable();
                $table->unsignedInteger('backup_id')->nullable();
                $table->string('mode')->default('fresh');
                $table->string('status')->default('draft');
                $table->unsignedInteger('domains_count')->default(0);
                $table->unsignedInteger('secrets_count')->default(0);
                $table->text('message')->nullable();
                $table->text('error')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
                $table->index('base_order_id');
                $table->index('order_id');
                $table->index('source_server_id');
            });
        }

        if (!Schema::hasTable('backup_telegram_deliveries')) {
            Schema::create('backup_telegram_deliveries', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('server_id')->unique();
                $table->unsignedInteger('user_id');
                $table->unsignedTinyInteger('enabled')->default(0);
                $table->string('chat_id')->nullable();
                $table->unsignedInteger('interval_days')->default(15);
                $table->timestamp('next_send_at')->nullable();
                $table->timestamp('last_sent_at')->nullable();
                $table->unsignedInteger('last_backup_id')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();

                $table->index(['enabled', 'next_send_at']);
                $table->index('user_id');
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'telegram_chat_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('telegram_chat_id')->nullable()->after('spend_cap');
            });
        }

        if (Schema::hasTable('store_settings')) {
            Schema::table('store_settings', function (Blueprint $table) {
                foreach (['migration_enabled', 'telegram_backup_enabled'] as $column) {
                    if (!Schema::hasColumn('store_settings', $column)) {
                        $table->unsignedTinyInteger($column)->default(1);
                    }
                }
            });

            DB::table('store_settings')->where('id', 1)->update([
                'migration_enabled' => 1,
                'telegram_backup_enabled' => 1,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('store_settings')) {
            Schema::table('store_settings', function (Blueprint $table) {
                foreach (['migration_enabled', 'telegram_backup_enabled'] as $column) {
                    if (Schema::hasColumn('store_settings', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'telegram_chat_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('telegram_chat_id');
            });
        }

        Schema::dropIfExists('backup_telegram_deliveries');
        Schema::dropIfExists('server_migrations');
    }
};
