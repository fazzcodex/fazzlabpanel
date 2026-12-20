<?php

namespace Pterodactyl\Http\Controllers\Client;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\Giveaway;
use Pterodactyl\Services\Store\GiveawayService;

/**
 * Halaman giveaway publik dan pendaftaran peserta.
 *
 * Halaman daftar/detail bisa dibuka tanpa login agar pengunjung tahu ada
 * undian. Untuk ikut serta, pengguna harus masuk dan sudah verifikasi email.
 */
class GiveawayController extends Controller
{
    public function __construct(private GiveawayService $service)
    {
    }

    public function index(): View
    {
        $giveaways = Giveaway::query()
            ->visible()
            ->with('plan')
            ->withCount('entries')
            ->orderByRaw('CASE WHEN status = ? THEN 0 WHEN status = ? THEN 1 ELSE 2 END', [
                Giveaway::STATUS_OPEN,
                Giveaway::STATUS_DRAWN,
            ])
            ->orderBy('closes_at')
            ->orderByDesc('id')
            ->get();

        return view('store.giveaway.index', [
            'giveaways' => $giveaways,
            'myEntries' => $this->myEntries($giveaways),
            'myWins' => $this->myWins($giveaways),
        ]);
    }

    public function show(Giveaway $giveaway): View
    {
        abort_unless(in_array($giveaway->status, [Giveaway::STATUS_OPEN, Giveaway::STATUS_DRAWN], true), 404);

        $giveaway->load([
            'plan',
            'winners.user',
            'winners.server',
        ]);

        $user = Auth::user();
        $entry = $user !== null
            ? $giveaway->entries()->where('user_id', $user->id)->first()
            : null;
        $winner = $user !== null
            ? $giveaway->winners()->where('user_id', $user->id)->first()
            : null;

        return view('store.giveaway.show', [
            'giveaway' => $giveaway,
            'entry' => $entry,
            'winner' => $winner,
            'entriesCount' => $giveaway->entries()->count(),
            'joined' => $entry !== null,
            'requiresVerification' => $this->requiresVerifiedEmail(),
        ]);
    }

    public function enter(Request $request, Giveaway $giveaway): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('auth.login');
        }

        try {
            $this->service->enter($giveaway, $user);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return redirect()->route('giveaway.show', $giveaway)
                ->withErrors($exception->errors());
        }

        return redirect()->route('giveaway.show', $giveaway)
            ->with('success', 'Kamu berhasil terdaftar. Tunggu pengumuman pemenang setelah pendaftaran ditutup.');
    }

    /**
     * Apakah verifikasi email diwajibkan oleh pengaturan toko.
     */
    private function requiresVerifiedEmail(): bool
    {
        try {
            return filter_var(
                \Pterodactyl\Models\StoreSetting::value('require_email_verification', true),
                FILTER_VALIDATE_BOOLEAN
            );
        } catch (\Throwable) {
            return true;
        }
    }

    /**
     * @param \Illuminate\Support\Collection<int, Giveaway> $giveaways
     * @return array<int, int>
     */
    private function myEntries($giveaways): array
    {
        $user = Auth::user();
        if ($user === null || $giveaways->isEmpty()) {
            return [];
        }

        return \Pterodactyl\Models\GiveawayEntry::query()
            ->where('user_id', $user->id)
            ->whereIn('giveaway_id', $giveaways->pluck('id'))
            ->pluck('giveaway_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param \Illuminate\Support\Collection<int, Giveaway> $giveaways
     * @return array<int, int>
     */
    private function myWins($giveaways): array
    {
        $user = Auth::user();
        if ($user === null || $giveaways->isEmpty()) {
            return [];
        }

        return \Pterodactyl\Models\GiveawayWinner::query()
            ->where('user_id', $user->id)
            ->whereIn('giveaway_id', $giveaways->pluck('id'))
            ->pluck('giveaway_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
