@extends('store.layout')

@section('title', 'Pindah VPS')

@section('content')
    <div class="mb-7 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-400">Recovery VPS</p>
            <h1 class="mt-1 text-2xl font-bold">Pindah VPS</h1>
            <p class="mt-2 max-w-2xl text-sm text-stone-400">
                VPS lama sudah expired atau ingin pindah paket? Buat VPS baru, bawa backup terakhir, domain, dan Secrets Vault.
                Server lama diarsipkan, bukan langsung dihapus.
            </p>
        </div>
        <a href="/pricing" class="fs-button-secondary">Lihat Paket</a>
    </div>

    <div class="fs-card mb-6 p-5 text-sm text-stone-300">
        <p class="font-semibold text-brand-300">Bagaimana data saya dipindahkan?</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-stone-400">
            <li>Ada backup selesai → data dipulihkan ke VPS baru.</li>
            <li>Tanpa backup → VPS baru dibuat bersih; data lama tidak bisa dipulihkan.</li>
            <li>Domain/subdomain dan rahasia tetap dibawa tanpa menampilkan nilai rahasia.</li>
            <li>Backup otomatis dikirim ke Telegram setiap 15 hari lewat menu Fazz Tools pada server.</li>
        </ul>
    </div>

    <div class="fs-card overflow-hidden">
        @if ($orders->isEmpty())
            <div class="p-10 text-center">
                <p class="text-lg font-semibold">Belum ada pesanan yang bisa dipindahkan.</p>
                <p class="mt-2 text-sm text-stone-400">Beli paket terlebih dahulu, lalu kembali ke halaman ini.</p>
                <a href="/pricing" class="fs-button mt-5 inline-block">Lihat Harga Paket</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-ink-700/60 text-xs uppercase tracking-wide text-stone-400">
                        <tr>
                            <th class="px-5 py-3">Referensi</th>
                            <th class="px-5 py-3">Paket</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Berlaku sampai</th>
                            <th class="px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr class="border-t border-brand-500/10">
                                <td class="px-5 py-4 font-mono text-brand-300">{{ $order->reference }}</td>
                                <td class="px-5 py-4 text-stone-200">{{ $order->plan?->name ?? 'Paket #' . $order->plan_id }}</td>
                                <td class="px-5 py-4 text-stone-400">{{ $statusLabels[$order->status] ?? $order->status }}</td>
                                <td class="px-5 py-4 text-stone-400">{{ optional($order->expires_at)->format('d M Y H:i') ?? '-' }}</td>
                                <td class="px-5 py-4">
                                    <a href="{{ route('store.order.migrate', $order) }}" class="font-semibold text-brand-300 hover:text-brand-400">Cek &amp; Pindah</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
