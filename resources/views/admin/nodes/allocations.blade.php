@extends('layouts.admin')

@section('title')
    {{ $node->name }}: Pengelola Alokasi
@endsection

@section('content-header')
    <h1>{{ $node->name }}<small>Kelola alokasi IP dan port secara massal.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.nodes') }}">Nodes</a></li>
        <li><a href="{{ route('admin.nodes.view', $node->id) }}">{{ $node->name }}</a></li>
        <li class="active">Alokasi</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <div class="col-xs-12">
        <div class="nav-tabs-custom nav-tabs-floating">
            <ul class="nav nav-tabs">
                <li><a href="{{ route('admin.nodes.view', $node->id) }}">Tentang</a></li>
                <li><a href="{{ route('admin.nodes.view.settings', $node->id) }}">Pengaturan</a></li>
                <li><a href="{{ route('admin.nodes.view.configuration', $node->id) }}">Konfigurasi</a></li>
                <li><a href="{{ route('admin.nodes.view.allocation', $node->id) }}">Alokasi</a></li>
                <li class="active"><a href="{{ route('admin.nodes.allocations', $node->id) }}">Pengelola Massal</a></li>
                <li><a href="{{ route('admin.nodes.view.servers', $node->id) }}">Server</a></li>
            </ul>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-sm-8">
        <form method="POST" action="{{ route('admin.nodes.allocations.bulk', $node->id) }}" id="delete-form" onsubmit="return confirm('Hapus alokasi yang dipilih? Alokasi yang sedang digunakan tidak akan dihapus.');">
            {!! csrf_field() !!}
            <input type="hidden" name="action" value="delete">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Alokasi yang Ada</h3>
                </div>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="select-all-allocations"></th>
                                <th>Alamat IP</th>
                                <th>Alias IP</th>
                                <th>Port</th>
                                <th>Ditugaskan Kepada</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($allocations as $allocation)
                                <tr>
                                    <td>
                                        @if(is_null($allocation->server_id))
                                            <input type="checkbox" name="allocations[]" value="{{ $allocation->id }}" class="allocation-checkbox">
                                        @else
                                            <input type="checkbox" disabled title="Alokasi sedang digunakan">
                                        @endif
                                    </td>
                                    <td>{{ $allocation->ip }}</td>
                                    <td>{{ $allocation->ip_alias ?: '-' }}</td>
                                    <td><code>{{ $allocation->port }}</code></td>
                                    <td>
                                        @if($allocation->server)
                                            <a href="{{ route('admin.servers.view', $allocation->server_id) }}">{{ $allocation->server->name }}</a>
                                        @else
                                            <span class="label label-warning">Belum digunakan</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Node ini belum memiliki alokasi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="box-footer clearfix">
                    <button type="submit" class="btn btn-danger btn-sm pull-right">Hapus Alokasi Terpilih</button>
                    <div class="text-center">
                        @if($allocations->hasPages())
                            {{ $allocations->render() }}
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>
    <div class="col-sm-4">
        <form method="POST" action="{{ route('admin.nodes.allocations.bulk', $node->id) }}">
            {!! csrf_field() !!}
            <input type="hidden" name="action" value="add">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">Tambah Rentang Port</h3>
                </div>
                <div class="box-body">
                    <div class="form-group">
                        <label for="allocationIp">Alamat IP</label>
                        <input type="text" class="form-control" id="allocationIp" name="ip" value="{{ old('ip') }}" placeholder="203.0.113.10" required>
                    </div>
                    <div class="form-group">
                        <label for="startPort">Port Awal</label>
                        <input type="number" class="form-control" id="startPort" name="start_port" value="{{ old('start_port') }}" min="1024" max="65535" required>
                    </div>
                    <div class="form-group">
                        <label for="endPort">Port Akhir</label>
                        <input type="number" class="form-control" id="endPort" name="end_port" value="{{ old('end_port') }}" min="1024" max="65535" required>
                    </div>
                    <div class="form-group">
                        <label for="allocationAlias">Alias IP <small class="text-muted">(opsional)</small></label>
                        <input type="text" class="form-control" id="allocationAlias" name="ip_alias" value="{{ old('ip_alias') }}" placeholder="alias">
                    </div>
                    <p class="text-muted small">Maksimal 500 port per batch. Port yang sudah ada akan dilewati.</p>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-success btn-sm pull-right">Tambah Alokasi</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        $('#select-all-allocations').on('change', function () {
            $('.allocation-checkbox').prop('checked', $(this).is(':checked'));
        });
    </script>
@endsection
