<?php

namespace Pterodactyl\Services\Store;

use Pterodactyl\Models\Server;
use Pterodactyl\Models\StoreAddon;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StoreOrderAddon;
use Pterodactyl\Models\StoreSetting;

class StoreAddonService
{
    /**
     * Daftar add-on yang tersedia untuk dibeli.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, \Pterodactyl\Models\StoreAddon>
     */
    public function active()
    {
        return StoreAddon::query()
            ->where('active', 1)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Cari satu add-on berdasarkan id.
     */
    public function find(int $id): ?StoreAddon
    {
        return StoreAddon::query()->find($id);
    }

    /**
     * Simpan jumlah add-on pada pesanan tanpa mengubah total pesanan.
     *
     * @param array<int|string, mixed> $quantities [addonId => qty]
     */
    public function attach(StoreOrder $order, array $quantities): void
    {
        $ids = [];

        foreach ($quantities as $addonId => $quantity) {
            if (!is_numeric($addonId) || (int) $quantity < 1) {
                continue;
            }

            $ids[] = (int) $addonId;
        }

        if ($ids === []) {
            return;
        }

        $addons = [];
        foreach (StoreAddon::query()->whereIn('id', array_unique($ids))->where('active', 1)->get() as $addon) {
            $addons[(int) $addon->id] = $addon;
        }

        foreach ($quantities as $addonId => $quantity) {
            if (!is_numeric($addonId)) {
                continue;
            }

            $id = (int) $addonId;
            $addon = $addons[$id] ?? null;

            if (!$addon instanceof StoreAddon) {
                continue;
            }

            StoreOrderAddon::query()->updateOrCreate(
                [
                    'order_id' => (int) $order->id,
                    'addon_id' => $id,
                ],
                [
                    'quantity' => min(255, max(1, (int) $quantity)),
                    'price' => round(max(0, (float) $addon->price), 2),
                ]
            );
        }
    }

    /**
     * Terapkan add-on aktif pada sumber daya server yang sudah dibuat.
     *
     * Kolom backup/database/IP pada servers memakai suffiks _limit.
     */
    public function applyToServer(StoreOrder $order, Server $server): void
    {
        $totals = [
            'cpu' => 0,
            'memory' => 0,
            'disk' => 0,
            'backups' => 0,
            'databases' => 0,
            'allocations' => 0,
        ];

        $rows = StoreOrderAddon::query()
            ->where('order_id', $order->id)
            ->with('addon')
            ->get();

        foreach ($rows as $row) {
            $addon = $row->addon;
            if (!$addon instanceof StoreAddon || !(bool) $addon->active) {
                continue;
            }

            $quantity = max(0, (int) $row->quantity);
            foreach ($totals as $key => $value) {
                $totals[$key] = $value + (max(0, (int) $addon->{$key}) * $quantity);
            }
        }

        if ($totals['cpu'] > 0) {
            $server->cpu = max(0, (int) $server->cpu) + $totals['cpu'];
        }

        if ($totals['memory'] > 0) {
            $server->memory = max(0, (int) $server->memory) + $totals['memory'];
        }

        if ($totals['disk'] > 0) {
            $server->disk = max(0, (int) $server->disk) + $totals['disk'];
        }

        if ($totals['backups'] > 0) {
            $server->backup_limit = max(0, (int) $server->backup_limit) + $totals['backups'];
        }

        if ($totals['databases'] > 0) {
            $server->database_limit = max(0, (int) $server->database_limit) + $totals['databases'];
        }

        if ($totals['allocations'] > 0) {
            $server->allocation_limit = max(0, (int) $server->allocation_limit) + $totals['allocations'];
        }

        $server->save();
    }

    /**
     * Rincian add-on pesanan untuk tampilan invoice.
     *
     * @return array<int, array{name: string, qty: int, price: float, total: float}>
     */
    public function summary(StoreOrder $order): array
    {
        $rows = StoreOrderAddon::query()
            ->where('order_id', $order->id)
            ->with('addon')
            ->orderBy('id')
            ->get();

        $items = [];

        foreach ($rows as $row) {
            $addon = $row->addon;
            $quantity = max(1, (int) $row->quantity);
            $price = max(0, (float) $row->price);

            $items[] = [
                'name' => $addon instanceof StoreAddon ? (string) $addon->name : 'Add-on #' . $row->addon_id,
                'qty' => $quantity,
                'price' => $price,
                'total' => round($price * $quantity, 2),
            ];
        }

        return $items;
    }

    /**
     * Apakah fitur add-on diaktifkan pada pengaturan toko.
     */
    public function isEnabled(): bool
    {
        return filter_var(StoreSetting::value('addons_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }
}
