<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Riwayat snapshot status untuk grafik uptime halaman status.
     */
    public function up(): void
    {
        if (Schema::hasTable('status_check_history')) {
            return;
        }

        Schema::create('status_check_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('check_id');
            $table->string('status', 16);
            $table->date('day');
            $table->unsignedInteger('sampled')->default(0);
            $table->unsignedInteger('degraded_samples')->default(0);
            $table->unsignedInteger('down_samples')->default(0);
            $table->timestamps();

            $table->unique(['check_id', 'day']);
            $table->index('day');
        });
    }

    /**
     * Hapus tabel bila ada.
     */
    public function down(): void
    {
        Schema::dropIfExists('status_check_history');
    }
};
