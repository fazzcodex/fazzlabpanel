@extends('store.layout')

@section('title', 'Tagihan & Batas Belanja')

@section('content')
    <div class="mb-8">
        <h1 class="text-2xl font-extrabold text-stone-50 sm:text-3xl">Tagihan</h1>
        <p class="mt-2 text-sm text-stone-400">Estimasi biaya bulanan dan batas belanja kamu.</p>
    </div>

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="fs-card p-5">
            <p class="text-xs text-stone-500">Estimasi tagihan / bulan</p>
            <p class="mt-2 text-2xl font-extrabold text-brand-300">Rp{{ number_format($forecast, 0, ',', '.') }}</p>
        </div>
        <div class="fs-card p-5">
            <p class="text-xs text-stone-500">Terpakai bulan ini</p>
            <p class="mt-2 text-2xl font-extrabold text-stone-100">Rp{{ number_format($used, 0, ',', '.') }}</p>
        </div>
        <div class="fs-card p-5">
            <p class="text-xs text-stone-500">Saldo dompet</p>
            <p class="mt-2 text-2xl font-extrabold text-stone-100">Rp{{ number_format($balance, 0, ',', '.') }}</p>
        </div>
        <div class="fs-card p-5">
            <p class="text-xs text-stone-500">Kuota server</p>
            <p class="mt-2 text-2xl font-extrabold text-stone-100">{{ $quota['used'] }}{{ $quota['max'] !== null ? ' / ' . $quota['max'] : ' / ∞' }}</p>
        </div>
    </div>

    <div class="fs-card mt-6 p-6">
        <h2 class="text-sm font-bold text-brand-300">Batas Belanja Bulanan</h2>
        <p class="mt-1 text-xs leading-relaxed text-stone-400">Kosongkan untuk tanpa batas. Berlaku untuk checkout, perpanjang, dan top up saldo.</p>
        <form method="POST" action="{{ route('fazz.billing.update') }}" class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end">
            @csrf
            @method('PUT')
            <div class="sm:max-w-xs sm:flex-1">
                <label class="fs-label" for="spend_cap">Batas (Rp)</label>
                <input id="spend_cap" name="spend_cap" type="number" min="0" step="1000" class="fs-field" value="{{ old('spend_cap', $spendCap) }}">
            </div>
            <button type="submit" class="fs-button">Simpan Batas</button>
        </form>
    </div>

    <div class="fs-card mt-6 p-6">
        <h2 class="text-sm font-bold text-brand-300">Notifikasi Telegram</h2>
        <p class="mt-1 text-xs leading-relaxed text-stone-400">
            Isi Chat ID Telegram kamu agar notifikasi dan berkas backup dikirim ke akunmu. Token bot tetap disimpan di server.
            Kosongkan untuk memakai chat owner panel.
        </p>
        <form method="POST" action="{{ route('fazz.billing.telegram') }}" class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end">
            @csrf
            @method('PUT')
            <div class="sm:max-w-xs sm:flex-1">
                <label class="fs-label" for="telegram_chat_id">Chat ID Telegram</label>
                <input id="telegram_chat_id" name="telegram_chat_id" type="text" maxlength="255" class="fs-field" value="{{ old('telegram_chat_id', Auth::user()->telegram_chat_id) }}" placeholder="misalnya 123456789">
            </div>
            <button type="submit" class="fs-button">Simpan Chat ID</button>
        </form>
        <p class="mt-4 text-xs text-stone-400">
            VPS expired? <a href="{{ route('store.migrations') }}" class="font-semibold text-brand-300 hover:text-brand-400">Buka Pindah VPS / Recovery →</a>
        </p>
    </div>

    <div class="fs-card mt-6 p-6">
        <h2 class="text-sm font-bold text-brand-300">Notifikasi WhatsApp</h2>
        <p class="mt-1 text-xs leading-relaxed text-stone-400">
            Isi nomor WhatsApp aktif agar notifikasi pembayaran, masa aktif, dan kegagalan perpanjangan dikirim langsung ke kamu.
            Nomor disimpan di server dan tidak ditampilkan ke pengguna lain.
        </p>
        <form method="POST" action="{{ route('fazz.billing.contact') }}" class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end">
            @csrf
            @method('PUT')
            <div class="sm:max-w-xs sm:flex-1">
                <label class="fs-label" for="phone">Nomor WhatsApp</label>
                <input id="phone" name="phone" type="tel" maxlength="32" class="fs-field" value="{{ old('phone', Auth::user()->phone) }}" placeholder="misalnya 08123456789">
                @error('phone')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="fs-button">Simpan Nomor</button>
        </form>
    </div>

    <div class="fs-card mt-6 overflow-x-auto p-6">
        <h2 class="mb-4 text-sm font-bold text-brand-300">Pesanan Terbaru</h2>
        <table class="w-full min-w-[560px] text-left text-sm">
            <thead class="text-xs uppercase text-stone-500">
                <tr><th class="py-2">Referensi</th><th class="py-2">Status</th><th class="py-2">Total</th><th class="py-2">Tanggal</th></tr>
            </thead>
            <tbody class="divide-y divide-brand-500/10">
                @forelse ($orders as $order)
                    <tr>
                        <td class="py-3 text-stone-200">{{ $order->reference }}</td>
                        <td class="py-3 text-stone-400">{{ $order->status }}</td>
                        <td class="py-3 text-stone-200">Rp{{ number_format((float) $order->total, 0, ',', '.') }}</td>
                        <td class="py-3 text-stone-500">{{ $order->created_at?->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-4 text-stone-500">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
