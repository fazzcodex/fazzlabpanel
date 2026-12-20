@extends('layouts.admin')

@section('title')
    Giveaway
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Giveaway<small>Undian berhadiah server dengan pendaftaran dan pengundian otomatis.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Giveaway</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="{{ route('admin.store.giveaways.new') }}" class="btn btn-sm fazz-primary"><i class="fa fa-plus"></i> Buat Giveaway</a>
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
        <div class="box store-box">
            <div class="box-header with-border"><h3 class="box-title">Daftar Giveaway</h3></div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover fazz-table">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Paket Hadiah</th>
                            <th>Status</th>
                            <th>Tutup Pendaftaran</th>
                            <th class="text-center">Peserta</th>
                            <th class="text-center">Pemenang</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($giveaways as $giveaway)
                            <tr>
                                <td>
                                    <strong>{{ $giveaway->title }}</strong><br>
                                    <span class="text-muted small">/giveaway/{{ $giveaway->slug }}</span>
                                </td>
                                <td>{{ $giveaway->plan?->name ?? '-' }}</td>
                                <td>
                                    <span class="label store-status store-status-{{ $giveaway->status }}">{{ $giveaway->statusLabel() }}</span>
                                </td>
                                <td>{{ $giveaway->closes_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td class="text-center">{{ $giveaway->entries_count }}</td>
                                <td class="text-center">{{ $giveaway->winners_count }}</td>
                                <td class="text-center">
                                    <a href="{{ route('admin.store.giveaways.show', $giveaway) }}" class="btn btn-xs fazz-primary">Kelola</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Belum ada giveaway. Buat giveaway pertama untuk mulai mengundi hadiah server.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($giveaways->hasPages())
                <div class="box-footer">{{ $giveaways->links() }}</div>
            @endif
        </div>
    </div>
    <style>
        .store-admin { --store-bg:#1c1917; --store-panel:#29221d; --store-border:#3a2b20; --store-accent:#ea580c; --store-accent-soft:#fb923c; --store-text:#f5eee7; --store-muted:#b8a699; }
        .store-box { background:var(--store-bg); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-box .box-header,.store-box .box-footer { border-color:var(--store-border); color:var(--store-accent-soft); background:transparent; }
        .store-status { display:inline-block; padding:3px 8px; border-radius:3px; font-size:11px; }
        .store-status-open { background:rgba(34,197,94,.18); color:#86efac; }
        .store-status-draft { background:rgba(148,163,184,.18); color:#cbd5e1; }
        .store-status-drawn { background:rgba(251,146,60,.18); color:#fdba74; }
        .store-status-cancelled { background:rgba(239,68,68,.16); color:#fca5a5; }
    </style>
@endsection
