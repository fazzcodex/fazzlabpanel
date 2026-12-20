<?php

namespace Pterodactyl\Services\Servers;

use Throwable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\StoreTrial;

/**
 * Kebijakan kapan sebuah server toko harus disuspend karena masa aktif habis.
 *
 * Server trial dan hadiah giveaway berakhir tepat pada expires_at. Server
 * berbayar mengikuti pengaturan "masa tenggang" (grace_days) sebelum benar-benar
 * disuspend, sehingga pelanggan masih punya waktu untuk memperpanjang.
 */
class ServerExpiryService
{
    private ?int $cachedGraceDays = null;

    /**
     * Akhir masa trial per order_id. Nilai null berarti bukan pesanan trial.
     *
     * @var array<int, string|null>
     */
    private array $trialExpiryByOrder = [];

    /**
     * Gateway pesanan per order_id.
     *
     * @var array<int, string|null>
     */
    private array $gatewayByOrder = [];

    /**
     * Muat data pendukung sekali untuk banyak server agar tidak N+1 query.
     *
     * @param Collection<int, Server> $servers
     */
    public function preload(Collection $servers): void
    {
        $orderIds = $servers
            ->pluck('store_order_id')
            ->filter()
            ->unique()
            ->values();

        if ($orderIds->isEmpty()) {
            return;
        }

        foreach (StoreTrial::query()->whereIn('order_id', $orderIds)->get(['order_id', 'expires_at']) as $trial) {
            $this->trialExpiryByOrder[(int) $trial->order_id] = $trial->expires_at?->toDateTimeString();
        }

        foreach (StoreOrder::query()->whereIn('id', $orderIds)->get(['id', 'gateway']) as $order) {
            $this->gatewayByOrder[(int) $order->id] = $order->gateway;
        }
    }

    /**
     * Jumlah hari masa tenggang dari pengaturan toko.
     */
    public function graceDays(): int
    {
        if ($this->cachedGraceDays !== null) {
            return $this->cachedGraceDays;
        }

        try {
            $days = (int) StoreSetting::value('grace_days', 0);
        } catch (Throwable) {
            $days = 0;
        }

        return $this->cachedGraceDays = max(0, min(365, $days));
    }

    /**
     * Apakah server berasal dari pesanan trial 24 jam.
     *
     * Server trial yang sudah diperpanjang menjadi server berbayar: masa
     * aktifnya melewati akhir trial sehingga berhak atas masa tenggang.
     */
    public function isTrial(Server $server): bool
    {
        if (empty($server->store_order_id)) {
            return false;
        }

        $orderId = (int) $server->store_order_id;

        if (!array_key_exists($orderId, $this->trialExpiryByOrder)) {
            $this->trialExpiryByOrder[$orderId] = StoreTrial::query()
                ->where('order_id', $orderId)
                ->value('expires_at');
        }

        $trialExpiry = $this->trialExpiryByOrder[$orderId];
        if ($trialExpiry === null) {
            return false;
        }

        // Tanpa tanggal server, anggap masih trial agar tidak salah memberi tenggang.
        if ($server->expires_at === null) {
            return true;
        }

        try {
            return $server->expires_at->lte(Carbon::parse($trialExpiry)->addMinute());
        } catch (Throwable) {
            return true;
        }
    }

    /**
     * Apakah server berasal dari hadiah giveaway (tanpa pembayaran).
     */
    public function isGiveaway(Server $server): bool
    {
        if (empty($server->store_order_id)) {
            return false;
        }

        $orderId = (int) $server->store_order_id;

        if (!array_key_exists($orderId, $this->gatewayByOrder)) {
            $this->gatewayByOrder[$orderId] = StoreOrder::query()
                ->whereKey($orderId)
                ->value('gateway');
        }

        return $this->gatewayByOrder[$orderId] === 'giveaway';
    }

    /**
     * Apakah server berhak atas masa tenggang setelah expires_at.
     */
    public function hasGrace(Server $server): bool
    {
        return $this->graceDays() > 0
            && !$this->isTrial($server)
            && !$this->isGiveaway($server);
    }

    /**
     * Waktu server seharusnya mulai disuspend.
     */
    public function suspensionDueAt(Server $server): ?Carbon
    {
        if ($server->expires_at === null) {
            return null;
        }

        $dueAt = $server->expires_at->copy();

        if ($this->hasGrace($server)) {
            $dueAt->addDays($this->graceDays());
        }

        return $dueAt;
    }

    /**
     * Apakah server sudah melewati masa aktif (+ masa tenggang).
     */
    public function isSuspensionDue(Server $server): bool
    {
        $dueAt = $this->suspensionDueAt($server);

        return $dueAt !== null && $dueAt->lte(now());
    }
}
