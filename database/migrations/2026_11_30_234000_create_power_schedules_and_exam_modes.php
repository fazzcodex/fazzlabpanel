<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('server_power_schedules')) {
            Schema::create('server_power_schedules', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('server_id')->index();
                $table->unsignedInteger('user_id')->index();
                $table->string('name', 120);
                $table->string('days', 40)->nullable(); // 0-6, kosong = setiap hari
                $table->time('start_time');
                $table->time('end_time');
                $table->string('action', 20)->default('power'); // power|suspend
                $table->unsignedTinyInteger('enabled')->default(1);
                $table->string('state', 10)->default('on'); // on|off
                $table->timestamp('last_action_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('exam_modes')) {
            Schema::create('exam_modes', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id')->unique();
                $table->timestamp('starts_at');
                $table->timestamp('ends_at');
                $table->string('reason', 255)->nullable();
                $table->unsignedTinyInteger('active')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('exam_mode_suspensions')) {
            Schema::create('exam_mode_suspensions', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('exam_mode_id')->index();
                $table->unsignedInteger('server_id')->index();
                $table->unsignedInteger('user_id')->index();
                $table->unsignedTinyInteger('resumed')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_mode_suspensions');
        Schema::dropIfExists('exam_modes');
        Schema::dropIfExists('server_power_schedules');
    }
};
