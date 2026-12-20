<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Kanal notifikasi pelanggan: email dan WhatsApp.
     */
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('phone', 32)->nullable()->after('telegram_chat_id');
            });
        }

        if (Schema::hasTable('store_settings')) {
            Schema::table('store_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('store_settings', 'email_notifications_enabled')) {
                    $table->unsignedTinyInteger('email_notifications_enabled')->default(1);
                }
                if (!Schema::hasColumn('store_settings', 'whatsapp_notifications_enabled')) {
                    $table->unsignedTinyInteger('whatsapp_notifications_enabled')->default(0);
                }
            });

            DB::table('store_settings')->where('id', 1)->update([
                'email_notifications_enabled' => 1,
                'whatsapp_notifications_enabled' => 0,
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('store_notification_logs') && !Schema::hasColumn('store_notification_logs', 'channel')) {
            Schema::table('store_notification_logs', function (Blueprint $table) {
                $table->string('channel', 16)->default('telegram')->after('event');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('store_notification_logs') && Schema::hasColumn('store_notification_logs', 'channel')) {
            Schema::table('store_notification_logs', function (Blueprint $table) {
                $table->dropColumn('channel');
            });
        }

        if (Schema::hasTable('store_settings')) {
            Schema::table('store_settings', function (Blueprint $table) {
                foreach (['email_notifications_enabled', 'whatsapp_notifications_enabled'] as $column) {
                    if (Schema::hasColumn('store_settings', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('phone');
            });
        }
    }
};
