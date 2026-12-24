<?php

namespace Pterodactyl\Services\Store;

use Throwable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\User;

/**
 * Poin reward dan achievement pengguna.
 *
 * Poin diberikan saat pesanan dibayar (1 poin per Rp1.000) dan achievement
 * dibuka berdasarkan pencapaian nyata (server pertama, member lama, dll).
 * Tidak pernah menyimpan data sensitif.
 */
class StoreRewardService
{
    /**
     * Poin per Rp1.000 yang dibelanjakan.
     */
    public const POINTS_PER_RUPIAH = 0.001;

    /**
     * Daftar achievement: code => [title, description, callable].
     *
     * Callable menerima User dan mengembalikan bool (terbuka atau belum).
     */
    private static function achievementDefinitions(): array
    {
        return [
            'first_server' => [
                'title' => 'Server Pertama',
                'description' => 'Membuat server pertama di FazzLab.',
                'check' => static fn (User $user): bool => Server::query()
                    ->where('owner_id', $user->id)
                    ->exists(),
            ],
            'first_order' => [
                'title' => 'Pembeli Pertama',
                'description' => 'Menyelesaikan pesanan pertama.',
                'check' => static fn (User $user): bool => StoreOrder::query()
                    ->where('user_id', $user->id)
                    ->whereIn('status', [StoreOrder::STATUS_PAID, StoreOrder::STATUS_PROVISIONED, StoreOrder::STATUS_PROCESSING])
                    ->exists(),
            ],
            'power_user' => [
                'title' => 'Power User',
                'description' => 'Memiliki 2 server aktif sekaligus.',
                'check' => static fn (User $user): bool => Server::query()
                    ->where('owner_id', $user->id)
                    ->whereNull('status')
                    ->count() >= 2,
            ],
            'supporter' => [
                'title' => 'Supporter',
                'description' => 'Total belanja lebih dari Rp50.000.',
                'check' => static fn (User $user): bool => (float) StoreOrder::query()
                    ->where('user_id', $user->id)
                    ->whereIn('status', [StoreOrder::STATUS_PAID, StoreOrder::STATUS_PROVISIONED])
                    ->sum('total') >= 50000,
            ],
            'veteran' => [
                'title' => 'Veteran',
                'description' => 'Member terdaftar lebih dari 30 hari.',
                'check' => static fn (User $user): bool => $user->created_at !== null
                    && $user->created_at->lte(now()->subDays(30)),
            ],
            'referral_star' => [
                'title' => 'Referral Star',
                'description' => 'Berhasil mengajak 1 teman memakai kode referral.',
                'check' => static function (User $user): bool {
                    try {
                        return (int) DB::table('users')->where('referred_by', $user->id)->count() >= 1;
                    } catch (Throwable) {
                        return false;
                    }
                },
            ],
        ];
    }

    /**
     * Berikan poin untuk pembayaran pesanan. Idempoten per pesanan.
     */
    public function awardForOrder(StoreOrder $order): int
    {
        $userId = (int) ($order->user_id ?? 0);
        if ($userId <= 0) {
            return 0;
        }

        $total = (float) $order->total;
        if ($total <= 0) {
            // Pesanan giveaway/trial tetap memberi poin minimal agar user baru
            // tetap merasakan program reward.
            $total = 1000;
        }

        $points = max(1, (int) floor($total * self::POINTS_PER_RUPIAH));

        // Idempoten: jangan beri poin dua kali untuk pesanan yang sama.
        $existing = DB::table('store_wallet_transactions')
            ->where('order_id', $order->id)
            ->where('type', 'reward')
            ->exists();

        if ($existing) {
            return 0;
        }

        DB::table('store_reward_points')->updateOrInsert(
            ['user_id' => $userId],
            [
                'points' => DB::raw('points + ' . $points),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return $points;
    }

    /**
     * Periksa dan buka achievement yang belum terbuka.
     *
     * @return array<int, array{code: string, title: string}> Achievement yang baru terbuka
     */
    public function checkAchievements(User $user): array
    {
        $unlocked = [];

        foreach (self::achievementDefinitions() as $code => $meta) {
            try {
                $already = DB::table('store_achievements')
                    ->where('user_id', $user->id)
                    ->where('code', $code)
                    ->exists();

                if ($already) {
                    continue;
                }

                $open = (bool) ($meta['check'])($user);
                if (!$open) {
                    continue;
                }

                DB::table('store_achievements')->insert([
                    'user_id' => $user->id,
                    'code' => $code,
                    'title' => $meta['title'],
                    'description' => $meta['description'],
                    'unlocked_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $unlocked[] = ['code' => $code, 'title' => $meta['title']];
            } catch (Throwable $exception) {
                Log::warning('Gagal memeriksa achievement pengguna.', [
                    'user_id' => $user->id,
                    'code' => $code,
                    'error' => get_class($exception),
                ]);
            }
        }

        return $unlocked;
    }

    /**
     * Statistik reward pengguna.
     *
     * @return array{points: int, achievements: array<int, array{code: string, title: string, unlocked_at: string|null}>}
     */
    public function stats(User $user): array
    {
        $points = 0;
        $achievements = [];

        try {
            $points = (int) DB::table('store_reward_points')->where('user_id', $user->id)->value('points');
        } catch (Throwable) {
            $points = 0;
        }

        try {
            $achievements = DB::table('store_achievements')
                ->where('user_id', $user->id)
                ->orderBy('unlocked_at')
                ->get(['code', 'title', 'unlocked_at'])
                ->map(fn ($row) => [
                    'code' => (string) $row->code,
                    'title' => (string) $row->title,
                    'unlocked_at' => $row->unlocked_at !== null ? substr((string) $row->unlocked_at, 0, 10) : null,
                ])
                ->all();
        } catch (Throwable) {
            $achievements = [];
        }

        return [
            'points' => $points,
            'achievements' => $achievements,
        ];
    }
}
