@extends('terminal.layout', ['title' => 'Masuk Terminal — ' . $serverName])

@section('body-class', 'term-login')

@section('body')
    <div class="login-wrap">
        <div class="login-top">
            <div class="term-brand">
                <span class="term-logo">FAZZLAB</span>
                <span class="term-host">{{ $host }}</span>
            </div>
            <span class="login-server">{{ $serverName }}</span>
        </div>

        <div class="login-box">
            <div class="login-box-head">
                <span class="login-box-title">SECURE TERMINAL</span>
                <span class="login-box-title">HTTPS · WINGS</span>
            </div>
            <div class="login-box-body">
                <div class="login-line">
                    <div><span class="accent">$</span> connecting to {{ $host }}</div>
                    <div><span class="ok">●</span> tunnel ready · password required</div>
                    <div><span class="accent">$</span> login: <span class="accent">{{ $serverName }}</span></div>
                    <div><span class="accent">#</span> jika terminal baru diaktifkan, tunggu 2–5 menit agar DNS aktif</div>
                </div>

                @if ($errors->any())
                    <div class="alert">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="/login" class="login-form" autocomplete="off">
                    @csrf
                    <label class="login-label" for="terminal-password">Password terminal</label>
                    <div class="login-field">
                        <span>&gt;</span>
                        <input
                            id="terminal-password"
                            type="password"
                            name="password"
                            required
                            maxlength="100"
                            autocomplete="current-password"
                            autofocus
                        >
                    </div>
                    <div class="login-actions">
                        <button type="submit" class="btn-term">Masuk</button>
                        <span class="login-hint" style="margin-top: 0;">Password dibuat dari panel FazzLab.</span>
                    </div>
                </form>

                <p class="login-hint">
                    Konsol server berjalan lewat WebSocket Wings. Tidak ada port SSH yang terbuka.
                </p>
            </div>
        </div>
    </div>
@endsection
