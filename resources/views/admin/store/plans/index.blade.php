@extends('layouts.admin')

@section('title')
    Paket & Harga
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Paket & Harga<small>Kelola paket server toko.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Paket & Harga</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="{{ route('admin.store.plans.new') }}" class="btn btn-sm fazz-primary"><i class="fa fa-plus"></i> Tambah Paket</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="store-admin">
        <div class="box store-box">
            <div class="box-header with-border">
                <h3 class="box-title">Daftar Paket</h3>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover fazz-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Slug</th>
                            <th>Harga</th>
                            <th>Harga Acuan</th>
                            <th>Spesifikasi</th>
                            <th>Durasi</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($plans as $plan)
                            <tr>
                                <td><strong>{{ $plan->name }}</strong><br><span class="text-muted small">{{ $plan->egg?->name ?? 'Semua egg/default' }}</span></td>
                                <td><code>{{ $plan->slug }}</code></td>
                                <td class="fazz-num">Rp {{ number_format((float) $plan->price, 0, ',', '.') }}</td>
                                <td class="fazz-num">
                                    @php($quote = $quotes[$plan->id] ?? null)
                                    @if ($quote)
                                        Rp {{ number_format((float) $quote['price'], 0, ',', '.') }}
                                        <br>
                                        <span class="text-muted small">{{ $quote['tier_label'] }} · x{{ $quote['multiplier'] }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="small">
                                    CPU {{ $plan->cpu }}% · RAM {{ number_format((int) $plan->memory) }} MB · Disk {{ number_format((int) $plan->disk) }} MB
                                </td>
                                <td>{{ $plan->duration_days }} hari</td>
                                <td>
                                    @if($plan->active)
                                        <span class="label store-status store-status-paid">Aktif</span>
                                    @else
                                        <span class="label store-status store-status-cancelled">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('admin.store.plans.edit', $plan) }}" class="btn btn-xs fazz-secondary"><i class="fa fa-pencil"></i> Edit</a>
                                    <form action="{{ route('admin.store.plans.destroy', $plan) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Hapus paket ini?');">
                                        {!! csrf_field() !!}
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-danger"><i class="fa fa-trash"></i> Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Belum ada paket.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <style>
        .store-admin { --store-bg:#1c1917; --store-border:#3a2b20; --store-accent:#ea580c; --store-accent-soft:#fb923c; --store-text:#f5eee7; }
        .store-box { background:var(--store-bg); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-box .box-header { border-bottom:1px solid var(--store-border); color:var(--store-accent-soft); }
        .store-status { display:inline-block; padding:3px 8px; border-radius:3px; font-size:11px; }
        .store-status-paid { background:rgba(34,197,94,.18); color:#86efac; }
        .store-status-cancelled { background:rgba(239,68,68,.16); color:#fca5a5; }
    </style>
@endsection
