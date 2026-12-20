<?php

namespace Pterodactyl\Services\Store;

use Throwable;
use RuntimeException;
use DateTimeInterface;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\StorePaymentMethod;

class StoreSubscriptionService
{
    public function __construct(private PaymentGatewayService $gateways)
    {
    }

    /**
     * Sisa hari aktif pada pesanan; minimum satu hari bila masih berlaku.
     */
    public function unusedDays(StoreOrder $order): int
    {
        $expiresAt = $order->expires_at;
        if (!$expiresAt instanceof DateTimeInterface) {
            return 0;
        }

        $seconds = $expiresAt->getTimestamp() - now()->getTimestamp();
        if ($seconds <= 0) {
            return 0;
        }

        return max(1, (int) ceil($seconds / 86400));
    }

    /**
     * Kredit proporsional dari masa aktif yang belum terpakai.
     */
    public function unusedCredit(StoreOrder $order): float
    {
        $total = max(0, (float) $order->total);
        if ($total <= 0) {
            return 0.0;
        }

        $duration = max(1, (int) $order->duration_days);
        $credit = min($total, $total * $this->unusedDays($order) / $duration);

        return round($credit, 2);
    }

    /**
     * Harga perpanjangan tanpa kupon, dengan pajak dari pengaturan toko.
     *
     * @return array{price: float, tax: float, total: float}
     */
    public function quoteRenewal(StoreOrder $current): array
    {
        $plan = $this->resolvePlan($current);
        $price = round(max(0, (float) $plan->price), 2);
        $tax = round($price * $this->taxPercent() / 100, 2);

        return [
            'price' => $price,
            'tax' => $tax,
            'total' => round($price + $tax, 2),
        ];
    }

    /**
     * Hitung tagihan upgrade dengan kredit sisa masa aktif paket lama.
     *
     * @return array{new_price: float, credit: float, tax: float, due: float, total: float, days_left: int, expires_at: \Illuminate\Support\Carbon}
     */
    public function quoteUpgrade(StoreOrder $current, StorePlan $next): array
    {
        if (!$next->active) {
            throw new RuntimeException('Paket tujuan tidak aktif.');
        }

        if ((int) $next->id === (int) $current->plan_id) {
            throw new RuntimeException('Paket tujuan harus berbeda dengan paket saat ini.');
        }

        $newPrice = round(max(0, (float) $next->price), 2);
        $credit = $this->unusedCredit($current);
        $taxable = round(max(0, $newPrice - $credit), 2);
        $tax = round($taxable * $this->taxPercent() / 100, 2);
        $due = round(max(0, $taxable + $tax), 2);
        $duration = max(1, (int) $next->duration_days);

        return [
            'new_price' => $newPrice,
            'credit' => $credit,
            'tax' => $tax,
            'due' => $due,
            // Alias untuk tampilan yang mengharapkan kunci "total".
            'total' => $due,
            'days_left' => $this->unusedDays($current),
            'expires_at' => now()->addDays($duration),
        ];
    }

    /**
     * Buat pesanan perpanjangan baru dari pesanan yang sedang berlaku.
     */
    public function createRenewal(StoreOrder $current, bool $auto = false): StoreOrder
    {
        $plan = $this->resolvePlan($current);
        $quote = $this->quoteRenewal($current);
        $base = $this->baseOrderFor($current);

        return StoreOrder::query()->create([
            'user_id' => $current->user_id,
            'plan_id' => $plan->id,
            'server_id' => $current->server_id ?: $base->server_id,
            'egg_id' => $current->egg_id ?: $plan->egg_id,
            'type' => StoreOrder::TYPE_RENEWAL,
            // Selalu terhubung ke pesanan utama server agar masa aktif tidak
            // bercabang menjadi rantai pesanan yang menumpuk.
            'base_order_id' => $base->id,
            'payment_method_id' => $base->payment_method_id ?: $current->payment_method_id,
            'auto_renew' => $auto ? 1 : 0,
            'status' => StoreOrder::STATUS_PENDING,
            'gateway' => $base->gateway ?: $current->gateway,
            'reference' => $this->newReference('FAZ-R'),
            'amount' => $quote['price'],
            'discount' => 0,
            'tax' => $quote['tax'],
            'total' => $quote['total'],
            'currency' => $current->currency,
            'duration_days' => (int) $plan->duration_days,
            'coupon_code' => null,
            'notes' => sprintf('Perpanjangan %s dari %s', $auto ? 'otomatis' : 'manual', $current->reference),
        ]);
    }

    /**
     * Buat pesanan upgrade dengan kredit proporsional paket lama.
     */
    public function createUpgrade(StoreOrder $current, StorePlan $next): StoreOrder
    {
        $quote = $this->quoteUpgrade($current, $next);
        $currentPlan = $this->resolvePlan($current);
        $base = $this->baseOrderFor($current);

        return StoreOrder::query()->create([
            'user_id' => $current->user_id,
            'plan_id' => $next->id,
            'server_id' => $current->server_id ?: $base->server_id,
            'egg_id' => $next->egg_id,
            'type' => StoreOrder::TYPE_UPGRADE,
            'base_order_id' => $base->id,
            'payment_method_id' => $base->payment_method_id ?: $current->payment_method_id,
            'auto_renew' => $current->auto_renew ? 1 : 0,
            'status' => StoreOrder::STATUS_PENDING,
            'gateway' => $current->gateway,
            'reference' => $this->newReference('FAZ-U'),
            'amount' => $quote['new_price'],
            'discount' => $quote['credit'],
            'tax' => $quote['tax'],
            'total' => $quote['due'],
            'currency' => $current->currency,
            'duration_days' => (int) $next->duration_days,
            'coupon_code' => null,
            'expires_at' => $quote['expires_at'],
            'notes' => sprintf('Upgrade dari %s ke %s', $currentPlan->name, $next->name),
        ]);
    }

    /**
     * Pindai pesanan yang akan kedaluwarsa, buat perpanjangan, dan coba auto-debet.
     *
     * @return array{scanned: int, created: int, charged: int, skipped: int, retry: int, failed: int}
     */
    public function processAutoRenewals(bool $dryRun = false): array
    {
        $counts = [
            'scanned' => 0,
            'created' => 0,
            'charged' => 0,
            'skipped' => 0,
            'retry' => 0,
            'failed' => 0,
        ];

        if (!filter_var(StoreSetting::value('auto_renew_enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            return $counts;
        }

        $reminderDays = max(0, (int) StoreSetting::value('renewal_reminder_days', 3));
        // Batasi nilai karena kolom disimpan sebagai unsignedTiny.
        $retryLimit = max(1, min(255, (int) StoreSetting::value('renewal_retry_limit', 3)));
        $retryGap = 6 * 3600;
        $now = now();
        $windowEnd = (clone $now)->addDays($reminderDays);

        $orders = StoreOrder::query()
            ->where('status', StoreOrder::STATUS_PROVISIONED)
            ->where('auto_renew', 1)
            ->whereNotNull('expires_at')
            ->where('expires_at', '>=', $now)
            ->where('expires_at', '<=', $windowEnd)
            // Hanya pesanan utama yang terhubung ke server. Pesanan perpanjangan
            // lama tetap tersimpan sebagai riwayat, bukan langganan terpisah.
            ->whereIn('id', function ($query) {
                $query->select('store_order_id')
                    ->from('servers')
                    ->whereNotNull('store_order_id');
            })
            ->orderBy('expires_at')
            ->get();

        foreach ($orders as $order) {
            $counts['scanned']++;

            try {
                if ($dryRun) {
                    $counts['skipped']++;

                    continue;
                }

                $children = StoreOrder::query()
                    ->where('base_order_id', $order->id)
                    ->whereIn('type', [StoreOrder::TYPE_RENEWAL, StoreOrder::TYPE_UPGRADE, StoreOrder::TYPE_MIGRATION])
                    // Pesanan provisioned adalah riwayat siklus sebelumnya dan tidak
                    // boleh menghalangi perpanjangan periode berikutnya.
                    ->whereIn('status', [
                        StoreOrder::STATUS_PENDING,
                        StoreOrder::STATUS_AWAITING,
                        StoreOrder::STATUS_PAID,
                        StoreOrder::STATUS_PROCESSING,
                    ])
                    ->orderByDesc('id')
                    ->get();

                $retry = $children->first(function (StoreOrder $child) use ($retryLimit): bool {
                    return $child->type === StoreOrder::TYPE_RENEWAL
                        && $child->status === StoreOrder::STATUS_PENDING
                        && (int) $child->charge_attempts > 0
                        && (int) $child->charge_attempts < $retryLimit;
                });

                if ($retry instanceof StoreOrder) {
                    $this->attemptCharge($retry, $retryLimit, $retryGap, $now, $counts, true);

                    continue;
                }

                if ($children->isNotEmpty()) {
                    $counts['skipped']++;

                    continue;
                }

                $renewal = $this->createRenewal($order, true);
                $counts['created']++;

                if (class_exists(TelegramNotificationService::class)) {
                    try {
                        app(TelegramNotificationService::class)->renewalReminder($order, $renewal);
                    } catch (Throwable $exception) {
                        Log::warning('Notifikasi pengingat perpanjangan gagal.', [
                            'order_id' => $order->id,
                            'error' => get_class($exception),
                        ]);
                    }
                }

                $this->attemptCharge($renewal, $retryLimit, $retryGap, $now, $counts, false);
            } catch (Throwable $exception) {
                // Jangan mencatat pesan exception yang mungkin memuat data sensitif.
                $counts['skipped']++;
                Log::warning('Gagal memproses perpanjangan otomatis.', [
                    'order_id' => $order->id,
                    'error' => get_class($exception),
                ]);
            }
        }

        return $counts;
    }

    /**
     * Coba auto-debet satu pesanan perpanjangan dengan batas dan jeda retry.
     *
     * @param array{scanned: int, created: int, charged: int, skipped: int, retry: int, failed: int} $counts
     */
    private function attemptCharge(
        StoreOrder $order,
        int $retryLimit,
        int $retryGap,
        DateTimeInterface $now,
        array &$counts,
        bool $isRetry
    ): void {
        $attempts = max(0, (int) $order->charge_attempts);
        if ($attempts >= $retryLimit) {
            $counts['skipped']++;

            return;
        }

        if ($isRetry) {
            $last = $order->last_charge_attempt_at;
            if (is_string($last) && $last !== '') {
                try {
                    $last = Carbon::parse($last);
                } catch (Throwable) {
                    $last = null;
                }
            }

            if (!$last instanceof DateTimeInterface || ($now->getTimestamp() - $last->getTimestamp()) < $retryGap) {
                $counts['skipped']++;

                return;
            }
        }

        if (empty($order->payment_method_id)) {
            $counts['skipped']++;

            return;
        }

        $method = StorePaymentMethod::query()->find($order->payment_method_id);
        if (!$method instanceof StorePaymentMethod || !$method->active) {
            $counts['skipped']++;

            return;
        }

        $order->charge_attempts = $attempts + 1;
        $order->last_charge_attempt_at = $now;
        $order->save();

        if ($isRetry) {
            $counts['retry']++;
        }

        try {
            // charge() menandai pesanan lunas sendiri bila berhasil; jangan memanggil markPaid() lagi.
            $result = $this->gateways->charge($method, $order);
        } catch (Throwable $exception) {
            Log::warning('Auto-debet perpanjangan menimbulkan kesalahan.', [
                'order_id' => $order->id,
                'error' => get_class($exception),
            ]);

            $result = ['ok' => false];
        }

        if ($this->isPaidStatus($order->status) || !empty($result['ok'])) {
            $counts['charged']++;

            return;
        }

        $counts['failed']++;
        Log::info('Auto-debet perpanjangan belum berhasil.', [
            'order_id' => $order->id,
            'gateway' => $method->gateway,
            'status' => 'failed',
            'attempt' => (int) $order->charge_attempts,
        ]);

        if ((int) $order->charge_attempts >= $retryLimit) {
            $this->failRenewal($order, $retryLimit);
        }
    }

    /**
     * Tandai perpanjangan gagal setelah percobaan terakhir dan kirim notifikasi.
     */
    private function failRenewal(StoreOrder $order, int $retryLimit): void
    {
        if ($this->isPaidStatus($order->status)) {
            return;
        }

        $reason = sprintf(
            'Penagihan otomatis gagal setelah %d percobaan. Silakan bayar manual.',
            $retryLimit
        );

        $order->status = StoreOrder::STATUS_AWAITING;
        $order->failure_reason = $reason;
        $order->save();

        if (!class_exists(TelegramNotificationService::class)) {
            return;
        }

        try {
            app(TelegramNotificationService::class)->renewalFailed($order, $reason);
        } catch (Throwable $exception) {
            Log::warning('Notifikasi Telegram kegagalan perpanjangan gagal.', [
                'order_id' => $order->id,
                'error' => get_class($exception),
            ]);
        }
    }

    /**
     * Status yang menandakan pembayaran sudah diterima.
     */
    private function isPaidStatus(string $status): bool
    {
        return in_array($status, [
            StoreOrder::STATUS_PAID,
            StoreOrder::STATUS_PROCESSING,
            StoreOrder::STATUS_PROVISIONED,
        ], true);
    }

    /**
     * Pesanan utama milik server, tempat masa aktif sebenarnya disimpan.
     *
     * Pesanan perpanjangan/upgrade hanya riwayat transaksi; semua perpanjangan
     * baru harus menempel ke pesanan utama agar tanggal kedaluwarsa tidak
     * bercabang dan penagihan tidak terhitung ganda.
     */
    private function baseOrderFor(StoreOrder $order): StoreOrder
    {
        if (!empty($order->server_id)) {
            $primaryId = Server::query()
                ->whereKey($order->server_id)
                ->value('store_order_id');

            if (!empty($primaryId)) {
                $primary = StoreOrder::query()->find($primaryId);
                if ($primary instanceof StoreOrder && (int) $primary->user_id === (int) $order->user_id) {
                    return $primary;
                }
            }
        }

        if (!empty($order->base_order_id)) {
            $base = StoreOrder::query()->find($order->base_order_id);
            if ($base instanceof StoreOrder && (int) $base->user_id === (int) $order->user_id) {
                return $base;
            }
        }

        return $order;
    }

    /**
     * Paket pada pesanan, dengan fallback bila relasi belum dimuat.
     */
    private function resolvePlan(StoreOrder $order): StorePlan
    {
        $plan = $order->plan;
        if (!$plan instanceof StorePlan) {
            $plan = StorePlan::query()->find($order->plan_id);
        }

        if (!$plan instanceof StorePlan) {
            throw new RuntimeException('Paket pada pesanan tidak ditemukan.');
        }

        return $plan;
    }

    /**
     * Persentase pajak aktif dari pengaturan toko.
     */
    private function taxPercent(): float
    {
        return max(0, (float) StoreSetting::value('tax_percent', 0));
    }

    /**
     * Referensi unik dengan awalan yang diminta dan percobaan ulang bila bentrok.
     */
    private function newReference(string $prefix): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $reference = $prefix . '-' . Str::upper(Str::random(10));

            if (!StoreOrder::query()->where('reference', $reference)->exists()) {
                return $reference;
            }
        }

        return $prefix . '-' . Str::upper(Str::random(16));
    }
}
