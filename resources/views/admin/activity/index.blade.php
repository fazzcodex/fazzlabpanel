@extends('layouts.admin')

@section('title')
    Log Aktivitas
@endsection

@section('scripts')
    @parent
    <style>
        .al-card {
            background: #1c1d21;
            border: 1px solid #33343b;
            border-top: 3px solid #ea580c;
            color: #e5e7eb;
        }

        .al-card .box-header {
            color: #e5e7eb;
            border-bottom: 1px solid #33343b;
        }

        .al-card .box-title {
            color: #fb923c;
        }

        .al-card .table > thead > tr > th {
            border-bottom: 1px solid #3f414a;
            color: #fdba74;
        }

        .al-card .table > tbody > tr > td {
            border-top: 1px solid #2e2f36;
            color: #e5e7eb;
            vertical-align: top;
        }

        .al-card .table-hover > tbody > tr:hover {
            background: #25262c;
        }

        .al-card .form-control {
            background: #2a2b31;
            border-color: #4b5563;
            color: #e5e7eb;
        }

        .al-card .form-control:focus {
            border-color: #fb923c;
            box-shadow: none;
        }

        .al-label {
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
            font-weight: 600;
            color: #fdba74;
        }

        .al-button {
            background: #ea580c;
            border-color: #ea580c;
            color: #fff;
        }

        .al-button:hover,
        .al-button:focus {
            background: #f97316;
            border-color: #f97316;
            color: #fff;
        }

        .al-badge {
            display: inline-block;
            padding: 2px 7px;
            border: 1px solid #ea580c;
            border-radius: 3px;
            background: rgba(234, 88, 12, 0.16);
            color: #fb923c;
            font-size: 11px;
            white-space: nowrap;
        }

        .al-event {
            color: #67e8f9;
            font-family: monospace;
            font-size: 12px;
        }

        .al-muted {
            color: #9ca3af !important;
        }

        .al-card .pagination > li > a,
        .al-card .pagination > li > span {
            background: #2a2b31;
            border-color: #4b5563;
            color: #fb923c;
        }
    </style>
@endsection

@section('content-header')
    @php
        $exportQuery = array_merge(request()->except(['page', 'export']), ['export' => 'csv']);
    @endphp
    <div class="fazz-page-heading">
        <h1>Log Aktivitas<small>Riwayat tindakan yang tercatat di panel.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li class="active">Log Aktivitas</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="{{ route('admin.activity') }}?{{ http_build_query($exportQuery) }}" class="btn btn-sm fazz-primary">
                <i class="fa fa-download"></i> Ekspor CSV
            </a>
        </div>
    </div>
@endsection

@section('content')
    @php
        $columns = [
            ['key' => 'waktu', 'label' => 'Waktu'],
            ['key' => 'pengguna', 'label' => 'Pengguna'],
            ['key' => 'peristiwa', 'label' => 'Peristiwa'],
            ['key' => 'ip', 'label' => 'Alamat IP'],
            ['key' => 'deskripsi', 'label' => 'Deskripsi'],
        ];
    @endphp
    <div class="row">
        <div class="col-xs-12">
            <div class="box al-card">
                <div class="box-header with-border">
                    <h3 class="box-title">Riwayat Aktivitas</h3>
                    <span class="pull-right text-muted small">
                        {{ $logs->total() }} entri &middot; Ekspor dibatasi {{ number_format($csvLimit) }} baris terbaru.
                    </span>
                </div>
                @include('partials.admin.table-toolbar', [
                    'page' => 'activity',
                    'searchAction' => route('admin.activity'),
                    'searchName' => 'user',
                    'searchValue' => $filters['user'] ?? '',
                    'searchPlaceholder' => 'Cari...',
                    'filters' => [
                        [
                            'label' => 'Peristiwa',
                            'name' => 'event',
                            'type' => 'text',
                            'current' => $filters['event'] ?? '',
                            'placeholder' => 'Contoh: auth.success',
                        ],
                        [
                            'label' => 'Dari Tanggal',
                            'name' => 'from',
                            'type' => 'date',
                            'current' => $filters['from'] ?? '',
                        ],
                        [
                            'label' => 'Sampai Tanggal',
                            'name' => 'to',
                            'type' => 'date',
                            'current' => $filters['to'] ?? '',
                        ],
                    ],
                    'columns' => $columns,
                    'actions' => [],
                    'resetUrl' => route('admin.activity'),
                ])
                <div class="box-body table-responsive no-padding">
                    @if($logs->isEmpty())
                        <p class="text-muted" style="padding: 16px;">Tidak ada aktivitas yang cocok dengan filter.</p>
                    @else
                        <table class="table table-hover fazz-table">
                            <thead>
                                <tr>
                                    <th data-col="waktu" class="fazz-num">Waktu</th>
                                    <th data-col="pengguna">Pengguna</th>
                                    <th data-col="peristiwa">Peristiwa</th>
                                    <th data-col="ip">Alamat IP</th>
                                    <th data-col="deskripsi">Deskripsi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($logs as $log)
                                    <tr>
                                        <td data-col="waktu" class="fazz-num" style="white-space: nowrap;">
                                            {{ $log->timestamp ? $log->timestamp->format('d M Y H:i:s') : '-' }}
                                        </td>
                                        <td data-col="pengguna">
                                            <span class="al-badge">{{ $log->actor_username ?? 'Sistem' }}</span>
                                            @if($log->actor_id && !$log->actor_username)
                                                <span class="al-muted small">#{{ $log->actor_id }}</span>
                                            @endif
                                        </td>
                                        <td data-col="peristiwa"><span class="al-event">{{ $log->event }}</span></td>
                                        <td data-col="ip">{{ $log->ip ?: '-' }}</td>
                                        <td data-col="deskripsi">{{ $log->description ? \Illuminate\Support\Str::limit($log->description, 160) : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
                @if($logs->hasPages())
                    <div class="box-footer clearfix">
                        <div class="col-md-12 text-center">{!! $logs->appends(request()->except('page'))->render() !!}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
