@extends('layouts.admin')

@section('title', 'Blueprint Resmi')

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Blueprint Resmi<small>Template server yang bisa langsung dipakai pengguna.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Blueprint</li>
        </ol>
        <div class="fazz-header-actions">
            <form method="POST" action="{{ route('admin.fazz.blueprints.sync') }}" class="inline">
                @csrf
                <button type="submit" class="btn btn-sm fazz-primary"><i class="fa fa-refresh"></i> Sinkronkan Template</button>
            </form>
        </div>
    </div>
@endsection

@section('content')
    <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Daftar Blueprint</h3></div>
        <div class="box-body table-responsive">
            <table class="table table-striped fazz-table">
                <thead><tr><th>Nama</th><th>Egg</th><th>Jenis</th><th>Pemilik</th><th>Dibuat</th></tr></thead>
                <tbody>
                    @forelse ($blueprints as $blueprint)
                        <tr>
                            <td><strong>{{ $blueprint->name }}</strong><br><small class="text-muted">{{ $blueprint->description }}</small></td>
                            <td>{{ $blueprint->egg?->name ?? '-' }}</td>
                            <td>
                                @if ($blueprint->is_official)<span class="label label-success">Resmi</span>
                                @elseif ($blueprint->is_public)<span class="label label-info">Publik</span>
                                @else<span class="label label-default">Pribadi</span>@endif
                            </td>
                            <td>{{ $blueprint->user?->username ?? 'FazzLab' }}</td>
                            <td>{{ $blueprint->created_at?->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Belum ada blueprint. Klik Sinkronkan Template.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
