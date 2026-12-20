@extends('layouts.admin')

@section('title')
    Maintenance
@endsection

@section('content-header')
    <h1>Maintenance<small>Jadwalkan mode perbaikan untuk satu node atau semua node.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Maintenance</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <div class="col-sm-8">
        <form method="POST" action="{{ route('admin.maintenance.store') }}">
            {!! csrf_field() !!}
            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title">Jadwalkan Maintenance</h3>
                </div>
                <div class="box-body">
                    <div class="form-group">
                        <label for="maintenanceNode">Node</label>
                        <select class="form-control" id="maintenanceNode" name="node_id">
                            <option value="">Semua node</option>
                            @foreach($nodes as $node)
                                <option value="{{ $node->id }}" {{ old('node_id', $schedule['node_id'] ?? '') == $node->id ? 'selected' : '' }}>{{ $node->name }}</option>
                            @endforeach
                        </select>
                        <p class="text-muted small">Kosongkan untuk menerapkan jadwal ke semua node.</p>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="maintenanceStart">Waktu Mulai</label>
                                <input type="datetime-local" class="form-control" id="maintenanceStart" name="starts_at"
                                       value="{{ old('starts_at', !empty($schedule['starts_at']) ? \Carbon\Carbon::parse($schedule['starts_at'])->format('Y-m-d\TH:i') : \Carbon\Carbon::now()->addHour()->format('Y-m-d\TH:i')) }}" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="maintenanceEnd">Waktu Selesai</label>
                                <input type="datetime-local" class="form-control" id="maintenanceEnd" name="ends_at"
                                       value="{{ old('ends_at', !empty($schedule['ends_at']) ? \Carbon\Carbon::parse($schedule['ends_at'])->format('Y-m-d\TH:i') : \Carbon\Carbon::now()->addHours(3)->format('Y-m-d\TH:i')) }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="maintenanceReason">Alasan</label>
                        <textarea class="form-control" id="maintenanceReason" name="reason" rows="3" placeholder="Contoh: pembaruan panel dan daemon" required>{{ old('reason', $schedule['reason'] ?? '') }}</textarea>
                    </div>
                    @include('admin.store.partials.toggle', ['name' => 'active', 'label' => 'Aktifkan jadwal ini', 'checked' => old('active', $schedule['active'] ?? false)])
                </div>
                <div class="box-footer clearfix">
                    <button type="submit" class="btn btn-warning btn-sm pull-right">Simpan Jadwal</button>
                </div>
            </div>
        </form>
    </div>
    <div class="col-sm-4">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Status Saat Ini</h3>
            </div>
            <div class="box-body">
                @if(is_null($schedule))
                    <p class="text-muted">Belum ada jadwal maintenance.</p>
                @else
                    <p>
                        @if($active)
                            <span class="label label-warning">Maintenance aktif</span>
                        @elseif(!$schedule['active'])
                            <span class="label label-default">Jadwal dinonaktifkan</span>
                        @else
                            <span class="label label-info">Menunggu waktu mulai</span>
                        @endif
                    </p>
                    <dl>
                        <dt>Node</dt>
                        <dd>{{ is_null($schedule['node_id']) ? 'Semua node' : ($nodes->firstWhere('id', $schedule['node_id'])?->name ?? 'Node #' . $schedule['node_id']) }}</dd>
                        <dt>Mulai</dt>
                        <dd>{{ !empty($schedule['starts_at']) ? \Carbon\Carbon::parse($schedule['starts_at'])->format('d M Y H:i') : '-' }}</dd>
                        <dt>Selesai</dt>
                        <dd>{{ !empty($schedule['ends_at']) ? \Carbon\Carbon::parse($schedule['ends_at'])->format('d M Y H:i') : '-' }}</dd>
                        <dt>Alasan</dt>
                        <dd>{{ $schedule['reason'] ?: '-' }}</dd>
                        <dt>Diperbarui</dt>
                        <dd>{{ !empty($schedule['updated_at']) ? \Carbon\Carbon::parse($schedule['updated_at'])->format('d M Y H:i') : '-' }}</dd>
                    </dl>
                    <form method="POST" action="{{ route('admin.maintenance.store') }}" onsubmit="return confirm('Hapus jadwal maintenance yang tersimpan?');">
                        {!! csrf_field() !!}
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="btn btn-danger btn-sm">Hapus Jadwal</button>
                    </form>
                @endif
            </div>
        </div>
        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">Catatan</h3>
            </div>
            <div class="box-body">
                <p class="text-muted small">Jadwal disimpan di <code>storage/app/maintenance.json</code>. Banner konsol dapat mengecek status melalui <code>MaintenanceController::isActive($nodeId)</code>.</p>
            </div>
        </div>
    </div>
</div>
@endsection
