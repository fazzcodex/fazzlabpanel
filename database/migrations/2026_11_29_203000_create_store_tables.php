<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Buat struktur dasar toko server berbayar beserta data awalnya.
     */
    public function up(): void
    {
        if (!Schema::hasTable('store_plans')) {
            Schema::create('store_plans', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 191);
                $table->string('slug', 191)->unique();
                $table->text('description')->nullable();
                $table->unsignedInteger('egg_id')->nullable();
                $table->foreign('egg_id')->references('id')->on('eggs')->nullOnDelete();
                $table->unsignedInteger('cpu')->default(100);
                $table->unsignedInteger('memory')->default(1024);
                $table->unsignedInteger('disk')->default(10240);
                $table->integer('swap')->default(0);
                $table->unsignedInteger('io')->default(500);
                $table->unsignedInteger('backups')->default(1);
                $table->unsignedInteger('databases')->default(1);
                $table->unsignedInteger('allocations')->default(1);
                $table->unsignedInteger('duration_days')->default(30);
                $table->decimal('price', 10, 2)->default(0);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('active')->default(true);
                $table->json('features')->nullable();
                $table->timestamps();

                $table->index(['active', 'sort_order']);
            });
        }

        if (!Schema::hasTable('store_settings')) {
            Schema::create('store_settings', function (Blueprint $table) {
                $table->increments('id');
                $table->boolean('registration_open')->default(true);
                $table->boolean('require_email_verification')->default(true);
                $table->string('gateway', 32)->default('manual');
                $table->string('currency', 8)->default('IDR');
                $table->decimal('tax_percent', 5, 2)->default(0);
                $table->unsignedInteger('grace_days')->default(3);
                $table->text('manual_instructions')->nullable();
                $table->string('manual_account', 191)->nullable();
                $table->string('qris_text', 191)->nullable();
                $table->string('contact', 191)->nullable();
                $table->text('announcement')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('store_orders')) {
            Schema::create('store_orders', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->unsignedInteger('plan_id');
                $table->foreign('plan_id')->references('id')->on('store_plans')->cascadeOnDelete();
                $table->unsignedInteger('server_id')->nullable();
                $table->foreign('server_id')->references('id')->on('servers')->nullOnDelete();
                $table->unsignedInteger('egg_id')->nullable();
                $table->string('status', 32)->default('pending');
                $table->string('gateway', 32)->default('manual');
                $table->string('reference', 191)->unique();
                $table->decimal('amount', 10, 2);
                $table->decimal('discount', 10, 2)->default(0);
                $table->decimal('tax', 10, 2)->default(0);
                $table->decimal('total', 10, 2);
                $table->string('currency', 8)->default('IDR');
                $table->unsignedInteger('duration_days');
                $table->string('coupon_code', 64)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('provisioned_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->text('failure_reason')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }

        if (!Schema::hasTable('store_payments')) {
            Schema::create('store_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id');
                $table->foreign('order_id')->references('id')->on('store_orders')->cascadeOnDelete();
                $table->string('gateway', 32);
                $table->string('reference', 191)->nullable();
                $table->decimal('amount', 10, 2);
                $table->string('status', 32)->default('pending');
                $table->json('payload')->nullable();
                $table->unsignedInteger('verified_by')->nullable();
                $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();

                $table->index(['order_id', 'status']);
            });
        }

        if (!Schema::hasTable('store_invoices')) {
            Schema::create('store_invoices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id');
                $table->foreign('order_id')->references('id')->on('store_orders')->cascadeOnDelete();
                $table->unsignedInteger('user_id');
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->string('number', 64)->unique();
                $table->decimal('subtotal', 10, 2);
                $table->decimal('tax', 10, 2);
                $table->decimal('discount', 10, 2);
                $table->decimal('total', 10, 2);
                $table->string('currency', 8)->default('IDR');
                $table->timestamp('issued_at');
                $table->timestamp('due_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('store_coupons')) {
            Schema::create('store_coupons', function (Blueprint $table) {
                $table->increments('id');
                $table->string('code', 64)->unique();
                $table->string('type', 16)->default('percent');
                $table->decimal('value', 10, 2);
                $table->unsignedInteger('max_uses')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        $this->seedSettings();
        $this->seedPlans();
    }

    /**
     * Isi pengaturan toko sekali saja (baris singleton dengan id = 1).
     */
    private function seedSettings(): void
    {
        if (!Schema::hasTable('store_settings') || DB::table('store_settings')->where('id', 1)->exists()) {
            return;
        }

        $now = now();
        DB::table('store_settings')->insert([
            'id' => 1,
            'registration_open' => true,
            'require_email_verification' => true,
            'gateway' => 'manual',
            'currency' => 'IDR',
            'tax_percent' => 0,
            'grace_days' => 3,
            'manual_instructions' => 'Transfer/QRIS ke FazzLab. Cantumkan kode order sebagai keterangan, lalu klik "Saya sudah bayar".',
            'manual_account' => 'FazzLab',
            'qris_text' => 'QRIS FazzLab',
            'contact' => 'admin@fazzlab.cloud',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Isi paket contoh hanya jika tabel paket masih kosong.
     */
    private function seedPlans(): void
    {
        if (!Schema::hasTable('store_plans') || DB::table('store_plans')->count() > 0) {
            return;
        }

        $eggId = Schema::hasTable('eggs') ? DB::table('eggs')->orderBy('id')->value('id') : null;
        $now = now();

        DB::table('store_plans')->insert([
            [
                'name' => 'Paket Pelajar',
                'slug' => 'pelajar',
                'egg_id' => $eggId,
                'cpu' => 100,
                'memory' => 1024,
                'disk' => 10240,
                'swap' => 0,
                'io' => 500,
                'backups' => 1,
                'databases' => 1,
                'allocations' => 1,
                'duration_days' => 30,
                'price' => 5000,
                'sort_order' => 1,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Paket Hobby',
                'slug' => 'hobby',
                'egg_id' => $eggId,
                'cpu' => 200,
                'memory' => 2048,
                'disk' => 20480,
                'swap' => 0,
                'io' => 500,
                'backups' => 3,
                'databases' => 3,
                'allocations' => 1,
                'duration_days' => 30,
                'price' => 10000,
                'sort_order' => 2,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Paket Pro Pelajar',
                'slug' => 'pro-pelajar',
                'egg_id' => $eggId,
                'cpu' => 400,
                'memory' => 4096,
                'disk' => 40960,
                'swap' => 0,
                'io' => 500,
                'backups' => 5,
                'databases' => 5,
                'allocations' => 1,
                'duration_days' => 30,
                'price' => 20000,
                'sort_order' => 3,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Hapus tabel toko dengan urutan aman terhadap foreign key.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_coupons');
        Schema::dropIfExists('store_invoices');
        Schema::dropIfExists('store_payments');
        Schema::dropIfExists('store_orders');
        Schema::dropIfExists('store_settings');
        Schema::dropIfExists('store_plans');
    }
};
