@extends('store.layout')

@section('title', 'Upgrade / Downgrade Paket')

@section('content')
    @php
        $money = static function ($amount): string {
            return 'Rp' . number_format((float) $amount, 0, ',', '.');
        };

        $quoteValue = static function ($quote, array $keys) {
            foreach ($keys as $key) {
                $value = data_get($quote, $key);
                if ($value === null) {
                    continue;
                }

                if (is_array($value) || is_object($value)) {
                    $nested = data_get($value, 'amount') ?? data_get($value, 'value') ?? data_get($value, 'total');

                    return $nested ?? 0;
                }

                return $value;
            }

            return 0;
        };

        $creditKeys = ['credit', 'remaining_credit', 'unused_credit', 'credit_applied', 'proration.credit'];
        $taxKeys = ['tax', 'tax_amount', 'proration.tax'];
        $totalKeys = ['total', 'total_due', 'amount_due', 'payable', 'net_total', 'proration.total'];
    @endphp

    <div class="mb-7">
        <a href="{{ route('store.order', $order) }}" class="text-sm text-brand-300 hover:text-brand-400">← Kembali ke pesanan</a>
        <h1 class="mt-2 text-2xl font-bold">Upgrade / Downgrade Paket</h1>
        <p class="mt-1 text-sm text-stone-400">Pilih paket baru untuk server pada pesanan {{ $order->reference }}.</p>
    </div>

    <div class="fs-alert-warning mb-6 text-sm">
        Kredit sisa masa aktif dihitung dari hari yang belum terpakai pada paket saat ini, lalu dikurangkan dari harga paket baru.
        Selisihnya ditagihkan melalui pesanan baru. Jika pilihan Anda adalah downgrade, kredit tetap disesuaikan dengan sisa masa aktif.
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="fs-card p-6">
            <h2 class="text-lg font-semibold text-brand-300">Paket saat ini</h2>
            <p class="mt-3 text-xl font-bold">{{ $current->name }}</p>
            <p class="mt-1 text-sm text-stone-400">{{ (int) $current->duration_days }} hari — {{ $money($current->price) }}</p>
            <ul class="mt-4 space-y-1 text-sm text-stone-300">
                <li>CPU: <strong>{{ (int) $current->cpu }}%</strong></li>
                <li>RAM: <strong>{{ (int) $current->memory }} MB</strong></li>
                <li>Disk: <strong>{{ number_format((int) $current->disk / 1024, 0, ',', '.') }} GB</strong></li>
                <li>Backup: <strong>{{ (int) $current->backups }}</strong></li>
                <li>Database: <strong>{{ (int) $current->databases }}</strong></li>
                <li>IP &amp; alokasi: <strong>{{ (int) $current->allocations }}</strong></li>
            </ul>
        </div>
        <div class="fs-card p-6 text-sm text-stone-300">
            <h2 class="font-semibold text-brand-300">Cara perhitungan</h2>
            <p class="mt-3 text-stone-400">
                Sistem membagi harga paket dengan total masa aktif, lalu mengalikannya dengan sisa hari yang belum terpakai.
                Kredit tersebut mengurangi harga paket tujuan sebelum pajak dihitung.
            </p>
            <p class="mt-3 text-stone-400">
                Setelah permintaan dibuat, selesaikan pembayaran selisihnya pada halaman pesanan baru.
            </p>
        </div>
    </div>

    <div class="fs-card p-6">
        <h2 class="text-lg font-semibold text-brand-300">Pilih paket lain</h2>

        @if ($plans->isEmpty())
            <p class="mt-4 text-sm text-stone-400">Belum ada paket lain yang tersedia saat ini.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-stone-400">
                        <tr class="border-b border-brand-500/20">
                            <th class="py-3 pr-4 font-semibold">Paket</th>
                            <th class="py-3 pr-4 font-semibold">Spesifikasi</th>
                            <th class="py-3 pr-4 font-semibold">Harga baru</th>
                            <th class="py-3 pr-4 font-semibold">Kredit sisa masa aktif</th>
                            <th class="py-3 pr-4 font-semibold">Pajak</th>
                            <th class="py-3 pr-4 font-semibold">Total dibayar</th>
                            <th class="py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($plans as $plan)
                            @php
                                $quote = $quotes[$plan->id] ?? null;
                                $isUpgrade = (float) $plan->price >= (float) $current->price;
                            @endphp
                            <tr class="border-b border-brand-500/10 align-top last:border-0">
                                <td class="py-4 pr-4">
                                    <p class="font-semibold text-stone-200">{{ $plan->name }}</p>
                                    <p class="mt-1 text-xs text-stone-400">{{ (int) $plan->duration_days }} hari</p>
                                </td>
                                <td class="py-4 pr-4 text-xs text-stone-400">
                                    CPU {{ (int) $plan->cpu }}% · RAM {{ (int) $plan->memory }} MB<br>
                                    Disk {{ number_format((int) $plan->disk / 1024, 0, ',', '.') }} GB · Backup {{ (int) $plan->backups }}<br>
                                    DB {{ (int) $plan->databases }} · IP {{ (int) $plan->allocations }}
                                </td>
                                <td class="py-4 pr-4 text-stone-200">{{ $money($plan->price) }}</td>
                                <td class="py-4 pr-4 text-stone-200">− {{ $money($quoteValue($quote, $creditKeys)) }}</td>
                                <td class="py-4 pr-4 text-stone-200">{{ $money($quoteValue($quote, $taxKeys)) }}</td>
                                <td class="py-4 pr-4 font-semibold text-brand-300">{{ $money($quoteValue($quote, $totalKeys)) }}</td>
                                <td class="py-4 text-right">
                                    <form method="POST" action="{{ route('store.order.upgrade.store', $order) }}">
                                        @csrf
                                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                        <button type="submit" class="fs-button whitespace-nowrap text-xs">
                                            {{ $isUpgrade ? 'Pilih Upgrade' : 'Pilih Downgrade' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
