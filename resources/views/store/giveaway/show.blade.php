@extends('store.layout')

@section('title', $giveaway->title)

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('giveaway.index') }}" class="text-sm font-semibold text-brand-300 hover:text-brand-400">&larr; Semua Giveaway</a>
        <span class="rounded-full border border-brand-500/30 bg-brand-500/10 px-3 py-1 text-xs text-brand-300">{{ $giveaway->statusLabel() }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
        <div class="space-y-6">
            <section class="fs-card p-7">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-400">Giveaway FazzLab</p>
                <h1 class="mt-2 text-3xl font-extrabold">{{ $giveaway->title }}</h1>
                <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-stone-300">{{ $giveaway->description ?: 'Ikuti undian dan menangkan server dari FazzLab.' }}</p>

                <dl class="mt-6 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-brand-500/20 bg-ink-900/50 p-4">
                        <dt class="text-xs uppercase tracking-wide text-stone-500">Paket hadiah</dt>
                        <dd class="mt-1 text-lg font-bold text-brand-300">{{ $giveaway->plan?->name ?? '-' }}</dd>
                    </div>
                    <div class="rounded-xl border border-brand-500/20 bg-ink-900/50 p-4">
                        <dt class="text-xs uppercase tracking-wide text-stone-500">Masa aktif server</dt>
                        <dd class="mt-1 text-lg font-bold">{{ $giveaway->prizeDays() }} hari</dd>
                    </div>
                    <div class="rounded-xl border border-brand-500/20 bg-ink-900/50 p-4">
                        <dt class="text-xs uppercase tracking-wide text-stone-500">Jumlah pemenang</dt>
                        <dd class="mt-1 text-lg font-bold">{{ $giveaway->winner_count }} akun</dd>
                    </div>
                    <div class="rounded-xl border border-brand-500/20 bg-ink-900/50 p-4">
                        <dt class="text-xs uppercase tracking-wide text-stone-500">Total peserta</dt>
                        <dd class="mt-1 text-lg font-bold">{{ $entriesCount }} akun</dd>
                    </div>
                </dl>

                @if ($giveaway->plan)
                    <div class="mt-5 rounded-xl border border-brand-500/20 bg-ink-900/50 p-4">
                        <p class="text-xs uppercase tracking-wide text-stone-500">Spesifikasi server</p>
                        <div class="mt-2 grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
                            <div><span class="text-stone-500">CPU</span><br><strong>{{ $giveaway->plan->cpu }}%</strong></div>
                            <div><span class="text-stone-500">RAM</span><br><strong>{{ $giveaway->plan->memory }} MB</strong></div>
                            <div><span class="text-stone-500">Disk</span><br><strong>{{ $giveaway->plan->disk }} MB</strong></div>
                            <div><span class="text-stone-500">Backup</span><br><strong>{{ $giveaway->plan->backups }}</strong></div>
                        </div>
                    </div>
                @endif
            </section>

            <section class="fs-card p-7">
                <h2 class="text-lg font-bold">Pemenang</h2>
                @if ($giveaway->isDrawn())
                    @if ($giveaway->winners->isEmpty())
                        <p class="mt-3 text-sm text-stone-400">Undian sudah dilakukan, tetapi tidak ada peserta yang terdaftar.</p>
                    @else
                        <ul class="mt-4 divide-y divide-brand-500/10">
                            @foreach ($giveaway->winners as $winner)
                                @php
                                    $name = $winner->user?->username ?? 'pengguna';
                                    $masked = mb_strlen($name) > 3
                                        ? mb_substr($name, 0, 3) . str_repeat('*', max(1, mb_strlen($name) - 3))
                                        : $name;
                                @endphp
                                <li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                                    <span class="font-semibold text-brand-300">{{ $masked }}</span>
                                    <span class="text-stone-400">{{ $winner->server ? 'Server sudah dibuat' : 'Server sedang diproses' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <p class="mt-3 text-sm text-stone-400">Pemenang akan diumumkan otomatis setelah pendaftaran ditutup dan undian dijalankan.</p>
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            <section class="fs-card p-6">
                <h2 class="text-lg font-bold">Ikut Giveaway</h2>
                <p class="mt-2 text-sm text-stone-400">
                    Pendaftaran ditutup pada
                    <strong class="text-stone-200">{{ $giveaway->closes_at?->format('d M Y H:i') ?? '-' }}</strong>.
                </p>
                @if ($giveaway->isOpen())
                    <p class="mt-2 rounded-lg border border-brand-500/20 bg-ink-900/50 p-3 text-sm text-brand-300" data-countdown="{{ $giveaway->closes_at?->toIso8601String() }}">
                        Menghitung sisa waktu…
                    </p>
                @endif

                @if ($winner)
                    <div class="mt-5 rounded-xl border border-green-500/30 bg-green-500/10 p-4 text-sm text-green-200">
                        <p class="font-bold">Selamat, kamu menang!</p>
                        <p class="mt-1">Server hadiah sedang dibuat otomatis. Cek halaman Pesanan Saya bila server belum muncul dalam beberapa menit.</p>
                        <a href="{{ route('store.orders') }}" class="mt-3 inline-block font-semibold text-green-100 underline">Buka Pesanan Saya</a>
                    </div>
                @elseif ($joined)
                    <div class="mt-5 rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-brand-200">
                        <p class="font-bold">Kamu sudah terdaftar.</p>
                        <p class="mt-1">Tidak perlu mendaftar ulang. Tunggu pengumuman pemenang setelah pendaftaran ditutup.</p>
                    </div>
                @elseif ($giveaway->isUpcoming())
                    <div class="fs-alert-warning mt-5 text-sm">
                        Pendaftaran dibuka pada <strong>{{ $giveaway->opens_at?->format('d M Y H:i') }}</strong>. Kembali lagi saat waktu tersebut.
                    </div>
                @elseif ($giveaway->isOpen())
                    @auth
                        @if ($requiresVerification && Auth::user()->email_verified_at === null)
                            <div class="fs-alert-warning mt-5 text-sm">
                                Verifikasi email terlebih dahulu sebelum mengikuti giveaway.
                                <a href="{{ route('register.notice') }}" class="font-semibold text-brand-300 underline">Kirim ulang verifikasi</a>
                            </div>
                        @else
                            <form method="POST" action="{{ route('giveaway.enter', $giveaway) }}" class="mt-5">
                                @csrf
                                @include('partials.turnstile')
                                <button type="submit" class="fs-button w-full">Daftar Sekarang</button>
                                <p class="mt-3 text-xs text-stone-500">Satu akun hanya bisa terdaftar satu kali. Pemenang dipilih acak dan akan dibuatkan server otomatis.</p>
                            </form>
                        @endif
                    @else
                        <div class="mt-5 space-y-3">
                            <a href="/auth/login" class="fs-button block w-full">Masuk untuk Ikut</a>
                            <a href="/register" class="fs-button-secondary block w-full">Buat Akun</a>
                        </div>
                    @endauth
                @else
                    <div class="fs-alert-warning mt-5 text-sm">
                        {{ $giveaway->isDrawn()
                            ? 'Giveaway ini sudah diundi. Daftar pemenang dapat dilihat di bagian pemenang.'
                            : 'Pendaftaran untuk giveaway ini sudah ditutup dan menunggu pengundian.' }}
                    </div>
                @endif
            </section>

            <section class="fs-card p-6">
                <h2 class="text-lg font-bold">Ketentuan</h2>
                <ul class="mt-3 space-y-2 text-sm text-stone-400">
                    <li>&bull; Satu akun hanya boleh mendaftar satu kali.</li>
                    <li>&bull; Email harus terverifikasi bila verifikasi diaktifkan.</li>
                    <li>&bull; Pemenang dipilih acak oleh sistem.</li>
                    <li>&bull; Server dibuat otomatis setelah undian; proses provisioning bisa memakan waktu.</li>
                    <li>&bull; Keputusan admin dan hasil undian bersifat final.</li>
                </ul>
            </section>
        </aside>
    </div>

    <script>
        (function () {
            var node = document.querySelector('[data-countdown]');
            if (!node) {
                return;
            }
            function tick() {
                var target = new Date(node.getAttribute('data-countdown')).getTime();
                var diff = target - Date.now();
                if (isNaN(target) || diff <= 0) {
                    node.textContent = 'Pendaftaran ditutup';
                    return;
                }
                var hours = Math.floor(diff / 3600000);
                var minutes = Math.floor((diff % 3600000) / 60000);
                var seconds = Math.floor((diff % 60000) / 1000);
                node.textContent = 'Sisa ' + hours + ' jam ' + minutes + ' menit ' + seconds + ' detik';
            }
            tick();
            setInterval(tick, 1000);
        })();
    </script>
@endsection
