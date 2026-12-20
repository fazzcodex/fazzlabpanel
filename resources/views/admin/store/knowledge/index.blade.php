@extends('layouts.admin')

@section('title')
    Artikel Bantuan
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Artikel Bantuan<small>Kelola panduan yang tampil di halaman bantuan toko.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Artikel Bantuan</li>
        </ol>
        <div class="fazz-header-actions">
            <a href="{{ route('admin.store.knowledge.create') }}" class="btn btn-sm fazz-primary"><i class="fa fa-plus"></i> Tambah Artikel</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="store-admin">
        <div class="box store-box">
            <div class="box-header with-border">
                <h3 class="box-title">Daftar Artikel</h3>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover fazz-table">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Slug</th>
                            <th>Dibaca</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($articles as $article)
                            <tr>
                                <td><strong>{{ $article->title }}</strong></td>
                                <td>{{ $article->category }}</td>
                                <td><code>{{ $article->slug }}</code></td>
                                <td class="fazz-num">{{ number_format((int) $article->views, 0, ',', '.') }}</td>
                                <td>
                                    @if($article->active)
                                        <span class="label store-status store-status-paid">Aktif</span>
                                    @else
                                        <span class="label store-status store-status-cancelled">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('admin.store.knowledge.edit', $article) }}" class="btn btn-xs fazz-secondary"><i class="fa fa-pencil"></i> Edit</a>
                                    <form action="{{ route('admin.store.knowledge.destroy', $article) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Hapus artikel ini?');">
                                        {!! csrf_field() !!}
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-danger"><i class="fa fa-trash"></i> Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">Belum ada artikel bantuan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <style>
        .store-admin { --store-bg:#1c1917; --store-border:#3a2b20; --store-accent:#ea580c; --store-accent-soft:#fb923c; --store-text:#f5eee7; }
        .store-box { background:var(--store-bg); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-box .box-header { border-bottom:1px solid var(--store-border); color:var(--store-accent-soft); }
        .store-box code { color:var(--store-accent-soft); }
        .store-status { display:inline-block; padding:3px 8px; border-radius:3px; font-size:11px; }
        .store-status-paid { background:rgba(34,197,94,.18); color:#86efac; }
        .store-status-cancelled { background:rgba(239,68,68,.16); color:#fca5a5; }
    </style>
@endsection
