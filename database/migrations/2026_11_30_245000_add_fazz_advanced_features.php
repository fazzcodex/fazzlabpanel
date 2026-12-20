<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Domain checker, timeline insiden, rule engine autoheal per egg, dan
     * retensi backup bertingkat. Semua perubahan bersifat additive.
     */
    public function up(): void
    {
        if (!Schema::hasTable('domain_checks')) {
            Schema::create('domain_checks', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('server_id');
                $table->string('hostname');
                $table->string('kind')->default('custom');
                $table->string('status')->default('pending');
                $table->unsignedTinyInteger('dns_ok')->default(0);
                $table->string('dns_target')->nullable();
                $table->unsignedTinyInteger('tunnel')->default(0);
                $table->string('ssl_status')->default('error');
                $table->integer('days_remaining')->nullable();
                $table->text('detail')->nullable();
                $table->json('issues')->nullable();
                $table->timestamp('checked_at')->nullable();
                $table->timestamps();

                $table->index(['server_id', 'kind']);
                $table->index(['hostname', 'checked_at']);
            });
        }

        if (!Schema::hasTable('status_incident_updates')) {
            Schema::create('status_incident_updates', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('incident_id');
                $table->string('status')->default('investigating');
                $table->text('body')->nullable();
                $table->unsignedTinyInteger('notified')->default(0);
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['incident_id', 'created_at']);
            });
        }

        if (!Schema::hasTable('egg_autoheal_rules')) {
            Schema::create('egg_autoheal_rules', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('egg_id')->unique();
                $table->string('name')->nullable();
                $table->unsignedTinyInteger('enabled')->default(0);
                $table->unsignedInteger('failure_threshold')->default(3);
                $table->unsignedInteger('cooldown_minutes')->default(10);
                $table->unsignedInteger('restart_limit')->default(3);
                $table->unsignedTinyInteger('notify_telegram')->default(1);
                $table->unsignedTinyInteger('auto_snapshot')->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('server_autoheals')) {
            Schema::table('server_autoheals', function (Blueprint $table) {
                foreach ([
                    'failure_threshold' => 3,
                    'failure_count' => 0,
                    'notify_telegram' => 1,
                    'use_egg_rule' => 1,
                ] as $column => $default) {
                    if (!Schema::hasColumn('server_autoheals', $column)) {
                        $table->unsignedInteger($column)->default($default);
                    }
                }
                if (!Schema::hasColumn('server_autoheals', 'egg_id')) {
                    $table->unsignedInteger('egg_id')->nullable()->after('server_id');
                }
            });

            DB::table('server_autoheals')->update([
                'failure_threshold' => 3,
                'egg_id' => null,
                'use_egg_rule' => 0,
            ]);
        }

        if (Schema::hasTable('status_incidents')) {
            Schema::table('status_incidents', function (Blueprint $table) {
                if (!Schema::hasColumn('status_incidents', 'check_id')) {
                    $table->unsignedInteger('check_id')->nullable()->after('affected');
                }
                if (!Schema::hasColumn('status_incidents', 'auto_resolved')) {
                    $table->unsignedTinyInteger('auto_resolved')->default(0)->after('resolved_at');
                }
            });
        }

        if (Schema::hasTable('backup_schedules')) {
            Schema::table('backup_schedules', function (Blueprint $table) {
                $defaults = ['keep_daily' => 7, 'keep_weekly' => 4, 'keep_monthly' => 3];
                foreach ($defaults as $column => $default) {
                    if (!Schema::hasColumn('backup_schedules', $column)) {
                        $table->unsignedInteger($column)->default($default)->after('retention_days');
                    }
                }
            });

            DB::table('backup_schedules')->update([
                'keep_daily' => 7,
                'keep_weekly' => 4,
                'keep_monthly' => 3,
            ]);
        }

        // Aturan awal mengikuti jenis egg yang sudah terpasang. Admin bisa mengubahnya.
        if (Schema::hasTable('eggs')) {
            $now = now();
            $profiles = [
                ['match' => ['rust', 'rusty'], 'threshold' => 3, 'cooldown' => 10, 'limit' => 3, 'snapshot' => 1],
                ['match' => ['9router', 'ai'], 'threshold' => 3, 'cooldown' => 10, 'limit' => 4, 'snapshot' => 1],
                ['match' => ['docker', 'vps', 'node js', 'nodejs', 'python', 'php', 'minecraft', 'java'], 'threshold' => 3, 'cooldown' => 10, 'limit' => 3, 'snapshot' => 0],
            ];

            foreach (DB::table('eggs')->get(['id', 'name']) as $egg) {
                $name = strtolower((string) $egg->name);
                $profile = null;
                foreach ($profiles as $candidate) {
                    foreach ($candidate['match'] as $needle) {
                        if (str_contains($name, $needle)) {
                            $profile = $candidate;
                            break 2;
                        }
                    }
                }
                $profile ??= ['threshold' => 3, 'cooldown' => 10, 'limit' => 3, 'snapshot' => 0];

                DB::table('egg_autoheal_rules')->insertOrIgnore([
                    'egg_id' => (int) $egg->id,
                    'name' => (string) $egg->name,
                    'enabled' => 1,
                    'failure_threshold' => $profile['threshold'],
                    'cooldown_minutes' => $profile['cooldown'],
                    'restart_limit' => $profile['limit'],
                    'notify_telegram' => 1,
                    'auto_snapshot' => $profile['snapshot'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('server_autoheals')) {
            Schema::table('server_autoheals', function (Blueprint $table) {
                foreach (['failure_threshold', 'failure_count', 'notify_telegram', 'use_egg_rule', 'egg_id'] as $column) {
                    if (Schema::hasColumn('server_autoheals', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('status_incidents')) {
            Schema::table('status_incidents', function (Blueprint $table) {
                foreach (['check_id', 'auto_resolved'] as $column) {
                    if (Schema::hasColumn('status_incidents', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('backup_schedules')) {
            Schema::table('backup_schedules', function (Blueprint $table) {
                foreach (['keep_daily', 'keep_weekly', 'keep_monthly'] as $column) {
                    if (Schema::hasColumn('backup_schedules', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        Schema::dropIfExists('egg_autoheal_rules');
        Schema::dropIfExists('status_incident_updates');
        Schema::dropIfExists('domain_checks');
    }
};
