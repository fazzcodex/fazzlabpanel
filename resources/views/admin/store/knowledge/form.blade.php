@extends('layouts.admin')

@section('title')
    {{ $article->exists ? 'Edit Artikel' : 'Tambah Artikel' }}
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>{{ $article->exists ? 'Edit Artikel' : 'Tambah Artikel' }}<small>Atur panduan yang dibaca pelanggan di halaman bantuan.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li><a href="{{ route('admin.store.knowledge') }}">Artikel Bantuan</a></li>
            <li class="active">{{ $article->exists ? 'Edit' : 'Tambah' }}</li>
        </ol>
    </div>
@endsection

@section('content')
    <div class="store-admin">
        <form action="{{ $article->exists ? route('admin.store.knowledge.update', $article) : route('admin.store.knowledge.store') }}" method="POST">
            {!! csrf_field() !!}
            @if($article->exists)
                @method('PATCH')
            @endif

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Informasi Artikel</h3></div>
                <div class="box-body">
                    <div class="row">
                        <div class="form-group col-md-8">
                            <label class="control-label">Judul</label>
                            <input type="text" name="title" class="form-control" value="{{ old('title', $article->title) }}" maxlength="191" required>
                            @error('title')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-4">
                            <label class="control-label">Kategori</label>
                            <input type="text" name="category" class="form-control" value="{{ old('category', $article->category) }}" maxlength="64" required>
                            @error('category')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label">Slug</label>
                        <p class="form-control-static">
                            @if($article->exists)
                                <code>{{ $article->slug }}</code>
                            @else
                                <span class="text-muted">Dibuat otomatis dari judul.</span>
                            @endif
                        </p>
                        <p class="help-block">Slug unik dibuat dari judul; angka ditambahkan bila slug sudah dipakai.</p>
                    </div>
                    <div class="form-group">
                        <label class="control-label">Isi Artikel</label>
                        <textarea name="body" rows="12" class="form-control" required>{{ old('body', $article->body) }}</textarea>
                        <p class="help-block">HTML sederhana seperti <code>&lt;p&gt;</code>, <code>&lt;ol&gt;</code>, dan <code>&lt;strong&gt;</code> diperbolehkan.</p>
                        @error('body')<p class="text-danger small">{{ $message }}</p>@enderror
                    </div>
                    @include('admin.store.partials.toggle', ['name' => 'active', 'label' => 'Tampilkan artikel di halaman bantuan', 'checked' => old('active', $article->active)])
                </div>
                <div class="box-footer">
                    <a href="{{ route('admin.store.knowledge') }}" class="btn btn-default">Batal</a>
                    <button type="submit" class="btn fazz-primary pull-right"><i class="fa fa-save"></i> {{ $article->exists ? 'Simpan Perubahan' : 'Buat Artikel' }}</button>
                </div>
            </div>
        </form>
    </div>
    <style>
        .store-admin { --store-bg:#1c1917; --store-panel:#29221d; --store-border:#3a2b20; --store-accent:#ea580c; --store-accent-soft:#fb923c; --store-text:#f5eee7; --store-muted:#b8a699; }
        .store-box { background:var(--store-bg); border:1px solid var(--store-border); border-top:3px solid var(--store-accent); color:var(--store-text); }
        .store-box .box-header,.store-box .box-footer { border-color:var(--store-border); color:var(--store-accent-soft); background:transparent; }
        .store-box .form-control { background:var(--store-panel); border-color:#4b382a; color:var(--store-text); }
        .store-box .form-control:focus { border-color:var(--store-accent); box-shadow:0 0 0 2px rgba(234,88,12,.15); }
        .store-box .control-label { color:var(--store-accent-soft); }
        .store-box .help-block,.store-box .text-muted { color:var(--store-muted); }
        .store-box code { color:var(--store-accent-soft); }
    </style>
@endsection
