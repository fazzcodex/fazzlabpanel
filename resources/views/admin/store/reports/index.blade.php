@extends('layouts.admin')

@section('title')
    Laporan Pendapatan
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Laporan Pendapatan<small>Ringkasan penjualan, gateway, paket, dan faktur toko.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Laporan</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="{{ route('admin.store.reports.orders') }}" class="btn btn-sm fazz-secondary"><i class="fa fa-download"></i> Ekspor Pesanan</a>
            <a href="{{ route('admin.store.reports.invoices') }}" class="btn btn-sm fazz-secondary"><i class="fa fa-file-text-o"></i> Ekspor Faktur</a>
        </div>
    </div>
@endsection

@section('content')
    @php
        $money = fn ($value): string => ($currency === 'IDR' ? 'Rp ' : $currency . ' ') . number_format((float) $value, 0, ',', '.');
        $maxMonthly = max(1, (float) $monthlyRevenue->max('revenue'));
    @endphp
    <div class="store-admin">
        <div class="row">
            <div class="col-sm-6 col-lg-3">
                <div class="store-stat">
                    <div class="store-stat-icon"><i class="fa fa-shopping-bag"></i></div>
                    <div>
                        <div class="store-stat-label">Total Pesanan</div>
                        <div class="store-stat-value">{{ number_format($totals['orders'], 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="store-stat">
                    <div class="store-stat-icon"><i class="fa fa-check-circle"></i></div>
                    <div>
                        <div class="store-stat-label">Pesanan Lunas</div>
                        <div class="store-stat-value">{{ number_format($totals['paid_orders'], 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="store-stat">
                    <div class="store-stat-icon"><i class="fa fa-money"></i></div>
                    <div>
                        <div class="store-stat-label">Pendapatan</div>
                        <div class="store-stat-value">{{ $money($totals['revenue']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="store-stat">
                    <div class="store-stat-icon"><i class="fa fa-file-text-o"></i></div>
                    <div>
                        <div class="store-stat-label">Total Faktur</div>
                        <div class="store-stat-value">{{ number_format($totals['invoices'], 0, ',', '.') }}</div>
                        <div class="store-stat-sub">{{ $money($totals['invoice_revenue']) }} · {{ $totals['paid_invoices'] }} lunas</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="box store-box">
            <div class="box-header with-border"><h3 class="box-title">Pendapatan 6 Bulan Terakhir</h3></div>
            <div class="box-body table-responsive no-padding">
                <table class="table fazz-table">
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th>Grafik</th>
                            <th class="text-right">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($monthlyRevenue as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td>
                                    <div class="store-bar">
                                        <span style="width: {{ round(((float) $row['revenue'] / $maxMonthly) * 100, 2) }}%"></span>
                                    </div>
                                </td>
                                <td class="text-right fazz-num">{{ $money($row['revenue']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="box store-box">
                    <div class="box-header with-border"><h3 class="box-title">Pesanan per Status</h3></div>
                    <div class="box-body table-responsive no-padding">
                        <table class="table fazz-table">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th class="text-right">Jumlah</th>
                                    <th class="text-right">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($statusLabels as $key => $label)
                                    <tr>
                                        <td><span class="label store-status store-status-{{ $key }}">{{ $label }}</span></td>
                                        <td class="text-right">{{ number_format((int) $countsByStatus->get($key, 0), 0, ',', '.') }}</td>
                                        <td class="text-right fazz-num">{{ $money($revenueByStatus->get($key, 0)) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="box store-box">
                    <div class="box-header with-border"><h3 class="box-title">Pendapatan per Gateway</h3></div>
                    <div class="box-body table-responsive no-padding">
                        <table class="table fazz-table">
                            <thead>
                                <tr>
                                    <th>Gateway</th>
                                    <th class="text-right">Jumlah</th>
                                    <th class="text-right">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($gatewayLabels as $key => $label)
                                    <tr>
                                        <td>{{ $label }}</td>
                                        <td class="text-right">{{ number_format((int) $countsByGateway->get($key, 0), 0, ',', '.') }}</td>
                                        <td class="text-right fazz-num">{{ $money($revenueByGateway->get($key, 0)) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="box store-box">
                    <div class="box-header with-border"><h3 class="box-title">Paket Terlaris</h3></div>
                    <div class="box-body table-responsive no-padding">
                        <table class="table fazz-table">
                            <thead>
                                <tr>
                                    <th>Paket</th>
                                    <th class="text-right">Pesanan</th>
                                    <th class="text-right">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topPlans as $plan)
                                    <tr>
                                        <td>{{ $plan['name'] }}</td>
                                        <td class="text-right">{{ number_format($plan['orders'], 0, ',', '.') }}</td>
                                        <td class="text-right fazz-num">{{ $money($plan['revenue']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted">Belum ada penjualan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="box store-box">
                    <div class="box-header with-border"><h3 class="box-title">Pesanan Lunas Terbaru</h3></div>
                    <div class="box-body table-responsive no-padding">
                        <table class="table fazz-table">
                            <thead>
                                <tr>
                                    <th>Referensi</th>
                                    <th>Pengguna</th>
                                    <th class="text-right">Total</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentPaidOrders as $order)
                                    <tr>
                                        <td><code>{{ $order->reference }}</code></td>
                                        <td>{{ $order->user?->username ?? '-' }}</td>
                                        <td class="text-right fazz-num">{{ $money($order->total) }}</td>
                                        <td>{{ $order->created_at?->format('d/m/Y H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">Belum ada pesanan lunas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <style>
        .store-admin { --store-bg:#1c1917; --store-panel:#29221d; --store-border:#3a2b20; --store-accent:#ea580c; --store-accent-soft:#fb923c; --store-text:#f5eee7; --store-muted:#b8a699; }
        .store-stat { display:flex; gap:12px; align-items:center; padding:16px; margin-bottom:16px; background:linear-gradient(180deg,#29221d,#1f1916); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-stat-icon { width:42px; height:42px; border-radius:4px; display:flex; align-items:center; justify-content:center; background:rgba(234,88,12,.14); color:var(--store-accent-soft); font-size:20px; }
        .store-stat-label { font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:var(--store-muted); }
        .store-stat-value { font-size:24px; font-weight:700; font-variant-numeric:tabular-nums; }
        .store-stat-sub { font-size:11px; color:var(--store-muted); }
        .store-box { background:var(--store-bg); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-box .box-header { border-bottom:1px solid var(--store-border); color:var(--store-accent-soft); }
        .store-box .fazz-table { color:var(--store-text); }
        .store-box .fazz-table > thead > tr > th { color:var(--store-accent-soft); border-bottom:1px solid var(--store-border); }
        .store-box .fazz-table > tbody > tr > td { border-top:1px solid rgba(58,43,32,.7); }
        .store-box .text-muted { color:var(--store-muted); }
        .store-bar { height:10px; min-width:120px; background:var(--store-panel); border-radius:4px; overflow:hidden; }
        .store-bar span { display:block; height:100%; background:linear-gradient(90deg,var(--store-accent),var(--store-accent-soft)); }
        .store-status { display:inline-block; padding:3px 8px; border-radius:3px; font-size:11px; }
        .store-status-paid,.store-status-provisioned { background:rgba(34,197,94,.18); color:#86efac; }
        .store-status-pending,.store-status-awaiting_verification,.store-status-processing { background:rgba(251,146,60,.18); color:#fdba74; }
        .store-status-cancelled,.store-status-failed,.store-status-refunded,.store-status-expired { background:rgba(239,68,68,.16); color:#fca5a5; }
    </style>
@endsection
