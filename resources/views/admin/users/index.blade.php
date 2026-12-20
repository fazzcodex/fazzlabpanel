@extends('layouts.admin')

@section('title')
    Daftar Pengguna
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Pengguna<small>Semua pengguna yang terdaftar di sistem.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li class="active">Pengguna</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="{{ route('admin.users.new') }}" class="btn btn-sm fazz-primary">
                <i class="fa fa-plus"></i> Tambah Pengguna
            </a>
        </div>
    </div>
@endsection

@section('content')
    @php
        $columns = [
            ['key' => 'avatar', 'label' => 'Avatar'],
            ['key' => 'username', 'label' => 'Pengguna'],
            ['key' => 'email', 'label' => 'Email'],
            ['key' => 'role', 'label' => 'Peran'],
            ['key' => 'servers', 'label' => 'Server'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'twofa', 'label' => '2FA'],
            ['key' => 'last_login', 'label' => 'Login Terakhir'],
            ['key' => 'quota', 'label' => 'Kuota'],
        ];
        $toolbarFilters = [
            [
                'label' => 'Peran',
                'name' => 'filter[root_admin]',
                'options' => [
                    '' => 'Semua peran',
                    '0' => 'Pengguna',
                    '1' => 'Administrator',
                ],
                'current' => (string) request()->input('filter.root_admin', ''),
            ],
            [
                'label' => 'Status',
                'name' => 'filter[suspended]',
                'options' => [
                    '' => 'Semua status',
                    '0' => 'Aktif',
                    '1' => 'Ditangguhkan',
                ],
                'current' => (string) request()->input('filter.suspended', ''),
            ],
        ];
    @endphp
    <div class="row">
        <div class="col-xs-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Daftar Pengguna</h3>
                </div>
                @include('partials.admin.table-toolbar', [
                    'page' => 'users',
                    'searchAction' => route('admin.users'),
                    'searchName' => 'filter[search]',
                    'searchValue' => request()->input('filter.search', ''),
                    'searchPlaceholder' => 'Cari...',
                    'filters' => $toolbarFilters,
                    'columns' => $columns,
                    'actions' => [],
                    'resetUrl' => route('admin.users'),
                ])
                <div class="box-body table-responsive no-padding">
                    <form action="{{ route('admin.users.bulk') }}" method="POST" id="bulk-user-form">
                        {!! csrf_field() !!}
                        <div class="box-header with-border" style="background-color: #f8fafc;">
                            <div class="form-inline">
                                <label class="control-label" for="bulk-action" style="margin-right: 6px;">Aksi massal</label>
                                <select name="action" id="bulk-action" class="form-control input-sm">
                                    <option value="activate">Aktifkan</option>
                                    <option value="suspend">Tangguhkan</option>
                                    <option value="role">Ubah peran menjadi</option>
                                    <option value="delete">Hapus</option>
                                </select>
                                <select name="role" class="form-control input-sm" style="margin-left: 4px;">
                                    <option value="0">Pengguna</option>
                                    <option value="1">Administrator</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-default" style="margin-left: 4px;"
                                        onclick="return confirm('Terapkan aksi massal ini kepada pengguna yang dipilih?');">
                                    Terapkan
                                </button>
                                <span class="text-muted small" style="margin-left: 8px;">Centang pengguna pada tabel di bawah.</span>
                            </div>
                        </div>
                        <table class="table table-hover fazz-table">
                            <thead>
                                <tr>
                                    <th data-col="check" width="28"><i class="fa fa-check-square-o"></i></th>
                                    <th data-col="avatar">Avatar</th>
                                    <th data-col="username">@include('admin.users.partials.sort-header', ['column' => 'username', 'label' => 'Pengguna'])</th>
                                    <th data-col="email">@include('admin.users.partials.sort-header', ['column' => 'email', 'label' => 'Email'])</th>
                                    <th data-col="role">@include('admin.users.partials.sort-header', ['column' => 'root_admin', 'label' => 'Peran'])</th>
                                    <th data-col="servers" class="text-center fazz-num">@include('admin.users.partials.sort-header', ['column' => 'servers_count', 'label' => 'Server'])</th>
                                    <th data-col="status" class="text-center">@include('admin.users.partials.sort-header', ['column' => 'suspended', 'label' => 'Status'])</th>
                                    <th data-col="twofa" class="text-center">2FA</th>
                                    <th data-col="last_login" class="text-center">@include('admin.users.partials.sort-header', ['column' => 'last_login_at', 'label' => 'Login Terakhir'])</th>
                                    <th data-col="quota">Kuota</th>
                                    <th data-col="actions" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $user)
                                    <tr class="align-middle">
                                        <td data-col="check">
                                            <input type="checkbox" name="users[]" value="{{ $user->id }}"
                                                   @if((int) auth()->id() === (int) $user->id) disabled @endif>
                                        </td>
                                        <td data-col="avatar">
                                            @if($user->gravatar)
                                                <img src="https://www.gravatar.com/avatar/{{ md5(strtolower($user->email)) }}?s=48&d=mp"
                                                     class="img-circle" style="height: 32px; width: 32px;" alt="Avatar">
                                            @else
                                                <span class="inline-flex items-center justify-center"
                                                      style="display:inline-flex;align-items:center;justify-content:center;height:32px;width:32px;border-radius:50%;background-color:#ea580c;color:#fff;font-weight:600;">
                                                    {{ strtoupper(mb_substr($user->username, 0, 1)) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td data-col="username">
                                            <a href="{{ route('admin.users.view', $user->id) }}">{{ $user->username }}</a>
                                            <small class="text-muted display-block">{{ $user->name ?: 'Tanpa nama' }}</small>
                                        </td>
                                        <td data-col="email">{{ $user->email }}</td>
                                        <td data-col="role">
                                            @if($user->root_admin)
                                                <span class="label" style="background-color:#06b6d4;color:#083344;">Administrator</span>
                                            @else
                                                <span class="label" style="background-color:#ea580c;color:#fff;">Pengguna</span>
                                            @endif
                                        </td>
                                        <td data-col="servers" class="text-center fazz-num">
                                            <a href="{{ route('admin.servers', ['filter[owner_id]' => $user->id]) }}">{{ $user->servers_count }}</a>
                                            <small class="text-muted display-block">/ {{ $user->subuser_of_count }} akses</small>
                                        </td>
                                        <td data-col="status" class="text-center">
                                            @if($user->isSuspended())
                                                <span class="label label-warning">Ditangguhkan</span>
                                            @else
                                                <span class="label label-success">Aktif</span>
                                            @endif
                                        </td>
                                        <td data-col="twofa" class="text-center">
                                            @if($user->use_totp)
                                                <i class="fa fa-lock text-green" title="2FA aktif"></i>
                                                <span class="sr-only">Aktif</span>
                                            @else
                                                <i class="fa fa-unlock text-red" title="2FA nonaktif"></i>
                                                <span class="sr-only">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td data-col="last_login" class="text-center">
                                            <small>{{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Belum pernah' }}</small>
                                        </td>
                                        <td data-col="quota">
                                            <small class="text-muted">
                                                {{ $user->max_servers ?? '∞' }} server &middot;
                                                {{ $user->cpu_limit ?? '∞' }}% CPU &middot;
                                                {{ $user->memory_limit ?? '∞' }} MB RAM &middot;
                                                {{ $user->disk_limit ?? '∞' }} MB disk
                                            </small>
                                        </td>
                                        <td data-col="actions" class="text-center">
                                            <a href="{{ route('admin.users.view', $user->id) }}" class="btn btn-xs btn-primary">
                                                <i class="fa fa-eye"></i> Kelola
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </form>
                </div>
                @if($users->hasPages())
                    <div class="box-footer with-border">
                        <div class="col-md-12 text-center">{!! $users->appends(request()->except('page'))->render() !!}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
