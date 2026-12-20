@extends('layouts.admin')

@section('title')
    Tiket Bantuan
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Tiket Bantuan<small>Kelola pertanyaan dan laporan dari pengguna.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li class="active">Tiket Bantuan</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="{{ route('admin.tickets', ['status' => 'open']) }}" class="btn btn-sm fazz-primary">
                <i class="fa fa-filter"></i> Lihat Terbuka
            </a>
        </div>
    </div>
@endsection

@section('content')
    @php
        $statusLabels = ['open' => 'Terbuka', 'pending' => 'Menunggu', 'closed' => 'Ditutup'];
        $priorityLabels = ['low' => 'Rendah', 'normal' => 'Normal', 'high' => 'Tinggi'];
        $statusOptions = ['' => 'Semua status'];
        foreach ($statuses as $statusValue) {
            $statusOptions[$statusValue] = $statusLabels[$statusValue] ?? $statusValue;
        }
        $priorityOptions = ['' => 'Semua prioritas'];
        foreach ($priorities as $priorityValue) {
            $priorityOptions[$priorityValue] = $priorityLabels[$priorityValue] ?? $priorityValue;
        }
        $columns = [
            ['key' => 'id', 'label' => 'ID'],
            ['key' => 'subject', 'label' => 'Subjek'],
            ['key' => 'user', 'label' => 'Pengguna'],
            ['key' => 'category', 'label' => 'Kategori'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'priority', 'label' => 'Prioritas'],
            ['key' => 'messages', 'label' => 'Pesan'],
            ['key' => 'updated', 'label' => 'Diperbarui'],
        ];
    @endphp
    <div class="row">
        <div class="col-xs-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Daftar Tiket</h3>
                </div>
                @include('partials.admin.table-toolbar', [
                    'page' => 'tickets',
                    'searchAction' => route('admin.tickets'),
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
                            'label' => 'Prioritas',
                            'name' => 'priority',
                            'options' => $priorityOptions,
                            'current' => $filters['priority'],
                        ],
                    ],
                    'columns' => $columns,
                    'actions' => [],
                    'resetUrl' => route('admin.tickets'),
                ])
                <div class="box-body table-responsive no-padding">
                    <table class="table table-hover fazz-table">
                        <thead>
                            <tr>
                                <th data-col="id" class="fazz-num">ID</th>
                                <th data-col="subject">Subjek</th>
                                <th data-col="user">Pengguna</th>
                                <th data-col="category">Kategori</th>
                                <th data-col="status">Status</th>
                                <th data-col="priority">Prioritas</th>
                                <th data-col="messages" class="fazz-num">Pesan</th>
                                <th data-col="updated">Diperbarui</th>
                                <th data-col="actions" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tickets as $ticket)
                                <tr>
                                    <td data-col="id" class="fazz-num"><code>#{{ $ticket->id }}</code></td>
                                    <td data-col="subject"><strong>{{ $ticket->subject }}</strong></td>
                                    <td data-col="user">
                                        {{ $ticket->user?->username ?? '-' }}<br>
                                        <span class="text-muted small">{{ $ticket->user?->email ?? '' }}</span>
                                    </td>
                                    <td data-col="category">{{ $ticket->category ?: '-' }}</td>
                                    <td data-col="status">
                                        @if($ticket->status === 'open')
                                            <span class="label label-success">{{ $statusLabels[$ticket->status] }}</span>
                                        @elseif($ticket->status === 'pending')
                                            <span class="label label-warning">{{ $statusLabels[$ticket->status] }}</span>
                                        @else
                                            <span class="label label-default">{{ $statusLabels[$ticket->status] ?? $ticket->status }}</span>
                                        @endif
                                    </td>
                                    <td data-col="priority">{{ $priorityLabels[$ticket->priority] ?? $ticket->priority }}</td>
                                    <td data-col="messages" class="fazz-num">{{ $ticket->messages_count }}</td>
                                    <td data-col="updated">{{ $ticket->updated_at?->diffForHumans() }}</td>
                                    <td data-col="actions" class="text-center">
                                        <a href="{{ route('admin.tickets.view', $ticket) }}" class="btn btn-sm fazz-primary">
                                            <i class="fa fa-eye"></i> Lihat
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted">Belum ada tiket yang cocok dengan filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($tickets->hasPages())
                    <div class="box-footer clearfix">{{ $tickets->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
