@extends('store.layout')

@section('title', 'Giveaway')

@section('content')
    <div class="mb-7 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-400">Program FazzLab</p>
            <h1 class="mt-1 text-2xl font-bold">Giveaway Server</h1>
            <p class="mt-1 max-w-2xl text-sm text-stone-400">
                Ikuti undian berhadiah server gratis. Daftar sebelum waktu tutup, lalu pemenang dipilih acak dan otomatis mendapatkan server.
            </p>
        </div>
        <a href="/pricing" class="fs-button-secondary">Lihat Paket</a>
    </div>

    @if ($giveaways->isEmpty())
        <div class="fs-card p-10 text-center">
            <p class="text-lg font-semibold">Belum ada giveaway aktif.</p>
            <p class="mt-2 text-sm text-stone-400">Pantau halaman ini dan media sosial FazzLab untuk undian berikutnya.</p>
            <a href="/pricing" class="fs-button mt-5 inline-block">Lihat Harga Paket</a>
        </div>
    @else
        <div class="grid gap-5 md:grid-cols-2">
            @foreach ($giveaways as $giveaway)
                @php
                    $joined = in_array((int) $giveaway->id, $myEntries, true);
                    $won = in_array((int) $giveaway->id, $myWins, true);
                    $plan = $giveaway->plan;
                @endphp
                <article class="fs-card flex h-full flex-col p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-widest text-brand-400">{{ $giveaway->statusLabel() }}</p>
                            <h2 class="mt-1 text-xl font-bold">{{ $giveaway->title }}</h2>
                        </div>
                        <span class="whitespace-nowrap rounded-full border border-brand-500/30 bg-brand-500/10 px-3 py-1 text-xs text-brand-300">
                            {{ $giveaway->winner_count }} pemenang
                        </span>
                    </div>

                    <p class="mt-3 line-clamp-3 text-sm text-stone-400">{{ $giveaway->description ?: 'Hadiah server dari FazzLab.' }}</p>

                    <dl class="mt-5 grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-lg border border-brand-500/15 bg-ink-900/50 p-3">
                            <dt class="text-xs text-stone-500">Paket hadiah</dt>
                            <dd class="mt-1 font-semibold text-brand-300">{{ $plan?->name ?? '-' }}</dd>
                        </div>
                        <div class="rounded-lg border border-brand-500/15 bg-ink-900/50 p-3">
                            <dt class="text-xs text-stone-500">Masa aktif</dt>
                            <dd class="mt-1 font-semibold">{{ $giveaway->prizeDays() }} hari</dd>
                        </div>
                        <div class="rounded-lg border border-brand-500/15 bg-ink-900/50 p-3">
                            <dt class="text-xs text-stone-500">Peserta</dt>
                            <dd class="mt-1 font-semibold">{{ $giveaway->entries_count }} akun</dd>
                        </div>
                        <div class="rounded-lg border border-brand-500/15 bg-ink-900/50 p-3">
                            <dt class="text-xs text-stone-500">Pendaftaran ditutup</dt>
                            <dd class="mt-1 font-semibold">{{ $giveaway->closes_at?->format('d M Y H:i') ?? '-' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        @if ($won)
                            <span class="rounded-full bg-green-500/15 px-3 py-1 text-xs font-semibold text-green-300">Kamu pemenang</span>
                        @elseif ($joined)
                            <span class="rounded-full bg-brand-500/15 px-3 py-1 text-xs font-semibold text-brand-300">Sudah terdaftar</span>
                        @elseif ($giveaway->isOpen())
                            <span class="rounded-full bg-brand-500/10 px-3 py-1 text-xs text-brand-300" data-countdown="{{ $giveaway->closes_at?->toIso8601String() }}">Menghitung sisa waktu…</span>
                        @elseif ($giveaway->isUpcoming())
                            <span class="rounded-full bg-brand-500/10 px-3 py-1 text-xs text-brand-300">Dibuka {{ $giveaway->opens_at?->format('d M H:i') }}</span>
                        @else
                            <span class="rounded-full bg-stone-500/15 px-3 py-1 text-xs text-stone-300">{{ $giveaway->isDrawn() ? 'Sudah diundi' : 'Pendaftaran ditutup' }}</span>
                        @endif
                    </div>

                    <div class="mt-auto pt-5">
                        <a href="{{ route('giveaway.show', $giveaway) }}" class="fs-button block text-sm">
                            {{ $giveaway->isDrawn() ? 'Lihat Pemenang' : 'Lihat Detail & Ikut' }}
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <script>
        (function () {
            function tick() {
                document.querySelectorAll('[data-countdown]').forEach(function (node) {
                    var target = new Date(node.getAttribute('data-countdown')).getTime();
                    var diff = target - Date.now();
                    if (isNaN(target) || diff <= 0) {
                        node.textContent = 'Pendaftaran ditutup';
                        return;
                    }
                    var hours = Math.floor(diff / 3600000);
                    var minutes = Math.floor((diff % 3600000) / 60000);
                    var seconds = Math.floor((diff % 60000) / 1000);
                    node.textContent = 'Sisa ' + hours + 'j ' + minutes + 'm ' + seconds + 'd';
                });
            }
            tick();
            setInterval(tick, 1000);
        })();
    </script>
@endsection
