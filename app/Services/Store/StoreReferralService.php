<?php

namespace Pterodactyl\Services\Store;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\StoreWallet;
use Pterodactyl\Models\StoreWalletTransaction;

class StoreReferralService
{
    public function __construct(private StoreWalletService $wallets)
    {
    }

    /**
     * Ambil atau buat kode referral pengguna.
     */
    public function code(int $userId): string
    {
        $user = DB::table('users')->where('id', $userId)->first(['id', 'referral_code']);
        if (!$user) {
            return '';
        }

        $code = strtoupper((string) ($user->referral_code ?? ''));
        if ($code !== '') {
            return $code;
        }

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $candidate = Str::upper(Str::random(8));
            $exists = DB::table('users')->where('referral_code', $candidate)->exists();
            if ($exists) {
                continue;
            }

            $updated = DB::table('users')
                ->where('id', $userId)
                ->where(function ($query) {
                    $query->whereNull('referral_code')->orWhere('referral_code', '');
                })
                ->update(['referral_code' => $candidate]);

            if ($updated > 0) {
                return $candidate;
            }

            $current = DB::table('users')->where('id', $userId)->value('referral_code');
            if (is_string($current) && $current !== '') {
                return strtoupper($current);
            }
        }

        $fallback = 'RF' . Str::upper(Str::random(6));
        DB::table('users')->where('id', $userId)->whereNull('referral_code')->update(['referral_code' => $fallback]);

        return strtoupper((string) DB::table('users')->where('id', $userId)->value('referral_code'));
    }

    /**
     * Terapkan kode referral milik pengguna lain.
     *
     * @return array{ok: bool, message: string}
     */
    public function apply(int $ownerId, string $code): array
    {
        if (!$this->isEnabled()) {
            return ['ok' => false, 'message' => 'Fitur referral sedang tidak aktif.'];
        }

        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return ['ok' => false, 'message' => 'Kode referral tidak valid.'];
        }

        $owner = DB::table('users')->where('id', $ownerId)->first(['id', 'referred_by', 'referral_code']);
        if (!$owner) {
            return ['ok' => false, 'message' => 'Pengguna tidak ditemukan.'];
        }

        if (!is_null($owner->referred_by)) {
            return ['ok' => false, 'message' => 'Kode referral sudah pernah dipakai.'];
        }

        $referrer = DB::table('users')->where('referral_code', $normalized)->first(['id']);
        if (!$referrer) {
            return ['ok' => false, 'message' => 'Kode referral tidak valid.'];
        }

        if ((int) $referrer->id === $ownerId) {
            return ['ok' => false, 'message' => 'Tidak boleh memakai kode sendiri.'];
        }

        $updated = DB::table('users')
            ->where('id', $ownerId)
            ->whereNull('referred_by')
            ->update(['referred_by' => $referrer->id]);

        if ($updated < 1) {
            return ['ok' => false, 'message' => 'Kode referral sudah pernah dipakai.'];
        }

        $credit = max(0, (float) StoreSetting::value('referral_credit', 2000));
        if ($credit > 0) {
            $this->wallets->credit(
                (int) $referrer->id,
                $credit,
                'Bonus referral',
                null,
                'referral'
            );
        }

        return ['ok' => true, 'message' => 'Kode referral berhasil dipakai.'];
    }

    /**
     * Statistik referral pengguna.
     *
     * @return array{code: string, referrals: int, earned: float}
     */
    public function stats(int $userId): array
    {
        $code = $this->code($userId);
        $referrals = (int) DB::table('users')->where('referred_by', $userId)->count();

        $wallet = StoreWallet::query()->where('user_id', $userId)->first(['id']);
        $earned = 0.0;
        if ($wallet instanceof StoreWallet) {
            $earned = (float) StoreWalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('type', 'referral')
                ->sum('amount');
        }

        return [
            'code' => $code,
            'referrals' => $referrals,
            'earned' => round($earned, 2),
        ];
    }

    /**
     * Apakah fitur referral aktif.
     */
    public function isEnabled(): bool
    {
        return filter_var(StoreSetting::value('referral_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }
}
