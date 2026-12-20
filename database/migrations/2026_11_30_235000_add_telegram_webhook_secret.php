<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('store_settings') && !Schema::hasColumn('store_settings', 'telegram_webhook_secret')) {
            Schema::table('store_settings', function (Blueprint $table) {
                $table->text('telegram_webhook_secret')->nullable()->after('telegram_owner_chat_ids');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('store_settings') && Schema::hasColumn('store_settings', 'telegram_webhook_secret')) {
            Schema::table('store_settings', function (Blueprint $table) {
                $table->dropColumn('telegram_webhook_secret');
            });
        }
    }
};
