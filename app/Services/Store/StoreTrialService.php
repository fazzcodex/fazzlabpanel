<?php

namespace Pterodactyl\Services\Store;

use RuntimeException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\StoreTrial;
use Pterodactyl\Jobs\ProvisionStoreOrder;

class StoreTrialService
{
    /**
     * Apakah fitur trial aktif.
     */
    public function isEnabled(): bool
    {
        return filter_var(StoreSetting::value('trial_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Cek ketersediaan trial untuk pengguna.
     *
     * Catatan trial lama tanpa pesanan (mis. pernah gagal di tengah proses)
     * tidak boleh mengunci akun selamanya.
     */
    public function available(int $userId): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $trial = StoreTrial::query()->where('user_id', $userId)->first();
        if (!$trial instanceof StoreTrial) {
            return true;
        }

        return $this->trialCanRetry($trial);
    }

    /**
     * Trial hanya bisa diulang bila tidak punya pesanan, pesanannya hilang,
     * atau provisioning sebelumnya gagal sebelum server terbentuk.
     */
    private function trialCanRetry(StoreTrial $trial): bool
    {
        if (empty($trial->order_id)) {
            return true;
        }

        $order = StoreOrder::query()->find($trial->order_id);
        if (!$order instanceof StoreOrder) {
            return true;
        }

        return $order->status === StoreOrder::STATUS_FAILED && empty($order->server_id);
    }

    /**
     * Mulai trial 24 jam dan buat pesanan provisioning.
     */
    public function start(int $userId, StorePlan $plan): StoreOrder
    {
        if (!$this->available($userId)) {
            throw new RuntimeException('Trial 24 jam tidak tersedia untuk akun ini.');
        }

        return DB::transaction(function () use ($userId, $plan) {
            $existing = StoreTrial::query()->where('user_id', $userId)->lockForUpdate()->first();
            if ($existing instanceof StoreTrial) {
                if (!$this->trialCanRetry($existing)) {
                    throw new RuntimeException('Trial 24 jam tidak tersedia untuk akun ini.');
                }

                // Bersihkan catatan trial basi agar unique user_id bisa dipakai ulang.
                $existing->delete();
            }

            $now = now();
            $expiresAt = (clone $now)->addDay();

            $order = StoreOrder::query()->create([
                'user_id' => $userId,
                'plan_id' => $plan->id,
                'egg_id' => $plan->egg_id,
                'type' => StoreOrder::TYPE_NEW,
                'status' => StoreOrder::STATUS_PAID,
                'gateway' => 'manual',
                'reference' => $this->newReference(),
                'amount' => 0,
                'discount' => 0,
                'tax' => 0,
                'total' => 0,
                'currency' => 'IDR',
                'duration_days' => 1,
                'wallet_amount' => 0,
                'paid_at' => $now,
                'expires_at' => $expiresAt,
                'notes' => 'Trial 24 jam',
            ]);

            StoreTrial::query()->create([
                'user_id' => $userId,
                'order_id' => $order->id,
                'used_at' => $now,
                'expires_at' => $expiresAt,
            ]);

            dispatch(new ProvisionStoreOrder($order->id))->onQueue('high');

            return $order;
        });
    }

    /**
     * Buat referensi unik trial.
     */
    private function newReference(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $reference = 'FAZ-T' . Str::upper(Str::random(10));
            if (!StoreOrder::query()->where('reference', $reference)->exists()) {
                return $reference;
            }
        }

        return 'FAZ-T' . Str::upper(Str::random(16));
    }
}
