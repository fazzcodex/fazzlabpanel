@extends('layouts.admin')

@section('title')
    {{ $giveaway->title }}
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>{{ $giveaway->title }}<small>Detail peserta, pemenang, dan status undian.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li><a href="{{ route('admin.store.giveaways') }}">Giveaway</a></li>
            <li class="active">{{ $giveaway->slug }}</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="{{ route('admin.store.giveaways.edit', $giveaway) }}" class="btn btn-sm btn-default"><i class="fa fa-pencil"></i> Edit</a>
            @if(!$giveaway->isDrawn() && $giveaway->status !== \Pterodactyl\Models\Giveaway::STATUS_CANCELLED)
                <form action="{{ route('admin.store.giveaways.cancel', $giveaway) }}" method="POST" style="display:inline-block" onsubmit="return confirm('Batalkan giveaway ini? Pendaftaran akan ditutup tanpa pengundian.');">
                    {!! csrf_field() !!}
                    <button type="submit" class="btn btn-sm btn-danger"><i class="fa fa-ban"></i> Batalkan</button>
                </form>
            @endif
            @if(!$giveaway->isDrawn() && $giveaway->status === \Pterodactyl\Models\Giveaway::STATUS_OPEN)
                <form action="{{ route('admin.store.giveaways.draw', $giveaway) }}" method="POST" style="display:inline-block" onsubmit="return confirm('Undi pemenang sekarang? Server akan dibuat otomatis untuk para pemenang.');">
                    {!! csrf_field() !!}
                    <button type="submit" class="btn btn-sm fazz-primary"><i class="fa fa-trophy"></i> Undi Sekarang</button>
                </form>
            @endif
        </div>
    </div>
@endsection

@section('content')
    <div class="store-admin">
        @if(session('success'))
            <div class="alert alert-success"><i class="fa fa-check-circle"></i> {{ session('success') }}</div>
        @endif
        @if(session('danger'))
            <div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> {{ session('danger') }}</div>
        @endif
        @if(session('info'))
            <div class="alert alert-info"><i class="fa fa-info-circle"></i> {{ session('info') }}</div>
        @endif

        <div class="row">
            <div class="col-md-8">
                <div class="box store-box">
                    <div class="box-header with-border"><h3 class="box-title">Informasi</h3></div>
                    <div class="box-body">
                        <p>{{ $giveaway->description ?: 'Tidak ada deskripsi.' }}</p>
                        <table class="table table-condensed" style="margin-bottom:0">
                            <tr><th style="width:180px">Status</th><td><span class="label store-status store-status-{{ $giveaway->status }}">{{ $giveaway->statusLabel() }}</span></td></tr>
                            <tr><th>Paket Hadiah</th><td>{{ $giveaway->plan?->name ?? '-' }} ({{ $giveaway->prizeDays() }} hari)</td></tr>
                            <tr><th>Jumlah Pemenang</th><td>{{ $giveaway->winner_count }}</td></tr>
                            <tr><th>Pendaftaran Dibuka</th><td>{{ $giveaway->opens_at?->format('d/m/Y H:i') ?? 'Langsung' }}</td></tr>
                            <tr><th>Pendaftaran Ditutup</th><td>{{ $giveaway->closes_at?->format('d/m/Y H:i') ?? '-' }}</td></tr>
                            <tr><th>Diundi Pada</th><td>{{ $giveaway->drawn_at?->format('d/m/Y H:i') ?? 'Belum diundi' }}</td></tr>
                            <tr><th>Dibuat Oleh</th><td>{{ $giveaway->creator?->username ?? 'Sistem' }}</td></tr>
                            <tr><th>URL Publik</th><td><a href="{{ route('giveaway.show', $giveaway) }}" target="_blank" rel="noopener noreferrer">{{ route('giveaway.show', $giveaway) }}</a></td></tr>
                        </table>
                    </div>
                </div>

                <div class="box store-box">
                    <div class="box-header with-border">
                        <h3 class="box-title">Pemenang ({{ $giveaway->winners->count() }})</h3>
                    </div>
                    <div class="box-body table-responsive no-padding">
                        <table class="table table-hover fazz-table">
                            <thead>
                                <tr>
                                    <th>Pengguna</th>
                                    <th>Pesanan</th>
                                    <th>Server</th>
                                    <th>Status Hadiah</th>
                                    <th>Diundi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($giveaway->winners as $winner)
                                    <tr>
                                        <td>
                                            {{ $winner->user?->username ?? '-' }}<br>
                                            <span class="text-muted small">{{ $winner->user?->email ?? '' }}</span>
                                        </td>
                                        <td>
                                            @if($winner->order)
                                                <a href="{{ route('admin.store.orders.view', $winner->order) }}">{{ $winner->order->reference }}</a>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $winner->server?->name ?? 'Menunggu provisioning' }}</td>
                                        <td>
                                            @if($winner->order)
                                                <span class="label store-status store-status-{{ $winner->order->status }}">{{ $winner->order->status }}</span>
                                                @if($winner->order->failure_reason)
                                                    <p class="text-danger small" style="margin:4px 0 0">{{ \Illuminate\Support\Str::limit($winner->order->failure_reason, 140) }}</p>
                                                @endif
                                            @else
                                                <span class="label store-status store-status-pending">pending</span>
                                            @endif
                                        </td>
                                        <td>{{ $winner->created_at?->format('d/m/Y H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted">Belum ada pemenang. Undian berjalan otomatis setelah pendaftaran ditutup.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="box store-box">
                    <div class="box-header with-border">
                        <h3 class="box-title">Peserta ({{ $entriesCount }})</h3>
                    </div>
                    <div class="box-body table-responsive no-padding">
                        <table class="table table-hover fazz-table">
                            <thead>
                                <tr>
                                    <th>Pengguna</th>
                                    <th>Email</th>
                                    <th>Terdaftar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($entries as $entry)
                                    <tr>
                                        <td>{{ $entry->user?->username ?? '-' }}</td>
                                        <td>{{ $entry->user?->email ?? '-' }}</td>
                                        <td>{{ $entry->created_at?->format('d/m/Y H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted">Belum ada peserta.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($entries->hasPages())
                        <div class="box-footer">{{ $entries->links() }}</div>
                    @endif
                </div>
            </div>

            <div class="col-md-4">
                <div class="box store-box">
                    <div class="box-header with-border"><h3 class="box-title">Cara Kerja</h3></div>
                    <div class="box-body">
                        <ol style="padding-left:18px; line-height:1.8">
                            <li>Pengguna masuk dan menekan tombol ikut giveaway.</li>
                            <li>Setiap pengguna hanya bisa terdaftar satu kali.</li>
                            <li>Pendaftaran tertutup otomatis pada waktu yang ditentukan.</li>
                            <li>Scheduler mengundi pemenang secara acak setiap menit.</li>
                            <li>Pemenang otomatis dibuatkan pesanan server senilai nol dan diproses provisioning.</li>
                        </ol>
                        <p class="text-muted small">Tombol <strong>Undi Sekarang</strong> berguna untuk mengundi lebih awal tanpa menunggu scheduler. Pemenang yang gagal provisioning bisa diproses ulang dari detail pesanan.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <style>
        .store-admin { --store-bg:#1c1917; --store-panel:#29221d; --store-border:#3a2b20; --store-accent:#ea580c; --store-accent-soft:#fb923c; --store-text:#f5eee7; }
        .store-box { background:var(--store-bg); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-box .box-header,.store-box .box-footer { border-color:var(--store-border); color:var(--store-accent-soft); background:transparent; }
        .store-box .table > tbody > tr > td,.store-box .table > tbody > tr > th,.store-box .table > thead > tr > th { border-color:var(--store-border); color:var(--store-text); }
        .store-box .table > tbody > tr:hover > td { background:rgba(251,146,60,.06); }
        .store-status { display:inline-block; padding:3px 8px; border-radius:3px; font-size:11px; }
        .store-status-open { background:rgba(34,197,94,.18); color:#86efac; }
        .store-status-draft { background:rgba(148,163,184,.18); color:#cbd5e1; }
        .store-status-drawn,.store-status-paid,.store-status-provisioned { background:rgba(251,146,60,.18); color:#fdba74; }
        .store-status-pending,.store-status-processing { background:rgba(59,130,246,.18); color:#93c5fd; }
        .store-status-cancelled,.store-status-failed,.store-status-refunded { background:rgba(239,68,68,.16); color:#fca5a5; }
    </style>
@endsection
