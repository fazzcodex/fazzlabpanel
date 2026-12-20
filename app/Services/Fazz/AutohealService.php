<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerAutoheal;
use Pterodactyl\Models\EggAutohealRule;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Backups\InitiateBackupService;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;
use Pterodactyl\Repositories\Wings\DaemonPowerRepository;
use Pterodactyl\Services\Store\CustomerNotificationService;
use Pterodactyl\Services\Store\TelegramNotificationService;

/**
 * Autoheal dengan aturan bawaan per egg: restart setelah N kali terdeteksi
 * offline, cooldown, batas restart, snapshot, dan notifikasi Telegram.
 */
class AutohealService
{
    public function __construct(
        private DaemonServerRepository $daemonServer,
        private DaemonPowerRepository $daemonPower,
        private InitiateBackupService $backups,
        private TelegramNotificationService $telegram,
        private CustomerNotificationService $customer,
        private FazzActivityService $activity
    ) {
    }

    /**
     * Aturan egg; dibuat sekali dengan nilai aman bila admin belum menetapkan.
     */
    public function ruleFor(Server $server): EggAutohealRule
    {
        $eggId = (int) ($server->egg_id ?? 0);

        return EggAutohealRule::query()->firstOrCreate(
            ['egg_id' => $eggId],
            [
                'name' => Egg::query()->where('id', $eggId)->value('name'),
                'enabled' => 0,
                'failure_threshold' => 3,
                'cooldown_minutes' => 10,
                'restart_limit' => 3,
                'notify_telegram' => 1,
                'auto_snapshot' => 0,
            ]
        );
    }

    /**
     * Konfigurasi efektif yang ditampilkan ke UI.
     */
    public function state(Server $server): array
    {
        $setting = $server->autoheal;
        $rule = $this->ruleFor($server);
        $data = [
            'enabled' => (bool) ($setting->enabled ?? false),
            'cooldown_minutes' => (int) ($setting->cooldown_minutes ?? $rule->cooldown_minutes),
            'max_restarts' => (int) ($setting->max_restarts ?? $rule->restart_limit),
            'failure_threshold' => (int) ($setting->failure_threshold ?? $rule->failure_threshold),
            'failure_count' => (int) ($setting->failure_count ?? 0),
            'notify_telegram' => (bool) ($setting->notify_telegram ?? $rule->notify_telegram),
            'auto_snapshot' => (bool) ($setting->auto_snapshot ?? $rule->auto_snapshot),
            'restarts_count' => (int) ($setting->restarts_count ?? 0),
            'last_restarted_at' => $setting?->last_restarted_at?->toIso8601String(),
            'use_egg_rule' => (bool) ($setting->use_egg_rule ?? true),
            'egg_rule' => [
                'id' => (int) $rule->id,
                'enabled' => (bool) $rule->enabled,
                'failure_threshold' => (int) $rule->failure_threshold,
                'cooldown_minutes' => (int) $rule->cooldown_minutes,
                'restart_limit' => (int) $rule->restart_limit,
                'notify_telegram' => (bool) $rule->notify_telegram,
                'auto_snapshot' => (bool) $rule->auto_snapshot,
            ],
        ];

        if ($data['use_egg_rule'] && $rule->enabled) {
            foreach ([
                'failure_threshold' => 'failure_threshold',
                'cooldown_minutes' => 'cooldown_minutes',
                'max_restarts' => 'restart_limit',
                'notify_telegram' => 'notify_telegram',
                'auto_snapshot' => 'auto_snapshot',
            ] as $target => $source) {
                $data[$target] = $rule->{$source};
            }
        }

        return $data;
    }

    public function configure(Server $server, array $data): ServerAutoheal
    {
        $setting = ServerAutoheal::query()->firstOrNew(['server_id' => $server->id]);
        $rule = $this->ruleFor($server);

        $setting->fill([
            'egg_id' => (int) $server->egg_id,
            'user_id' => $server->owner_id,
            'enabled' => (bool) ($data['enabled'] ?? false),
            'cooldown_minutes' => max(1, min(120, (int) ($data['cooldown_minutes'] ?? $rule->cooldown_minutes))),
            'max_restarts' => max(1, min(50, (int) ($data['max_restarts'] ?? $rule->restart_limit))),
            'failure_threshold' => max(1, min(20, (int) ($data['failure_threshold'] ?? $rule->failure_threshold))),
            'notify_telegram' => (bool) ($data['notify_telegram'] ?? $rule->notify_telegram),
            'auto_snapshot' => (bool) ($data['auto_snapshot'] ?? $rule->auto_snapshot),
            // Pengaturan yang disimpan pengguna mengesampingkan aturan egg.
            'use_egg_rule' => false,
        ])->save();

        return $setting;
    }

    /**
     * Proses semua server: pengaturan eksplisit dan server yang mewarisi aturan egg.
     */
    public function processAll(): array
    {
        $result = ['checked' => 0, 'restarted' => 0];

        ServerAutoheal::query()
            ->where('enabled', 1)
            ->with('server')
            ->chunkById(100, function ($settings) use (&$result) {
                foreach ($settings as $setting) {
                    $result['checked']++;
                    if ($this->handle($setting)) {
                        $result['restarted']++;
                    }
                }
            });

        $enabledEggs = EggAutohealRule::query()->enabled()->pluck('egg_id')->all();
        if ($enabledEggs !== []) {
            Server::query()
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('server_autoheals')
                        ->whereColumn('server_autoheals.server_id', 'servers.id');
                })
                ->whereIn('egg_id', $enabledEggs)
                ->chunkById(100, function ($servers) use (&$result) {
                    foreach ($servers as $server) {
                        $setting = $this->implicitSetting($server);
                        if (!$setting) {
                            continue;
                        }
                        $result['checked']++;
                        if ($this->handle($setting)) {
                            $result['restarted']++;
                        }
                    }
                });
        }

        return $result;
    }

    private function implicitSetting(Server $server): ?ServerAutoheal
    {
        $rule = $this->ruleFor($server);
        if (!$rule->enabled) {
            return null;
        }

        return new ServerAutoheal([
            'server_id' => $server->id,
            'egg_id' => (int) $server->egg_id,
            'user_id' => $server->owner_id,
            'enabled' => true,
            'cooldown_minutes' => (int) $rule->cooldown_minutes,
            'max_restarts' => (int) $rule->restart_limit,
            'failure_threshold' => (int) $rule->failure_threshold,
            'notify_telegram' => (bool) $rule->notify_telegram,
            'auto_snapshot' => (bool) $rule->auto_snapshot,
            'use_egg_rule' => true,
            'restarts_count' => 0,
            'failure_count' => 0,
        ]);
    }

    /**
     * Proses satu pengaturan autoheal. Dipanggil dari queue.
     */
    public function handle(ServerAutoheal $setting): bool
    {
        $server = $setting->server;
        if (!$setting->enabled || !$server || $server->isSuspended() || !$server->isInstalled()) {
            return false;
        }

        $rule = $setting->use_egg_rule ? $this->ruleFor($server) : null;
        $threshold = max(1, (int) ($rule?->failure_threshold ?? $setting->failure_threshold));
        $cooldown = max(1, (int) ($rule?->cooldown_minutes ?? $setting->cooldown_minutes));
        $limit = max(1, (int) ($rule?->restart_limit ?? $setting->max_restarts));
        $snapshot = (bool) ($rule?->auto_snapshot ?? $setting->auto_snapshot);
        $notify = (bool) ($rule?->notify_telegram ?? $setting->notify_telegram);

        try {
            $state = (string) ($this->daemonServer->setServer($server)->getDetails()['state'] ?? 'offline');
        } catch (Throwable $exception) {
            // Wings tidak terhubung: jangan mengira server crash.
            report($exception);

            return false;
        }

        if ($state !== 'offline') {
            $setting->egg_id = (int) $server->egg_id;
            if ((int) $setting->failure_count > 0 || (int) $setting->restarts_count > 0 && $setting->last_restarted_at?->lt(now()->subMinutes(30))) {
                $setting->forceFill([
                    'failure_count' => 0,
                    'restarts_count' => 0,
                ])->save();
            }

            return false;
        }

        // Hanya restart setelah beberapa kali berturut-turut terdeteksi offline.
        $failureCount = (int) $setting->failure_count + 1;
        $setting->forceFill(['failure_count' => $failureCount])->save();

        if ($failureCount < $threshold) {
            return false;
        }

        if ($setting->last_restarted_at && $setting->last_restarted_at->gt(now()->subMinutes($cooldown))) {
            return false;
        }

        if ((int) $setting->restarts_count >= $limit) {
            $this->notify($setting, $notify, 'Autoheal berhenti sementara', 'Batas restart tercapai. Periksa server secara manual.');

            return false;
        }

        if ($snapshot) {
            try {
                $this->backups->handle($server, 'autoheal-' . now()->format('YmdHis'));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        try {
            $this->daemonPower->setServer($server)->send('restart');
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        $restarts = (int) $setting->restarts_count + 1;
        $setting->forceFill([
            'restarts_count' => $restarts,
            'failure_count' => 0,
            'last_restarted_at' => CarbonImmutable::now(),
        ])->save();

        $this->activity->log(
            $server->user,
            'autoheal.restarted',
            'Autoheal melakukan restart',
            sprintf('Server %s offline %d kali berturut-turut.', $server->name, $failureCount),
            ['server_id' => $server->id, 'attempt' => $restarts, 'egg_id' => (int) $server->egg_id],
            Server::class,
            $server->id
        );

        $this->notify(
            $setting,
            $notify,
            'Autoheal restart',
            sprintf('%s direstart otomatis (%d/%d) setelah %d kali terdeteksi offline.', $server->name, $restarts, $limit, $failureCount)
        );

        return true;
    }

    private function notify(ServerAutoheal $setting, bool $enabled, string $title, string $message): void
    {
        if (!$enabled) {
            return;
        }

        $this->telegram->send('autoheal', $title . ': ' . $message, (int) $setting->user_id);

        $user = User::query()->find((int) $setting->user_id);
        if ($user instanceof User) {
            try {
                $this->customer->notifyUser($user, 'autoheal', $title, $message);
            } catch (Throwable) {
                // Kanal email/WhatsApp tidak boleh menggagalkan autoheal.
            }
        }
    }
}
