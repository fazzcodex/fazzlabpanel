@extends('layouts.admin')

@section('title')
    Server — {{ $server->name }}
@endsection

@section('content-header')
    <h1>{{ $server->name }}<small>{{ str_limit($server->description) }}</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.servers') }}">Servers</a></li>
        <li class="active">{{ $server->name }}</li>
    </ol>
@endsection

@section('content')
@include('admin.servers.partials.navigation')
<div class="row">
    <div class="col-sm-8">
        <div class="row">
            <div class="col-xs-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">Information</h3>
                    </div>
                    <div class="box-body table-responsive no-padding">
                        <table class="table table-hover">
                            <tr>
                                <td>Internal Identifier</td>
                                <td><code>{{ $server->id }}</code></td>
                            </tr>
                            <tr>
                                <td>External Identifier</td>
                                @if(is_null($server->external_id))
                                    <td><span class="label label-default">Not Set</span></td>
                                @else
                                    <td><code>{{ $server->external_id }}</code></td>
                                @endif
                            </tr>
                            <tr>
                                <td>UUID / Docker Container ID</td>
                                <td><code>{{ $server->uuid }}</code></td>
                            </tr>
                            <tr>
                                <td>Current Egg</td>
                                <td>
                                    <a href="{{ route('admin.nests.view', $server->nest_id) }}">{{ $server->nest->name }}</a> ::
                                    <a href="{{ route('admin.nests.egg.view', $server->egg_id) }}">{{ $server->egg->name }}</a>
                                </td>
                            </tr>
                            <tr>
                                <td>Server Name</td>
                                <td>{{ $server->name }}</td>
                            </tr>
                            <tr>
                                <td>CPU Limit</td>
                                <td>
                                    @if($server->cpu === 0)
                                        <code>Unlimited</code>
                                    @else
                                        <code>{{ $server->cpu }}%</code>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>CPU Pinning</td>
                                <td>
                                    @if($server->threads != null)
                                        <code>{{ $server->threads }}</code>
                                    @else
                                        <span class="label label-default">Not Set</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>Memory</td>
                                <td>
                                    @if($server->memory === 0)
                                        <code>Unlimited</code>
                                    @else
                                        <code>{{ $server->memory }}MiB</code>
                                    @endif
                                    /
                                    @if($server->swap === 0)
                                        <code data-toggle="tooltip" data-placement="top" title="Swap Space">Not Set</code>
                                    @elseif($server->swap === -1)
                                        <code data-toggle="tooltip" data-placement="top" title="Swap Space">Unlimited</code>
                                    @else
                                        <code data-toggle="tooltip" data-placement="top" title="Swap Space"> {{ $server->swap }}MiB</code>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>Disk Space</td>
                                <td>
                                    @if($server->disk === 0)
                                        <code>Unlimited</code>
                                    @else
                                        <code>{{ $server->disk }}MiB</code>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>Block IO Weight</td>
                                <td><code>{{ $server->io }}</code></td>
                            </tr>
                            <tr>
                                <td>Default Connection</td>
                                <td><code>{{ $server->allocation->ip }}:{{ $server->allocation->port }}</code></td>
                            </tr>
                            <tr>
                                <td>Connection Alias</td>
                                <td>
                                    @if($server->allocation->alias !== $server->allocation->ip)
                                        <code>{{ $server->allocation->alias }}:{{ $server->allocation->port }}</code>
                                    @else
                                        <span class="label label-default">No Alias Assigned</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="box box-primary">
            <div class="box-body" style="padding-bottom: 0px;">
                <div class="row">
                    @if($server->isSuspended())
                        <div class="col-sm-12">
                            <div class="small-box bg-yellow">
                                <div class="inner">
                                    <h3 class="no-margin">Suspended</h3>
                                </div>
                            </div>
                        </div>
                    @endif
                    @if(!$server->isInstalled())
                        <div class="col-sm-12">
                            <div class="small-box {{ (! $server->isInstalled()) ? 'bg-blue' : 'bg-maroon' }}">
                                <div class="inner">
                                    <h3 class="no-margin">{{ (! $server->isInstalled()) ? 'Installing' : 'Install Failed' }}</h3>
                                </div>
                            </div>
                        </div>
                    @endif
                    <div class="col-sm-12">
                        <div class="small-box bg-gray">
                            <div class="inner">
                                <h3>{{ str_limit($server->user->username, 16) }}</h3>
                                <p>Server Owner</p>
                            </div>
                            <div class="icon"><i class="fa fa-user"></i></div>
                            <a href="{{ route('admin.users.view', $server->user->id) }}" class="small-box-footer">
                                More info <i class="fa fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="small-box bg-gray">
                            <div class="inner">
                                <h3>{{ str_limit($server->node->name, 16) }}</h3>
                                <p>Server Node</p>
                            </div>
                            <div class="icon"><i class="fa fa-codepen"></i></div>
                            <a href="{{ route('admin.nodes.view', $server->node->id) }}" class="small-box-footer">
                                More info <i class="fa fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-sm-6">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title" style="border-left: 3px solid #ea580c; padding-left: 8px;">Mode Maintenance</h3>
            </div>
            <form action="{{ route('admin.servers.view.maintenance', $server->id) }}" method="POST">
                {!! csrf_field() !!}
                <div class="box-body">
                    @if($server->isInMaintenance())
                        <div class="alert alert-warning" style="border-left: 3px solid #ea580c;">
                            Server sedang dalam mode maintenance.
                            @if($server->maintenance_reason)
                                <br><small>Alasan: {{ $server->maintenance_reason }}</small>
                            @endif
                        </div>
                    @endif
                    <div class="form-group">
                        <label for="maintenance_mode" class="control-label">Status Maintenance</label>
                        <select name="maintenance_mode" id="maintenance_mode" class="form-control">
                            <option value="1" @if($server->isInMaintenance()) selected @endif>Aktifkan maintenance</option>
                            <option value="0" @if(!$server->isInMaintenance()) selected @endif>Nonaktifkan maintenance</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="maintenance_reason" class="control-label">Alasan <span class="field-optional"></span></label>
                        <input type="text" name="maintenance_reason" id="maintenance_reason" class="form-control"
                               maxlength="500" value="{{ old('maintenance_reason', $server->maintenance_reason) }}"
                               placeholder="Contoh: pembaruan komponen server">
                        <p class="text-muted small">Alasan ditampilkan pada status maintenance server.</p>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-sm" style="background-color:#ea580c;color:#fff;">
                        <i class="fa fa-wrench"></i> Simpan Mode Maintenance
                    </button>
                </div>
            </form>
        </div>
    </div>
    <div class="col-sm-6">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title" style="border-left: 3px solid #06b6d4; padding-left: 8px;">Pindahkan Server</h3>
            </div>
            <form action="{{ route('admin.servers.view.transfer', $server->id) }}" method="POST">
                {!! csrf_field() !!}
                <div class="box-body">
                    <div class="alert alert-info" style="border-left: 3px solid #06b6d4;">
                        Perpindahan node hanya mengubah referensi node. Alokasi belum dipindahkan otomatis; gunakan halaman Manage untuk transfer node penuh.
                    </div>
                    <div class="form-group">
                        <label for="new_owner_id" class="control-label">Pengguna Baru</label>
                        <input type="number" min="1" name="owner_id" id="new_owner_id" class="form-control"
                               value="{{ old('owner_id', $server->owner_id) }}" required>
                        <p class="text-muted small">ID pengguna yang akan menjadi pemilik server ini.</p>
                    </div>
                    <div class="form-group">
                        <label for="new_node_id" class="control-label">Node Baru <span class="field-optional"></span></label>
                        <input type="number" min="1" name="node_id" id="new_node_id" class="form-control"
                               value="{{ old('node_id', $server->node_id) }}">
                        <p class="text-muted small">Kosongkan untuk tetap menggunakan node saat ini.</p>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-sm" style="background-color:#06b6d4;color:#083344;">
                        <i class="fa fa-exchange"></i> Pindahkan Server
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
