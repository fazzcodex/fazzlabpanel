<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\User;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;
use Pterodactyl\Services\Store\StoreWalletService;

/**
 * Meteran bandwidth dari counter Wings dan top up kuota memakai saldo wallet.
 */
class BandwidthService
{
    private const GIGABYTE = 1073741824;

    public function __construct(
        private DaemonServerRepository $daemon,
        private StoreWalletService $wallet,
        private FazzActivityService $activity
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function state(Server $server): array
    {
        $limit = (int) ($server->bandwidth_limit_bytes ?? 0);
        $used = (int) ($server->bandwidth_used_bytes ?? 0);

        return [
            'limit_bytes' => $limit > 0 ? $limit : null,
            'used_bytes' => $used,
            'remaining_bytes' => $limit > 0 ? max(0, $limit - $used) : null,
            'percent' => $limit > 0 ? round(($used / $limit) * 100, 1) : null,
            'reset_at' => $server->bandwidth_reset_at?->toIso8601String(),
            'price_per_gb' => (float) (StoreSetting::value('bandwidth_price_per_gb', 1000) ?? 1000),
        ];
    }

    /**
     * Ambil counter rx/tx terbaru dari Wings dan simpan deltanya.
     */
    public function sync(Server $server): void
    {
        if ($server->status === Server::STATUS_INSTALLING) {
            return;
        }

        $now = CarbonImmutable::now();
        $resetAt = $server->bandwidth_reset_at;
        $used = (int) ($server->bandwidth_used_bytes ?? 0);

        if ($resetAt instanceof CarbonInterface && $resetAt->lessThanOrEqualTo($now)) {
            $used = 0;
            $resetAt = $now->addMonthNoOverflow()->startOfMonth();
            $server->forceFill([
                'bandwidth_last_rx' => null,
                'bandwidth_last_tx' => null,
            ]);
        } elseif ($resetAt === null) {
            $resetAt = $now->addMonthNoOverflow()->startOfMonth();
        }

        try {
            $details = $this->daemon->setServer($server)->getDetails();
        } catch (Throwable $exception) {
            report($exception);

            return;
        }

        $rx = max(0, (int) Arr::get($details, 'utilization.network.rx_bytes', 0));
        $tx = max(0, (int) Arr::get($details, 'utilization.network.tx_bytes', 0));
        $lastRx = $server->bandwidth_last_rx;
        $lastTx = $server->bandwidth_last_tx;

        $deltaRx = $lastRx === null ? 0 : ($rx >= (int) $lastRx ? $rx - (int) $lastRx : $rx);
        $deltaTx = $lastTx === null ? 0 : ($tx >= (int) $lastTx ? $tx - (int) $lastTx : $tx);

        $server->forceFill([
            'bandwidth_used_bytes' => max(0, $used + $deltaRx + $deltaTx),
            'bandwidth_last_rx' => $rx,
            'bandwidth_last_tx' => $tx,
            'bandwidth_reset_at' => $resetAt,
        ])->save();
    }

    public function syncAll(): int
    {
        $count = 0;
        Server::query()
            ->where(static function ($query) {
                $query->whereNull('status')
                    ->orWhereNotIn('status', [Server::STATUS_INSTALLING, Server::STATUS_INSTALL_FAILED]);
            })
            ->chunkById(100, function ($servers) use (&$count) {
                foreach ($servers as $server) {
                    try {
                        $this->sync($server);
                        $count++;
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            });

        return $count;
    }

    /**
     * @return array<string, mixed>
     */
    public function topUp(Server $server, User $user, float $gigabytes): array
    {
        $gigabytes = round($gigabytes, 2);
        if ($gigabytes < 1 || $gigabytes > 100) {
            throw ValidationException::withMessages(['gb' => 'Jumlah top up harus antara 1 dan 100 GB.']);
        }

        if (!$this->wallet->isEnabled()) {
            throw ValidationException::withMessages(['gb' => 'Fitur saldo belum tersedia.']);
        }

        $price = round(((float) (StoreSetting::value('bandwidth_price_per_gb', 1000) ?? 1000)) * $gigabytes, 2);
        $this->enforceSpendCap($user, $price);

        if (!$this->wallet->debit((int) $user->id, $price, 'Top up bandwidth server ' . $server->name)) {
            throw ValidationException::withMessages(['gb' => 'Saldo tidak cukup. Isi saldo di halaman Tagihan.']);
        }

        $current = (int) ($server->bandwidth_limit_bytes ?? 0);
        $server->forceFill([
            'bandwidth_limit_bytes' => $current + (int) round($gigabytes * self::GIGABYTE),
        ])->save();

        $this->activity->log(
            $user,
            'bandwidth.topup',
            'Top up bandwidth',
            sprintf('%s GB untuk server %s', $gigabytes, $server->name),
            ['gb' => $gigabytes, 'price' => $price],
            'server',
            $server->id
        );

        return $this->state($server->refresh());
    }

    private function enforceSpendCap(User $user, float $amount): void
    {
        if ($user->root_admin || !filter_var(StoreSetting::value('spend_cap_enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }
        if ($user->spend_cap === null) {
            return;
        }

        $used = (float) StoreOrder::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                StoreOrder::STATUS_PAID,
                StoreOrder::STATUS_PROCESSING,
                StoreOrder::STATUS_PROVISIONED,
                StoreOrder::STATUS_PENDING,
                StoreOrder::STATUS_AWAITING,
            ])
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('total');

        if ($used + $amount > (float) $user->spend_cap) {
            throw ValidationException::withMessages([
                'gb' => 'Batas belanja bulanan tercapai. Ubah Batas Belanja di halaman Tagihan.',
            ]);
        }
    }
}
