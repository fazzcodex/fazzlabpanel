@extends('layouts.admin')

@section('title')
    Permintaan Server
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Permintaan Server<small>Tinjau dan proses permintaan server dari pengguna.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li class="active">Permintaan Server</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="{{ route('admin.requests', ['status' => 'pending']) }}" class="btn btn-sm fazz-primary">
                <i class="fa fa-filter"></i> Lihat Menunggu
            </a>
        </div>
    </div>
@endsection

@section('content')
    @php
        $statusLabels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
        $statusOptions = ['' => 'Semua status'];
        foreach ($statuses as $statusValue) {
            $statusOptions[$statusValue] = $statusLabels[$statusValue] ?? $statusValue;
        }
        $nestOptions = ['' => 'Semua nest'];
        foreach ($nests as $nestId => $nestName) {
            $nestOptions[(string) $nestId] = $nestName;
        }
        $columns = [
            ['key' => 'id', 'label' => 'ID'],
            ['key' => 'peminta', 'label' => 'Peminta'],
            ['key' => 'nama', 'label' => 'Nama Server'],
            ['key' => 'spesifikasi', 'label' => 'Spesifikasi'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'waktu', 'label' => 'Waktu'],
        ];
    @endphp
    <div class="row">
        <div class="col-xs-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Daftar Permintaan</h3>
                    <p class="text-muted small">Persetujuan akan membuat server menggunakan egg dan spesifikasi yang diminta. Biarkan node dan alokasi kosong untuk penempatan otomatis.</p>
                </div>
                @include('partials.admin.table-toolbar', [
                    'page' => 'requests',
                    'searchAction' => route('admin.requests'),
                    'searchName' => 'q',
                    'searchValue' => $filters['q'],
                    'searchPlaceholder' => 'Cari...',
                    'filters' => [
                        [
                            'label' => 'Status',
                            'name' => 'status',
                            'options' => $statusOptions,
                            'current' => $filters['status'],
                        ],
                        [
                            'label' => 'Nest',
                            'name' => 'nest_id',
                            'options' => $nestOptions,
                            'current' => (string) ($filters['nest_id'] ?? ''),
                        ],
                    ],
                    'columns' => $columns,
                    'actions' => [],
                    'resetUrl' => route('admin.requests'),
                ])
                <div class="box-body table-responsive no-padding">
                    <table class="table table-hover fazz-table">
                        <thead>
                            <tr>
                                <th data-col="id" class="fazz-num">ID</th>
                                <th data-col="peminta">Peminta</th>
                                <th data-col="nama">Nama Server</th>
                                <th data-col="spesifikasi" class="fazz-num">Spesifikasi</th>
                                <th data-col="status">Status</th>
                                <th data-col="waktu" class="fazz-num">Waktu</th>
                                <th data-col="actions" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($requests as $entry)
                                <tr>
                                    <td data-col="id" class="fazz-num"><code>#{{ $entry->id }}</code></td>
                                    <td data-col="peminta">
                                        {{ $entry->user?->username ?? '-' }}<br>
                                        <span class="text-muted small">{{ $entry->user?->email ?? '' }}</span>
                                    </td>
                                    <td data-col="nama">
                                        <strong>{{ $entry->name }}</strong><br>
                                        <span class="text-muted small">{{ $entry->nest?->name ?? 'Nest #' . $entry->nest_id }} / {{ $entry->egg?->name ?? 'Egg #' . $entry->egg_id }}</span>
                                        <details>
                                            <summary class="text-warning">Lihat detail</summary>
                                            <div style="padding-top:6px;">
                                                <strong>Deskripsi:</strong><br>
                                                {{ $entry->description ?: 'Tidak ada deskripsi.' }}<br>
                                                <strong>Catatan admin:</strong><br>
                                                {{ $entry->admin_notes ?: 'Belum ada catatan.' }}
                                            </div>
                                        </details>
                                    </td>
                                    <td data-col="spesifikasi" class="fazz-num">
                                        CPU: {{ $entry->cpu }}<br>
                                        Memori: {{ $entry->memory }} MiB<br>
                                        Disk: {{ $entry->disk }} MiB
                                    </td>
                                    <td data-col="status">
                                        @if($entry->status === 'pending')
                                            <span class="label label-warning">Menunggu</span>
                                        @elseif($entry->status === 'approved')
                                            <span class="label label-success">Disetujui</span>
                                        @else
                                            <span class="label label-danger">Ditolak</span>
                                        @endif
                                    </td>
                                    <td data-col="waktu" class="fazz-num">{{ $entry->created_at->format('d M Y H:i') }}</td>
                                    <td data-col="actions">
                                        @if($entry->status === 'pending')
                                            <form method="POST" action="{{ route('admin.requests.approve', $entry->id) }}" style="margin-bottom:8px;">
                                                {!! csrf_field() !!}
                                                <select class="form-control input-sm" name="node_id">
                                                    <option value="">Node otomatis</option>
                                                    @foreach($nodes as $node)
                                                        <option value="{{ $node->id }}">{{ $node->name }}</option>
                                                    @endforeach
                                                </select>
                                                <select class="form-control input-sm" name="allocation_id" style="margin-top:4px;">
                                                    <option value="">Alokasi otomatis</option>
                                                    @foreach($nodes as $node)
                                                        <optgroup label="{{ $node->name }}">
                                                            @foreach($allocations->where('node_id', $node->id) as $allocation)
                                                                <option value="{{ $allocation->id }}">{{ $allocation->ip }}:{{ $allocation->port }}</option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn btn-success btn-sm btn-block" style="margin-top:4px;" onclick="return confirm('Setujui permintaan ini dan buat server?')">Setujui</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.requests.reject', $entry->id) }}">
                                                {!! csrf_field() !!}
                                                <textarea class="form-control input-sm" name="admin_notes" rows="2" placeholder="Alasan penolakan" required></textarea>
                                                <button type="submit" class="btn btn-danger btn-sm btn-block" style="margin-top:4px;" onclick="return confirm('Tolak permintaan ini?')">Tolak</button>
                                            </form>
                                        @else
                                            <span class="text-muted">Selesai diproses</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">Belum ada permintaan server.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($requests->hasPages())
                    <div class="box-footer text-center">
                        {{ $requests->render() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
