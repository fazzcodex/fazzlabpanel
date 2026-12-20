<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('giveaways')) {
            Schema::create('giveaways', function (Blueprint $table) {
                $table->id();
                $table->string('title', 191);
                $table->string('slug', 191)->unique();
                $table->text('description')->nullable();
                $table->unsignedInteger('plan_id');
                $table->foreign('plan_id')->references('id')->on('store_plans')->cascadeOnDelete();
                $table->unsignedInteger('winner_count')->default(1);
                $table->unsignedInteger('created_by')->nullable();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
                $table->string('status', 24)->default('draft');
                $table->timestamp('opens_at')->nullable();
                $table->timestamp('closes_at')->nullable();
                $table->timestamp('drawn_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'closes_at']);
            });
        }

        if (!Schema::hasTable('giveaway_entries')) {
            Schema::create('giveaway_entries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('giveaway_id');
                $table->foreign('giveaway_id')->references('id')->on('giveaways')->cascadeOnDelete();
                $table->unsignedInteger('user_id');
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['giveaway_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('giveaway_winners')) {
            Schema::create('giveaway_winners', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('giveaway_id');
                $table->foreign('giveaway_id')->references('id')->on('giveaways')->cascadeOnDelete();
                $table->unsignedInteger('user_id');
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->unsignedBigInteger('entry_id')->nullable();
                $table->foreign('entry_id')->references('id')->on('giveaway_entries')->nullOnDelete();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->foreign('order_id')->references('id')->on('store_orders')->nullOnDelete();
                $table->unsignedInteger('server_id')->nullable();
                $table->foreign('server_id')->references('id')->on('servers')->nullOnDelete();
                $table->timestamps();

                $table->unique(['giveaway_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('giveaway_winners');
        Schema::dropIfExists('giveaway_entries');
        Schema::dropIfExists('giveaways');
    }
};
