@extends('store.layout')

@section('title', 'Harga Paket Server')

@section('content')
    <div class="mb-10 text-center">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-400">Paket server FazzLab</p>
        <h1 class="mt-3 text-3xl font-extrabold leading-tight sm:text-4xl">Server mulai Rp3.000/bulan</h1>
        <p class="mx-auto mt-3 max-w-2xl text-sm text-stone-400">
            Pilih paket game &amp; aplikasi server atau Debian container sesuai kebutuhan. Bayar bulanan, server aktif otomatis, tanpa ribet.
        </p>
    </div>

    @if (!empty($settings['announcement']))
        <div class="fs-alert-success mb-8 text-sm">{{ $settings['announcement'] }}</div>
    @endif

    <div class="fs-card mb-8 flex flex-wrap items-center justify-between gap-4 p-5">
        <div>
            <p class="text-sm font-semibold text-brand-300">Butuh spesifikasi khusus?</p>
            <p class="mt-1 text-sm text-stone-400">Rakit server sendiri: pilih CPU, RAM, dan disk, lalu lihat harganya langsung. Egg VPS memiliki harga premium.</p>
        </div>
        @auth
            <a href="{{ route('marketplace.index') }}" class="fs-button text-sm">Rakit Server Sendiri</a>
        @else
            <a href="/register" class="fs-button text-sm">Daftar untuk Merakit</a>
        @endauth
    </div>

    @if ($trialEnabled && $trialAvailable && $plans->isNotEmpty() && \Illuminate\Support\Facades\Route::has('store.trial.start'))
        <div class="fs-card mb-8 flex flex-wrap items-center justify-between gap-4 p-5">
            <div>
                <p class="text-sm font-semibold text-brand-300">Coba gratis dulu</p>
                <p class="mt-1 text-sm text-stone-400">Trial 24 jam sekali per akun. Server otomatis aktif tanpa pembayaran.</p>
            </div>
            <form method="POST" action="{{ route('store.trial.start', $plans->first()) }}">
                @csrf
                <button type="submit" class="fs-button text-sm">Mulai Trial 24 Jam</button>
            </form>
        </div>
    @endif

    @if (!empty($recommendation) && !empty($recommendation['plan']))
        <div class="fs-card mb-8 flex flex-wrap items-center justify-between gap-4 p-5">
            <div>
                <p class="text-sm font-semibold text-brand-300">Rekomendasi untuk kamu</p>
                <p class="mt-1 text-sm text-stone-400">{{ $recommendation['reason'] }}</p>
            </div>
            <a href="{{ route('store.checkout', $recommendation['plan']) }}" class="fs-button text-sm">Lihat {{ $recommendation['plan']->name }}</a>
        </div>
    @endif

    @if ($plans->isEmpty())
        <div class="fs-card p-10 text-center">
            <p class="text-lg font-semibold">Belum ada paket tersedia.</p>
            <p class="mt-2 text-sm text-stone-400">Silakan cek lagi nanti atau hubungi admin untuk informasi paket.</p>
        </div>
    @else
        @foreach ($catalog as $section)
            @if (!empty($section['plans']))
                <div class="mb-10">
                    <div class="mb-5">
                        <h2 class="text-2xl font-extrabold tracking-tight text-brand-300">{{ $section['title'] }}</h2>
                        <p class="mt-2 max-w-3xl text-sm text-stone-400">{{ $section['subtitle'] }}</p>
                        @if (!empty($section['note']))
                            <p class="mt-2 inline-block border border-brand-500/40 px-2 py-1 text-xs font-bold text-brand-200">{{ $section['note'] }}</p>
                        @endif
                    </div>
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($section['plans'] as $plan)
                            <div class="fs-card flex flex-col p-6">
                                <h3 class="text-xl font-bold text-brand-300">{{ $plan->name }}</h3>
                                <p class="mt-2 min-h-12 text-sm text-stone-400">{{ $plan->description ?: 'Paket server siap pakai untuk kebutuhan Anda.' }}</p>

                                <div class="my-5">
                                    <span class="text-3xl font-extrabold">Rp{{ number_format((float) $plan->price, 0, ',', '.') }}</span>
                                    <span class="text-sm text-stone-400">/ {{ (int) $plan->duration_days }} hari</span>
                                </div>

                                <ul class="mb-6 space-y-2 text-sm text-stone-300">
                                    <li>CPU: <strong>{{ $plan->cpu }}%</strong></li>
                                    <li>RAM: <strong>{{ $plan->memory }} MB</strong></li>
                                    <li>Disk: <strong>{{ number_format((int) $plan->disk / 1024, 0, ',', '.') }} GB</strong></li>
                                    <li>Backup: <strong>{{ $plan->backups }}</strong></li>
                                    <li>Database: <strong>{{ $plan->databases }}</strong></li>
                                    <li>IP &amp; alokasi: <strong>{{ $plan->allocations }}</strong></li>
                                </ul>

                                <div class="mt-auto">
                                    @if (Auth::check())
                                        <a href="{{ route('store.checkout', $plan) }}" class="fs-button block">Pesan Sekarang</a>
                                    @else
                                        <a href="/register" class="fs-button block">Daftar untuk Memesan</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    @endif

    <div class="mt-12 grid gap-4 sm:grid-cols-3">
        <div class="fs-card p-5 text-sm text-stone-300">
            <p class="font-semibold text-brand-300">Subdomain otomatis</p>
            <p class="mt-1 text-stone-400">Server langsung mendapat alamat unik tanpa perlu mengatur DNS sendiri.</p>
        </div>
        <div class="fs-card p-5 text-sm text-stone-300">
            <p class="font-semibold text-brand-300">Dukungan tiket</p>
            <p class="mt-1 text-stone-400">Ada kendala? Kirim tiket dan tim FazzLab akan membantu Anda.</p>
        </div>
        <div class="fs-card p-5 text-sm text-stone-300">
            <p class="font-semibold text-brand-300">Bisa perpanjang</p>
            <p class="mt-1 text-stone-400">Perpanjang masa aktif kapan saja dari halaman pesanan Anda.</p>
        </div>
    </div>
@endsection
