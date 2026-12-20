@extends('layouts.admin')

@section('title')
    Ringkasan Toko
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Ringkasan Toko<small>Statistik penjualan, pendapatan, dan pesanan terbaru.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li>Toko</li>
            <li class="active">Ringkasan</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="{{ route('admin.store.plans.new') }}" class="btn btn-sm fazz-primary"><i class="fa fa-plus"></i> Tambah Paket</a>
        </div>
    </div>
@endsection

@section('content')
    @php
        $statCards = [
            ['label' => 'Total Order', 'value' => $counts->sum(), 'icon' => 'fa-shopping-bag'],
            ['label' => 'Lunas', 'value' => (int) ($counts['paid'] ?? 0) + (int) ($counts['provisioned'] ?? 0), 'icon' => 'fa-check-circle'],
            ['label' => 'Diproses', 'value' => (int) ($counts['pending'] ?? 0) + (int) ($counts['awaiting_verification'] ?? 0), 'icon' => 'fa-clock-o'],
            ['label' => 'Pendapatan', 'value' => 'Rp ' . number_format($revenue, 0, ',', '.'), 'icon' => 'fa-money'],
        ];
        $statusLabels = [
            'pending' => 'Menunggu',
            'awaiting_verification' => 'Menunggu Verifikasi',
            'paid' => 'Lunas',
            'provisioned' => 'Diproses',
            'cancelled' => 'Dibatalkan',
            'refunded' => 'Refund',
            'failed' => 'Gagal',
        ];
    @endphp
    <div class="store-admin">
        <div class="row">
            @foreach($statCards as $card)
                <div class="col-sm-6 col-lg-3">
                    <div class="store-stat">
                        <div class="store-stat-icon"><i class="fa {{ $card['icon'] }}"></i></div>
                        <div>
                            <div class="store-stat-label">{{ $card['label'] }}</div>
                            <div class="store-stat-value">{{ $card['value'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="box store-box">
            <div class="box-header with-border">
                <h3 class="box-title">Akses Cepat</h3>
            </div>
            <div class="box-body store-links">
                <a href="{{ route('admin.store.plans') }}" class="btn btn-sm fazz-secondary"><i class="fa fa-tags"></i> Paket & Harga</a>
                <a href="{{ route('admin.store.settings') }}" class="btn btn-sm fazz-secondary"><i class="fa fa-sliders"></i> Pengaturan Toko</a>
                <a href="{{ route('admin.store.orders') }}" class="btn btn-sm fazz-secondary"><i class="fa fa-shopping-cart"></i> Pesanan</a>
                <a href="{{ route('admin.store.coupons') }}" class="btn btn-sm fazz-secondary"><i class="fa fa-gift"></i> Kupon</a>
            </div>
        </div>

        <div class="box store-box">
            <div class="box-header with-border">
                <h3 class="box-title">Pesanan Terbaru</h3>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover fazz-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Pengguna</th>
                            <th>Paket</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                            <tr>
                                <td><code>{{ $order->reference ?? ('#' . $order->id) }}</code></td>
                                <td>
                                    {{ $order->user?->username ?? '-' }}<br>
                                    <span class="text-muted small">{{ $order->user?->email ?? '' }}</span>
                                </td>
                                <td>{{ $order->plan?->name ?? '-' }}</td>
                                <td class="fazz-num">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                                <td><span class="label store-status store-status-{{ $order->status }}">{{ $statusLabels[$order->status] ?? $order->status }}</span></td>
                                <td>{{ $order->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="text-center"><a href="{{ route('admin.store.orders.view', $order) }}" class="btn btn-xs fazz-primary">Detail</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Belum ada pesanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <style>
        .store-admin { --store-bg:#1c1917; --store-panel:#241f1c; --store-border:#3a2b20; --store-accent:#ea580c; --store-accent-soft:#fb923c; --store-text:#f5eee7; --store-muted:#b8a699; }
        .store-stat { display:flex; gap:12px; align-items:center; padding:16px; margin-bottom:16px; background:linear-gradient(180deg,#29221d,#1f1916); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-stat-icon { width:42px; height:42px; border-radius:4px; display:flex; align-items:center; justify-content:center; background:rgba(234,88,12,.14); color:var(--store-accent-soft); font-size:20px; }
        .store-stat-label { font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:var(--store-muted); }
        .store-stat-value { font-size:24px; font-weight:700; font-variant-numeric:tabular-nums; }
        .store-box { background:var(--store-bg); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-box .box-header { border-bottom:1px solid var(--store-border); color:var(--store-accent-soft); }
        .store-links { display:flex; flex-wrap:wrap; gap:8px; }
        .store-status { display:inline-block; padding:3px 8px; border-radius:3px; font-size:11px; }
        .store-status-paid,.store-status-provisioned { background:rgba(34,197,94,.18); color:#86efac; }
        .store-status-pending,.store-status-awaiting_verification { background:rgba(251,146,60,.18); color:#fdba74; }
        .store-status-cancelled,.store-status-failed,.store-status-refunded { background:rgba(239,68,68,.16); color:#fca5a5; }
    </style>
@endsection
