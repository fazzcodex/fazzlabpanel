@extends('layouts.admin')

@section('title', 'Kuota Kelas/Tim')

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Kuota Kelas/Tim<small>Satu batas server bersama untuk anggota kelas atau tim.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Kuota Kelas/Tim</li>
        </ol>
    </div>
@endsection

@section('content')
    @php
        $poolService = app(\Pterodactyl\Services\Fazz\ServerPoolService::class);
    @endphp

    <div class="row">
        <div class="col-md-5">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Buat Kelas/Tim</h3></div>
                <form method="POST" action="{{ route('admin.fazz.pools.store') }}" class="box-body">
                    @csrf
                    <div class="form-group">
                        <label>Nama</label>
                        <input name="name" class="form-control" value="{{ old('name') }}" placeholder="Kelas Web Dasar" required>
                        @error('name')<p class="text-danger small">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label>Pemilik / pengelola</label>
                        <select name="owner_id" class="form-control" required>
                            <option value="">Pilih pengguna</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" @selected(old('owner_id') == $user->id)>{{ $user->username }} &mdash; {{ $user->email }}</option>
                            @endforeach
                        </select>
                        @error('owner_id')<p class="text-danger small">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label>Maksimal server bersama</label>
                        <input type="number" name="max_servers" class="form-control" min="0" value="{{ old('max_servers') }}" placeholder="Kosongkan untuk tanpa batas">
                        <p class="help-block">0 atau kosong berarti tidak dibatasi.</p>
                        @error('max_servers')<p class="text-danger small">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" class="form-control" rows="2">{{ old('description') }}</textarea>
                    </div>
                    <button type="submit" class="btn fazz-primary">Buat Kelas/Tim</button>
                </form>
            </div>
        </div>
        <div class="col-md-7">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Daftar Kelas/Tim</h3></div>
                <div class="box-body table-responsive">
                    @if($pools->isEmpty())
                        <p class="text-muted">Belum ada kelas/tim. Buat yang pertama di sebelah kiri.</p>
                    @else
                        <table class="table table-striped fazz-table">
                            <thead><tr><th>Nama</th><th>Pemilik</th><th>Kuota</th><th>Anggota</th><th></th></tr></thead>
                            <tbody>
                                @foreach($pools as $pool)
                                    <tr>
                                        <td>{{ $pool->name }}</td>
                                        <td>{{ $pool->owner?->username ?? '-' }}</td>
                                        <td>{{ $pool->max_servers !== null ? $pool->max_servers : '∞' }} / {{ $poolService->serverCount($pool) }} terpakai</td>
                                        <td>{{ $pool->members_count }}</td>
                                        <td><a href="#pool-{{ $pool->id }}">Kelola</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @foreach($pools as $pool)
        <div id="pool-{{ $pool->id }}" class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{{ $pool->name }} <small>{{ $pool->description }}</small></h3>
                <div class="box-tools">
                    <form method="POST" action="{{ route('admin.fazz.pools.destroy', $pool) }}" class="inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Hapus kelas/tim ini? Anggota tidak akan dihapus.')">Hapus</button>
                    </form>
                </div>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-4">
                        <form method="POST" action="{{ route('admin.fazz.pools.update', $pool) }}">
                            @csrf @method('PATCH')
                            <div class="form-group">
                                <label>Nama</label>
                                <input name="name" class="form-control" value="{{ $pool->name }}" required>
                            </div>
                            <div class="form-group">
                                <label>Maksimal server bersama</label>
                                <input type="number" name="max_servers" class="form-control" min="0" value="{{ $pool->max_servers }}">
                            </div>
                            <div class="form-group">
                                <label>Deskripsi</label>
                                <textarea name="description" class="form-control" rows="2">{{ $pool->description }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-sm fazz-primary">Simpan</button>
                        </form>
                    </div>
                    <div class="col-md-4">
                        <h4>Anggota</h4>
                        <table class="table table-condensed fazz-table">
                            <tbody>
                                @foreach($pool->members as $member)
                                    <tr>
                                        <td>{{ $member->username }}</td>
                                        <td><span class="label {{ $member->pivot->role === 'owner' ? 'label-warning' : 'label-default' }}">{{ $member->pivot->role }}</span></td>
                                        <td class="text-right">
                                            @if($member->id !== $pool->owner_id)
                                                <form method="POST" action="{{ route('admin.fazz.pools.members.destroy', [$pool, $member]) }}" class="inline">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-xs btn-danger">Keluarkan</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-4">
                        <h4>Tambah Anggota</h4>
                        <form method="POST" action="{{ route('admin.fazz.pools.members.store', $pool) }}">
                            @csrf
                            <div class="form-group">
                                <select name="user_id" class="form-control" required>
                                    <option value="">Pilih pengguna</option>
                                    @foreach($users as $user)
                                        @if(!$pool->members->contains('id', $user->id))
                                            <option value="{{ $user->id }}">{{ $user->username }} &mdash; {{ $user->email }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                @error('user_id')<p class="text-danger small">{{ $message }}</p>@enderror
                            </div>
                            <button type="submit" class="btn btn-sm fazz-primary">Tambah</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection
