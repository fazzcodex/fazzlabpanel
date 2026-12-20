@extends('layouts.admin')

@section('title')
    Daftar Server
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Server<small>Semua server yang tersedia di sistem.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li class="active">Server</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="{{ route('admin.servers.new') }}" class="btn btn-sm fazz-primary">
                <i class="fa fa-plus"></i> Buat Server
            </a>
        </div>
    </div>
@endsection

@section('content')
    @php
        $serverSearch = request()->input('filter')['*'] ?? '';
        $columns = [
            ['key' => 'nama', 'label' => 'Nama Server'],
            ['key' => 'uuid', 'label' => 'UUID'],
            ['key' => 'pemilik', 'label' => 'Pemilik'],
            ['key' => 'node', 'label' => 'Node'],
            ['key' => 'koneksi', 'label' => 'Koneksi'],
            ['key' => 'status', 'label' => 'Status'],
        ];
    @endphp
    <div class="row">
        <div class="col-xs-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Daftar Server</h3>
                </div>
                @include('partials.admin.table-toolbar', [
                    'page' => 'servers',
                    'searchAction' => route('admin.servers'),
                    'searchName' => 'filter[*]',
                    'searchValue' => $serverSearch,
                    'searchPlaceholder' => 'Cari...',
                    'filters' => [],
                    'columns' => $columns,
                    'actions' => [],
                    'resetUrl' => route('admin.servers'),
                ])
                <div class="box-body table-responsive no-padding">
                    <table class="table table-hover fazz-table">
                        <thead>
                            <tr>
                                <th data-col="nama">Nama Server</th>
                                <th data-col="uuid">UUID</th>
                                <th data-col="pemilik">Pemilik</th>
                                <th data-col="node">Node</th>
                                <th data-col="koneksi" class="fazz-num">Koneksi</th>
                                <th data-col="status" class="text-center">Status</th>
                                <th data-col="actions" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($servers as $server)
                                <tr data-server="{{ $server->uuidShort }}">
                                    <td data-col="nama"><a href="{{ route('admin.servers.view', $server->id) }}">{{ $server->name }}</a></td>
                                    <td data-col="uuid"><code title="{{ $server->uuid }}">{{ $server->uuid }}</code></td>
                                    <td data-col="pemilik"><a href="{{ route('admin.users.view', $server->user->id) }}">{{ $server->user->username }}</a></td>
                                    <td data-col="node"><a href="{{ route('admin.nodes.view', $server->node->id) }}">{{ $server->node->name }}</a></td>
                                    <td data-col="koneksi" class="fazz-num">
                                        <code>{{ $server->allocation->alias }}:{{ $server->allocation->port }}</code>
                                    </td>
                                    <td data-col="status" class="text-center">
                                        @if($server->isSuspended())
                                            <span class="label bg-maroon">Ditangguhkan</span>
                                        @elseif(! $server->isInstalled())
                                            <span class="label label-warning">Memasang</span>
                                        @else
                                            <span class="label label-success">Aktif</span>
                                        @endif
                                    </td>
                                    <td data-col="actions" class="text-center">
                                        <a class="btn btn-xs btn-default" href="/server/{{ $server->uuidShort }}"
                                           data-toggle="tooltip" title="Kelola server">
                                            <i class="fa fa-wrench"></i><span class="sr-only">Kelola</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($servers->hasPages())
                    <div class="box-footer with-border">
                        <div class="col-md-12 text-center">{!! $servers->appends(['filter' => Request::input('filter')])->render() !!}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        $('.console-popout').on('click', function (event) {
            event.preventDefault();
            window.open($(this).attr('href'), 'FazzLab Console', 'width=800,height=400');
        });
    </script>
@endsection
