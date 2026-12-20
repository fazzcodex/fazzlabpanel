@extends('layouts.admin')

@section('title')
    {{ $plan->exists ? 'Edit Paket' : 'Tambah Paket' }}
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>{{ $plan->exists ? 'Edit Paket' : 'Tambah Paket' }}<small>Atur harga dan spesifikasi paket toko.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li><a href="{{ route('admin.store.plans') }}">Paket & Harga</a></li>
            <li class="active">{{ $plan->exists ? 'Edit' : 'Tambah' }}</li>
        </ol>
    </div>
@endsection

@section('content')
    <div class="store-admin">
        <form action="{{ $plan->exists ? route('admin.store.plans.update', $plan) : route('admin.store.plans.store') }}" method="POST">
            {!! csrf_field() !!}
            @if($plan->exists)
                @method('PATCH')
            @endif

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Informasi Paket</h3></div>
                <div class="box-body">
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label class="control-label">Nama</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $plan->name) }}" required>
                            @error('name')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-6">
                            <label class="control-label">Slug</label>
                            <input type="text" name="slug" class="form-control" value="{{ old('slug', $plan->slug) }}" required>
                            @error('slug')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label class="control-label">Egg</label>
                            <select name="egg_id" class="form-control">
                                <option value="">Default / pilih saat provisioning</option>
                                @foreach($eggs as $egg)
                                    <option value="{{ $egg->id }}" @selected((string) old('egg_id', $plan->egg_id) === (string) $egg->id)>{{ $egg->name }}</option>
                                @endforeach
                            </select>
                            @error('egg_id')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-3">
                            <label class="control-label">Harga (IDR)</label>
                            <input type="number" name="price" min="0" step="0.01" class="form-control" value="{{ old('price', $plan->price) }}" required>
                            <p class="help-block">Harga dalam Rupiah per periode. Bisa diubah kapan saja.</p>
                            @error('price')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-3">
                            <label class="control-label">Durasi (hari)</label>
                            <input type="number" name="duration_days" min="1" class="form-control" value="{{ old('duration_days', $plan->duration_days) }}" required>
                            @error('duration_days')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label">Deskripsi</label>
                        <textarea name="description" rows="3" class="form-control">{{ old('description', $plan->description) }}</textarea>
                        @error('description')<p class="text-danger small">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label class="control-label">Banner Console (opsional)</label>
                        <textarea name="console_banner" rows="3" class="form-control" placeholder="Maksimal 4 baris, contoh:&#10;Paket Pro · 4 GB RAM&#10;Dukungan prioritas 24/7">{{ old('console_banner', $plan->console_banner) }}</textarea>
                        <p class="help-block">Diterapkan ke variabel egg <code>FAZZLAB_BANNER</code> atau <code>SERVER_BANNER</code> saat server dibuat. Variabel ini hanya muncul bila egg memilikinya.</p>
                        @error('console_banner')<p class="text-danger small">{{ $message }}</p>@enderror
                    </div>
                    @php
                        $flagService = app(\Pterodactyl\Services\Store\PlanFeatureService::class);
                        $featureFlags = \Pterodactyl\Services\Store\PlanFeatureService::FLAGS;
                        $featureState = $plan->featureMatrix($featureFlags);
                        $featureLabels = [
                            'blueprints' => 'Blueprint', 'staging' => 'Staging', 'secrets' => 'Secrets Vault',
                            'autoheal' => 'Autoheal', 'backup_vault' => 'Backup Vault', 'status_page' => 'Halaman Status',
                            'spend_cap' => 'Batas Belanja', 'migration' => 'Pindah VPS', 'wallet' => 'Saldo',
                            'referral' => 'Referral', 'trial' => 'Trial', 'addons' => 'Add-on',
                            'auto_renew' => 'Perpanjang Otomatis', 'power_schedule' => 'Jadwal ON/OFF & Ujian',
                            'health_score' => 'Health Score', 'bandwidth' => 'Meteran Bandwidth',
                            'file_history' => 'Riwayat File', 'pooling' => 'Kuota Kelas/Tim',
                        ];
                    @endphp
                    <div class="form-group">
                        <label class="control-label">Fitur Paket</label>
                        <p class="help-block">Matriks fitur paket. Nilai awal mengikuti toggle global; setelah disimpan, toggle di sini yang berlaku untuk paket ini.</p>
                        <div class="row">
                            @foreach($featureFlags as $flag)
                                <div class="col-md-4">
                                    @include('admin.store.partials.toggle', [
                                        'name' => 'features[' . $flag . ']',
                                        'label' => $featureLabels[$flag] ?? $flag,
                                        'checked' => old('features.' . $flag, $featureState[$flag] ?? $flagService->globalEnabled($flag)),
                                    ])
                                </div>
                            @endforeach
                        </div>
                        @error('features')<p class="text-danger small">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Spesifikasi Resource</h3></div>
                <div class="box-body">
                    <div class="row">
                        <div class="form-group col-md-3"><label class="control-label">CPU (%)</label><input type="number" name="cpu" min="0" class="form-control" value="{{ old('cpu', $plan->cpu) }}" required>@error('cpu')<p class="text-danger small">{{ $message }}</p>@enderror</div>
                        <div class="form-group col-md-3"><label class="control-label">RAM (MB)</label><input type="number" name="memory" min="0" class="form-control" value="{{ old('memory', $plan->memory) }}" required>@error('memory')<p class="text-danger small">{{ $message }}</p>@enderror</div>
                        <div class="form-group col-md-3"><label class="control-label">Disk (MB)</label><input type="number" name="disk" min="0" class="form-control" value="{{ old('disk', $plan->disk) }}" required>@error('disk')<p class="text-danger small">{{ $message }}</p>@enderror</div>
                        <div class="form-group col-md-3"><label class="control-label">Swap (MB)</label><input type="number" name="swap" min="-1" class="form-control" value="{{ old('swap', $plan->swap) }}" required>@error('swap')<p class="text-danger small">{{ $message }}</p>@enderror</div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-3"><label class="control-label">IO</label><input type="number" name="io" min="0" class="form-control" value="{{ old('io', $plan->io) }}" required>@error('io')<p class="text-danger small">{{ $message }}</p>@enderror</div>
                        <div class="form-group col-md-3"><label class="control-label">Database</label><input type="number" name="databases" min="0" class="form-control" value="{{ old('databases', $plan->databases) }}" required>@error('databases')<p class="text-danger small">{{ $message }}</p>@enderror</div>
                        <div class="form-group col-md-3"><label class="control-label">Backup</label><input type="number" name="backups" min="0" class="form-control" value="{{ old('backups', $plan->backups) }}" required>@error('backups')<p class="text-danger small">{{ $message }}</p>@enderror</div>
                        <div class="form-group col-md-3"><label class="control-label">Allocation</label><input type="number" name="allocations" min="0" class="form-control" value="{{ old('allocations', $plan->allocations) }}" required>@error('allocations')<p class="text-danger small">{{ $message }}</p>@enderror</div>
                    </div>
                </div>
            </div>

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Pengaturan Tampilan</h3></div>
                <div class="box-body">
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label class="control-label">Urutan</label>
                            <input type="number" name="sort_order" min="0" class="form-control" value="{{ old('sort_order', $plan->sort_order) }}" required>
                            @error('sort_order')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-4">
                            <label class="control-label">Status</label>
                            <div style="margin-top:8px;">
                                @include('admin.store.partials.toggle', ['name' => 'active', 'label' => 'Aktifkan paket ini', 'checked' => old('active', $plan->active)])
                            </div>
                        </div>
                    </div>
                </div>
                <div class="box-footer">
                    <a href="{{ route('admin.store.plans') }}" class="btn btn-default">Batal</a>
                    <button type="submit" class="btn fazz-primary pull-right"><i class="fa fa-save"></i> {{ $plan->exists ? 'Simpan Perubahan' : 'Buat Paket' }}</button>
                </div>
            </div>
        </form>
    </div>
    <style>
        .store-admin { --store-bg:#1c1917; --store-panel:#29221d; --store-border:#3a2b20; --store-accent:#ea580c; --store-accent-soft:#fb923c; --store-text:#f5eee7; --store-muted:#b8a699; }
        .store-box { background:var(--store-bg); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-box .box-header,.store-box .box-footer { border-color:var(--store-border); color:var(--store-accent-soft); background:transparent; }
        .store-box .form-control { background:var(--store-panel); border-color:#4b382a; color:var(--store-text); }
        .store-box .form-control:focus { border-color:var(--store-accent); box-shadow:0 0 0 2px rgba(234,88,12,.15); }
        .store-box .control-label { color:var(--store-accent-soft); }
        .store-box .help-block,.store-box .text-muted { color:var(--store-muted); }
    </style>
@endsection
