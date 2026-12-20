@extends('layouts.admin')

@section('title')
    {{ $giveaway->exists ? 'Edit Giveaway' : 'Buat Giveaway' }}
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>{{ $giveaway->exists ? 'Edit Giveaway' : 'Buat Giveaway' }}<small>Atur hadiah, jumlah pemenang, dan jadwal pendaftaran.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li><a href="{{ route('admin.store.giveaways') }}">Giveaway</a></li>
            <li class="active">{{ $giveaway->exists ? 'Edit' : 'Buat' }}</li>
        </ol>
    </div>
@endsection

@section('content')
    @php
        $drawn = $giveaway->exists && $giveaway->isDrawn();
        $opensAt = old('opens_at', $giveaway->opens_at?->format('Y-m-d\TH:i'));
        $closesAt = old('closes_at', $giveaway->closes_at?->format('Y-m-d\TH:i'));
    @endphp
    <div class="store-admin">
        <form action="{{ $giveaway->exists ? route('admin.store.giveaways.update', $giveaway) : route('admin.store.giveaways.store') }}" method="POST">
            {!! csrf_field() !!}
            @if($giveaway->exists)
                @method('PATCH')
            @endif

            @if(isset($errors) && $errors->any())
                <div class="alert alert-danger">
                    <ul class="list-unstyled" style="margin-bottom:0">
                        @foreach($errors->all() as $error)
                            <li><i class="fa fa-exclamation-circle"></i> {{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Informasi Giveaway</h3></div>
                <div class="box-body">
                    <div class="row">
                        <div class="form-group col-md-8">
                            <label for="title">Judul Giveaway</label>
                            <input type="text" id="title" name="title" class="form-control" maxlength="191" required
                                value="{{ old('title', $giveaway->title) }}" placeholder="Contoh: Giveaway Server Debian 1 Tahun">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="plan_id">Paket Hadiah</label>
                            <select id="plan_id" name="plan_id" class="form-control" required>
                                <option value="">Pilih paket</option>
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}" @selected((int) old('plan_id', $giveaway->plan_id) === (int) $plan->id)>
                                        {{ $plan->name }} — {{ $plan->cpu }}% CPU / {{ $plan->memory }} MB / {{ $plan->disk }} MB ({{ $plan->duration_days }} hari)
                                    </option>
                                @endforeach
                            </select>
                            <p class="help-block">Pemenang mendapatkan server sesuai paket ini selama durasi paket.</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Deskripsi</label>
                        <textarea id="description" name="description" class="form-control" rows="4" maxlength="4000"
                            placeholder="Jelaskan hadiah, syarat, dan cara pengumuman pemenang.">{{ old('description', $giveaway->description) }}</textarea>
                    </div>

                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="winner_count">Jumlah Pemenang</label>
                            <input type="number" id="winner_count" name="winner_count" class="form-control" min="1" max="50" required
                                value="{{ old('winner_count', $giveaway->winner_count ?: 1) }}">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="opens_at">Pendaftaran Dibuka</label>
                            <input type="datetime-local" id="opens_at" name="opens_at" class="form-control"
                                value="{{ $opensAt }}">
                            <p class="help-block">Kosongkan agar langsung dibuka saat status aktif.</p>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="closes_at">Pendaftaran Ditutup</label>
                            <input type="datetime-local" id="closes_at" name="closes_at" class="form-control" required
                                value="{{ $closesAt }}">
                            <p class="help-block">Pemenang diundi otomatis setelah waktu ini.</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        @if($drawn)
                            <input type="hidden" name="status" value="{{ \Pterodactyl\Models\Giveaway::STATUS_OPEN }}">
                            <p class="form-control-static">
                                <span class="label store-status store-status-drawn">Sudah diundi</span>
                                <span class="text-muted">Status giveaway yang sudah diundi tidak dapat diubah lagi.</span>
                            </p>
                        @else
                            @php
                                $statusValue = old('status', in_array($giveaway->status, [\Pterodactyl\Models\Giveaway::STATUS_DRAFT, \Pterodactyl\Models\Giveaway::STATUS_OPEN], true)
                                    ? $giveaway->status
                                    : \Pterodactyl\Models\Giveaway::STATUS_OPEN);
                            @endphp
                            @if($giveaway->exists && $giveaway->status === \Pterodactyl\Models\Giveaway::STATUS_CANCELLED)
                                <div class="alert alert-warning" style="margin-bottom:10px">Giveaway ini sudah dibatalkan. Pilih Aktif lalu simpan untuk membuka pendaftaran kembali.</div>
                            @endif
                            <select id="status" name="status" class="form-control" style="max-width:260px">
                                <option value="{{ \Pterodactyl\Models\Giveaway::STATUS_DRAFT }}" @selected($statusValue === \Pterodactyl\Models\Giveaway::STATUS_DRAFT)>Draf — belum tampil ke pengguna</option>
                                <option value="{{ \Pterodactyl\Models\Giveaway::STATUS_OPEN }}" @selected($statusValue === \Pterodactyl\Models\Giveaway::STATUS_OPEN)>Aktif — pendaftaran dibuka</option>
                            </select>
                            <p class="help-block">Giveaway draf tidak dapat diikuti pengguna. Ubah ke aktif saat siap diumumkan.</p>
                        @endif
                    </div>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn fazz-primary"><i class="fa fa-save"></i> Simpan Giveaway</button>
                    <a href="{{ $giveaway->exists ? route('admin.store.giveaways.show', $giveaway) : route('admin.store.giveaways') }}" class="btn btn-default">Batal</a>
                </div>
            </div>
        </form>
    </div>
    <style>
        .store-admin { --store-bg:#1c1917; --store-panel:#29221d; --store-border:#3a2b20; --store-accent:#ea580c; --store-accent-soft:#fb923c; --store-text:#f5eee7; }
        .store-box { background:var(--store-bg); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-box .box-header,.store-box .box-footer { border-color:var(--store-border); color:var(--store-accent-soft); background:transparent; }
        .store-box label { color:var(--store-accent-soft); }
        .store-box .form-control { background:var(--store-panel); border-color:#4b382a; color:var(--store-text); }
        .store-box .help-block { color:#b8a699; }
        .store-status { display:inline-block; padding:3px 8px; border-radius:3px; font-size:11px; }
        .store-status-drawn { background:rgba(251,146,60,.18); color:#fdba74; }
    </style>
@endsection
