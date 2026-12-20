<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerPowerSchedule;
use Pterodactyl\Repositories\Wings\DaemonPowerRepository;
use Pterodactyl\Services\Servers\SuspensionService;

/**
 * Menjalankan jadwal mati/hidup server: power stop/start atau suspend/unsuspend.
 */
class PowerScheduleService
{
    public function __construct(
        private SuspensionService $suspension,
        private DaemonPowerRepository $power
    ) {
    }

    public function forServer(Server $server): Collection
    {
        return ServerPowerSchedule::query()
            ->where('server_id', $server->id)
            ->orderBy('start_time')
            ->get();
    }

    public function save(Server $server, array $data, ?int $id = null): ServerPowerSchedule
    {
        $schedule = $id !== null
            ? ServerPowerSchedule::query()->where('server_id', $server->id)->findOrFail($id)
            : new ServerPowerSchedule();

        $days = collect($data['days'] ?? [])
            ->map(static fn ($value) => (int) $value)
            ->filter(static fn (int $day): bool => $day >= 0 && $day <= 6)
            ->unique()
            ->values()
            ->implode(',');

        $schedule->forceFill([
            'server_id' => $server->id,
            'user_id' => $server->owner_id,
            'name' => (string) ($data['name'] ?? 'Jadwal server'),
            'days' => $days !== '' ? $days : null,
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'action' => in_array($data['action'] ?? 'power', ['power', 'suspend'], true) ? $data['action'] : 'power',
            'enabled' => (bool) ($data['enabled'] ?? true),
        ])->save();

        return $schedule;
    }

    public function remove(Server $server, int $id): bool
    {
        return (bool) ServerPowerSchedule::query()
            ->where('server_id', $server->id)
            ->where('id', $id)
            ->delete();
    }

    /**
     * Dipanggil job tiap menit.
     */
    public function process(): array
    {
        $result = ['off' => 0, 'on' => 0, 'failed' => 0];
        $now = CarbonImmutable::now();

        ServerPowerSchedule::query()
            ->where('enabled', 1)
            ->with('server')
            ->chunkById(100, function ($schedules) use ($now, &$result) {
                foreach ($schedules as $schedule) {
                    /** @var ServerPowerSchedule $schedule */
                    $server = $schedule->server;
                    if (!$server instanceof Server || $server->status === Server::STATUS_INSTALLING) {
                        continue;
                    }

                    $active = $this->inWindow($schedule, $now);
                    if ($active && $schedule->state !== 'off') {
                        $result[$this->apply($schedule, $server, false) ? 'off' : 'failed']++;
                    } elseif (!$active && $schedule->state === 'off') {
                        $result[$this->apply($schedule, $server, true) ? 'on' : 'failed']++;
                    }
                }
            });

        return $result;
    }

    private function inWindow(ServerPowerSchedule $schedule, CarbonImmutable $now): bool
    {
        $days = $schedule->daysArray();
        if ($days !== [] && !in_array((int) $now->format('w'), $days, true)) {
            return false;
        }

        $start = CarbonImmutable::parse($now->toDateString() . ' ' . $schedule->start_time);
        $end = CarbonImmutable::parse($now->toDateString() . ' ' . $schedule->end_time);

        if ($end->lessThanOrEqualTo($start)) {
            // Jadwal melewati tengah malam, misalnya 22:00 - 06:00.
            $end = $end->addDay();
            if ($now->lessThan($start)) {
                $start = $start->subDay();
            }
        }

        return $now->between($start, $end, true);
    }

    private function apply(ServerPowerSchedule $schedule, Server $server, bool $turnOn): bool
    {
        try {
            if ($schedule->action === 'suspend') {
                $this->suspension->toggle(
                    $server,
                    $turnOn ? SuspensionService::ACTION_UNSUSPEND : SuspensionService::ACTION_SUSPEND
                );
            } else {
                // Jangan menyalakan server yang memang disuspend admin/expired.
                if (!$turnOn || $server->status === null) {
                    $this->power->setServer($server)->send($turnOn ? 'start' : 'stop');
                }
            }

            $schedule->forceFill([
                'state' => $turnOn ? 'on' : 'off',
                'last_action_at' => now(),
                'last_error' => null,
            ])->save();

            return true;
        } catch (Throwable $exception) {
            $schedule->forceFill(['last_error' => mb_substr($exception->getMessage(), 0, 500)])->save();
            report($exception);

            return false;
        }
    }
}
