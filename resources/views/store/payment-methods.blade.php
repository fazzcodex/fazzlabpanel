@extends('store.layout')

@section('title', 'Metode Pembayaran')

@section('content')
    <div class="mb-7">
        <a href="{{ route('store.orders') }}" class="text-sm text-brand-300 hover:text-brand-400">← Semua pesanan</a>
        <h1 class="mt-2 text-2xl font-bold">Metode Pembayaran Tersimpan</h1>
        <p class="mt-1 text-sm text-stone-400">Kelola token pembayaran untuk perpanjangan otomatis dan pembayaran lebih cepat.</p>
    </div>

    <div class="fs-alert-warning mb-6 text-sm">
        <strong class="font-semibold">Keamanan token:</strong> token dienkripsi di server dan tidak pernah ditampilkan lagi setelah disimpan.
        Jangan pernah memasukkan nomor kartu, CVV, atau kata sandi Anda di halaman ini.
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="fs-card p-6 lg:col-span-2">
            <h2 class="text-lg font-semibold text-brand-300">Metode tersimpan</h2>

            @if ($methods->isEmpty())
                <p class="mt-4 text-sm text-stone-400">Belum ada metode pembayaran tersimpan.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[600px] text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-stone-400">
                            <tr class="border-b border-brand-500/20">
                                <th class="py-3 pr-4 font-semibold">Metode</th>
                                <th class="py-3 pr-4 font-semibold">Gateway</th>
                                <th class="py-3 pr-4 font-semibold">Status</th>
                                <th class="py-3 pr-4 font-semibold">Ditambahkan</th>
                                <th class="py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($methods as $method)
                                <tr class="border-b border-brand-500/10 last:border-0">
                                    <td class="py-3 pr-4 text-stone-200">{{ $method->maskedLabel() }}</td>
                                    <td class="py-3 pr-4 text-stone-400">{{ $method->gateway }}</td>
                                    <td class="py-3 pr-4">
                                        @if ($method->is_default)
                                            <span class="rounded-full border border-brand-500/40 px-2 py-1 text-xs font-semibold text-brand-300">Utama</span>
                                        @else
                                            <span class="text-xs text-stone-500">Cadangan</span>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-4 text-stone-400">{{ optional($method->created_at)->format('d M Y') }}</td>
                                    <td class="py-3 text-right">
                                        <form method="POST" action="{{ route('store.payment-methods.destroy', $method) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="fs-button-secondary text-xs"
                                                onclick="return confirm('Hapus metode pembayaran ini?')">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="fs-card p-6">
            <h2 class="text-lg font-semibold text-brand-300">Tambah metode</h2>
            <p class="mt-2 text-xs text-stone-400">Token hanya disimpan, tidak pernah ditampilkan kembali.</p>

            <form method="POST" action="{{ route('store.payment-methods.store') }}" class="mt-5">
                @csrf

                <div class="mb-4">
                    <label for="gateway" class="fs-label">Gateway</label>
                    <select id="gateway" name="gateway" class="fs-field" required>
                        @foreach ($gatewayOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('gateway') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-4">
                    <label for="token" class="fs-label">Token pembayaran dari gateway</label>
                    <input id="token" name="token" type="text" class="fs-field"
                        placeholder="misalnya: pm_... / tok_..." autocomplete="off" required>
                    <p class="mt-2 text-xs text-stone-400">
                        Masukkan token (mis. pm_... / tok_...). Jangan masukkan nomor kartu, CVV, atau kata sandi.
                    </p>
                </div>

                <div class="mb-4 grid grid-cols-2 gap-3">
                    <div>
                        <label for="brand" class="fs-label">Merek (opsional)</label>
                        <input id="brand" name="brand" type="text" value="{{ old('brand') }}" class="fs-field"
                            maxlength="64" placeholder="Visa">
                    </div>
                    <div>
                        <label for="last4" class="fs-label">4 digit terakhir</label>
                        <input id="last4" name="last4" type="text" value="{{ old('last4') }}" class="fs-field"
                            inputmode="numeric" maxlength="4" placeholder="4242">
                    </div>
                </div>

                <div class="mb-4 grid grid-cols-2 gap-3">
                    <div>
                        <label for="expiry_month" class="fs-label">Bulan (opsional)</label>
                        <input id="expiry_month" name="expiry_month" type="number" min="1" max="12"
                            value="{{ old('expiry_month') }}" class="fs-field" placeholder="1-12">
                    </div>
                    <div>
                        <label for="expiry_year" class="fs-label">Tahun (opsional)</label>
                        <input id="expiry_year" name="expiry_year" type="number" min="2024" max="2100"
                            value="{{ old('expiry_year') }}" class="fs-field" placeholder="2027">
                    </div>
                </div>

                <label class="mb-5 flex items-center gap-2 text-sm text-stone-300">
                    <input type="checkbox" name="is_default" value="1" class="h-4 w-4 accent-brand-500" @checked(old('is_default'))>
                    Jadikan utama
                </label>

                <button type="submit" class="fs-button w-full">Simpan Metode</button>
            </form>
        </div>
    </div>
@endsection
