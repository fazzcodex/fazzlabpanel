<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Kredensial Telegram yang bisa diatur admin. Token dienkripsi saat disimpan.
     */
    public function up(): void
    {
        if (!Schema::hasTable('store_settings')) {
            return;
        }

        Schema::table('store_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('store_settings', 'telegram_bot_token')) {
                $table->text('telegram_bot_token')->nullable()->after('announcement');
            }
            if (!Schema::hasColumn('store_settings', 'telegram_owner_chat_ids')) {
                $table->text('telegram_owner_chat_ids')->nullable()->after('telegram_bot_token');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('store_settings')) {
            return;
        }

        Schema::table('store_settings', function (Blueprint $table) {
            if (Schema::hasColumn('store_settings', 'telegram_owner_chat_ids')) {
                $table->dropColumn('telegram_owner_chat_ids');
            }
            if (Schema::hasColumn('store_settings', 'telegram_bot_token')) {
                $table->dropColumn('telegram_bot_token');
            }
        });
    }
};
