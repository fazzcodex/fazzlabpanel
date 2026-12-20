<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Backup server dikunci 14 hari setelah masa aktif habis agar bisa dipulihkan.
     */
    public function up(): void
    {
        if (Schema::hasTable('servers') && !Schema::hasColumn('servers', 'backup_lock_until')) {
            Schema::table('servers', function (Blueprint $table) {
                $table->timestamp('backup_lock_until')->nullable()->after('expires_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('servers') && Schema::hasColumn('servers', 'backup_lock_until')) {
            Schema::table('servers', function (Blueprint $table) {
                $table->dropColumn('backup_lock_until');
            });
        }
    }
};
