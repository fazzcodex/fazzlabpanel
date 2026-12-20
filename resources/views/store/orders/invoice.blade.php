@extends('store.layout')

@section('title', 'Invoice Pesanan')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 fs-no-print">
        <a href="{{ route('store.order', $order) }}" class="text-sm text-brand-300 hover:text-brand-400">← Kembali ke pesanan</a>
        <button type="button" onclick="window.print()" class="fs-button">Cetak Invoice</button>
    </div>

    <div class="fs-card mx-auto max-w-3xl p-8">
        <div class="flex flex-wrap items-start justify-between gap-6 border-b border-brand-500/20 pb-6">
            <div>
                <p class="text-xl font-extrabold text-brand-300">FazzLab</p>
                <p class="mt-1 text-xs text-stone-400">Server terjangkau untuk pelajar dan hobbyist.</p>
            </div>
            <div class="text-right text-sm">
                <p class="font-semibold">INVOICE</p>
                <p class="mt-1 font-mono text-brand-300">{{ data_get($invoice, 'number', 'INV-' . $order->reference) }}</p>
                <p class="mt-1 text-stone-400">Diterbitkan {{ optional(data_get($invoice, 'issued_at'))->format('d M Y H:i') }}</p>
            </div>
        </div>

        <div class="grid gap-6 py-6 sm:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-brand-400">Ditagihkan kepada</p>
                <p class="mt-2 font-semibold">{{ $user->username }}</p>
                <p class="text-sm text-stone-400">{{ $user->email }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-brand-400">Detail pesanan</p>
                <p class="mt-2 font-mono text-sm text-brand-300">{{ $order->reference }}</p>
                <p class="text-sm text-stone-400">Status: {{ $statusLabels[$order->status] ?? $order->status }}</p>
                @if (data_get($invoice, 'paid_at'))
                    <p class="text-sm text-stone-400">Dibayar {{ optional(data_get($invoice, 'paid_at'))->format('d M Y H:i') }}</p>
                @endif
            </div>
        </div>

        <table class="w-full text-left text-sm">
            <thead class="border-y border-brand-500/20 text-xs uppercase tracking-wide text-stone-400">
                <tr>
                    <th class="py-3">Item</th>
                    <th class="py-3 text-center">Durasi</th>
                    <th class="py-3 text-right">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <tr class="border-b border-brand-500/10">
                    <td class="py-4">
                        <p class="font-semibold">Paket {{ method_exists($order, 'plan') && $order->plan ? $order->plan->name : 'Paket #' . $order->plan_id }}</p>
                        <p class="text-xs text-stone-400">Layanan server FazzLab</p>
                    </td>
                    <td class="py-4 text-center">{{ (int) $order->duration_days }} hari</td>
                    <td class="py-4 text-right">Rp{{ number_format((float) data_get($invoice, 'subtotal', $order->amount), 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <div class="ml-auto mt-6 max-w-xs space-y-2 text-sm">
            <div class="flex justify-between gap-6">
                <span class="text-stone-400">Subtotal</span>
                <span>Rp{{ number_format((float) data_get($invoice, 'subtotal', $order->amount), 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between gap-6">
                <span class="text-stone-400">Diskon</span>
                <span>− Rp{{ number_format((float) data_get($invoice, 'discount', $order->discount), 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between gap-6">
                <span class="text-stone-400">Pajak</span>
                <span>Rp{{ number_format((float) data_get($invoice, 'tax', $order->tax), 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between gap-6 border-t border-brand-500/30 pt-3 text-base font-bold text-brand-300">
                <span>Total</span>
                <span>Rp{{ number_format((float) data_get($invoice, 'total', $order->total), 0, ',', '.') }}</span>
            </div>
        </div>

        @if (!empty($settings['contact']))
            <p class="mt-10 border-t border-brand-500/10 pt-5 text-xs text-stone-500">
                Pertanyaan tentang invoice ini? Hubungi {{ $settings['contact'] }}.
            </p>
        @endif
    </div>
@endsection
