@extends('store.layout')

@section('title', $article->title)

@section('content')
    <nav aria-label="Breadcrumb" class="mb-6 text-xs text-stone-500">
        <a href="/pricing" class="hover:text-brand-300">Paket &amp; Harga</a>
        <span class="mx-2">/</span>
        <a href="{{ route('store.help') }}" class="hover:text-brand-300">Bantuan</a>
        <span class="mx-2">/</span>
        <span class="text-stone-400">{{ $article->category }}</span>
    </nav>

    <div class="grid gap-6 lg:grid-cols-3">
        <article class="fs-card p-6 lg:col-span-2">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-400">{{ $article->category }}</p>
            <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">{{ $article->title }}</h1>
            <p class="mt-2 text-xs text-stone-500">{{ (int) $article->views }} kali dibaca · Diperbarui {{ optional($article->updated_at)->format('d M Y') }}</p>

            <div class="kb-prose mt-7">
                {!! $article->body !!}
            </div>

            <div class="mt-8 border-t border-brand-500/15 pt-5 text-sm">
                <p class="text-stone-400">Apakah panduan ini membantu?</p>
                <p class="mt-2 text-xs text-stone-500">Jika masih ada kendala, kirim tiket dengan menyertakan kode pesanan Anda.</p>
                <a href="/tickets" class="fs-button-secondary mt-4 inline-block">Buat Tiket Bantuan</a>
            </div>
        </article>

        <aside class="space-y-6">
            <div class="fs-card p-6">
                <h2 class="text-lg font-semibold text-brand-300">Artikel terkait</h2>
                @if ($related->isEmpty())
                    <p class="mt-3 text-sm text-stone-500">Belum ada artikel lain dalam kategori ini.</p>
                @else
                    <ul class="mt-3 space-y-3 text-sm">
                        @foreach ($related as $item)
                            <li>
                                <a href="{{ route('store.help.show', $item) }}" class="text-stone-300 hover:text-brand-300">{{ $item->title }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <a href="{{ route('store.help') }}" class="fs-button-secondary mt-5 inline-block">Semua Panduan</a>
            </div>
        </aside>
    </div>

    <style>
        .kb-prose { color: #d6d3d1; font-size: 15px; line-height: 1.8; }
        .kb-prose p { margin: 0 0 14px; }
        .kb-prose ol, .kb-prose ul { margin: 0 0 16px 22px; padding: 0; }
        .kb-prose ol { list-style: decimal; }
        .kb-prose ul { list-style: disc; }
        .kb-prose li { margin-bottom: 8px; }
        .kb-prose strong { color: #fdba74; font-weight: 700; }
        .kb-prose a { color: #fb923c; text-decoration: underline; }
        .kb-prose code { background: #17100c; border: 1px solid rgba(253, 186, 116, 0.35); border-radius: 6px; padding: 2px 6px; }
    </style>
@endsection
