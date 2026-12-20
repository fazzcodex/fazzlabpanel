@extends('layouts.admin')

@section('title', 'Timeline Pengguna')

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Timeline Pengguna<small>Aktivitas pembayaran, domain, server, dan keamanan.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Timeline</li>
        </ol>
    </div>
@endsection

@section('content')
    <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Aktivitas Terbaru</h3></div>
        <div class="box-body table-responsive">
            <table class="table table-striped fazz-table">
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Jenis</th><th>Judul</th><th>Detail</th></tr></thead>
                <tbody>
                    @forelse ($activities as $activity)
                        <tr>
                            <td>{{ $activity->created_at?->format('d M Y H:i') }}</td>
                            <td>{{ $activity->user?->username ?? '-' }}</td>
                            <td><span class="label label-default">{{ $activity->type }}</span></td>
                            <td>{{ $activity->title }}</td>
                            <td>{{ $activity->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Belum ada aktivitas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
