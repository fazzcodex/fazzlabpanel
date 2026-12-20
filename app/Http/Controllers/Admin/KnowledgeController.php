<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\StoreKnowledgeArticle;

class KnowledgeController extends Controller
{
    /**
     * Daftar artikel bantuan toko.
     */
    public function index(): View
    {
        return view('admin.store.knowledge.index', [
            'articles' => StoreKnowledgeArticle::query()
                ->orderBy('category')
                ->orderBy('title')
                ->get(),
        ]);
    }

    /**
     * Form tambah artikel baru.
     */
    public function create(): View
    {
        return view('admin.store.knowledge.form', [
            'article' => new StoreKnowledgeArticle(['active' => true]),
        ]);
    }

    /**
     * Simpan artikel baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateArticle($request);
        $data['slug'] = $this->uniqueSlug((string) $data['title']);

        StoreKnowledgeArticle::query()->create($data);

        return redirect()->route('admin.store.knowledge')
            ->with('success', 'Artikel bantuan berhasil dibuat.');
    }

    /**
     * Form sunting artikel.
     */
    public function edit(StoreKnowledgeArticle $article): View
    {
        return view('admin.store.knowledge.form', [
            'article' => $article,
        ]);
    }

    /**
     * Simpan perubahan artikel.
     */
    public function update(Request $request, StoreKnowledgeArticle $article): RedirectResponse
    {
        $data = $this->validateArticle($request);
        $data['slug'] = $this->uniqueSlug((string) $data['title'], (int) $article->id);

        $article->fill($data)->save();

        return redirect()->route('admin.store.knowledge')
            ->with('success', 'Artikel bantuan berhasil diperbarui.');
    }

    /**
     * Hapus artikel.
     */
    public function destroy(StoreKnowledgeArticle $article): RedirectResponse
    {
        $article->delete();

        return redirect()->route('admin.store.knowledge')
            ->with('success', 'Artikel bantuan berhasil dihapus.');
    }

    /**
     * Validasi isian artikel dengan pesan bahasa Indonesia.
     */
    private function validateArticle(Request $request): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:191',
            'category' => 'required|string|max:64',
            'body' => 'required|string',
            'active' => 'sometimes|boolean',
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute terlalu panjang.',
            'boolean' => ':attribute tidak valid.',
        ], [
            'title' => 'Judul',
            'category' => 'Kategori',
            'body' => 'Isi artikel',
            'active' => 'Status aktif',
        ]);

        return [
            'title' => trim((string) $validated['title']),
            'category' => trim((string) $validated['category']),
            'body' => trim((string) $validated['body']),
            'active' => (bool) ($validated['active'] ?? false),
        ];
    }

    /**
     * Buat slug unik dari judul, dengan akhiran angka bila perlu.
     */
    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'artikel';
        $slug = $base;
        $suffix = 2;

        while ($this->slugExists($slug, $ignoreId)) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }

    /**
     * Cek apakah slug sudah dipakai artikel lain.
     */
    private function slugExists(string $slug, ?int $ignoreId): bool
    {
        $query = StoreKnowledgeArticle::query()->where('slug', $slug);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
