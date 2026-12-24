@extends('store.layout')

@section('title', 'Checkout Paket')

@section('content')
    <div class="mb-7">
        <a href="/pricing" class="text-sm text-brand-300 hover:text-brand-400">← Kembali ke harga</a>
        <h1 class="mt-2 text-2xl font-bold">Checkout {{ $plan->name }}</h1>
        <p class="mt-1 text-sm text-stone-400">Isi detail server, lalu lanjutkan ke pembayaran.</p>
        <p class="mt-2 inline-flex items-center gap-2 rounded-lg border border-brand-500/30 bg-brand-500/10 px-3 py-1.5 text-xs font-semibold text-brand-200">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            Server aktif otomatis dalam ±30 detik setelah pembayaran terverifikasi
        </p>
    </div>

    @if ($existingOrder)
        <div class="fs-alert-warning mb-6 text-sm">
            Anda sudah memiliki pesanan aktif untuk paket ini ({{ $existingOrder->reference }}).
            Pesanan baru yang dibuat di sini akan dianggap sebagai perpanjangan.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="fs-card p-6 lg:col-span-2">
            <form id="fs-checkout-form" method="POST" action="{{ route('store.checkout.store', $plan) }}">
                @csrf

                <div class="mb-5">
                    <label for="name" class="fs-label">Nama server</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" class="fs-field"
                        placeholder="misalnya: server-kelas" required>
                </div>

                <div class="mb-5">
                    <label for="description" class="fs-label">Deskripsi (opsional)</label>
                    <textarea id="description" name="description" rows="3" class="fs-field" maxlength="500"
                        placeholder="Kebutuhan server atau catatan singkat">{{ old('description') }}</textarea>
                </div>

                <div class="mb-5">
                    <label for="coupon" class="fs-label">Kode kupon (opsional)</label>
                    <input id="coupon" name="coupon" type="text" value="{{ old('coupon') }}" class="fs-field"
                        placeholder="Masukkan kode kupon" autocomplete="off">
                </div>

                @if ($walletBalance > 0)
                    <div class="mb-5 rounded-xl border border-brand-500/30 bg-brand-500/5 p-4">
                        <label class="flex items-start gap-3 text-sm text-stone-300">
                            <input type="checkbox" name="use_wallet" value="1" class="mt-1 h-4 w-4 accent-brand-500" @checked(old('use_wallet'))>
                            <span>
                                <strong class="text-brand-300">Bayar pakai saldo</strong><br>
                                Saldo tersedia: <strong>Rp{{ number_format($walletBalance, 0, ',', '.') }}</strong>
                                <span class="block text-xs text-stone-400">Saldo dipotong otomatis bila cukup untuk total pesanan.</span>
                            </span>
                        </label>
                    </div>
                @endif

                @if ($addons->isNotEmpty())
                    <div class="mb-6 rounded-xl border border-brand-500/30 p-4">
                        <p class="fs-label mb-2">Add-on (opsional)</p>
                        <div class="space-y-2">
                            @foreach ($addons as $addon)
                                <label class="flex flex-wrap items-center justify-between gap-2 text-sm text-stone-300">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" name="addon_ids[]" value="{{ $addon->id }}" class="h-4 w-4 accent-brand-500">
                                        {{ $addon->name }}
                                    </span>
                                    <span class="font-semibold text-brand-300">Rp{{ number_format((float) $addon->price, 0, ',', '.') }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-3 text-xs text-stone-400">Add-on dibayar sekali dan dipasang setelah pembayaran pesanan selesai.</p>
                    </div>
                @endif

                <button type="submit" class="fs-button w-full sm:w-auto">Lanjut ke Pembayaran</button>
            </form>
        </div>

        <div class="space-y-6">
            <div class="fs-card sticky top-4 p-6">
                <h2 class="text-lg font-semibold text-brand-300">Ringkasan pesanan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-400">Paket</dt>
                        <dd class="text-right font-semibold">{{ $plan->name }}</dd>
                    </div>
                    @if ($eggName)
                        <div class="flex justify-between gap-4">
                            <dt class="text-stone-400">Template</dt>
                            <dd class="text-right">{{ $eggName }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-400">Masa aktif</dt>
                        <dd class="text-right">{{ (int) $plan->duration_days }} hari</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-400">Subtotal</dt>
                        <dd>Rp{{ number_format($subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-400">Diskon</dt>
                        <dd>− Rp{{ number_format($discount, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-400">Pajak</dt>
                        <dd>Rp{{ number_format($tax, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-brand-500/20 pt-3">
                        <dt class="font-semibold">Total</dt>
                        <dd class="text-lg font-extrabold text-brand-300">Rp{{ number_format($total, 0, ',', '.') }}</dd>
                    </div>
                </dl>
                <button type="submit" form="fs-checkout-form" class="fs-button mt-5 hidden w-full sm:block">Lanjut ke Pembayaran</button>
            </div>

            <div class="fs-card p-6 text-sm text-stone-300">
                <h2 class="font-semibold text-brand-300">Cara pembayaran</h2>
                @if (($settings['gateway'] ?? 'manual') === 'qris')
                    <p class="mt-2 text-stone-400">
                        Setelah pesanan dibuat, QRIS dinamis akan langsung tampil di halaman pesanan.
                        Pindai QR tersebut; status pembayaran dicek otomatis beberapa detik sekali.
                    </p>
                    @unless ($qrisConfigured)
                        <p class="fs-alert-warning mt-3">
                            Gateway QRIS belum dikonfigurasi di panel. Isi <code>PAYMENT_BASE_URL</code>
                            dan <code>PAYMENT_API_KEY</code> di <code>.env</code>, lalu jalankan
                            <code>php artisan config:cache</code>.
                        </p>
                    @endunless
                @else
                    <p class="mt-2 text-stone-400">
                        Setelah pesanan dibuat, transfer sesuai kode pesanan lalu klik tombol
                        “Saya sudah bayar” pada halaman pesanan.
                    </p>
                    @if (!empty($settings['manual_instructions']))
                        <p class="mt-3 whitespace-pre-line">{{ $settings['manual_instructions'] }}</p>
                    @endif
                    @if (!empty($settings['manual_account']))
                        <p class="mt-2">Rekening/akun: <strong>{{ $settings['manual_account'] }}</strong></p>
                    @endif
                    @if (!empty($settings['qris_text']))
                        <p class="mt-1">QRIS: <strong>{{ $settings['qris_text'] }}</strong></p>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection
