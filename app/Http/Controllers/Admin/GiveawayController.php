<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Throwable;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\Giveaway;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Services\Store\GiveawayService;

/**
 * Pengelolaan giveaway (undian) dari panel admin.
 *
 * Admin membuat giveaway dari paket toko, menetapkan kapan pendaftaran
 * ditutup, lalu pemenang dipilih acak oleh scheduler atau tombol "Undi".
 */
class GiveawayController extends Controller
{
    public function __construct(private GiveawayService $service)
    {
    }

    public function index(): View
    {
        $giveaways = Giveaway::query()
            ->with('plan')
            ->withCount(['entries', 'winners'])
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.store.giveaways.index', [
            'giveaways' => $giveaways,
        ]);
    }

    public function create(): View
    {
        return view('admin.store.giveaways.form', [
            'giveaway' => new Giveaway(),
            'plans' => $this->plans(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $giveaway = Giveaway::query()->create($data + [
            'slug' => $this->uniqueSlug($data['title']),
            'created_by' => $request->user()?->id,
        ]);

        return redirect()->route('admin.store.giveaways.show', $giveaway)
            ->with('success', 'Giveaway berhasil dibuat.');
    }

    public function show(Giveaway $giveaway): View
    {
        $giveaway->load([
            'plan',
            'creator',
            'winners.user',
            'winners.order',
            'winners.server',
        ]);

        return view('admin.store.giveaways.show', [
            'giveaway' => $giveaway,
            'entries' => $giveaway->entries()->with('user')->latest()->paginate(50),
            'entriesCount' => $giveaway->entries()->count(),
        ]);
    }

    public function edit(Giveaway $giveaway): View
    {
        return view('admin.store.giveaways.form', [
            'giveaway' => $giveaway,
            'plans' => $this->plans(),
        ]);
    }

    public function update(Request $request, Giveaway $giveaway): RedirectResponse
    {
        $data = $this->validated($request, $giveaway);
        $giveaway->fill($data)->save();

        return redirect()->route('admin.store.giveaways.show', $giveaway)
            ->with('success', 'Giveaway berhasil diperbarui.');
    }

    public function draw(Giveaway $giveaway): RedirectResponse
    {
        if ($giveaway->status !== Giveaway::STATUS_OPEN) {
            return redirect()->route('admin.store.giveaways.show', $giveaway)
                ->with('info', 'Aktifkan giveaway terlebih dahulu sebelum mengundi pemenang.');
        }

        if ($giveaway->opens_at !== null && $giveaway->opens_at->isFuture()) {
            return redirect()->route('admin.store.giveaways.show', $giveaway)
                ->with('info', 'Pendaftaran giveaway ini belum dibuka, jadi belum bisa diundi.');
        }

        try {
            $result = $this->service->draw($giveaway, true);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('admin.store.giveaways.show', $giveaway)
                ->with('danger', 'Undian gagal diproses. Periksa paket hadiah lalu coba lagi.');
        }

        $status = $result['status'] ?? 'unknown';

        if ($status === 'drawn') {
            $count = count($result['created'] ?? []);

            return redirect()->route('admin.store.giveaways.show', $giveaway)
                ->with('success', $count > 0
                    ? "Undian selesai. {$count} pemenang dibuatkan server otomatis."
                    : 'Undian selesai, tetapi tidak ada peserta yang bisa menang.');
        }

        $messages = [
            'already' => 'Giveaway ini sudah pernah diundi atau dibatalkan.',
            'no_entries' => 'Belum ada peserta yang terdaftar, jadi tidak ada pemenang.',
            'missing' => 'Giveaway tidak ditemukan.',
        ];

        return redirect()->route('admin.store.giveaways.show', $giveaway)
            ->with('info', $messages[$status] ?? 'Undian belum dapat dijalankan.');
    }

    public function cancel(Giveaway $giveaway): RedirectResponse
    {
        if ($giveaway->isDrawn()) {
            return redirect()->route('admin.store.giveaways.show', $giveaway)
                ->with('danger', 'Giveaway yang sudah diundi tidak dapat dibatalkan.');
        }

        $giveaway->forceFill(['status' => Giveaway::STATUS_CANCELLED])->save();

        return redirect()->route('admin.store.giveaways.show', $giveaway)
            ->with('success', 'Giveaway dibatalkan dan pendaftaran ditutup.');
    }

    public function destroy(Giveaway $giveaway): RedirectResponse
    {
        if ($giveaway->winners()->exists()) {
            return redirect()->route('admin.store.giveaways.show', $giveaway)
                ->with('danger', 'Giveaway yang sudah memiliki pemenang tidak dapat dihapus.');
        }

        $giveaway->delete();

        return redirect()->route('admin.store.giveaways.index')
            ->with('success', 'Giveaway berhasil dihapus.');
    }

    /**
     * Validasi data giveaway yang dipakai untuk membuat dan mengubah.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Giveaway $giveaway = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:4000'],
            'plan_id' => ['required', 'integer', 'exists:store_plans,id'],
            'winner_count' => ['required', 'integer', 'min:1', 'max:50'],
            'status' => ['required', 'string', Rule::in([Giveaway::STATUS_DRAFT, Giveaway::STATUS_OPEN])],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['required', 'date'],
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'exists' => 'Paket hadiah yang dipilih tidak ditemukan.',
            'integer' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'date' => ':attribute harus berupa tanggal yang valid.',
        ], [
            'title' => 'judul',
            'description' => 'deskripsi',
            'plan_id' => 'paket hadiah',
            'winner_count' => 'jumlah pemenang',
            'status' => 'status',
            'opens_at' => 'waktu buka',
            'closes_at' => 'waktu tutup',
        ]);

        $opensAt = !empty($data['opens_at']) ? strtotime((string) $data['opens_at']) : null;
        $closesAt = strtotime((string) $data['closes_at']);

        if ($opensAt !== null && $closesAt !== false && $opensAt >= $closesAt) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'closes_at' => 'Waktu tutup harus setelah waktu buka.',
            ]);
        }

        if ($giveaway !== null && $giveaway->isDrawn() && $data['status'] !== Giveaway::STATUS_DRAWN) {
            $data['status'] = Giveaway::STATUS_DRAWN;
        }

        return $data;
    }

    /**
     * Paket toko yang bisa dijadikan hadiah.
     */
    private function plans()
    {
        return StorePlan::query()
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Slug unik untuk URL publik giveaway.
     */
    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'giveaway';
        $slug = $base;
        $counter = 2;

        while (Giveaway::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
