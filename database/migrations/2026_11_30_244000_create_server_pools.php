<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('server_pools') && Schema::hasTable('users')) {
            Schema::create('server_pools', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->char('uuid', 36)->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->unsignedBigInteger('owner_id');
                $table->unsignedInteger('max_servers')->nullable();
                $table->timestamps();

                $table->index('owner_id');
            });
        }

        if (!Schema::hasTable('server_pool_members') && Schema::hasTable('server_pools')) {
            Schema::create('server_pool_members', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('pool_id');
                $table->unsignedBigInteger('user_id');
                $table->string('role', 24)->default('member');
                $table->timestamps();

                $table->unique(['pool_id', 'user_id']);
                $table->unique('user_id');
                $table->index('pool_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('server_pool_members');
        Schema::dropIfExists('server_pools');
    }
};
