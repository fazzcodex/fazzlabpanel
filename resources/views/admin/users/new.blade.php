@extends('layouts.admin')

@section('title')
    Tambah Pengguna
@endsection

@section('content-header')
    <h1>Tambah Pengguna<small>Tambahkan pengguna baru ke dalam sistem.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.users') }}">Pengguna</a></li>
        <li class="active">Tambah</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <form method="post">
        <div class="col-md-6">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Identitas</h3>
                </div>
                <div class="box-body">
                    <div class="form-group">
                        <label for="email" class="control-label">Email</label>
                        <div>
                            <input type="text" autocomplete="off" name="email" value="{{ old('email') }}" class="form-control" />
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="username" class="control-label">Username</label>
                        <div>
                            <input type="text" autocomplete="off" name="username" value="{{ old('username') }}" class="form-control" />
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="name_first" class="control-label">Nama Depan</label>
                        <div>
                            <input type="text" autocomplete="off" name="name_first" value="{{ old('name_first') }}" class="form-control" />
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="name_last" class="control-label">Nama Belakang</label>
                        <div>
                            <input type="text" autocomplete="off" name="name_last" value="{{ old('name_last') }}" class="form-control" />
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label">Bahasa Default</label>
                        <div>
                            <select name="language" class="form-control">
                                @foreach($languages as $key => $value)
                                    <option value="{{ $key }}" @if(config('app.locale') === $key) selected @endif>{{ $value }}</option>
                                @endforeach
                            </select>
                            <p class="text-muted"><small>Bahasa yang digunakan panel saat pengguna ini masuk.</small></p>
                        </div>
                    </div>
                </div>
                <div class="box-footer">
                    {!! csrf_field() !!}
                    <input type="submit" value="Tambah Pengguna" class="btn btn-sm" style="background-color:#ea580c;color:#fff;">
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Peran &amp; Undangan</h3>
                </div>
                <div class="box-body">
                    <div class="form-group col-md-12">
                        <label for="root_admin" class="control-label">Administrator</label>
                        <div>
                            <select name="root_admin" class="form-control">
                                <option value="0" @if(old('root_admin', 0) == 0) selected @endif>Tidak</option>
                                <option value="1" @if(old('root_admin') == 1) selected @endif>Ya</option>
                            </select>
                            <p class="text-muted"><small>Memberikan akses administrasi penuh kepada pengguna ini.</small></p>
                        </div>
                    </div>
                    <div class="form-group col-md-12 no-margin-bottom">
                        <label style="border-left:3px solid #06b6d4;padding-left:8px;">
                            <input type="checkbox" name="send_invite" value="1" @if(old('send_invite')) checked @endif>
                            Kirim email undangan
                        </label>
                        <p class="text-muted"><small>Email berisi tautan bertanda tangan yang berlaku selama 24 jam untuk pembuatan kata sandi awal.</small></p>
                    </div>
                </div>
            </div>
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Kuota Pengguna</h3>
                </div>
                <div class="box-body">
                    <p class="text-muted small">Kosongkan kolom untuk kuota tanpa batas.</p>
                    <div class="form-group">
                        <label for="max_servers" class="control-label">Jumlah Server Maksimal</label>
                        <input type="number" min="0" id="max_servers" name="max_servers" class="form-control" value="{{ old('max_servers') }}">
                    </div>
                    <div class="form-group">
                        <label for="cpu_limit" class="control-label">Batas CPU (%)</label>
                        <input type="number" min="0" id="cpu_limit" name="cpu_limit" class="form-control" value="{{ old('cpu_limit') }}">
                    </div>
                    <div class="form-group">
                        <label for="memory_limit" class="control-label">Batas Memori (MB)</label>
                        <input type="number" min="0" id="memory_limit" name="memory_limit" class="form-control" value="{{ old('memory_limit') }}">
                    </div>
                    <div class="form-group">
                        <label for="disk_limit" class="control-label">Batas Disk (MB)</label>
                        <input type="number" min="0" id="disk_limit" name="disk_limit" class="form-control" value="{{ old('disk_limit') }}">
                    </div>
                    <div class="form-group no-margin-bottom">
                        <label for="admin_notes" class="control-label">Catatan Administrator</label>
                        <textarea id="admin_notes" name="admin_notes" class="form-control" rows="3">{{ old('admin_notes') }}</textarea>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Kata Sandi</h3>
                </div>
                <div class="box-body">
                    <div class="alert alert-info">
                        <p>Memberikan kata sandi bersifat opsional. Jika dikosongkan, pengguna akan diminta membuat kata sandi saat pertama kali masuk. Jika kata sandi diisi, kamu perlu menyampaikannya dengan cara lain.</p>
                    </div>
                    <div id="gen_pass" class="alert alert-success" style="display:none;margin-bottom: 10px;"></div>
                    <div class="form-group">
                        <label for="pass" class="control-label">Kata Sandi</label>
                        <div>
                            <input type="password" name="password" class="form-control" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>$("#gen_pass_bttn").click(function (event) {
            event.preventDefault();
            $.ajax({
                type: "GET",
                url: "/password-gen/12",
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                success: function(data) {
                    $("#gen_pass").html('<strong>Kata sandi yang dibuat:</strong> ' + data).slideDown();
                    $('input[name="password"], input[name="password_confirmation"]').val(data);
                    return false;
                }
            });
            return false;
        });
    </script>
@endsection
