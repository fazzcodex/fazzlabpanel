<?php

namespace Pterodactyl\Services\Store;

use InvalidArgumentException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\StoreWallet;
use Pterodactyl\Models\StoreWalletTransaction;

class StoreWalletService
{
    /**
     * Ambil atau buat dompet pengguna.
     */
    public function wallet(int $userId): StoreWallet
    {
        return StoreWallet::query()->firstOrCreate(
            ['user_id' => $userId],
            ['balance' => 0]
        );
    }

    /**
     * Ambil saldo dompet pengguna.
     */
    public function balance(int $userId): float
    {
        return (float) $this->wallet($userId)->balance;
    }

    /**
     * Tambahkan saldo secara atomik.
     */
    public function credit(int $userId, float $amount, string $description, ?StoreOrder $order = null, string $type = 'topup'): StoreWalletTransaction
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Jumlah kredit harus lebih dari 0.');
        }

        return DB::transaction(function () use ($userId, $amount, $description, $order, $type) {
            $wallet = StoreWallet::query()->where('user_id', $userId)->lockForUpdate()->first();
            if (!$wallet instanceof StoreWallet) {
                $wallet = StoreWallet::query()->create([
                    'user_id' => $userId,
                    'balance' => 0,
                ]);
                $wallet = StoreWallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            }

            $wallet->balance = round((float) $wallet->balance + $amount, 2);
            $wallet->save();

            return StoreWalletTransaction::query()->create([
                'wallet_id' => $wallet->id,
                'order_id' => $order?->id,
                'type' => $type,
                'amount' => round($amount, 2),
                'description' => $description,
            ]);
        });
    }

    /**
     * Kurangi saldo secara atomik.
     */
    public function debit(int $userId, float $amount, string $description, ?StoreOrder $order = null): bool
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Jumlah debit harus lebih dari 0.');
        }

        return DB::transaction(function () use ($userId, $amount, $description, $order) {
            $wallet = StoreWallet::query()->where('user_id', $userId)->lockForUpdate()->first();
            if (!$wallet instanceof StoreWallet) {
                $wallet = StoreWallet::query()->create([
                    'user_id' => $userId,
                    'balance' => 0,
                ]);
                $wallet = StoreWallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            }

            $current = (float) $wallet->balance;
            if ($current < $amount) {
                return false;
            }

            $wallet->balance = round($current - $amount, 2);
            $wallet->save();

            StoreWalletTransaction::query()->create([
                'wallet_id' => $wallet->id,
                'order_id' => $order?->id,
                'type' => 'usage',
                'amount' => -round($amount, 2),
                'description' => $description,
            ]);

            return true;
        });
    }

    /**
     * Cek apakah saldo cukup.
     */
    public function canCover(int $userId, float $amount): bool
    {
        if ($amount <= 0) {
            return true;
        }

        return $this->balance($userId) >= $amount;
    }

    /**
     * Ambil riwayat transaksi terbaru.
     *
     * @return \Illuminate\Support\Collection<int, \Pterodactyl\Models\StoreWalletTransaction>
     */
    public function transactions(int $userId, int $limit = 20): Collection
    {
        $wallet = StoreWallet::query()->where('user_id', $userId)->first();
        if (!$wallet instanceof StoreWallet) {
            return collect();
        }

        return StoreWalletTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->latest('id')
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * Apakah fitur wallet aktif.
     */
    public function isEnabled(): bool
    {
        return filter_var(StoreSetting::value('wallet_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }
}
