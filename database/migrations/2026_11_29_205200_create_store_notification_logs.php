<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Catatan pengiriman notifikasi owner (Telegram) tanpa menyimpan secret.
     */
    public function up(): void
    {
        if (Schema::hasTable('store_notification_logs')) {
            return;
        }

        Schema::create('store_notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event', 32);
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('status', 16);
            $table->text('message')->nullable();
            $table->timestamps();

            $table->index(['event', 'created_at']);
        });
    }

    /**
     * Hapus tabel bila ada.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_notification_logs');
    }
};
