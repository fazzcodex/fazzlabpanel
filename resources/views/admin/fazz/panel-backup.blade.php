@extends('layouts.admin')

@section('title', 'Backup Panel')

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Backup Panel<small>Arsip terenkripsi database, .env, dan storage panel untuk pindah VPS.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Backup Panel</li>
        </ol>
        <div class="fazz-header-actions">
            <form method="POST" action="{{ route('admin.fazz.panel-backup.create') }}" class="inline">
                @csrf
                <button type="submit" class="btn btn-sm fazz-primary"><i class="fa fa-download"></i> Buat Backup Sekarang</button>
            </form>
        </div>
    </div>
@endsection

@section('content')
    @if (! $passphraseSet)
        <div class="alert alert-warning">
            <strong>FAZZ_PANEL_BACKUP_PASSPHRASE belum diatur.</strong>
            Jalankan perintah berikut sekali untuk membuat passphrase di <code>.env</code> (nilainya tidak ditampilkan di layar):
            <pre>php artisan fazz:panel-backup:setup --auto
php artisan config:clear
php artisan queue:restart</pre>
            <p class="text-muted">Worker queue perlu direstart agar mengenali passphrase baru.</p>
            Atau tambahkan manual ke <code>.env</code>:
            <pre>FAZZ_PANEL_BACKUP_PASSPHRASE=ganti-dengan-kalimat-sandi-panjang
FAZZ_PANEL_BACKUP_AUTO=true</pre>
            Passphrase ini <strong>tidak disimpan di database</strong> dan tidak bisa dikembalikan. Simpan di tempat aman;
            tanpa passphrase, arsip tidak bisa dipulihkan.
        </div>
    @endif

    <div class="row">
        <div class="col-md-4">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Status Backup Panel</h3></div>
                <div class="box-body">
                    <table class="table fazz-table">
                        <tr><th>Passphrase</th><td>{!! $passphraseSet ? '<span class="label store-status store-status-paid">Terisi</span>' : '<span class="label store-status store-status-cancelled">Belum diisi</span>' !!}</td></tr>
                        <tr><th>Backup otomatis</th><td>{!! $autoEnabled ? '<span class="label store-status store-status-paid">Aktif (03:30 harian)</span>' : '<span class="label store-status store-status-cancelled">Nonaktif</span>' !!}</td></tr>
                        <tr><th>Arsip tersimpan</th><td><strong>{{ count($backups) }}</strong></td></tr>
                        <tr><th>Lokasi</th><td><code>storage/app/panel-backups</code></td></tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Daftar Arsip</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-striped fazz-table">
                        <thead>
                            <tr><th>Nama File</th><th>Dibuat</th><th>Ukuran</th><th>Database</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($backups as $backup)
                                <tr>
                                    <td><small class="text-muted">{{ $backup['name'] ?? '-' }}</small></td>
                                    <td>{{ \Illuminate\Support\Carbon::parse($backup['created_at'] ?? now())->format('d M Y H:i') }}</td>
                                    <td>{{ number_format(($backup['bytes'] ?? 0) / 1048576, 1) }} MB</td>
                                    <td>{{ $backup['database'] ?? '-' }}</td>
                                    <td>
                                        <a href="{{ route('admin.fazz.panel-backup.download', $backup['name']) }}" class="btn btn-xs fazz-secondary">
                                            <i class="fa fa-download"></i> Unduh
                                        </a>
                                        <form method="POST" action="{{ route('admin.fazz.panel-backup.delete', $backup['name']) }}" class="inline"
                                              onsubmit="return confirm('Hapus arsip ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-danger"><i class="fa fa-trash"></i> Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5">Belum ada arsip. Klik <strong>Buat Backup Sekarang</strong>.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Cara Pindah / Restore ke VPS Baru</h3></div>
        <div class="box-body">
            <ol>
                <li>Siapkan VPS baru dengan PHP 8.3, MySQL/MariaDB, Redis, dan web server. Clone repository panel ke direktori yang sama (<code>/var/www/pterodactyl</code>).</li>
                <li>Salin file <code>.env</code> dari VPS lama (atau arsip) <strong>termasuk <code>APP_KEY</code></strong>. Tanpa <code>APP_KEY</code> yang sama, token, Secrets Vault, dan kredensial terenkripsi tidak bisa dibaca.</li>
                <li>Set <code>FAZZ_PANEL_BACKUP_PASSPHRASE</code> di VPS baru dengan nilai yang sama seperti saat backup dibuat.</li>
                <li>Salin arsip <code>.tar.gz.enc</code> ke <code>storage/app/panel-backups/</code> di VPS baru, lalu jalankan:
                    <pre>cd /var/www/pterodactyl
php artisan fazz:panel-restore nama-arsip.tar.gz.enc</pre>
                </li>
                <li>Restore otomatis menyimpan cadangan database dan <code>.env</code> sebelum menimpa, lalu menjalankan <code>migrate</code>, clear cache, dan <code>queue:restart</code>.</li>
                <li>Aktifkan cron dan worker queue di VPS baru:
                    <pre>* * * * * cd /var/www/pterodactyl &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1
php artisan queue:work --queue=high,standard,low --sleep=3 --tries=3 --daemon</pre>
                </li>
                <li>Arahkan domain panel ke VPS baru dan perbarui alamat node/Wings bila ikut berpindah.</li>
            </ol>
            <div class="alert alert-info">
                <strong>Catatan:</strong> arsip ini memulihkan <em>panel</em> (database, <code>.env</code>, <code>storage/app</code>),
                bukan file server game. File game berada di node/Wings dan tetap memakai backup server masing-masing
                (atau alur <strong>Pindah VPS</strong>).
            </div>
        </div>
    </div>
@endsection
