@extends('layouts.admin')

@section('title')
    Detail Pesanan
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Detail Pesanan<small>{{ $order->reference ?? ('#' . $order->id) }}</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li><a href="{{ route('admin.store.orders') }}">Pesanan</a></li>
            <li class="active">Detail</li>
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
        $canVerify = $order->gateway === 'manual' && in_array($order->status, ['awaiting_verification', 'pending'], true);
        $canCancel = !in_array($order->status, ['paid', 'provisioned'], true);
    @endphp
    <div class="store-admin">
        <div class="row">
            <div class="col-md-7">
                <div class="box store-box">
                    <div class="box-header with-border"><h3 class="box-title">Informasi Pesanan</h3></div>
                    <div class="box-body">
                        <dl class="dl-horizontal store-dl">
                            <dt>Kode</dt><dd><code>{{ $order->reference ?? ('#' . $order->id) }}</code></dd>
                            <dt>Status</dt><dd><span class="label store-status store-status-{{ $order->status }}">{{ $statusLabels[$order->status] ?? $order->status }}</span></dd>
                            <dt>Pengguna</dt><dd>{{ $order->user?->username ?? '-' }} <span class="text-muted">({{ $order->user?->email ?? '-' }})</span></dd>
                            <dt>Paket</dt><dd>{{ $order->plan?->name ?? '-' }}</dd>
                            <dt>Gateway</dt><dd>{{ strtoupper((string) $order->gateway) }}</dd>
                            <dt>Total</dt><dd class="fazz-num">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</dd>
                            <dt>Dibayar</dt><dd>{{ $order->paid_at?->format('d/m/Y H:i') ?? '-' }}</dd>
                            <dt>Diproses</dt><dd>{{ $order->provisioned_at?->format('d/m/Y H:i') ?? '-' }}</dd>
                            <dt>Server</dt><dd>{{ $order->server?->name ?? '-' }} @if($order->server_id)<span class="text-muted">(#{{ $order->server_id }})</span>@endif</dd>
                            <dt>Invoice</dt><dd><span class="text-muted">Invoice tersedia di halaman order pengguna.</span></dd>
                        </dl>
                        @if(!empty($order->failure_reason))
                            <div class="alert alert-danger" style="margin-bottom:0;">
                                <strong>Alasan gagal:</strong> {{ $order->failure_reason }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="box store-box">
                    <div class="box-header with-border"><h3 class="box-title">Riwayat Pembayaran</h3></div>
                    <div class="box-body table-responsive no-padding">
                        <table class="table table-hover fazz-table">
                            <thead><tr><th>Gateway</th><th>Status</th><th>Jumlah</th><th>Referensi</th><th>Waktu</th></tr></thead>
                            <tbody>
                                @forelse($order->payments as $payment)
                                    <tr>
                                        <td>{{ strtoupper((string) $payment->gateway) }}</td>
                                        <td>{{ $payment->status }}</td>
                                        <td class="fazz-num">Rp {{ number_format((float) ($payment->amount ?? 0), 0, ',', '.') }}</td>
                                        <td><code>{{ $payment->reference ?? '-' }}</code></td>
                                        <td>{{ $payment->created_at?->format('d/m/Y H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted">Belum ada catatan pembayaran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="box store-box">
                    <div class="box-header with-border"><h3 class="box-title">Aksi Admin</h3></div>
                    <div class="box-body store-actions">
                        <form action="{{ route('admin.store.orders.verify', $order) }}" method="POST" style="margin-bottom:10px;">
                            {!! csrf_field() !!}
                            <button type="submit" class="btn btn-success btn-block" @disabled(!$canVerify)>
                                <i class="fa fa-check"></i> Verifikasi Pembayaran Manual
                            </button>
                        </form>
                        <p class="text-muted small">Verifikasi hanya untuk gateway manual dengan status menunggu verifikasi/menunggu.</p>

                        <form action="{{ route('admin.store.orders.refund', $order) }}" method="POST" style="margin-bottom:10px;" onsubmit="return confirm('Tandai pesanan ini sebagai refund? Server terkait akan disuspensi.');">
                            {!! csrf_field() !!}
                            <button type="submit" class="btn btn-warning btn-block"><i class="fa fa-undo"></i> Refund</button>
                        </form>

                        <form action="{{ route('admin.store.orders.cancel', $order) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?');">
                            {!! csrf_field() !!}
                            <button type="submit" class="btn btn-danger btn-block" @disabled(!$canCancel)><i class="fa fa-times"></i> Batalkan Pesanan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <style>
        .store-admin { --store-bg:#1c1917; --store-border:#3a2b20; --store-accent:#ea580c; --store-accent-soft:#fb923c; --store-text:#f5eee7; --store-muted:#b8a699; }
        .store-box { background:var(--store-bg); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-box .box-header { border-bottom:1px solid var(--store-border); color:var(--store-accent-soft); }
        .store-dl dt { color:var(--store-muted); width:140px; }
        .store-dl dd { margin-left:160px; margin-bottom:8px; }
        @media (max-width:767px){ .store-dl dt{width:auto;} .store-dl dd{margin-left:0;} }
        .store-status { display:inline-block; padding:3px 8px; border-radius:3px; font-size:11px; }
        .store-status-paid,.store-status-provisioned { background:rgba(34,197,94,.18); color:#86efac; }
        .store-status-pending,.store-status-awaiting_verification { background:rgba(251,146,60,.18); color:#fdba74; }
        .store-status-cancelled,.store-status-failed,.store-status-refunded { background:rgba(239,68,68,.16); color:#fca5a5; }
        .store-actions .text-muted { color:var(--store-muted); }
    </style>
@endsection
