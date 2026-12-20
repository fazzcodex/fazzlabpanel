@extends('layouts.admin')

@section('title')
    Kelola Pengguna: {{ $user->username }}
@endsection

@section('content-header')
    <h1>{{ $user->name ?: $user->username }}<small>{{ $user->username }}</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.users') }}">Pengguna</a></li>
        <li class="active">{{ $user->username }}</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-body" style="border-left: 4px solid #06b6d4;">
                <div class="flex items-center gap-3" style="display:flex;align-items:center;gap:12px;">
                    @if($user->gravatar)
                        <img src="https://www.gravatar.com/avatar/{{ md5(strtolower($user->email)) }}?s=96&d=mp"
                             class="img-circle" style="height:64px;width:64px;" alt="Avatar">
                    @else
                        <span style="display:inline-flex;align-items:center;justify-content:center;height:64px;width:64px;border-radius:50%;background-color:#ea580c;color:#fff;font-size:24px;font-weight:600;">
                            {{ strtoupper(mb_substr($user->username, 0, 1)) }}
                        </span>
                    @endif
                    <div>
                        <h4 class="no-margin" style="color:#0f172a;">{{ $user->name ?: 'Tanpa nama' }}</h4>
                        <p class="no-margin text-muted">{{ $user->email }} &middot; ID <code>#{{ $user->id }}</code></p>
                    </div>
                    <div style="margin-left:auto;text-align:right;">
                        @if($user->root_admin)
                            <span class="label" style="background-color:#06b6d4;color:#083344;">Administrator</span>
                        @else
                            <span class="label" style="background-color:#ea580c;color:#fff;">Pengguna</span>
                        @endif
                        @if($user->isSuspended())
                            <span class="label label-warning">Ditangguhkan</span>
                        @else
                            <span class="label label-success">Aktif</span>
                        @endif
                        <p class="no-margin text-muted small" style="margin-top:6px;">
                            2FA: {{ $user->use_totp ? 'Aktif' : 'Nonaktif' }} &middot;
                            Login terakhir: {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Belum pernah' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('admin.users.view', $user->id) }}" method="post">
        <div class="col-md-6">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Identitas</h3>
                </div>
                <div class="box-body">
                    <div class="form-group">
                        <label for="email" class="control-label">Email</label>
                        <div>
                            <input type="email" name="email" value="{{ $user->email }}" class="form-control form-autocomplete-stop">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="username" class="control-label">Username</label>
                        <div>
                            <input type="text" name="username" value="{{ $user->username }}" class="form-control form-autocomplete-stop">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="name_first" class="control-label">Nama Depan</label>
                        <div>
                            <input type="text" name="name_first" value="{{ $user->name_first }}" class="form-control form-autocomplete-stop">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="name_last" class="control-label">Nama Belakang</label>
                        <div>
                            <input type="text" name="name_last" value="{{ $user->name_last }}" class="form-control form-autocomplete-stop">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label">Bahasa Default</label>
                        <div>
                            <select name="language" class="form-control">
                                @foreach($languages as $key => $value)
                                    <option value="{{ $key }}" @if($user->language === $key) selected @endif>{{ $value }}</option>
                                @endforeach
                            </select>
                            <p class="text-muted"><small>Bahasa yang digunakan panel saat pengguna ini masuk.</small></p>
                        </div>
                    </div>
                </div>
                <div class="box-footer">
                    {!! csrf_field() !!}
                    {!! method_field('PATCH') !!}
                    <input type="submit" value="Perbarui Pengguna" class="btn btn-sm" style="background-color:#ea580c;color:#fff;">
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Kata Sandi</h3>
                </div>
                <div class="box-body">
                    <div class="alert alert-success" style="display:none;margin-bottom:10px;" id="gen_pass"></div>
                    <div class="form-group no-margin-bottom">
                        <label for="password" class="control-label">Kata Sandi <span class="field-optional"></span></label>
                        <div>
                            <input type="password" id="password" name="password" class="form-control form-autocomplete-stop">
                            <p class="text-muted small">Biarkan kosong untuk mempertahankan kata sandi saat ini. Pengguna tidak akan diberi tahu jika kata sandi diubah.</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Peran</h3>
                </div>
                <div class="box-body">
                    <div class="form-group">
                        <label for="root_admin" class="control-label">Administrator</label>
                        <div>
                            <select name="root_admin" class="form-control">
                                <option value="0">Tidak</option>
                                <option value="1" {{ $user->root_admin ? 'selected="selected"' : '' }}>Ya</option>
                            </select>
                            <p class="text-muted"><small>Memberikan akses administrasi penuh kepada pengguna ini.</small></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Kuota Pengguna</h3>
                </div>
                <div class="box-body">
                    <div class="alert alert-info" style="border-left:3px solid #06b6d4;">
                        Kosongkan kolom untuk kuota tanpa batas. Kuota ini saat ini hanya disimpan dan ditampilkan.
                    </div>
                    <div class="form-group">
                        <label for="max_servers" class="control-label">Jumlah Server Maksimal</label>
                        <input type="number" min="0" id="max_servers" name="max_servers" class="form-control"
                               value="{{ old('max_servers', $user->max_servers) }}">
                    </div>
                    <div class="form-group">
                        <label for="cpu_limit" class="control-label">Batas CPU (%)</label>
                        <input type="number" min="0" id="cpu_limit" name="cpu_limit" class="form-control"
                               value="{{ old('cpu_limit', $user->cpu_limit) }}">
                    </div>
                    <div class="form-group">
                        <label for="memory_limit" class="control-label">Batas Memori (MB)</label>
                        <input type="number" min="0" id="memory_limit" name="memory_limit" class="form-control"
                               value="{{ old('memory_limit', $user->memory_limit) }}">
                    </div>
                    <div class="form-group">
                        <label for="disk_limit" class="control-label">Batas Disk (MB)</label>
                        <input type="number" min="0" id="disk_limit" name="disk_limit" class="form-control"
                               value="{{ old('disk_limit', $user->disk_limit) }}">
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Catatan Administrator</h3>
                </div>
                <div class="box-body">
                    <textarea name="admin_notes" class="form-control" rows="6"
                              placeholder="Catatan internal untuk tim admin...">{{ old('admin_notes', $user->admin_notes) }}</textarea>
                    <p class="text-muted small">Catatan ini hanya terlihat oleh administrator.</p>
                </div>
            </div>
        </div>
    </form>

    <div class="col-md-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title" style="border-left: 3px solid #ea580c; padding-left: 8px;">Aksi Pengguna</h3>
            </div>
            <div class="box-body">
                <div class="flex flex-wrap items-center gap-2" style="display:flex;flex-wrap:wrap;gap:8px;">
                    <form action="{{ route('admin.users.status', $user->id) }}" method="POST">
                        {!! csrf_field() !!}
                        <input type="hidden" name="suspended" value="{{ $user->isSuspended() ? 0 : 1 }}">
                        <button type="submit" class="btn btn-sm" style="background-color:{{ $user->isSuspended() ? '#06b6d4' : '#ea580c' }};color:#fff;"
                                @if((int) auth()->id() === (int) $user->id) disabled @endif>
                            <i class="fa {{ $user->isSuspended() ? 'fa-check-circle' : 'fa-ban' }}"></i>
                            {{ $user->isSuspended() ? 'Aktifkan Pengguna' : 'Tangguhkan Pengguna' }}
                        </button>
                    </form>
                    <form action="{{ route('admin.users.bulk') }}" method="POST">
                        {!! csrf_field() !!}
                        <input type="hidden" name="action" value="role">
                        <input type="hidden" name="users[]" value="{{ $user->id }}">
                        <input type="hidden" name="role" value="{{ $user->root_admin ? 0 : 1 }}">
                        <button type="submit" class="btn btn-sm btn-default">
                            <i class="fa fa-user-secret"></i> {{ $user->root_admin ? 'Jadikan Pengguna' : 'Jadikan Administrator' }}
                        </button>
                    </form>
                    <form action="{{ route('admin.users.invite', $user->id) }}" method="POST">
                        {!! csrf_field() !!}
                        <button type="submit" class="btn btn-sm btn-default">
                            <i class="fa fa-envelope"></i> Kirim Ulang Undangan
                        </button>
                    </form>
                    <form action="{{ route('admin.users.impersonate', $user->id) }}" method="POST">
                        {!! csrf_field() !!}
                        <button type="submit" class="btn btn-sm btn-default"
                                @if((int) auth()->id() === (int) $user->id) disabled @endif>
                            <i class="fa fa-user"></i> Masuk Sebagai Pengguna
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Server Milik Pengguna</h3>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Server</th>
                            <th>Status</th>
                            <th class="text-center">Spesifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($servers as $server)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.servers.view', $server->id) }}">{{ $server->name }}</a>
                                    <small class="text-muted display-block"><code>{{ $server->uuid }}</code></small>
                                </td>
                                <td>
                                    <span class="label {{ $server->status === 'suspended' ? 'label-warning' : 'label-success' }}">
                                        {{ $server->status === 'suspended' ? 'Ditangguhkan' : ($server->status ?: 'Aktif') }}
                                    </span>
                                </td>
                                <td class="text-center"><small>{{ $server->cpu }}% / {{ $server->memory }} MB / {{ $server->disk }} MB</small></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted">Pengguna ini belum memiliki server.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Kunci API</h3>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Identifier</th>
                            <th>Catatan</th>
                            <th>Terakhir Digunakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($apiKeys as $apiKey)
                            <tr>
                                <td><code>{{ $apiKey->identifier }}</code></td>
                                <td>{{ $apiKey->memo ?: '-' }}</td>
                                <td><small>{{ $apiKey->last_used_at ? $apiKey->last_used_at->diffForHumans() : 'Tidak pernah' }}</small></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted">Tidak ada kunci API untuk pengguna ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Aktivitas Terbaru</h3>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Acara</th>
                            <th>Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($activity as $entry)
                            <tr>
                                <td><small>{{ $entry->timestamp ? $entry->timestamp->diffForHumans() : '-' }}</small></td>
                                <td><code>{{ $entry->event }}</code></td>
                                <td>{{ $entry->description ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted">Belum ada aktivitas yang tercatat untuk pengguna ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xs-12">
        <div class="box box-danger">
            <div class="box-header with-border">
                <h3 class="box-title">Hapus Pengguna</h3>
            </div>
            <div class="box-body">
                <p class="no-margin">Tidak boleh ada server yang terkait dengan akun ini sebelum akun dapat dihapus.</p>
            </div>
            <div class="box-footer">
                <form action="{{ route('admin.users.view', $user->id) }}" method="POST"
                      onsubmit="return confirm('Hapus pengguna ini secara permanen? Tindakan ini tidak dapat dibatalkan.');">
                    {!! csrf_field() !!}
                    {!! method_field('DELETE') !!}
                    <input id="delete" type="submit" class="btn btn-sm btn-danger pull-right"
                           {{ $user->servers->count() < 1 ?: 'disabled' }} value="Hapus Pengguna" />
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
