@extends('store.layout')

@section('title', 'Detail Pesanan')

@section('content')
    @php
        $currentStep = array_search($order->status, $timeline, true);
        $isManualPending = $order->status === $timeline[0] && $order->gateway === 'manual';
        $isActiveOrder = in_array($order->status, [$timeline[2], $timeline[3]], true);
        // Pesanan kedaluwarsa tetap bisa diperpanjang untuk mengaktifkan server kembali.
        $isRenewable = !empty($order->server_id)
            && ($isActiveOrder || $order->status === \Pterodactyl\Models\StoreOrder::STATUS_EXPIRED);

        $typeLabels = [
            'new' => 'Baru',
            'renewal' => 'Perpanjangan',
            'upgrade' => 'Upgrade',
            'topup' => 'Top Up Saldo',
            'addon' => 'Add-on',
            'trial' => 'Trial',
            'migration' => 'Pindah VPS',
        ];
        $orderType = strtolower((string) ($order->type ?? 'new'));
        $typeLabel = $typeLabels[$orderType] ?? 'Baru';

        $isQrisPending = $order->gateway === 'qris' && $order->status === $timeline[0];
        $qrisPayload = is_array($qrisPayment?->payload) ? $qrisPayment->payload : [];
        $qrisImage = (string) ($qrisPayload['qr_image'] ?? '');
        $qrisUrl = (string) ($qrisPayload['qris_url'] ?? '');
        $qrisStatus = strtoupper((string) ($qrisPayload['status'] ?? 'PENDING'));
        $qrisExpiresAt = (string) ($qrisPayload['expires_at'] ?? '');

        $newRouteUrl = static function (string $name, $parameters, string $fallback): string {
            return \Illuminate\Support\Facades\Route::has($name) ? route($name, $parameters) : $fallback;
        };
    @endphp

    <div class="mb-7 flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('store.orders') }}" class="text-sm text-brand-300 hover:text-brand-400">← Semua pesanan</a>
            <h1 class="mt-2 flex flex-wrap items-center gap-3 text-2xl font-bold">
                Pesanan {{ $order->reference }}
                <span class="rounded-full border border-brand-500/40 px-3 py-1 text-xs font-semibold text-brand-300">{{ $typeLabel }}</span>
            </h1>
            <p class="mt-1 text-sm text-stone-400">Dibuat {{ optional($order->created_at)->format('d M Y H:i') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($canUpgrade)
                <a href="{{ $newRouteUrl('store.order.upgrade', $order, '/orders/' . $order->id . '/upgrade') }}" class="fs-button-secondary">Upgrade / Downgrade Paket</a>
            @endif
            @if ($canUpgrade || $order->status === 'expired')
                <a href="{{ route('store.order.migrate', $order) }}" class="fs-button-secondary">Pindah VPS / Recovery</a>
            @endif
            @if ($canDownloadPdf)
                <a href="{{ $newRouteUrl('store.order.invoice.pdf', $order, '/orders/' . $order->id . '/invoice/pdf') }}" class="fs-button-secondary">Unduh PDF</a>
                <form method="POST" action="{{ $newRouteUrl('store.order.invoice.email', $order, '/orders/' . $order->id . '/invoice/email') }}">
                    @csrf
                    <button type="submit" class="fs-button-secondary">Kirim Struk ke Email</button>
                </form>
            @endif
            <a href="/tickets" class="fs-button-secondary">Butuh bantuan? Buat tiket</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="fs-card p-6">
                <h2 class="text-lg font-semibold text-brand-300">Status pesanan</h2>
                <div class="mt-5 grid gap-3 sm:grid-cols-4">
                    @foreach ($timeline as $index => $step)
                        @php
                            $done = is_int($currentStep) && $index <= $currentStep;
                            $active = $order->status === $step;
                        @endphp
                        <div class="rounded-xl border px-3 py-3 text-center text-xs {{ $active ? 'border-brand-400 bg-brand-500/15 text-brand-300' : ($done ? 'border-brand-500/30 text-stone-300' : 'border-stone-700 text-stone-500') }}">
                            <div class="mx-auto mb-1 flex h-7 w-7 items-center justify-center rounded-full border border-current font-bold">{{ $index + 1 }}</div>
                            {{ $statusLabels[$step] ?? $step }}
                        </div>
                    @endforeach
                </div>
                <p class="mt-4 text-sm text-stone-400">
                    Status saat ini: <strong class="text-brand-300">{{ $statusLabels[$order->status] ?? $order->status }}</strong>
                </p>
                @if (!empty($order->failure_reason))
                    <p class="fs-alert-error mt-4 text-sm">Catatan kegagalan: {{ $order->failure_reason }}</p>
                @endif
            </div>

            @if ($order->status === $timeline[0] && !empty($walletEnabled))
                <div class="fs-card p-6">
                    <h2 class="text-lg font-semibold text-brand-300">Bayar dengan saldo</h2>
                    <p class="mt-2 text-sm text-stone-400">
                        Saldo tersedia:
                        <strong class="text-stone-200">Rp{{ number_format((float) $walletBalance, 0, ',', '.') }}</strong>
                        · Total pesanan:
                        <strong class="text-stone-200">Rp{{ number_format((float) $order->total, 0, ',', '.') }}</strong>
                    </p>
                    @if ((float) $walletBalance >= (float) $order->total)
                        <form method="POST" action="{{ route('store.order.wallet', $order) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="fs-button">Bayar dengan Saldo</button>
                        </form>
                        <p class="mt-3 text-xs text-stone-500">Saldo langsung dipotong dan pesanan diproses otomatis.</p>
                    @else
                        <p class="fs-alert-warning mt-4 text-sm">
                            Saldo belum mencukupi.
                            <a href="{{ route('store.wallet') }}" class="font-semibold text-brand-300 hover:text-brand-400">Top up saldo</a>
                            terlebih dahulu, lalu kembali ke halaman ini.
                        </p>
                    @endif
                </div>
            @endif

            @if ($isQrisPending)
                <div class="fs-card p-6" id="fs-qris-card"
                    data-check-url="{{ $qrisImage !== '' && $qrisConfigured ? route('store.order.qris.check', $order) : '' }}"
                    data-auto-check="{{ $qrisImage !== '' && $qrisConfigured ? '1' : '0' }}">
                    <h2 class="text-lg font-semibold text-brand-300">Pembayaran QRIS</h2>
                    <p class="mt-3 text-sm text-stone-400">Kode pesanan:</p>
                    <p class="fs-code mt-2 select-all font-mono text-base text-brand-300">{{ $order->reference }}</p>

                    @unless ($qrisConfigured)
                        <p class="fs-alert-warning mt-4 text-sm">
                            Gateway QRIS belum dikonfigurasi. Isi <code>PAYMENT_BASE_URL</code> dan
                            <code>PAYMENT_API_KEY</code> di <code>.env</code> panel, lalu jalankan
                            <code>php artisan config:cache</code>.
                        </p>
                    @elseif ($qrisImage !== '')
                        <div class="mt-5 flex flex-col items-center gap-3">
                            <img src="{{ $qrisImage }}" alt="QRIS pesanan {{ $order->reference }}"
                                class="h-56 w-56 rounded-lg border border-brand-500/30 bg-white p-2">
                            @if ($qrisUrl !== '')
                                <a href="{{ $qrisUrl }}" target="_blank" rel="noopener noreferrer"
                                    class="text-sm text-brand-300 hover:text-brand-400">Buka QRIS di tab baru ↗</a>
                            @endif
                        </div>
                        <p class="mt-4 text-sm text-stone-300">
                            Status gateway: <strong class="text-brand-300" id="fs-qris-status">{{ $qrisStatus }}</strong>
                        </p>
                        @if ($qrisExpiresAt !== '')
                            <p class="mt-1 text-xs text-stone-400">Berlaku sampai: {{ $qrisExpiresAt }}</p>
                        @endif
                        <div class="mt-5 flex flex-wrap gap-3">
                            <button type="button" id="fs-qris-check" class="fs-button">Cek status pembayaran</button>
                            <form method="POST" action="{{ route('store.order.qris.create', $order) }}">
                                @csrf
                                <button type="submit" class="fs-button-secondary">Buat ulang QRIS</button>
                            </form>
                        </div>
                        <p class="mt-3 text-xs text-stone-500">Status dicek otomatis setiap 5 detik selama halaman ini terbuka.</p>
                    @else
                        <form method="POST" action="{{ route('store.order.qris.create', $order) }}" class="mt-5">
                            @csrf
                            <button type="submit" class="fs-button">Buat QRIS</button>
                        </form>
                    @endunless
                </div>
            @endif

            @unless ($isQrisPending)
            <div class="fs-card p-6">
                <h2 class="text-lg font-semibold text-brand-300">Instruksi pembayaran</h2>
                <p class="mt-3 text-sm text-stone-400">
                    Cantumkan kode pesanan berikut sebagai keterangan transfer:
                </p>
                <p class="fs-code mt-3 select-all font-mono text-base text-brand-300">{{ $order->reference }}</p>
                @if (!empty($settings['manual_instructions']))
                    <p class="mt-4 whitespace-pre-line text-sm text-stone-300">{{ $settings['manual_instructions'] }}</p>
                @endif
                @if (!empty($settings['manual_account']))
                    <p class="mt-3 text-sm text-stone-300">Akun/rekening: <strong>{{ $settings['manual_account'] }}</strong></p>
                @endif
                @if (!empty($settings['qris_text']))
                    <p class="mt-1 text-sm text-stone-300">QRIS: <strong>{{ $settings['qris_text'] }}</strong></p>
                @endif

                @if ($isManualPending)
                    <form method="POST" action="{{ route('store.order.pay', $order) }}" class="mt-6">
                        @csrf
                        <label for="notes" class="fs-label">Catatan pembayaran (opsional)</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="500" class="fs-field"
                            placeholder="misalnya: nama pengirim transfer">{{ old('notes') }}</textarea>
                        <button type="submit" class="fs-button mt-4">Saya sudah bayar</button>
                    </form>
                @endif

                @if ($isRenewable)
                    <form method="POST" action="{{ route('store.order.renew', $order) }}" class="mt-6">
                        @csrf
                        <button type="submit" class="fs-button">Perpanjang</button>
                    </form>
                @endif
            </div>
            @endunless

            @if ($payments->isNotEmpty())
                <div class="fs-card p-6">
                    <h2 class="text-lg font-semibold text-brand-300">Riwayat pembayaran</h2>
                    <div class="mt-4 space-y-3 text-sm">
                        @foreach ($payments as $payment)
                            <div class="flex flex-wrap justify-between gap-2 border-b border-brand-500/10 pb-2 last:border-0">
                                <span class="text-stone-300">{{ $payment->reference ?: 'Tanpa referensi' }}</span>
                                <span class="text-stone-400">{{ $payment->status }} — Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (!empty($addons))
                <div class="fs-card p-6">
                    <h2 class="text-lg font-semibold text-brand-300">Add-on Pesanan</h2>
                    <div class="mt-4 space-y-2 text-sm">
                        @foreach ($addons as $item)
                            <div class="flex flex-wrap justify-between gap-2 border-b border-brand-500/10 pb-2 last:border-0">
                                <span class="text-stone-300">{{ $item['name'] }} <span class="text-stone-500">× {{ (int) $item['qty'] }}</span></span>
                                <span class="text-stone-400">Rp{{ number_format((float) $item['total'], 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($isActiveOrder)
                <div class="fs-card p-6">
                    <h2 class="text-lg font-semibold text-brand-300">Perpanjangan otomatis</h2>
                    <p class="mt-3 text-sm text-stone-400">
                        Perpanjangan otomatis membuat pesanan baru sebelum masa aktif habis. Jika metode pembayaran tersedia, penagihan otomatis dicoba; jika gagal, pesanan menunggu pembayaran.
                    </p>
                    @if ($order->gateway === 'manual')
                        <p class="mt-2 text-xs text-stone-400">Untuk gateway manual, pesanan perpanjangan tetap memerlukan pembayaran.</p>
                    @endif
                    @if ($method)
                        <p class="mt-3 text-sm text-stone-300">Metode tersimpan: <strong class="text-brand-300">{{ $method->maskedLabel() }}</strong></p>
                    @else
                        <p class="mt-3 text-sm text-stone-400">Belum ada metode pembayaran tersimpan. <a href="{{ $newRouteUrl('store.payment-methods', [], '/payment-methods') }}" class="text-brand-300 hover:text-brand-400">Tambah metode</a></p>
                    @endif
                    <form method="POST" action="{{ $newRouteUrl('store.order.auto-renew', $order, '/orders/' . $order->id . '/auto-renew') }}" class="mt-4">
                        @csrf
                        <label class="flex items-center gap-2 text-sm text-stone-300">
                            <input type="checkbox" name="auto_renew" value="1" class="h-4 w-4 accent-brand-500" @checked((bool) $order->auto_renew)>
                            Perpanjangan otomatis aktif
                        </label>
                        <p class="mt-2 text-xs text-stone-400">Klik Simpan untuk membalik status saat ini.</p>
                        <button type="submit" class="fs-button-secondary mt-4">Simpan</button>
                    </form>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="fs-card p-6">
                <h2 class="text-lg font-semibold text-brand-300">Rincian biaya</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-400">Subtotal</dt>
                        <dd>Rp{{ number_format((float) $order->amount, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-400">Diskon</dt>
                        <dd>− Rp{{ number_format((float) $order->discount, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-400">Pajak</dt>
                        <dd>Rp{{ number_format((float) $order->tax, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-brand-500/20 pt-3">
                        <dt class="font-semibold">Total</dt>
                        <dd class="text-lg font-extrabold text-brand-300">Rp{{ number_format((float) $order->total, 0, ',', '.') }}</dd>
                    </div>
                    @if ($order->coupon_code)
                        <div class="flex justify-between gap-4 text-xs text-stone-400">
                            <dt>Kupon</dt>
                            <dd>{{ $order->coupon_code }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="fs-card p-6 text-sm">
                <h2 class="font-semibold text-brand-300">Informasi tambahan</h2>
                <p class="mt-3 text-stone-400">Gateway: <strong>{{ $order->gateway }}</strong></p>
                <p class="mt-1 text-stone-400">Masa aktif: <strong>{{ (int) $order->duration_days }} hari</strong></p>
                @if ($order->expires_at)
                    <p class="mt-1 text-stone-400">Berlaku sampai: <strong>{{ optional($order->expires_at)->format('d M Y H:i') }}</strong></p>
                @endif
                @if (!empty($order->notes))
                    <p class="mt-3 whitespace-pre-line text-stone-400">{{ $order->notes }}</p>
                @endif
                <a href="{{ route('store.order.invoice', $order) }}" class="fs-button-secondary mt-5 inline-block">Lihat Invoice</a>
            </div>
        </div>
    </div>

    @if ($isQrisPending && $qrisImage !== '')
        <script>
            (function () {
                const card = document.getElementById('fs-qris-card');
                const button = document.getElementById('fs-qris-check');
                const status = document.getElementById('fs-qris-status');
                if (!card || !status) return;

                const url = card.dataset.checkUrl || '';
                let timer = null;

                async function checkQris(silent) {
                    if (!url) return;
                    if (!silent && button) {
                        button.disabled = true;
                        button.textContent = 'Mengecek...';
                    }

                    try {
                        const response = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            },
                            body: '{}',
                        });
                        const data = await response.json().catch(() => ({}));

                        if (data.paid === true || data.status === 'PAID') {
                            status.textContent = 'Pembayaran terdeteksi. Menyegarkan halaman...';
                            if (timer) clearInterval(timer);
                            window.location.reload();
                            return;
                        }

                        status.textContent = 'Status: ' + (data.status || data.message || 'PENDING');
                        if (data.status === 'EXPIRED' || data.status === 'NOT_FOUND' && timer) {
                            clearInterval(timer);
                        }
                    } catch (error) {
                        if (!silent) status.textContent = 'Gagal mengecek status. Coba lagi.';
                    } finally {
                        if (button) {
                            button.disabled = false;
                            button.textContent = 'Cek status pembayaran';
                        }
                    }
                }

                if (button) button.addEventListener('click', function () { checkQris(false); });
                if (card.dataset.autoCheck === '1' && url) {
                    checkQris(true);
                    timer = setInterval(function () { checkQris(true); }, 5000);
                }
            })();
        </script>
    @endif
@endsection
