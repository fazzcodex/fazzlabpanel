@extends('layouts.admin')

@section('title')
    Pesanan Toko
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Pesanan Toko<small>Kelola pesanan, verifikasi manual, dan status provisioning.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Pesanan</li>
        </ol>
    </div>
@endsection

@section('content')
    @php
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
        <div class="box store-box">
            <div class="box-header with-border"><h3 class="box-title">Daftar Pesanan</h3></div>
            <div class="box-body store-filters">
                <form method="GET" action="{{ route('admin.store.orders') }}" class="form-inline">
                    <div class="form-group">
                        <label class="sr-only" for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="">Semua status</option>
                            @foreach($statusLabels as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="q">Cari</label>
                        <input type="text" name="q" id="q" class="form-control" placeholder="Kode / email / username" value="{{ $filters['q'] ?? '' }}">
                    </div>
                    <button type="submit" class="btn fazz-primary"><i class="fa fa-filter"></i> Filter</button>
                    <a href="{{ route('admin.store.orders') }}" class="btn btn-default">Reset</a>
                </form>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover fazz-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Pengguna</th>
                            <th>Paket</th>
                            <th>Total</th>
                            <th>Gateway</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            <tr>
                                <td><code>{{ $order->reference ?? ('#' . $order->id) }}</code></td>
                                <td>
                                    {{ $order->user?->username ?? '-' }}<br>
                                    <span class="text-muted small">{{ $order->user?->email ?? '' }}</span>
                                </td>
                                <td>{{ $order->plan?->name ?? '-' }}</td>
                                <td class="fazz-num">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                                <td>{{ strtoupper((string) $order->gateway) }}</td>
                                <td><span class="label store-status store-status-{{ $order->status }}">{{ $statusLabels[$order->status] ?? $order->status }}</span></td>
                                <td>{{ $order->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="text-center"><a href="{{ route('admin.store.orders.view', $order) }}" class="btn btn-xs fazz-primary">Lihat</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">Tidak ada pesanan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($orders->hasPages())
                <div class="box-footer">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
    <style>
        .store-admin { --store-bg:#1c1917; --store-panel:#29221d; --store-border:#3a2b20; --store-accent:#ea580c; --store-accent-soft:#fb923c; --store-text:#f5eee7; --store-muted:#b8a699; }
        .store-box { background:var(--store-bg); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-box .box-header,.store-box .box-footer { border-color:var(--store-border); color:var(--store-accent-soft); background:transparent; }
        .store-filters .form-control { background:var(--store-panel); border-color:#4b382a; color:var(--store-text); margin-right:6px; }
        .store-filters .form-group { margin-right:6px; margin-bottom:6px; }
        .store-status { display:inline-block; padding:3px 8px; border-radius:3px; font-size:11px; }
        .store-status-paid,.store-status-provisioned { background:rgba(34,197,94,.18); color:#86efac; }
        .store-status-pending,.store-status-awaiting_verification { background:rgba(251,146,60,.18); color:#fdba74; }
        .store-status-cancelled,.store-status-failed,.store-status-refunded { background:rgba(239,68,68,.16); color:#fca5a5; }
    </style>
@endsection
