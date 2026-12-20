@extends('store.layout')

@section('title', 'Pusat Bantuan')

@section('content')
    <nav aria-label="Breadcrumb" class="mb-6 text-xs text-stone-500">
        <a href="/pricing" class="hover:text-brand-300">Paket &amp; Harga</a>
        <span class="mx-2">/</span>
        <span class="text-stone-400">Bantuan</span>
    </nav>

    <div class="mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-400">Pusat bantuan FazzLab</p>
        <h1 class="mt-3 text-3xl font-extrabold">Butuh bantuan?</h1>
        <p class="mt-3 max-w-2xl text-sm text-stone-400">Panduan singkat untuk membuat server, memperpanjang masa aktif, memasang domain, dan mengatasi kendala pembayaran.</p>
    </div>

    @if ($articles->isEmpty())
        <div class="fs-card p-10 text-center">
            <p class="text-lg font-semibold">Belum ada panduan tersedia.</p>
            <p class="mt-2 text-sm text-stone-400">Silakan buat tiket bantuan jika Anda memerlukan informasi.</p>
            <a href="/tickets" class="fs-button mt-5 inline-block">Buat Tiket</a>
        </div>
    @else
        <div class="space-y-9">
            @foreach ($articles as $category => $items)
                <section>
                    <h2 class="mb-4 text-lg font-bold text-brand-300">{{ $category }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($items as $article)
                            <a href="{{ route('store.help.show', $article) }}" class="fs-card block p-5 transition-colors hover:border-brand-400/60">
                                <p class="font-semibold text-stone-200">{{ $article->title }}</p>
                                <p class="mt-2 text-sm text-stone-500">{{ $article->category }} · {{ (int) $article->views }} kali dibaca</p>
                                <span class="mt-3 inline-block text-sm text-brand-300">Baca panduan →</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif

    <div class="fs-card mt-10 p-6 text-sm text-stone-400">
        <p class="font-semibold text-brand-300">Tidak menemukan jawaban?</p>
        <p class="mt-2">Kirim tiket bantuan dan sertakan kode pesanan agar tim kami dapat membantu lebih cepat.</p>
        <a href="/tickets" class="fs-button-secondary mt-4 inline-block">Buat Tiket Bantuan</a>
    </div>
@endsection
