@extends('store.layout')

@section('title', 'Pesanan Saya')

@section('content')
    <div class="mb-7 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-400">Toko FazzLab</p>
            <h1 class="mt-1 text-2xl font-bold">Pesanan Saya</h1>
            <p class="mt-1 text-sm text-stone-400">Pantau status pembayaran dan perpanjang server Anda di sini.</p>
        </div>
        <a href="/pricing" class="fs-button-secondary">Lihat Paket</a>
    </div>

    <div class="fs-card overflow-hidden">
        @if (!$orders->isEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-ink-700/60 text-xs uppercase tracking-wide text-stone-400">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Paket</th>
                            <th class="px-5 py-3">Total</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr class="border-t border-brand-500/10">
                                <td class="px-5 py-4 font-mono text-brand-300">{{ $order->reference }}</td>
                                <td class="px-5 py-4">
                                    {{ method_exists($order, 'plan') && $order->plan ? $order->plan->name : 'Paket #' . $order->plan_id }}
                                </td>
                                <td class="px-5 py-4">Rp{{ number_format((float) $order->total, 0, ',', '.') }}</td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full border border-brand-500/30 bg-brand-500/10 px-3 py-1 text-xs text-brand-300">
                                        {{ $statusLabels[$order->status] ?? $order->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-stone-400">{{ optional($order->created_at)->format('d M Y H:i') }}</td>
                                <td class="px-5 py-4">
                                    <a href="{{ route('store.order', $order) }}" class="font-semibold text-brand-300 hover:text-brand-400">Lihat</a>
                                    <span class="mx-2 text-stone-600">&middot;</span>
                                    <a href="{{ route('store.order.migrate', $order) }}" class="font-semibold text-brand-300 hover:text-brand-400">Pindah VPS</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-10 text-center">
                <p class="text-lg font-semibold">Belum ada pesanan.</p>
                <p class="mt-2 text-sm text-stone-400">Pilih paket yang cocok lalu buat pesanan pertama Anda.</p>
                <a href="/pricing" class="fs-button mt-5 inline-block">Lihat Harga Paket</a>
            </div>
        @endif
    </div>

    @if ($orders->hasPages())
        <div class="mt-6 text-sm text-stone-400">{{ $orders->links() }}</div>
    @endif
@endsection
