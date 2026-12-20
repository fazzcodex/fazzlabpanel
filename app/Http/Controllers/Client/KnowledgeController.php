<?php

namespace Pterodactyl\Http\Controllers\Client;

use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\StoreKnowledgeArticle;

class KnowledgeController extends Controller
{
    /**
     * Daftar panduan toko yang aktif, dikelompokkan per kategori.
     */
    public function index(): View
    {
        $articles = StoreKnowledgeArticle::query()
            ->where('active', true)
            ->orderBy('category')
            ->orderBy('title')
            ->get()
            ->groupBy('category');

        return view('store.knowledge.index', [
            'articles' => $articles,
        ]);
    }

    /**
     * Baca satu artikel beserta artikel terkait.
     */
    public function show(StoreKnowledgeArticle $article): View
    {
        abort_unless((bool) $article->active, 404, 'Artikel bantuan tidak ditemukan.');

        $article->increment('views');
        $article->refresh();

        $related = StoreKnowledgeArticle::query()
            ->where('active', true)
            ->where('category', $article->category)
            ->where('id', '!=', $article->id)
            ->orderBy('title')
            ->limit(4)
            ->get();

        return view('store.knowledge.show', [
            'article' => $article,
            'related' => $related,
        ]);
    }
}
