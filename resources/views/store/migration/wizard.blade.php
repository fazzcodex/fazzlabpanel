@extends('store.layout')

@section('title', 'Pindah VPS — ' . $order->reference)

@section('content')
    <div class="mb-7">
        <a href="{{ route('store.migrations') }}" class="text-sm text-brand-300 hover:text-brand-400">← Semua pesanan</a>
        <h1 class="mt-2 text-2xl font-bold">Pindah VPS</h1>
        <p class="mt-1 text-sm text-stone-400">Pesanan lama {{ $order->reference }} &middot; cek kondisi lalu pilih paket baru.</p>
    </div>

    @if (session('error'))
        <div class="fs-alert-error mb-6 text-sm">{{ session('error') }}</div>
    @endif

    <div class="fs-card mb-6 p-6">
        <h2 class="text-lg font-semibold text-brand-300">1. Kondisi VPS lama</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="border border-brand-500/20 p-4">
                <p class="text-xs text-stone-500">Server lama</p>
                <p class="mt-1 text-sm font-semibold text-stone-100">{{ $check['server']?->name ?? 'Tidak ditemukan' }}</p>
            </div>
            <div class="border border-brand-500/20 p-4">
                <p class="text-xs text-stone-500">Backup terakhir</p>
                <p class="mt-1 text-sm font-semibold text-stone-100">
                    {{ $check['backup'] ? optional($check['backup']->completed_at)->format('d M Y H:i') : 'Tidak ada' }}
                </p>
            </div>
            <div class="border border-brand-500/20 p-4">
                <p class="text-xs text-stone-500">Domain / subdomain</p>
                <p class="mt-1 text-sm font-semibold text-stone-100">{{ count($check['domains']) }} domain{{ $check['subdomain'] ? ' + 1 subdomain' : '' }}</p>
            </div>
            <div class="border border-brand-500/20 p-4">
                <p class="text-xs text-stone-500">Rahasia tersimpan</p>
                <p class="mt-1 text-sm font-semibold text-stone-100">{{ (int) $check['secrets_count'] }} variabel</p>
            </div>
        </div>

        <div class="mt-4 border-l-4 border-brand-500 bg-brand-500/10 p-4 text-sm text-stone-300">
            <p class="font-semibold">{{ $check['mode'] === 'restore' ? 'Mode: Pulihkan backup' : 'Mode: Server baru bersih' }}</p>
            <p class="mt-1">{{ $check['message'] }}</p>
            @if (!$check['wings_reachable'] && $check['old_server_exists'])
                <p class="mt-1 text-xs">Node Wings lama tidak dapat dijangkau. Pemulihan memakai tautan unduh backup bila tersedia.</p>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('store.order.migrate.store', $order) }}" class="fs-card p-6">
        @csrf
        <h2 class="text-lg font-semibold text-brand-300">2. Pilih paket baru</h2>
        <p class="mt-1 text-xs text-stone-400">Harga sudah termasuk pajak. Batas belanja bulanan tetap berlaku.</p>

        <div class="mt-5 grid gap-4 lg:grid-cols-2">
            @forelse ($plans as $plan)
                <label class="block cursor-pointer border-2 border-brand-500/30 p-4">
                    <span class="flex items-start justify-between gap-3">
                        <span>
                            <span class="block text-sm font-bold text-stone-100">{{ $plan->name }}</span>
                            <span class="mt-1 block text-xs text-stone-400">{{ $plan->egg?->name ?? 'Runtime' }} &middot; {{ (int) $plan->duration_days }} hari</span>
                        </span>
                        <span class="text-sm font-extrabold text-brand-300">Rp{{ number_format((float) $totals[$plan->id], 0, ',', '.') }}</span>
                    </span>
                    <input type="radio" name="plan_id" value="{{ $plan->id }}" class="mt-4 h-4 w-4 accent-brand-500" @checked(old('plan_id') == $plan->id) required>
                    <span class="ml-2 text-xs text-stone-400">Pilih paket ini</span>
                </label>
            @empty
                <p class="text-sm text-stone-400">Belum ada paket aktif.</p>
            @endforelse
        </div>
        @error('plan_id')
            <p class="fs-alert-error mt-3 text-sm">{{ $message }}</p>
        @enderror

        <div class="mt-6 max-w-sm">
            <label class="fs-label" for="gateway">Metode pembayaran</label>
            <select id="gateway" name="gateway" class="fs-field">
                @foreach ($gateways as $key => $label)
                    <option value="{{ $key }}" @selected(old('gateway', $settings['gateway']) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="mt-6 border-t border-brand-500/20 pt-5">
            <p class="text-sm text-stone-300">
                Setelah pembayaran, sistem membuat VPS baru, memulihkan backup (bila ada), memindahkan domain dan rahasia, lalu mengarsipkan server lama.
            </p>
            <button type="submit" class="fs-button mt-5" @disabled($plans->isEmpty())>Buat Pesanan Pindah VPS</button>
        </div>
    </form>
@endsection
