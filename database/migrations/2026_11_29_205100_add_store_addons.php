<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Buat tabel add-on pesanan beserta data awalnya.
     */
    public function up(): void
    {
        if (!Schema::hasTable('store_addons')) {
            Schema::create('store_addons', function (Blueprint $table) {
                $table->id();
                $table->string('name', 191);
                $table->string('slug', 191)->unique();
                $table->text('description')->nullable();
                $table->unsignedInteger('cpu')->default(0);
                $table->unsignedInteger('memory')->default(0);
                $table->unsignedInteger('disk')->default(0);
                $table->unsignedInteger('backups')->default(0);
                $table->unsignedInteger('databases')->default(0);
                $table->unsignedInteger('allocations')->default(0);
                $table->decimal('price', 10, 2)->default(0);
                $table->unsignedTinyInteger('active')->default(1);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        $this->seedAddons();

        // Foreign key hanya bisa dibuat bila tabel pesanan sudah tersedia.
        if (!Schema::hasTable('store_order_addons') && Schema::hasTable('store_orders')) {
            Schema::create('store_order_addons', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id');
                $table->foreign('order_id')->references('id')->on('store_orders')->cascadeOnDelete();
                // store_addons.id memakai bigint unsigned ($table->id()).
                $table->unsignedBigInteger('addon_id');
                $table->foreign('addon_id')->references('id')->on('store_addons')->cascadeOnDelete();
                $table->unsignedTinyInteger('quantity')->default(1);
                $table->decimal('price', 10, 2);
                $table->timestamps();

                $table->unique(['order_id', 'addon_id']);
            });
        }
    }

    /**
     * Isi add-on contoh yang aktif tanpa menimpa perubahan administrator.
     */
    private function seedAddons(): void
    {
        if (!Schema::hasTable('store_addons')) {
            return;
        }

        $now = now();

        DB::table('store_addons')->insertOrIgnore([
            [
                'name' => 'Tambah RAM 1 GB',
                'slug' => 'ram-1gb',
                'description' => 'Tambahan memori 1 GB untuk server kamu.',
                'cpu' => 0,
                'memory' => 1024,
                'disk' => 0,
                'backups' => 0,
                'databases' => 0,
                'allocations' => 0,
                'price' => 2000,
                'active' => 1,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Tambah Disk 10 GB',
                'slug' => 'disk-10gb',
                'description' => 'Tambahan kapasitas disk 10 GB.',
                'cpu' => 0,
                'memory' => 0,
                'disk' => 10240,
                'backups' => 0,
                'databases' => 0,
                'allocations' => 0,
                'price' => 1000,
                'active' => 1,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Tambah Backup 5',
                'slug' => 'backup-5',
                'description' => 'Tambahan kuota backup sebanyak 5 slot.',
                'cpu' => 0,
                'memory' => 0,
                'disk' => 0,
                'backups' => 5,
                'databases' => 0,
                'allocations' => 0,
                'price' => 1000,
                'active' => 1,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Tambah IP 1',
                'slug' => 'ip-1',
                'description' => 'Tambahan satu alokasi IP untuk server.',
                'cpu' => 0,
                'memory' => 0,
                'disk' => 0,
                'backups' => 0,
                'databases' => 0,
                'allocations' => 1,
                'price' => 2000,
                'active' => 1,
                'sort_order' => 4,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Hapus tabel add-on dengan urutan aman terhadap foreign key.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_order_addons');
        Schema::dropIfExists('store_addons');
    }
};
