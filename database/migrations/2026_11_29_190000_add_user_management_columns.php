<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Kolom pendukung manajemen pengguna (kuota, status, dan catatan admin).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'max_servers')) {
                $table->unsignedInteger('max_servers')->nullable()->after('root_admin');
            }

            if (!Schema::hasColumn('users', 'cpu_limit')) {
                $table->unsignedInteger('cpu_limit')->nullable()->after('max_servers');
            }

            if (!Schema::hasColumn('users', 'memory_limit')) {
                $table->unsignedInteger('memory_limit')->nullable()->after('cpu_limit');
            }

            if (!Schema::hasColumn('users', 'disk_limit')) {
                $table->unsignedInteger('disk_limit')->nullable()->after('memory_limit');
            }

            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('disk_limit');
            }

            if (!Schema::hasColumn('users', 'admin_notes')) {
                $table->text('admin_notes')->nullable()->after('last_login_at');
            }

            // Diperlukan untuk status aktif/ditangguhkan pada daftar dan aksi massal.
            if (!Schema::hasColumn('users', 'suspended')) {
                $table->unsignedTinyInteger('suspended')->nullable()->default(0)->after('root_admin');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['suspended', 'admin_notes', 'last_login_at', 'disk_limit', 'memory_limit', 'cpu_limit', 'max_servers'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
