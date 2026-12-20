<?php

namespace Pterodactyl\Services\Store;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Jobs\ProvisionStoreOrder;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\User;

/**
 * Membuat pesanan server kustom dari spesifikasi pilihan pengguna.
 *
 * Setiap pesanan kustom mendapat paket tersembunyi (nonaktif) agar alur
 * pembayaran, invoice, perpanjangan, dan provisioning yang sudah ada tetap
 * dipakai tanpa duplikasi logika.
 */
class CustomServerOrderService
{
    public function __construct(
        private StoreWalletService $wallet,
        private ServerPricingService $pricing
    ) {
    }

    /**
     * Buat paket kustom dan pesanan pending untuk pengguna.
     *
     * @param array{cpu: int, memory: int, disk: int, swap: int, io: int} $spec
     * @param array{name: string, description?: string|null} $meta
     * @param array<string, mixed> $quote
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $environment
     */
    public function create(User $user, Egg $egg, array $spec, array $meta, array $quote, array $settings, array $environment = []): StoreOrder
    {
        $subtotal = round((float) ($quote['price'] ?? 0), 2);
        $taxPercent = (float) ($settings['tax_percent'] ?? StoreSetting::value('tax_percent', 0) ?? 0);
        $tax = round($subtotal * $taxPercent / 100, 2);
        $total = round($subtotal + $tax, 2);

        $this->assertSpendCap($user, $total);

        return DB::transaction(function () use ($user, $egg, $spec, $meta, $quote, $settings, $subtotal, $tax, $total, $environment) {
            $plan = StorePlan::query()->create([
                'name' => sprintf('Custom %s', $egg->name),
                'slug' => $this->customSlug($egg),
                'description' => sprintf(
                    'Paket kustom %s · CPU %d%% · RAM %d MB · Disk %d MB',
                    $egg->name,
                    (int) $spec['cpu'],
                    (int) $spec['memory'],
                    (int) $spec['disk']
                ),
                'egg_id' => $egg->id,
                'cpu' => (int) $spec['cpu'],
                'memory' => (int) $spec['memory'],
                'disk' => (int) $spec['disk'],
                'swap' => (int) $spec['swap'],
                'io' => (int) $spec['io'],
                'backups' => 0,
                'databases' => 0,
                'allocations' => 1,
                'duration_days' => (int) ($quote['duration_days'] ?? 30),
                'price' => $subtotal,
                'sort_order' => 999,
                // Paket kustom tidak boleh muncul di halaman harga publik.
                'active' => false,
                'features' => ['custom' => true],
            ]);

            $order = StoreOrder::query()->create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'egg_id' => $egg->id,
                'environment' => $environment === [] ? null : $environment,
                'type' => StoreOrder::TYPE_NEW,
                'status' => StoreOrder::STATUS_PENDING,
                'gateway' => (string) ($settings['gateway'] ?? 'manual'),
                'reference' => $this->newReference(),
                'amount' => $subtotal,
                'discount' => 0,
                'tax' => $tax,
                'total' => $total,
                'currency' => (string) ($settings['currency'] ?? 'IDR'),
                'duration_days' => (int) ($quote['duration_days'] ?? 30),
                'notes' => $this->notes($meta, $quote),
            ]);

            return $order;
        });
    }

    /**
     * Bayar pesanan kustom memakai saldo bila mencukupi.
     */
    public function payWithWallet(StoreOrder $order): bool
    {
        if ((string) $order->status !== StoreOrder::STATUS_PENDING) {
            return false;
        }

        if (!$this->wallet->isEnabled()) {
            return false;
        }

        $userId = (int) $order->user_id;
        $total = (float) $order->total;

        if (!$this->wallet->canCover($userId, $total)) {
            return false;
        }

        if (!$this->wallet->debit($userId, $total, 'Pembayaran server kustom ' . $order->reference, $order)) {
            return false;
        }

        $order->forceFill([
            'status' => StoreOrder::STATUS_PAID,
            'paid_at' => now(),
            'wallet_amount' => $total,
        ])->save();

        dispatch(new ProvisionStoreOrder($order->id))->onQueue('standard');

        return true;
    }

    /**
     * Batasi total belanja bulanan sesuai pengaturan pengguna.
     */
    public function assertSpendCap(User $user, float $amount): void
    {
        if (!filter_var(StoreSetting::value('spend_cap_enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        if ($user->root_admin || $user->spend_cap === null) {
            return;
        }

        $used = (float) StoreOrder::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                StoreOrder::STATUS_PENDING,
                StoreOrder::STATUS_AWAITING,
                StoreOrder::STATUS_PAID,
                StoreOrder::STATUS_PROCESSING,
                StoreOrder::STATUS_PROVISIONED,
            ])
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('total');

        if ($used + $amount > (float) $user->spend_cap) {
            throw ValidationException::withMessages([
                'amount' => 'Batas belanja bulanan tercapai. Ubah Batas Belanja di halaman Tagihan.',
            ]);
        }
    }

    private function customSlug(Egg $egg): string
    {
        $base = 'custom-' . Str::slug($egg->name) . '-' . Str::lower(Str::random(8));

        while (StorePlan::query()->where('slug', $base)->exists()) {
            $base = 'custom-' . Str::slug($egg->name) . '-' . Str::lower(Str::random(8));
        }

        return $base;
    }

    private function newReference(): string
    {
        do {
            $reference = 'FAZ-' . Str::upper(Str::random(10));
        } while (StoreOrder::query()->where('reference', $reference)->exists());

        return $reference;
    }

    /**
     * @param array{name: string, description?: string|null} $meta
     * @param array<string, mixed> $quote
     */
    private function notes(array $meta, array $quote): string
    {
        $lines = ['Nama server: ' . trim((string) $meta['name'])];

        if (!empty($meta['description'])) {
            $lines[] = 'Deskripsi: ' . trim((string) $meta['description']);
        }

        $lines[] = 'Kelas harga: ' . (string) ($quote['tier_label'] ?? 'Umum');
        $lines[] = 'Harga resource: Rp ' . number_format((float) ($quote['base_price'] ?? 0), 0, ',', '.');
        $lines[] = 'Pengali kelas: x' . (float) ($quote['multiplier'] ?? 1);

        return implode("\n", $lines);
    }
}
