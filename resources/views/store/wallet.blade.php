@extends('store.layout')

@section('title', 'Saldo Saya')

@section('content')
    <div class="mb-7">
        <a href="/pricing" class="text-sm text-brand-300 hover:text-brand-400">← Paket &amp; Harga</a>
        <h1 class="mt-2 text-2xl font-bold">Saldo Saya</h1>
        <p class="mt-1 text-sm text-stone-400">Top up saldo, pakai kode referral, dan pantau riwayat transaksi Anda.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="fs-card p-6">
                <p class="text-sm text-stone-400">Saldo tersedia</p>
                <p class="mt-2 text-3xl font-extrabold text-brand-300">Rp{{ number_format((float) $balance, 0, ',', '.') }}</p>
                <p class="mt-2 text-xs text-stone-500">Saldo bisa dipakai untuk membayar pesanan baru di halaman checkout.</p>
            </div>

            @if (is_array($rewards ?? null))
                <div class="fs-card p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold text-brand-300">Poin reward</h2>
                            <p class="mt-1 text-xs text-stone-400">1 poin untuk setiap Rp1.000 yang dibelanjakan di FazzLab.</p>
                        </div>
                        <p class="text-3xl font-extrabold text-brand-300">{{ number_format((int) ($rewards['points'] ?? 0)) }} <span class="text-sm font-bold text-stone-400">poin</span></p>
                    </div>

                    @if (!empty($rewards['achievements']))
                        <p class="mt-5 text-sm font-semibold text-stone-300">Achievement terbuka</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($rewards['achievements'] as $achievement)
                                <span class="rounded-lg border border-brand-500/30 bg-brand-500/10 px-3 py-1.5 text-xs font-semibold text-brand-200" title="{{ $achievement['unlocked_at'] ?? '' }}">
                                    ★ {{ $achievement['title'] }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-5 text-sm text-stone-400">Belum ada achievement. Buat server pertama Anda untuk membukanya!</p>
                    @endif
                </div>
            @endif

            <div class="fs-card p-6">
                <h2 class="text-lg font-semibold text-brand-300">Top up saldo</h2>
                <form method="POST" action="{{ route('store.wallet.topup') }}" class="mt-4">
                    @csrf
                    <label for="amount" class="fs-label">Jumlah top up (Rp)</label>
                    <input id="amount" name="amount" type="number" min="1000" max="10000000" step="1000"
                        value="{{ old('amount', 10000) }}" class="fs-field" required>
                    <p class="mt-2 text-xs text-stone-400">Minimum Rp1.000 dan maksimum Rp10.000.000 per pesanan.</p>
                    <button type="submit" class="fs-button mt-4">Buat Pesanan Top Up</button>
                </form>
                <div class="mt-5 border-t border-brand-500/15 pt-4 text-sm text-stone-400">
                    <p class="font-semibold text-brand-300">Cara pembayaran</p>
                    <p class="mt-2">Setelah pesanan dibuat, transfer sesuai kode pesanan lalu klik “Saya sudah bayar”. Saldo ditambahkan setelah pembayaran diverifikasi.</p>
                    @if (!empty($settings['manual_instructions']))
                        <p class="mt-2 whitespace-pre-line">{{ $settings['manual_instructions'] }}</p>
                    @endif
                    @if (!empty($settings['manual_account']))
                        <p class="mt-2">Rekening/akun: <strong class="text-stone-300">{{ $settings['manual_account'] }}</strong></p>
                    @endif
                    @if (!empty($settings['qris_text']))
                        <p class="mt-1">QRIS: <strong class="text-stone-300">{{ $settings['qris_text'] }}</strong></p>
                    @endif
                </div>
            </div>

            @if ($referralEnabled && is_array($referral))
                <div class="fs-card p-6">
                    <h2 class="text-lg font-semibold text-brand-300">Program referral</h2>
                    <p class="mt-2 text-sm text-stone-400">Bagikan kode Anda kepada teman. Teman yang memakai kode tersebut memberi Anda bonus saldo.</p>

                    <p class="fs-label mt-4">Kode referral Anda</p>
                    <div class="flex flex-wrap items-center gap-3">
                        <code id="fs-referral-code" class="fs-code select-all font-mono text-base text-brand-300">{{ $referral['code'] }}</code>
                        <button id="fs-copy-referral" type="button" class="fs-button-secondary text-xs">Salin Kode</button>
                        <span id="fs-copy-status" class="text-xs text-stone-500" aria-live="polite"></span>
                    </div>

                    <dl class="mt-5 grid gap-3 sm:grid-cols-2 text-sm">
                        <div class="rounded-xl border border-brand-500/20 p-4">
                            <dt class="text-stone-400">Teman bergabung</dt>
                            <dd class="mt-1 text-lg font-bold">{{ (int) ($referral['stats']['referrals'] ?? 0) }}</dd>
                        </div>
                        <div class="rounded-xl border border-brand-500/20 p-4">
                            <dt class="text-stone-400">Bonus diterima</dt>
                            <dd class="mt-1 text-lg font-bold text-brand-300">Rp{{ number_format((float) ($referral['stats']['earned'] ?? 0), 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <form method="POST" action="{{ route('store.wallet.referral') }}" class="mt-5">
                        @csrf
                        <label for="referral_code" class="fs-label">Pakai kode referral teman</label>
                        <div class="flex flex-wrap gap-3">
                            <input id="referral_code" name="code" type="text" maxlength="32" class="fs-field sm:max-w-xs"
                                placeholder="Masukkan kode referral" autocomplete="off" required>
                            <button type="submit" class="fs-button">Pakai Kode</button>
                        </div>
                        <p class="mt-2 text-xs text-stone-500">Kode referral hanya bisa dipakai sekali per akun.</p>
                    </form>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="fs-card p-6">
                <h2 class="text-lg font-semibold text-brand-300">Ringkasan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-stone-400">Saldo</dt>
                        <dd class="font-semibold">Rp{{ number_format((float) $balance, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-stone-400">Fitur referral</dt>
                        <dd>{{ $referralEnabled ? 'Aktif' : 'Nonaktif' }}</dd>
                    </div>
                </dl>
                <a href="/orders" class="fs-button-secondary mt-5 inline-block">Lihat Pesanan Saya</a>
            </div>
        </div>
    </div>

    <div class="fs-card mt-6 overflow-hidden">
        <div class="border-b border-brand-500/20 p-6">
            <h2 class="text-lg font-semibold text-brand-300">Riwayat transaksi</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wide text-stone-500">
                    <tr>
                        <th class="px-6 py-3">Keterangan</th>
                        <th class="px-6 py-3 text-right">Jumlah</th>
                        <th class="px-6 py-3 text-right">Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        @php
                            $amount = (float) $transaction->amount;
                            $type = strtolower((string) $transaction->type);
                            $incoming = $amount > 0 || in_array($type, ['credit', 'topup', 'referral'], true);
                        @endphp
                        <tr class="border-t border-brand-500/10">
                            <td class="px-6 py-4 text-stone-300">{{ $transaction->description }}</td>
                            <td class="px-6 py-4 text-right font-semibold {{ $incoming ? 'text-brand-300' : 'text-stone-400' }}">
                                {{ $incoming ? '+' : '−' }} Rp{{ number_format(abs($amount), 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-right text-stone-500">{{ optional($transaction->created_at)->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-8 text-center text-stone-500">Belum ada transaksi saldo.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        (() => {
            const button = document.getElementById('fs-copy-referral');
            const code = document.getElementById('fs-referral-code');
            const status = document.getElementById('fs-copy-status');

            if (!button || !code || !status) {
                return;
            }

            button.addEventListener('click', async () => {
                const value = code.textContent.trim();
                try {
                    await navigator.clipboard.writeText(value);
                    status.textContent = 'Kode tersalin.';
                } catch (error) {
                    status.textContent = 'Pilih dan salin kode secara manual.';
                }
            });
        })();
    </script>
@endsection
