<?php

namespace Pterodactyl\Services\Store;

use Throwable;
use RuntimeException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Jobs\ProvisionStoreOrder;
use Pterodactyl\Models\Giveaway;
use Pterodactyl\Models\GiveawayEntry;
use Pterodactyl\Models\GiveawayWinner;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\User;

/**
 * Alur giveaway metode undian (raffle).
 *
 * - Peserta mendaftar satu kali per giveaway.
 * - Pendaftaran ditutup pada closes_at.
 * - Pemenang dipilih acak dan langsung dibuatkan pesanan server senilai nol,
 *   lalu diproses oleh ProvisionStoreOrder seperti pesanan toko biasa.
 */
class GiveawayService
{
    /**
     * Daftarkan pengguna ke giveaway.
     */
    public function enter(Giveaway $giveaway, User $user): GiveawayEntry
    {
        $this->assertCanEnter($giveaway, $user);

        return DB::transaction(function () use ($giveaway, $user) {
            $locked = Giveaway::query()->whereKey($giveaway->id)->lockForUpdate()->first();

            if (!$locked instanceof Giveaway || !$locked->isOpen()) {
                throw ValidationException::withMessages([
                    'giveaway' => 'Pendaftaran giveaway ini sudah ditutup.',
                ]);
            }

            if ($locked->entries()->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages([
                    'giveaway' => 'Kamu sudah terdaftar di giveaway ini.',
                ]);
            }

            return $locked->entries()->create(['user_id' => $user->id]);
        });
    }

    /**
     * Tutup pendaftaran dan undi pemenang secara acak.
     *
     * @return array{status: string, created?: array<int, array{order: int, user: int, winner: int}>}
     */
    public function draw(Giveaway $giveaway, bool $force = false): array
    {
        $created = [];

        $result = DB::transaction(function () use ($giveaway, $force, &$created) {
            $locked = Giveaway::query()
                ->with('plan')
                ->whereKey($giveaway->id)
                ->lockForUpdate()
                ->first();

            if (!$locked instanceof Giveaway) {
                return ['status' => 'missing'];
            }

            if (in_array($locked->status, [Giveaway::STATUS_DRAWN, Giveaway::STATUS_CANCELLED], true)) {
                return ['status' => 'already'];
            }

            if (!$force && ($locked->closes_at === null || $locked->closes_at->isFuture())) {
                return ['status' => 'not_due'];
            }

            if (!$locked->plan instanceof StorePlan) {
                throw new RuntimeException('Paket hadiah giveaway tidak ditemukan.');
            }

            $winners = $locked->entries()
                ->inRandomOrder()
                ->limit(max(1, (int) $locked->winner_count))
                ->get();

            $locked->forceFill([
                'status' => Giveaway::STATUS_DRAWN,
                'drawn_at' => now(),
            ])->save();

            if ($winners->isEmpty()) {
                return ['status' => 'no_entries'];
            }

            foreach ($winners as $entry) {
                $winner = GiveawayWinner::query()->firstOrCreate(
                    ['giveaway_id' => $locked->id, 'user_id' => $entry->user_id],
                    ['entry_id' => $entry->id]
                );

                $order = $this->createPrizeOrder($locked, (int) $entry->user_id);
                $winner->forceFill(['order_id' => $order->id])->save();

                $created[] = [
                    'order' => $order->id,
                    'user' => (int) $entry->user_id,
                    'winner' => $winner->id,
                ];
            }

            return ['status' => 'drawn'];
        });

        if (($result['status'] ?? '') === 'drawn') {
            foreach ($created as $row) {
                try {
                    dispatch(new ProvisionStoreOrder((int) $row['order']))->onQueue('high');
                } catch (Throwable $exception) {
                    report($exception);
                    Log::warning('Gagal mengantrekan provisioning hadiah giveaway.', [
                        'order_id' => $row['order'],
                        'giveaway_id' => $giveaway->id,
                    ]);
                }

                $this->notifyWinner($giveaway, (int) $row['user']);
            }
        }

        return $result + ['created' => $created];
    }

    /**
     * Pastikan pengguna memenuhi syarat sebelum mendaftar.
     */
    private function assertCanEnter(Giveaway $giveaway, User $user): void
    {
        if (!$giveaway->isOpen()) {
            throw ValidationException::withMessages([
                'giveaway' => 'Pendaftaran giveaway ini sudah ditutup.',
            ]);
        }

        if ($this->requiresVerifiedEmail() && empty($user->email_verified_at)) {
            throw ValidationException::withMessages([
                'giveaway' => 'Verifikasi email terlebih dahulu sebelum mengikuti giveaway.',
            ]);
        }
    }

    /**
     * Buat pesanan server gratis untuk pemenang.
     */
    private function createPrizeOrder(Giveaway $giveaway, int $userId): StoreOrder
    {
        $plan = $giveaway->plan;
        if (!$plan instanceof StorePlan) {
            throw new RuntimeException('Paket hadiah giveaway tidak ditemukan.');
        }

        $days = max(1, (int) ($plan->duration_days ?: 30));
        $now = now();
        $serverName = Str::limit('Giveaway - ' . $plan->name, 180, '');
        $description = Str::limit(
            'Pemenang giveaway ' . str_replace(["\r", "\n"], ' ', (string) $giveaway->title),
            180,
            ''
        );

        return StoreOrder::query()->create([
            'user_id' => $userId,
            'plan_id' => $plan->id,
            'egg_id' => $plan->egg_id,
            'type' => StoreOrder::TYPE_NEW,
            'status' => StoreOrder::STATUS_PAID,
            'gateway' => 'giveaway',
            'reference' => $this->newReference(),
            'amount' => 0,
            'discount' => 0,
            'tax' => 0,
            'total' => 0,
            'currency' => 'IDR',
            'duration_days' => $days,
            'wallet_amount' => 0,
            'paid_at' => $now,
            'expires_at' => $now->copy()->addDays($days),
            'notes' => "Nama server: {$serverName}\nDeskripsi: {$description}\nGiveaway #{$giveaway->id}",
        ]);
    }

    /**
     * Kirim kabar kemenangan lewat email/WhatsApp tanpa menggagalkan undian.
     */
    private function notifyWinner(Giveaway $giveaway, int $userId): void
    {
        try {
            $user = User::query()->find($userId);
            if (!$user instanceof User) {
                return;
            }

            $plan = $giveaway->plan;
            $prize = $plan?->name ?? 'server';
            $days = $giveaway->prizeDays();

            $message = "Selamat! Kamu memenangkan giveaway \"{$giveaway->title}\".\n\n"
                . "Hadiah: paket {$prize} selama {$days} hari.\n"
                . "Server akan dibuat otomatis dan muncul di dashboard. "
                . 'Jika belum muncul dalam beberapa menit, buka halaman Pesanan Saya atau hubungi admin.';

            app(CustomerNotificationService::class)->notifyUser(
                $user,
                'giveaway_win',
                'Selamat, kamu menang giveaway!',
                $message
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Apakah verifikasi email diwajibkan oleh pengaturan toko.
     */
    private function requiresVerifiedEmail(): bool
    {
        try {
            return filter_var(StoreSetting::value('require_email_verification', true), FILTER_VALIDATE_BOOLEAN);
        } catch (Throwable) {
            return true;
        }
    }

    /**
     * Referensi unik untuk pesanan hadiah.
     */
    private function newReference(): string
    {
        do {
            $reference = 'FAZ-G' . Str::upper(Str::random(10));
        } while (StoreOrder::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
