@extends('layouts.admin')

@section('title')
    Pusat Pembaruan
@endsection

@section('scripts')
    @parent
    <style>
        .uc-card {
            background: #1c1d21;
            border: 1px solid #33343b;
            border-top: 3px solid #ea580c;
            color: #e5e7eb;
        }

        .uc-card .box-header {
            color: #e5e7eb;
            border-bottom: 1px solid #33343b;
        }

        .uc-card .box-title {
            color: #fb923c;
        }

        .uc-card .table > thead > tr > th {
            border-bottom: 1px solid #3f414a;
            color: #22d3ee;
        }

        .uc-card .table > tbody > tr > td {
            border-top: 1px solid #2e2f36;
            color: #e5e7eb;
        }

        .uc-card .table-hover > tbody > tr:hover {
            background: #25262c;
        }

        .uc-card code {
            background: #2a2b31;
            color: #67e8f9;
        }

        .uc-card .btn-default {
            background: #2a2b31;
            border-color: #4b5563;
            color: #e5e7eb;
        }

        .uc-card .form-control {
            background: #2a2b31;
            border-color: #4b5563;
            color: #e5e7eb;
        }

        .uc-muted {
            color: #9ca3af !important;
        }

        .uc-badge {
            display: inline-block;
            padding: 2px 7px;
            border: 1px solid #ea580c;
            border-radius: 3px;
            background: rgba(234, 88, 12, 0.16);
            color: #fb923c;
            font-size: 11px;
            white-space: nowrap;
        }

        .uc-badge-ok {
            border-color: #22d3ee;
            background: rgba(34, 211, 238, 0.12);
            color: #67e8f9;
        }
    </style>
@endsection

@section('content-header')
    <h1>Pusat Pembaruan<small>Ringkasan nest dan egg yang tersimpan di panel ini.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Pusat Pembaruan</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <div class="col-xs-12">
            <div class="box uc-card">
                <div class="box-header with-border">
                    <h3 class="box-title">Tentang Pembaruan Egg</h3>
                </div>
                <div class="box-body">
                    <p class="uc-muted no-margin">
                        Halaman ini hanya membaca data lokal dan tidak melakukan pengecekan atau unduhan dari internet.
                        Pembaruan egg sebaiknya dilakukan melalui editor egg pada halaman
                        <a href="{{ route('admin.nests') }}">Nest</a>, atau dengan mengimpor egg menggunakan menu
                        <a href="{{ route('admin.nests.egg.import') }}">Import Egg</a> yang sudah tersedia.
                        Item yang belum diperbarui selama lebih dari {{ $staleAfterDays }} hari ditandai
                        <span class="uc-badge">Perlu diperbarui</span>.
                    </p>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-xs-12">
            <div class="box uc-card">
                <div class="box-header with-border">
                    <h3 class="box-title">Nest</h3>
                </div>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Deskripsi</th>
                                <th>Diperbarui</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($nests as $nest)
                                <tr>
                                    <td><code>{{ $nest->id }}</code></td>
                                    <td>{{ $nest->name }}</td>
                                    <td class="uc-muted">{{ $nest->description ?: '-' }}</td>
                                    <td>{{ $nest->updated_at ? $nest->updated_at->format('d M Y') : '-' }}</td>
                                    <td>
                                        @if ($nest->updated_at && $nest->updated_at->lt($cutoff))
                                            <span class="uc-badge">Perlu diperbarui</span>
                                        @else
                                            <span class="uc-badge uc-badge-ok">Terkini</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.nests.view', $nest->id) }}" class="btn btn-xs btn-default">Lihat Nest</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center uc-muted">Belum ada nest yang tersedia.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-xs-12">
            <div class="box uc-card">
                <div class="box-header with-border">
                    <h3 class="box-title">Egg</h3>
                    <div class="box-tools">
                        <form method="GET" action="{{ route('admin.updates') }}" class="form-inline">
                            <div class="form-group">
                                <label class="uc-muted" for="nestFilter">Filter Nest</label>
                                <select class="form-control input-sm" id="nestFilter" name="nest">
                                    <option value="">Semua Nest</option>
                                    @foreach($nests as $nest)
                                        <option value="{{ $nest->id }}" @if((int) $nest->id === $selectedNest) selected @endif>{{ $nest->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-sm btn-default">Terapkan</button>
                        </form>
                    </div>
                </div>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nest</th>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Deskripsi</th>
                                <th>Image Docker</th>
                                <th>Diperbarui</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($eggs as $egg)
                                <tr>
                                    <td>{{ $egg->nest ? $egg->nest->name : '-' }}</td>
                                    <td><code>{{ $egg->id }}</code></td>
                                    <td>{{ $egg->name }}</td>
                                    <td class="uc-muted">{{ $egg->description ?: '-' }}</td>
                                    <td>
                                        @if (!empty($egg->docker_images))
                                            <code>{{ head($egg->docker_images) }}</code>
                                        @elseif ($egg->docker_image)
                                            <code>{{ $egg->docker_image }}</code>
                                        @else
                                            <span class="uc-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $egg->updated_at ? $egg->updated_at->format('d M Y') : '-' }}</td>
                                    <td>
                                        @if ($egg->updated_at && $egg->updated_at->lt($cutoff))
                                            <span class="uc-badge">Perlu diperbarui</span>
                                        @else
                                            <span class="uc-badge uc-badge-ok">Terkini</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.nests.egg.view', $egg->id) }}" class="btn btn-xs btn-default">Ubah Egg</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center uc-muted">Tidak ada egg untuk filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
