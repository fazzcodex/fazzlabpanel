@extends('terminal.layout', ['title' => 'Terminal — ' . $serverName])

@section('body-class', 'terminal-mode')

@section('body')
    <div class="term-app">
        <header class="term-header">
            <div class="term-brand">
                <span class="term-logo">FAZZLAB</span>
                <span class="term-host">{{ $host }}</span>
            </div>
            <div class="term-right">
                <span class="term-server">{{ $serverName }}</span>
                <span class="term-status" aria-live="polite">
                    <span id="term-dot" class="term-dot warn"></span>
                    <span id="term-status-text">Menghubungkan…</span>
                </span>
                <form method="POST" action="/logout">
                    @csrf
                    <button type="submit" class="term-logout">Keluar</button>
                </form>
            </div>
        </header>

        <main class="term-main">
            <div
                id="terminal"
                data-server-uuid="{{ $serverUuid }}"
                data-server-name="{{ $serverName }}"
                data-server-available="{{ $serverAvailable ? '1' : '0' }}"
            ></div>
            <div id="term-offline" class="term-offline" @if ($serverAvailable) hidden @endif>
                <div>
                    <strong>Server tidak tersedia</strong><br>
                    Terminal aktif setelah server selesai dipasang atau diaktifkan.
                </div>
            </div>
        </main>

        <div class="term-inputline">
            <span id="term-prompt" class="term-prompt" aria-hidden="true"></span>
            <span id="term-prompt-short" class="term-prompt-short" aria-hidden="true">$</span>
            <input
                id="term-input"
                class="term-input"
                type="text"
                autocomplete="off"
                autocapitalize="off"
                autocorrect="off"
                spellcheck="false"
                enterkeyhint="send"
                aria-label="Perintah terminal"
                title="Enter untuk menjalankan perintah. Panah atas/bawah untuk riwayat."
                disabled
            >
        </div>
    </div>
@endsection

@section('scripts')
    {!! $asset->js('terminal.js') !!}
@endsection
