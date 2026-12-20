<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('server_file_histories') && Schema::hasTable('servers')) {
            Schema::create('server_file_histories', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('server_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('backup_id')->nullable();
                $table->string('path');
                $table->string('action', 32)->default('restore');
                $table->json('details')->nullable();
                $table->timestamps();

                $table->index(['server_id', 'id']);
                $table->index('backup_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('server_file_histories');
    }
};
