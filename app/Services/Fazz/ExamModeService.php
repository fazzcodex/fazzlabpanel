<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\ExamMode;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Servers\SuspensionService;

/**
 * Mode ujian mematikan seluruh server milik user sampai waktu tertentu.
 * Hanya server yang benar-benar disuspendsaat aktivasi yang akan dinyalakan lagi.
 */
class ExamModeService
{
    public function __construct(private SuspensionService $suspension)
    {
    }

    public function status(User $user): array
    {
        $mode = ExamMode::query()->where('user_id', $user->id)->latest()->first();

        if (!$mode instanceof ExamMode || !$mode->active) {
            return ['active' => false, 'ends_at' => null, 'reason' => null, 'servers' => 0];
        }

        return [
            'active' => true,
            'ends_at' => $mode->ends_at?->toIso8601String(),
            'reason' => $mode->reason,
            'servers' => $mode->suspensions()->where('resumed', 0)->count(),
        ];
    }

    public function activate(User $user, int $hours, ?string $reason = null): ExamMode
    {
        $hours = max(1, min(24, $hours));
        $now = CarbonImmutable::now();

        /** @var ExamMode $mode */
        $mode = DB::transaction(function () use ($user, $now, $hours, $reason) {
            // Nonaktifkan mode lama bila masih ada.
            ExamMode::query()->where('user_id', $user->id)->update(['active' => 0]);

            $mode = ExamMode::query()->create([
                'user_id' => $user->id,
                'starts_at' => $now,
                'ends_at' => $now->addHours($hours),
                'reason' => $reason,
                'active' => 1,
            ]);

            Server::query()
                ->where('owner_id', $user->id)
                // Server normal menyimpan status NULL. Gunakan cabang whereNull
                // agar server aktif tidak ikut terlewat saat mode ujian dibuat.
                ->where(function ($query) {
                    $query->whereNull('status')
                        ->orWhere(function ($query) {
                            $query->where('status', '!=', Server::STATUS_SUSPENDED)
                                ->where('status', '!=', Server::STATUS_INSTALLING);
                        });
                })
                ->chunkById(100, function ($servers) use ($mode, $user) {
                    foreach ($servers as $server) {
                        try {
                            $this->suspension->toggle($server, SuspensionService::ACTION_SUSPEND);
                            $mode->suspensions()->create([
                                'server_id' => $server->id,
                                'user_id' => $user->id,
                                'resumed' => 0,
                            ]);
                        } catch (Throwable $exception) {
                            report($exception);
                        }
                    }
                });

            return $mode;
        });

        return $mode;
    }

    public function deactivate(User $user): bool
    {
        /** @var ExamMode|null $mode */
        $mode = ExamMode::query()
            ->where('user_id', $user->id)
            ->where('active', 1)
            ->latest()
            ->first();

        if (!$mode instanceof ExamMode) {
            return false;
        }

        $this->resume($mode);
        $mode->update(['active' => 0]);

        return true;
    }

    /**
     * Dipanggil job untuk mode yang sudah lewat waktu.
     */
    public function processExpired(): int
    {
        $count = 0;

        ExamMode::query()
            ->where('active', 1)
            ->where('ends_at', '<=', now())
            ->with('suspensions.server')
            ->chunkById(50, function ($modes) use (&$count) {
                foreach ($modes as $mode) {
                    $this->resume($mode);
                    $mode->update(['active' => 0]);
                    $count++;
                }
            });

        return $count;
    }

    private function resume(ExamMode $mode): void
    {
        foreach ($mode->suspensions()->where('resumed', 0)->with('server')->get() as $record) {
            $server = $record->server;
            if ($server instanceof Server && $server->status === Server::STATUS_SUSPENDED) {
                try {
                    $this->suspension->toggle($server, SuspensionService::ACTION_UNSUSPEND);
                } catch (Throwable $exception) {
                    report($exception);
                    continue;
                }
            }

            $record->update(['resumed' => 1]);
        }
    }
}
