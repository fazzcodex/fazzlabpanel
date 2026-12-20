@extends('layouts.admin')

@section('title')
    Pengaturan Toko
@endsection

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Pengaturan Toko<small>Kelola pendaftaran, pembayaran, dan informasi toko.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Pengaturan</li>
        </ol>
        <div class="fazz-header-actions">
            <button type="submit" form="store-settings-form" class="btn btn-sm fazz-primary"><i class="fa fa-save"></i> Simpan Pengaturan</button>
        </div>
    </div>
@endsection

@section('content')
    @php
        $secretRows = [
            ['label' => 'QRIS Base URL + API Key (Vercel)', 'env' => 'PAYMENT_BASE_URL / PAYMENT_API_KEY', 'ok' => $secretStatus['qris'] ?? false],
            ['label' => 'Midtrans Server Key', 'env' => 'MIDTRANS_SERVER_KEY', 'ok' => $secretStatus['midtrans']],
            ['label' => 'Xendit Callback Token', 'env' => 'XENDIT_CALLBACK_TOKEN', 'ok' => $secretStatus['xendit']],
            ['label' => 'Stripe Webhook Secret', 'env' => 'STRIPE_WEBHOOK_SECRET', 'ok' => $secretStatus['stripe']],
            ['label' => 'Stripe Secret Key (auto-debet)', 'env' => 'STRIPE_SECRET_KEY', 'ok' => $secretStatus['stripe_charge']],
            ['label' => 'Xendit Secret Key (auto-debet)', 'env' => 'XENDIT_SECRET_KEY', 'ok' => $secretStatus['xendit_charge']],
        ];
    @endphp
    <div class="store-admin">
        <form id="store-settings-form" action="{{ route('admin.store.settings.update') }}" method="POST">
            {!! csrf_field() !!}
            @method('PATCH')

            <div class="alert alert-info" style="margin-bottom:15px;">
                Harga dan spesifikasi tiap paket diatur di <a href="{{ route('admin.store.plans') }}"><strong>Paket &amp; Harga</strong></a>. Halaman ini mengatur pendaftaran, gateway, pajak, dan masa tenggang.
            </div>

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Pendaftaran</h3></div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'registration_open', 'label' => 'Buka pendaftaran toko', 'checked' => old('registration_open', $settings->registration_open)])
                        </div>
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'require_email_verification', 'label' => 'Wajib verifikasi email', 'checked' => old('require_email_verification', $settings->require_email_verification)])
                        </div>
                    </div>
                    <div class="form-group" style="margin-top:10px;">
                        <label class="control-label">Pengumuman</label>
                        <textarea name="announcement" rows="3" class="form-control" placeholder="Pesan singkat untuk halaman toko/pembelian.">{{ old('announcement', $settings->announcement) }}</textarea>
                        @error('announcement')<p class="text-danger small">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Pembayaran</h3></div>
                <div class="box-body">
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label class="control-label">Gateway</label>
                            <select name="gateway" class="form-control">
                                @foreach(['manual' => 'Manual', 'qris' => 'QRIS (Vercel)', 'midtrans' => 'Midtrans', 'xendit' => 'Xendit', 'stripe' => 'Stripe'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('gateway', $settings->gateway ?? 'manual') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('gateway')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-2">
                            <label class="control-label">Mata Uang</label>
                            <input type="text" name="currency" class="form-control" value="{{ old('currency', $settings->currency ?? 'IDR') }}" required>
                            @error('currency')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-3">
                            <label class="control-label">Pajak (%)</label>
                            <input type="number" name="tax_percent" min="0" max="100" step="0.01" class="form-control" value="{{ old('tax_percent', $settings->tax_percent ?? 0) }}" required>
                            @error('tax_percent')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-3">
                            <label class="control-label">Masa Tenggang (hari)</label>
                            <input type="number" name="grace_days" min="0" max="365" class="form-control" value="{{ old('grace_days', $settings->grace_days ?? 3) }}" required>
                            <p class="text-muted small">Server berbayar tetap aktif selama masa tenggang setelah kedaluwarsa. Trial dan hadiah giveaway selalu berhenti tepat waktu. Isi 0 untuk suspend tepat saat kedaluwarsa.</p>
                            @error('grace_days')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label class="control-label">Instruksi Manual</label>
                            <textarea name="manual_instructions" rows="4" class="form-control">{{ old('manual_instructions', $settings->manual_instructions) }}</textarea>
                            @error('manual_instructions')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-6">
                            <label class="control-label">Rekening / Akun Manual</label>
                            <input type="text" name="manual_account" class="form-control" value="{{ old('manual_account', $settings->manual_account) }}">
                            @error('manual_account')<p class="text-danger small">{{ $message }}</p>@enderror
                            <label class="control-label" style="margin-top:10px;">QRIS Text / Payload</label>
                            <textarea name="qris_text" rows="2" class="form-control">{{ old('qris_text', $settings->qris_text) }}</textarea>
                            @error('qris_text')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label">Kontak</label>
                        <input type="text" name="contact" class="form-control" value="{{ old('contact', $settings->contact) }}" placeholder="WhatsApp/Discord/Email untuk konfirmasi pembayaran">
                        @error('contact')<p class="text-danger small">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Fitur Toko</h3></div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'wallet_enabled', 'label' => 'Saldo / wallet', 'checked' => old('wallet_enabled', $settings->wallet_enabled)])
                        </div>
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'referral_enabled', 'label' => 'Program referral', 'checked' => old('referral_enabled', $settings->referral_enabled)])
                        </div>
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'trial_enabled', 'label' => 'Trial 24 jam', 'checked' => old('trial_enabled', $settings->trial_enabled)])
                        </div>
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'addons_enabled', 'label' => 'Add-on server', 'checked' => old('addons_enabled', $settings->addons_enabled)])
                        </div>
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'migration_enabled', 'label' => 'Pindah VPS / Recovery', 'checked' => old('migration_enabled', $settings->migration_enabled ?? true)])
                        </div>
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'spend_cap_enabled', 'label' => 'Batas pengeluaran (spend cap)', 'checked' => old('spend_cap_enabled', $settings->spend_cap_enabled ?? true)])
                        </div>
                    </div>
                    <div class="row" style="margin-top:10px;">
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'power_schedule_enabled', 'label' => 'Jadwal ON/OFF & Mode Ujian', 'checked' => old('power_schedule_enabled', $settings->power_schedule_enabled ?? true)])
                        </div>
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'health_score_enabled', 'label' => 'Health Score server', 'checked' => old('health_score_enabled', $settings->health_score_enabled ?? true)])
                        </div>
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'bandwidth_enabled', 'label' => 'Meteran bandwidth', 'checked' => old('bandwidth_enabled', $settings->bandwidth_enabled ?? true)])
                        </div>
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'file_history_enabled', 'label' => 'Riwayat file', 'checked' => old('file_history_enabled', $settings->file_history_enabled ?? true)])
                        </div>
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'pooling_enabled', 'label' => 'Kuota Kelas/Tim', 'checked' => old('pooling_enabled', $settings->pooling_enabled ?? true)])
                        </div>
                    </div>
                    <div class="row" style="margin-top:10px;">
                        <div class="col-md-4">
                            <label class="control-label">Bonus referral (Rp)</label>
                            <input type="number" name="referral_credit" class="form-control" min="0" step="500" value="{{ old('referral_credit', $settings->referral_credit) }}">
                            @error('referral_credit')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="control-label">Harga bandwidth per GB (Rp)</label>
                            <input type="number" name="bandwidth_price_per_gb" class="form-control" min="0" step="100" value="{{ old('bandwidth_price_per_gb', $settings->bandwidth_price_per_gb ?? 1000) }}">
                            @error('bandwidth_price_per_gb')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Perpanjangan Otomatis</h3></div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'auto_renew_enabled', 'label' => 'Perpanjangan otomatis', 'checked' => old('auto_renew_enabled', $settings->auto_renew_enabled)])
                        </div>
                        <div class="col-md-4">
                            <label class="control-label">Buat pesanan sebelum habis (hari)</label>
                            <input type="number" name="renewal_reminder_days" class="form-control" min="0" max="90" value="{{ old('renewal_reminder_days', $settings->renewal_reminder_days) }}">
                            @error('renewal_reminder_days')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="control-label">Batas percobaan tagih otomatis</label>
                            <input type="number" name="renewal_retry_limit" class="form-control" min="1" max="10" value="{{ old('renewal_retry_limit', $settings->renewal_retry_limit) }}">
                            @error('renewal_retry_limit')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <p class="text-muted" style="margin-top:10px;">Penagihan otomatis hanya berjalan bila pengguna menyimpan token pembayaran. Tanpa token, pesanan perpanjangan tetap dibuat dan menunggu pembayaran manual. Job berjalan tiap hari pukul 03.00.</p>
                </div>
            </div>

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Telegram</h3></div>
                <div class="box-body">
                    <p class="text-muted">
                        Token bot dan Chat ID owner bisa diatur di sini. Token dienkripsi saat disimpan dan
                        <strong>tidak akan ditampilkan lagi</strong> setelah disimpan. Biarkan kolom token kosong untuk mempertahankan token lama.
                        Fallback ke <code>TELEGRAM_BOT_TOKEN</code> / <code>TELEGRAM_CHAT_ID</code> di <code>.env</code> bila belum diisi.
                    </p>
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label class="control-label">Token Bot Telegram</label>
                            <input type="password" name="telegram_bot_token" class="form-control" autocomplete="off" placeholder="Biarkan kosong untuk mempertahankan token yang tersimpan" value="">
                            @error('telegram_bot_token')<p class="text-danger small">{{ $message }}</p>@enderror
                            <p class="help-block">
                                Status:
                                @if($telegramStatus['token'])
                                    <span class="label store-status store-status-paid">Terisi ({{ $telegramStatus['source'] }})</span>
                                @else
                                    <span class="label store-status store-status-cancelled">Belum diisi</span>
                                @endif
                            </p>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="control-label">Chat ID Owner (bisa lebih dari satu)</label>
                            <input type="text" name="telegram_owner_chat_ids" class="form-control" placeholder="123456789, 987654321" value="{{ old('telegram_owner_chat_ids', $settings->telegram_owner_chat_ids) }}">
                            @error('telegram_owner_chat_ids')<p class="text-danger small">{{ $message }}</p>@enderror
                            <p class="help-block">Pisahkan dengan koma atau spasi. Semua owner akan menerima notifikasi toko.</p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label class="control-label">Rahasia Webhook Bot</label>
                            <input type="password" name="telegram_webhook_secret" class="form-control" autocomplete="off" placeholder="Biarkan kosong untuk mempertahankan rahasia yang tersimpan" value="">
                            @error('telegram_webhook_secret')<p class="text-danger small">{{ $message }}</p>@enderror
                            <p class="help-block">
                                Status:
                                @if($telegramStatus['webhook_secret'])
                                    <span class="label store-status store-status-paid">Terisi</span>
                                @else
                                    <span class="label store-status store-status-cancelled">Belum diisi</span>
                                @endif
                                &middot; Daftarkan dengan <code>php artisan fazz:telegram:webhook {{ url('/webhooks/telegram') }}</code>
                            </p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            @include('admin.store.partials.toggle', ['name' => 'telegram_backup_enabled', 'label' => 'Kirim backup ke Telegram', 'checked' => old('telegram_backup_enabled', $settings->telegram_backup_enabled ?? true)])
                        </div>
                    </div>
                </div>
            </div>

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Harga Server Kustom</h3></div>
                <div class="box-body">
                    <p class="text-muted">
                        Dipakai oleh halaman <strong>Marketplace → Rakit Server</strong>. Harga akhir =
                        (CPU × harga CPU) + (RAM × harga RAM) + (Disk × harga disk), dikali pengali kelas egg,
                        lalu dibulatkan ke atas dan tidak di bawah harga minimum.
                        Kosongkan untuk mengikuti <code>config/server_pricing.php</code> / <code>.env</code>.
                    </p>
                    @php
                        $pricingRates = (array) config('server_pricing.rates', []);
                        $pricingTiers = (array) config('server_pricing.tiers', []);
                    @endphp
                    <div class="row">
                        <div class="form-group col-md-3">
                            <label class="control-label">Harga per 1% CPU</label>
                            <input type="number" name="server_price_cpu" min="0" step="0.01" class="form-control"
                                   value="{{ old('server_price_cpu', $settings->server_price_cpu ?? ($pricingRates['cpu_per_percent'] ?? 20)) }}">
                            @error('server_price_cpu')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-3">
                            <label class="control-label">Harga per 1 MB RAM</label>
                            <input type="number" name="server_price_memory" min="0" step="0.01" class="form-control"
                                   value="{{ old('server_price_memory', $settings->server_price_memory ?? ($pricingRates['memory_per_mb'] ?? 2)) }}">
                            @error('server_price_memory')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-3">
                            <label class="control-label">Harga per 1 MB Disk</label>
                            <input type="number" name="server_price_disk" min="0" step="0.0001" class="form-control"
                                   value="{{ old('server_price_disk', $settings->server_price_disk ?? ($pricingRates['disk_per_mb'] ?? 0.1)) }}">
                            @error('server_price_disk')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-3">
                            <label class="control-label">Harga Minimum (Rp)</label>
                            <input type="number" name="server_price_minimum" min="0" step="1" class="form-control"
                                   value="{{ old('server_price_minimum', $settings->server_price_minimum ?? config('server_pricing.minimum_price', 5000)) }}">
                            @error('server_price_minimum')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-3">
                            <label class="control-label">Pembulatan Harga (Rp)</label>
                            <input type="number" name="server_price_round" min="1" step="1" class="form-control"
                                   value="{{ old('server_price_round', $settings->server_price_round ?? config('server_pricing.round_to', 500)) }}">
                            @error('server_price_round')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-3">
                            <label class="control-label">Pengali Egg Umum</label>
                            <input type="number" name="server_price_general_multiplier" min="0.1" step="0.01" class="form-control"
                                   value="{{ old('server_price_general_multiplier', $settings->server_price_general_multiplier ?? ($pricingTiers['general']['multiplier'] ?? 1)) }}">
                            @error('server_price_general_multiplier')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-3">
                            <label class="control-label">Pengali Egg VPS</label>
                            <input type="number" name="server_price_vps_multiplier" min="0.1" step="0.01" class="form-control"
                                   value="{{ old('server_price_vps_multiplier', $settings->server_price_vps_multiplier ?? ($pricingTiers['vps']['multiplier'] ?? 1.75)) }}">
                            @error('server_price_vps_multiplier')<p class="text-danger small">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-3">
                            <label class="control-label">Deteksi Egg VPS</label>
                            <p class="form-control-static">
                                Nest: <code>{{ implode(', ', (array) config('server_pricing.vps_nest_ids', [])) }}</code><br>
                                <span class="text-muted small">Atur lewat <code>SERVER_PRICE_VPS_NEST_IDS</code>.</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Notifikasi Pelanggan</h3></div>
                <div class="box-body">
                    <p class="text-muted">
                        Salinan notifikasi penting (pembayaran diterima, server aktif, trial, gagal perpanjangan,
                        dan masa aktif habis) dikirim ke pelanggan. Email memakai konfigurasi SMTP panel.
                        WhatsApp memakai Fonnte dan hanya terkirim bila pelanggan mengisi nomor di halaman Tagihan.
                    </p>
                    <div class="row">
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'email_notifications_enabled', 'label' => 'Kirim email ke pelanggan', 'checked' => old('email_notifications_enabled', $settings->email_notifications_enabled ?? true)])
                        </div>
                        <div class="col-md-4">
                            @include('admin.store.partials.toggle', ['name' => 'whatsapp_notifications_enabled', 'label' => 'Kirim WhatsApp ke pelanggan', 'checked' => old('whatsapp_notifications_enabled', $settings->whatsapp_notifications_enabled ?? false)])
                        </div>
                        <div class="col-md-4">
                            <label class="control-label">Status Token Fonnte</label>
                            <p class="form-control-static">
                                @if($whatsappStatus['token'])
                                    <span class="label store-status store-status-paid">Terisi (.env)</span>
                                @else
                                    <span class="label store-status store-status-cancelled">Belum diisi</span>
                                @endif
                            </p>
                            <p class="help-block">Atur <code>FONNTE_TOKEN</code> di <code>.env</code>, lalu jalankan <code>php artisan config:cache</code>.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="box store-box">
                <div class="box-header with-border"><h3 class="box-title">Status Secret Gateway</h3></div>
                <div class="box-body">
                    <p class="text-muted">Secret gateway tetap diatur melalui file <code>.env</code> di server. Kredensial Telegram diatur lewat form Telegram di atas.</p>
                    <div class="table-responsive">
                        <table class="table fazz-table">
                            <thead><tr><th>Gateway</th><th>Variabel .env</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach($secretRows as $row)
                                    <tr>
                                        <td>{{ $row['label'] }}</td>
                                        <td><code>{{ $row['env'] }}</code></td>
                                        <td>
                                            @if($row['ok'])
                                                <span class="label store-status store-status-paid">Terisi</span>
                                            @else
                                                <span class="label store-status store-status-cancelled">Belum diisi</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn fazz-primary pull-right"><i class="fa fa-save"></i> Simpan Pengaturan</button>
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
        .store-box .text-muted,.store-box .help-block { color:var(--store-muted); }
        .store-status { display:inline-block; padding:3px 8px; border-radius:3px; font-size:11px; }
        .store-status-paid { background:rgba(34,197,94,.18); color:#86efac; }
        .store-status-cancelled { background:rgba(239,68,68,.16); color:#fca5a5; }
    </style>
@endsection
