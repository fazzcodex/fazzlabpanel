<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Fitur khas FazzLab: blueprint, staging, secrets, autoheal, backup,
     * activity timeline, status page, dan batas belanja.
     */
    public function up(): void
    {
        if (!Schema::hasTable('server_blueprints')) {
            Schema::create('server_blueprints', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id')->nullable();
                $table->string('name');
                $table->text('description')->nullable();
                $table->unsignedInteger('egg_id');
                $table->unsignedInteger('nest_id')->nullable();
                $table->text('startup')->nullable();
                $table->json('environment')->nullable();
                $table->json('ports')->nullable();
                $table->json('domain')->nullable();
                $table->json('limits')->nullable();
                $table->unsignedTinyInteger('is_official')->default(0);
                $table->unsignedTinyInteger('is_public')->default(0);
                $table->string('icon')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['user_id', 'is_official']);
                $table->index(['is_official', 'is_public', 'sort_order']);
            });
        }

        if (!Schema::hasTable('server_clones')) {
            Schema::create('server_clones', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('source_server_id');
                $table->unsignedInteger('staging_server_id')->nullable();
                $table->string('status')->default('creating');
                $table->string('domain')->nullable();
                $table->timestamp('promoted_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
                $table->index('source_server_id');
            });
        }

        if (!Schema::hasTable('server_secrets')) {
            Schema::create('server_secrets', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('server_id');
                $table->unsignedInteger('user_id');
                $table->string('key');
                $table->text('value');
                $table->unsignedInteger('version')->default(1);
                $table->unsignedTinyInteger('is_active')->default(1);
                $table->string('note')->nullable();
                $table->timestamps();

                $table->index(['server_id', 'key']);
                $table->index(['server_id', 'is_active']);
            });
        }

        if (!Schema::hasTable('server_autoheals')) {
            Schema::create('server_autoheals', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('server_id')->unique();
                $table->unsignedInteger('user_id');
                $table->unsignedTinyInteger('enabled')->default(0);
                $table->unsignedInteger('cooldown_minutes')->default(5);
                $table->unsignedInteger('max_restarts')->default(3);
                $table->unsignedTinyInteger('auto_snapshot')->default(0);
                $table->unsignedInteger('restarts_count')->default(0);
                $table->timestamp('last_restarted_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('backup_schedules')) {
            Schema::create('backup_schedules', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('server_id');
                $table->unsignedInteger('user_id');
                $table->string('frequency')->default('daily');
                $table->unsignedInteger('retention_days')->default(7);
                $table->unsignedTinyInteger('enabled')->default(0);
                $table->timestamp('next_run_at')->nullable();
                $table->timestamp('last_run_at')->nullable();
                $table->timestamps();

                $table->index(['enabled', 'next_run_at']);
                $table->index('server_id');
            });
        }

        if (!Schema::hasTable('user_activities')) {
            Schema::create('user_activities', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->string('type');
                $table->string('title');
                $table->text('description')->nullable();
                $table->json('meta')->nullable();
                $table->string('icon')->nullable();
                $table->string('subject_type')->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
                $table->index(['user_id', 'type']);
            });
        }

        if (!Schema::hasTable('status_incidents')) {
            Schema::create('status_incidents', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('status')->default('investigating');
                $table->string('severity')->default('minor');
                $table->text('description')->nullable();
                $table->string('affected')->nullable();
                $table->timestamp('started_at');
                $table->timestamp('resolved_at')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['status', 'started_at']);
            });
        }

        if (!Schema::hasTable('status_checks')) {
            Schema::create('status_checks', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('category')->default('sistem');
                $table->string('target')->nullable();
                $table->string('status')->default('operational');
                $table->unsignedInteger('response_ms')->nullable();
                $table->timestamp('last_checked_at')->nullable();
                $table->timestamps();
            });

            $now = now();
            DB::table('status_checks')->insertOrIgnore([
                ['name' => 'Panel FazzLab', 'category' => 'aplikasi', 'target' => 'pnl.fazzlab.cloud', 'status' => 'operational', 'last_checked_at' => $now, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Database', 'category' => 'infrastruktur', 'target' => 'primary', 'status' => 'operational', 'last_checked_at' => $now, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Antrian Job', 'category' => 'infrastruktur', 'target' => 'standard', 'status' => 'operational', 'last_checked_at' => $now, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Gateway Pembayaran', 'category' => 'pembayaran', 'target' => 'manual/midtrans/xendit/stripe', 'status' => 'operational', 'last_checked_at' => $now, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Node Wings', 'category' => 'server', 'target' => 'semua node aktif', 'status' => 'operational', 'last_checked_at' => $now, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'DNS & SSL', 'category' => 'domain', 'target' => 'fazzlab.cloud', 'status' => 'operational', 'last_checked_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (!Schema::hasTable('status_subscribers')) {
            Schema::create('status_subscribers', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id')->nullable();
                $table->string('email')->nullable();
                $table->string('telegram_chat_id')->nullable();
                $table->unsignedTinyInteger('active')->default(1);
                $table->timestamps();

                $table->index(['active', 'email']);
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'spend_cap')) {
            Schema::table('users', function (Blueprint $table) {
                $table->decimal('spend_cap', 10, 2)->nullable()->after('store_locked');
            });
        }

        if (Schema::hasTable('store_settings')) {
            Schema::table('store_settings', function (Blueprint $table) {
                foreach ([
                    'blueprints_enabled',
                    'staging_enabled',
                    'secrets_enabled',
                    'autoheal_enabled',
                    'backup_vault_enabled',
                    'status_page_enabled',
                    'spend_cap_enabled',
                ] as $column) {
                    if (!Schema::hasColumn('store_settings', $column)) {
                        $table->unsignedTinyInteger($column)->default(1);
                    }
                }
            });

            DB::table('store_settings')->where('id', 1)->update([
                'blueprints_enabled' => 1,
                'staging_enabled' => 1,
                'secrets_enabled' => 1,
                'autoheal_enabled' => 1,
                'backup_vault_enabled' => 1,
                'status_page_enabled' => 1,
                'spend_cap_enabled' => 1,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('store_settings')) {
            Schema::table('store_settings', function (Blueprint $table) {
                foreach ([
                    'blueprints_enabled',
                    'staging_enabled',
                    'secrets_enabled',
                    'autoheal_enabled',
                    'backup_vault_enabled',
                    'status_page_enabled',
                    'spend_cap_enabled',
                ] as $column) {
                    if (Schema::hasColumn('store_settings', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'spend_cap')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('spend_cap');
            });
        }

        foreach ([
            'status_subscribers',
            'status_checks',
            'status_incidents',
            'user_activities',
            'backup_schedules',
            'server_autoheals',
            'server_secrets',
            'server_clones',
            'server_blueprints',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
