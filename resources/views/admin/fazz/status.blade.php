@extends('layouts.admin')

@section('title', 'Status Page')

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Status Page<small>Komponen layanan, insiden, dan langganan notifikasi.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Status Page</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="/status" target="_blank" class="btn btn-sm fazz-secondary"><i class="fa fa-external-link"></i> Lihat Status Page</a>
            <form method="POST" action="{{ route('admin.fazz.status.refresh') }}" class="inline">
                @csrf
                <button type="submit" class="btn btn-sm fazz-primary"><i class="fa fa-refresh"></i> Perbarui</button>
            </form>
        </div>
    </div>
@endsection

@section('content')
    <div class="row">
        @foreach ([['Blueprint', $counts['blueprints']], ['Rahasia Aktif', $counts['secrets']], ['Autoheal', $counts['autoheals']], ['Backup Vault', $counts['backups']], ['Staging', $counts['staging']]] as $card)
            <div class="col-sm-6 col-md-2">
                <div class="small-box bg-orange">
                    <div class="inner"><h3>{{ $card[1] }}</h3><p>{{ $card[0] }}</p></div>
                    <div class="icon"><i class="fa fa-dashboard"></i></div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Komponen Layanan</h3></div>
        <div class="box-body table-responsive">
            <table class="table table-striped fazz-table">
                <thead><tr><th>Nama</th><th>Kategori</th><th>Status</th><th>Response</th><th>Terakhir</th><th></th></tr></thead>
                <tbody>
                    @foreach ($checks as $check)
                        <tr>
                            <td>{{ $check->name }}</td>
                            <td>{{ $check->category }}</td>
                            <td><span class="label {{ $check->status === 'operational' ? 'label-success' : ($check->status === 'degraded' ? 'label-warning' : 'label-danger') }}">{{ $check->status }}</span></td>
                            <td>{{ $check->response_ms ?? '-' }} ms</td>
                            <td>{{ $check->last_checked_at?->format('d M H:i') ?? '-' }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.fazz.status.check', $check) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <select name="status" class="input-sm" onchange="this.form.submit()">
                                        @foreach (['operational', 'degraded', 'down'] as $status)
                                            <option value="{{ $status }}" {{ $check->status === $status ? 'selected' : '' }}>{{ $status }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="row">
        <div class="col-md-7">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Insiden</h3></div>
                <form method="POST" action="{{ route('admin.fazz.status.incident.store') }}" class="box-body">
                    @csrf
                    <div class="form-group"><label>Judul</label><input name="title" class="form-control" required></div>
                    <div class="row">
                        <div class="col-md-4"><div class="form-group"><label>Status</label>
                            <select name="status" class="form-control">
                                @foreach (['investigating', 'identified', 'monitoring', 'resolved'] as $status)<option value="{{ $status }}">{{ $status }}</option>@endforeach
                            </select>
                        </div></div>
                        <div class="col-md-4"><div class="form-group"><label>Severity</label>
                            <select name="severity" class="form-control">
                                @foreach (['minor', 'major', 'critical'] as $severity)<option value="{{ $severity }}">{{ $severity }}</option>@endforeach
                            </select>
                        </div></div>
                        <div class="col-md-4"><div class="form-group"><label>Terdampak</label><input name="affected" class="form-control"></div></div>
                    </div>
                    <div class="form-group"><label>Komponen terkait (opsional, untuk auto-resolve)</label>
                        <select name="check_id" class="form-control">
                            <option value="">Tidak ditautkan</option>
                            @foreach ($checks as $check)
                                <option value="{{ $check->id }}">{{ $check->name }} — {{ $check->category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group"><label>Deskripsi</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                    <button type="submit" class="btn btn-sm fazz-primary">Tambah Insiden</button>
                </form>
                <div class="box-body table-responsive">
                    <table class="table table-striped fazz-table">
                        <thead><tr><th>Judul</th><th>Status</th><th>Mulai</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($incidents as $incident)
                                <tr>
                                    <td>{{ $incident->title }}</td>
                                    <td>{{ $incident->status }}</td>
                                    <td>{{ $incident->started_at?->format('d M Y H:i') }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.fazz.status.incident.update', $incident) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <select name="status" class="input-sm" onchange="this.form.submit()">
                                                @foreach (['investigating', 'identified', 'monitoring', 'resolved'] as $status)
                                                    <option value="{{ $status }}" {{ $incident->status === $status ? 'selected' : '' }}>{{ $status }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="4">
                                        @php $logs = $timelines[$incident->id] ?? collect(); @endphp
                                        @if ($logs->isNotEmpty())
                                            <ul class="fazz-timeline">
                                                @foreach ($logs as $log)
                                                    <li>
                                                        <strong>{{ strtoupper($log->status) }}</strong>
                                                        <span class="text-muted">{{ $log->created_at?->format('d M Y H:i') }}</span>
                                                        @if ($log->body)<p>{{ $log->body }}</p>@endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                        <form method="POST" action="{{ route('admin.fazz.status.incident.update-log', $incident) }}" class="fazz-timeline-form">
                                            @csrf
                                            <select name="status" class="input-sm">
                                                @foreach (['investigating', 'identified', 'monitoring', 'resolved'] as $status)
                                                    <option value="{{ $status }}" {{ $incident->status === $status ? 'selected' : '' }}>{{ $status }}</option>
                                                @endforeach
                                            </select>
                                            <input name="body" class="input-sm" placeholder="Catatan update untuk subscriber" required>
                                            <button type="submit" class="btn btn-xs fazz-primary">Tambah Update</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4">Belum ada insiden.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Langganan</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-striped fazz-table">
                        <thead><tr><th>Email</th><th>Telegram</th><th>Aktif</th></tr></thead>
                        <tbody>
                            @forelse ($subscribers as $subscriber)
                                <tr><td>{{ $subscriber->email }}</td><td>{{ $subscriber->telegram_chat_id ? 'Ya' : '-' }}</td><td>{{ $subscriber->active ? 'Ya' : 'Tidak' }}</td></tr>
                            @empty
                                <tr><td colspan="3">Belum ada pelanggan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('footer-scripts')
    @parent
    <style>
        .fazz-timeline { border-left: 2px solid #ea580c; margin: 8px 0 12px; padding-left: 14px; }
        .fazz-timeline li { list-style: none; margin-bottom: 8px; }
        .fazz-timeline li::before { content: ''; display: inline-block; width: 7px; height: 7px; background: #ea580c; margin-left: -18px; margin-right: 8px; }
        .fazz-timeline-form { display: flex; flex-wrap: wrap; gap: 6px; }
        .fazz-timeline-form input[name="body"] { flex: 1; min-width: 180px; }
    </style>
@endsection
