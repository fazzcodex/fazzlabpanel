@extends('layouts.admin')

@section('title')
    Pengumuman
@endsection

@section('scripts')
    @parent
    <style>
        .an-card {
            background: #1c1d21;
            border: 1px solid #33343b;
            border-top: 3px solid #ea580c;
            color: #e5e7eb;
        }

        .an-card .box-header {
            color: #e5e7eb;
            border-bottom: 1px solid #33343b;
        }

        .an-card .box-title {
            color: #fb923c;
        }

        .an-card .form-control {
            background: #2a2b31;
            border-color: #4b5563;
            color: #e5e7eb;
        }

        .an-card .form-control:focus {
            border-color: #fb923c;
            box-shadow: none;
        }

        .an-card .table > thead > tr > th {
            border-bottom: 1px solid #3f414a;
            color: #fdba74;
        }

        .an-card .table > tbody > tr > td {
            border-top: 1px solid #2e2f36;
            color: #e5e7eb;
            vertical-align: top;
        }

        .an-card .table-hover > tbody > tr:hover {
            background: #25262c;
        }

        .an-label {
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
            font-weight: 600;
            color: #fdba74;
        }

        .an-hint {
            margin-top: 5px;
            font-size: 11px;
            color: #9ca3af;
        }

        .an-button {
            background: #ea580c;
            border-color: #ea580c;
            color: #fff;
        }

        .an-button:hover,
        .an-button:focus {
            background: #f97316;
            border-color: #f97316;
            color: #fff;
        }

        .an-badge {
            display: inline-block;
            padding: 2px 7px;
            border: 1px solid #ea580c;
            border-radius: 3px;
            background: rgba(234, 88, 12, 0.16);
            color: #fb923c;
            font-size: 11px;
            white-space: nowrap;
        }

        .an-badge-muted {
            border-color: #4b5563;
            background: rgba(75, 85, 99, 0.2);
            color: #9ca3af;
        }

        .an-body {
            white-space: pre-wrap;
            color: #d1d5db;
        }
    </style>
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Pengumuman<small>Kelola pengumuman yang ditampilkan di dashboard pengguna.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li class="active">Pengumuman</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="#announcement-form" class="btn btn-sm fazz-primary">
                <i class="fa fa-plus"></i> {{ $editing ? 'Perbarui Pengumuman' : 'Buat Pengumuman' }}
            </a>
        </div>
    </div>
@endsection

@section('content')
    @php
        $columns = [
            ['key' => 'judul', 'label' => 'Judul'],
            ['key' => 'jenis', 'label' => 'Jenis'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'jangka', 'label' => 'Jangka Waktu'],
            ['key' => 'pembuat', 'label' => 'Dibuat Oleh'],
        ];
    @endphp
    <div class="row">
        <div class="col-md-4">
            <form id="announcement-form" method="POST"
                  action="{{ $editing ? route('admin.announcements.update', $editing->id) : route('admin.announcements.store') }}">
                {!! csrf_field() !!}
                @if($editing)
                    @method('PATCH')
                @endif
                <div class="box an-card">
                    <div class="box-header with-border">
                        <h3 class="box-title">{{ $editing ? 'Ubah Pengumuman' : 'Buat Pengumuman' }}</h3>
                    </div>
                    <div class="box-body">
                        <div class="form-group">
                            <label class="an-label" for="announcementTitle">Judul</label>
                            <input type="text" class="form-control" id="announcementTitle" name="title"
                                   value="{{ old('title', $editing?->title ?? '') }}" maxlength="191" required>
                        </div>
                        <div class="form-group">
                            <label class="an-label" for="announcementBody">Isi Pengumuman</label>
                            <textarea class="form-control" id="announcementBody" name="body" rows="5" required>{{ old('body', $editing?->body ?? '') }}</textarea>
                        </div>
                        <div class="form-group">
                            <label class="an-label" for="announcementType">Jenis</label>
                            <select class="form-control" id="announcementType" name="type">
                                @foreach($types as $type)
                                    <option value="{{ $type }}" @if(old('type', $editing?->type ?? 'info') === $type) selected @endif>
                                        {{ ['info' => 'Informasi', 'warning' => 'Peringatan', 'success' => 'Berhasil', 'danger' => 'Penting'][$type] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label class="an-label" for="announcementStart">Waktu Mulai</label>
                                    <input type="datetime-local" class="form-control" id="announcementStart" name="starts_at"
                                           value="{{ old('starts_at', $editing?->starts_at?->format('Y-m-d\TH:i') ?? '') }}">
                                    <p class="an-hint">Kosongkan untuk langsung ditampilkan.</p>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label class="an-label" for="announcementEnd">Waktu Selesai</label>
                                    <input type="datetime-local" class="form-control" id="announcementEnd" name="ends_at"
                                           value="{{ old('ends_at', $editing?->ends_at?->format('Y-m-d\TH:i') ?? '') }}">
                                    <p class="an-hint">Kosongkan untuk tanpa batas waktu.</p>
                                </div>
                            </div>
                        </div>
                        @include('admin.store.partials.toggle', ['name' => 'active', 'label' => 'Tampilkan pengumuman ini', 'checked' => old('active', $editing ? $editing->active : true)])
                    </div>
                    <div class="box-footer clearfix">
                        <button type="submit" class="btn btn-sm an-button pull-right">
                            <i class="fa fa-save"></i> {{ $editing ? 'Simpan Perubahan' : 'Buat Pengumuman' }}
                        </button>
                        @if($editing)
                            <a href="{{ route('admin.announcements') }}" class="btn btn-sm btn-default">Batal</a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
        <div class="col-md-8">
            <div class="box an-card">
                <div class="box-header with-border">
                    <h3 class="box-title">Daftar Pengumuman</h3>
                    <span class="pull-right text-muted small">{{ $announcements->count() }} pengumuman</span>
                </div>
                @include('partials.admin.table-toolbar', [
                    'page' => 'announcements',
                    'searchAction' => null,
                    'searchName' => 'q',
                    'searchValue' => '',
                    'searchPlaceholder' => 'Cari...',
                    'filters' => [],
                    'columns' => $columns,
                    'actions' => [],
                ])
                <div class="box-body table-responsive no-padding">
                    @if($announcements->isEmpty())
                        <p class="text-muted" style="padding: 16px;">Belum ada pengumuman.</p>
                    @else
                        <table class="table table-hover fazz-table">
                            <thead>
                                <tr>
                                    <th data-col="judul">Judul</th>
                                    <th data-col="jenis">Jenis</th>
                                    <th data-col="status">Status</th>
                                    <th data-col="jangka">Jangka Waktu</th>
                                    <th data-col="pembuat">Dibuat Oleh</th>
                                    <th data-col="actions" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($announcements as $announcement)
                                    <tr data-fazz-row>
                                        <td data-col="judul">
                                            <strong>{{ $announcement->title }}</strong>
                                            <div class="an-body small">{{ \Illuminate\Support\Str::limit($announcement->body, 160) }}</div>
                                        </td>
                                        <td data-col="jenis">
                                            <span class="an-badge">{{ ucfirst($announcement->type) }}</span>
                                        </td>
                                        <td data-col="status">
                                            @if($announcement->active)
                                                <span class="an-badge">Aktif</span>
                                            @else
                                                <span class="an-badge an-badge-muted">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td data-col="jangka" class="fazz-num" style="font-size: 12px;">
                                            <div>Mulai: {{ $announcement->starts_at ? $announcement->starts_at->format('d M Y H:i') : 'Kapan saja' }}</div>
                                            <div>Selesai: {{ $announcement->ends_at ? $announcement->ends_at->format('d M Y H:i') : 'Tanpa batas' }}</div>
                                        </td>
                                        <td data-col="pembuat">{{ $announcement->creator?->username ?? 'Sistem' }}</td>
                                        <td data-col="actions" class="text-center" style="white-space: nowrap;">
                                            <a href="{{ route('admin.announcements.edit', $announcement->id) }}"
                                               class="btn btn-xs an-button">
                                                <i class="fa fa-pencil"></i> Ubah
                                            </a>
                                            <form method="POST"
                                                  action="{{ route('admin.announcements.destroy', $announcement->id) }}"
                                                  style="display: inline;"
                                                  onsubmit="return confirm('Hapus pengumuman ini?');">
                                                {!! csrf_field() !!}
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-danger">
                                                    <i class="fa fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr data-fazz-empty style="display: none;">
                                    <td colspan="6" class="text-center text-muted">Tidak ada pengumuman yang cocok dengan pencarian.</td>
                                </tr>
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
