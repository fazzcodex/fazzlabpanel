<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Poin reward dan achievement pengguna toko.
     */
    public function up(): void
    {
        if (!Schema::hasTable('store_reward_points')) {
            Schema::create('store_reward_points', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id')->unique();
                $table->unsignedBigInteger('points')->default(0);
                $table->timestamps();

                $table->index('user_id');
            });
        }

        if (!Schema::hasTable('store_achievements')) {
            Schema::create('store_achievements', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->string('code', 64);
                $table->string('title', 120);
                $table->string('description', 255)->nullable();
                $table->timestamp('unlocked_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'code']);
                $table->index('user_id');
            });
        }
    }

    /**
     * Hapus tabel bila ada.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_achievements');
        Schema::dropIfExists('store_reward_points');
    }
};
