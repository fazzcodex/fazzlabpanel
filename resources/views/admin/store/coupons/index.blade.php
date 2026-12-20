@extends('layouts.admin')

@section('title')
    Kupon Toko
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Kupon Toko<small>Kelola kode diskon untuk pembelian paket.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Kupon</li>
        </ol>
    </div>
@endsection

@section('content')
    <div class="store-admin">
        <div class="row">
            <div class="col-md-4">
                <div class="box store-box">
                    <div class="box-header with-border"><h3 class="box-title">Buat Kupon</h3></div>
                    <form action="{{ route('admin.store.coupons.store') }}" method="POST">
                        {!! csrf_field() !!}
                        <div class="box-body">
                            <div class="form-group">
                                <label class="control-label">Kode</label>
                                <input type="text" name="code" class="form-control" value="{{ old('code') }}" required>
                                @error('code')<p class="text-danger small">{{ $message }}</p>@enderror
                            </div>
                            <div class="form-group">
                                <label class="control-label">Tipe</label>
                                <select name="type" class="form-control">
                                    <option value="percent" @selected(old('type') === 'percent')>Persen (%)</option>
                                    <option value="fixed" @selected(old('type') === 'fixed')>Nominal Tetap</option>
                                </select>
                                @error('type')<p class="text-danger small">{{ $message }}</p>@enderror
                            </div>
                            <div class="form-group">
                                <label class="control-label">Nilai</label>
                                <input type="number" name="value" min="0" step="0.01" class="form-control" value="{{ old('value', 0) }}" required>
                                @error('value')<p class="text-danger small">{{ $message }}</p>@enderror
                            </div>
                            <div class="form-group">
                                <label class="control-label">Maks. Pakai</label>
                                <input type="number" name="max_uses" min="1" class="form-control" value="{{ old('max_uses') }}" placeholder="Kosongkan untuk tanpa batas">
                                @error('max_uses')<p class="text-danger small">{{ $message }}</p>@enderror
                            </div>
                            <div class="form-group">
                                <label class="control-label">Kedaluwarsa</label>
                                <input type="datetime-local" name="expires_at" class="form-control" value="{{ old('expires_at') }}">
                                @error('expires_at')<p class="text-danger small">{{ $message }}</p>@enderror
                            </div>
                            @include('admin.store.partials.toggle', ['name' => 'active', 'label' => 'Aktif', 'checked' => old('active', true)])
                        </div>
                        <div class="box-footer">
                            <button type="submit" class="btn fazz-primary pull-right"><i class="fa fa-save"></i> Simpan Kupon</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="col-md-8">
                <div class="box store-box">
                    <div class="box-header with-border"><h3 class="box-title">Daftar Kupon</h3></div>
                    <div class="box-body table-responsive no-padding">
                        <table class="table table-hover fazz-table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Tipe</th>
                                    <th>Nilai</th>
                                    <th>Pakai</th>
                                    <th>Status</th>
                                    <th>Kedaluwarsa</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($coupons as $coupon)
                                    <tr>
                                        <td><code>{{ $coupon->code }}</code></td>
                                        <td>{{ $coupon->type === 'percent' ? 'Persen' : 'Nominal' }}</td>
                                        <td class="fazz-num">
                                            @if($coupon->type === 'percent')
                                                {{ rtrim(rtrim(number_format((float) $coupon->value, 2, ',', '.'), '0'), ',') }}%
                                            @else
                                                Rp {{ number_format((float) $coupon->value, 0, ',', '.') }}
                                            @endif
                                        </td>
                                        <td class="fazz-num">{{ $coupon->used_count ?? 0 }} / {{ $coupon->max_uses ?? '∞' }}</td>
                                        <td>
                                            @if($coupon->active)
                                                <span class="label store-status store-status-paid">Aktif</span>
                                            @else
                                                <span class="label store-status store-status-cancelled">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td>{{ $coupon->expires_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                        <td class="text-center">
                                            <form action="{{ route('admin.store.coupons.destroy', $coupon) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Hapus kupon ini?');">
                                                {!! csrf_field() !!}
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-danger"><i class="fa fa-trash"></i> Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted">Belum ada kupon.</td></tr>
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
        .store-box { background:var(--store-bg); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-box .box-header,.store-box .box-footer { border-color:var(--store-border); color:var(--store-accent-soft); background:transparent; }
        .store-box .form-control { background:var(--store-panel); border-color:#4b382a; color:var(--store-text); }
        .store-box .form-control:focus { border-color:var(--store-accent); box-shadow:0 0 0 2px rgba(234,88,12,.15); }
        .store-box .control-label { color:var(--store-accent-soft); }
        .store-status { display:inline-block; padding:3px 8px; border-radius:3px; font-size:11px; }
        .store-status-paid { background:rgba(34,197,94,.18); color:#86efac; }
        .store-status-cancelled { background:rgba(239,68,68,.16); color:#fca5a5; }
    </style>
@endsection
