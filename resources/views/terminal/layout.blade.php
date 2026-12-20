<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex,nofollow">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'FazzLab Terminal')</title>
        <style>
            :root {
                --bg: #0a0a0a;
                --bg-soft: #111110;
                --line: #292524;
                --line-strong: #44403c;
                --text: #e7e5e4;
                --muted: #a8a29e;
                --dim: #78716c;
                --orange: #ea580c;
                --orange-bright: #fb923c;
                --green: #84cc16;
                --red: #ef4444;
                --mono: "JetBrains Mono", "SFMono-Regular", Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            }

            * {
                box-sizing: border-box;
            }

            html,
            body {
                margin: 0;
                min-height: 100%;
                background: var(--bg);
                color: var(--text);
            }

            body {
                font-family: var(--mono);
                font-size: 14px;
            }

            a {
                color: var(--orange-bright);
            }

            button,
            input {
                font: inherit;
            }

            .term-brand {
                display: flex;
                align-items: center;
                gap: 8px;
                min-width: 0;
            }

            .term-logo {
                display: inline-block;
                padding: 2px 6px;
                border: 2px solid #000;
                background: var(--orange);
                color: #140b05;
                font-size: 10px;
                font-weight: 700;
                letter-spacing: 0.08em;
                box-shadow: 2px 2px 0 #000;
            }

            .term-host {
                color: var(--muted);
                font-size: 12px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            /* Halaman terminal */
            body.terminal-mode {
                height: 100vh;
                overflow: hidden;
            }

            .term-app {
                display: flex;
                flex-direction: column;
                height: 100vh;
                height: 100dvh;
                background: var(--bg);
            }

            .term-header {
                display: flex;
                flex-shrink: 0;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                min-height: 36px;
                padding: 0 14px;
                border-bottom: 1px solid #1c1917;
                background: var(--bg);
            }

            .term-right {
                display: flex;
                align-items: center;
                gap: 14px;
                min-width: 0;
            }

            .term-server {
                max-width: 22vw;
                overflow: hidden;
                color: var(--text);
                font-size: 12px;
                white-space: nowrap;
                text-overflow: ellipsis;
            }

            .term-status {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                color: var(--muted);
                font-size: 11px;
                white-space: nowrap;
            }

            .term-dot {
                width: 8px;
                height: 8px;
                border: 1px solid #000;
                background: var(--dim);
            }

            .term-dot.ok {
                background: var(--green);
            }

            .term-dot.warn {
                background: var(--orange);
            }

            .term-dot.err {
                background: var(--red);
            }

            .term-logout {
                padding: 4px 9px;
                border: 1px solid var(--line-strong);
                background: transparent;
                color: var(--muted);
                font-size: 11px;
                cursor: pointer;
            }

            .term-logout:hover {
                border-color: var(--orange);
                color: var(--text);
            }

            .term-main {
                position: relative;
                flex: 1;
                min-height: 0;
                padding: 10px 14px 0;
                background: var(--bg);
            }

            #terminal {
                width: 100%;
                height: 100%;
            }

            #terminal .xterm-viewport {
                background: var(--bg) !important;
            }

            .term-inputline {
                display: flex;
                flex-shrink: 0;
                align-items: center;
                gap: 8px;
                min-height: 30px;
                padding: 0 14px max(6px, env(safe-area-inset-bottom));
                background: var(--bg);
            }

            .term-prompt {
                display: flex;
                align-items: center;
                white-space: nowrap;
                font-size: 14px;
                line-height: 1;
            }

            .term-prompt-user {
                color: #ff8700;
            }

            .term-prompt-path {
                color: #60a5fa;
            }

            .term-prompt-sign {
                color: var(--text);
            }

            .term-prompt-plain {
                color: var(--orange-bright);
            }

            .term-prompt-short {
                display: none;
                color: var(--orange-bright);
            }

            .term-input {
                flex: 1;
                min-width: 0;
                padding: 0;
                border: 0;
                outline: 0;
                background: transparent;
                color: var(--text);
                font-size: 14px;
                line-height: 1.4;
                caret-color: var(--orange);
            }

            .term-input::placeholder {
                color: var(--dim);
            }

            .term-input:disabled {
                color: var(--dim);
            }

            .term-offline {
                position: absolute;
                inset: 8px 10px 0;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 24px;
                background: rgba(10, 10, 10, 0.94);
                color: var(--muted);
                text-align: center;
                font-size: 13px;
                line-height: 1.7;
            }

            .term-offline[hidden] {
                display: none;
            }

            .term-offline strong {
                color: var(--text);
            }

            /* Halaman login */
            body.term-login {
                min-height: 100vh;
            }

            .login-wrap {
                width: 100%;
                max-width: 780px;
                margin: 0 auto;
                padding: 32px 18px;
            }

            .login-top {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                margin-bottom: 26px;
            }

            .login-server {
                max-width: 42vw;
                overflow: hidden;
                color: var(--muted);
                font-size: 12px;
                white-space: nowrap;
                text-overflow: ellipsis;
            }

            .login-box {
                border: 2px solid var(--line-strong);
                background: #0d0d0c;
                box-shadow: 8px 8px 0 #000;
            }

            .login-box-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 10px 14px;
                border-bottom: 2px solid var(--line);
                background: #121210;
            }

            .login-box-title {
                overflow: hidden;
                color: var(--muted);
                font-size: 11px;
                letter-spacing: 0.1em;
                white-space: nowrap;
                text-overflow: ellipsis;
            }

            .login-box-body {
                padding: 18px;
            }

            .login-line {
                color: var(--muted);
                font-size: 12px;
                line-height: 1.9;
                overflow-wrap: anywhere;
            }

            .login-line .ok {
                color: var(--green);
            }

            .login-line .accent {
                color: var(--orange-bright);
            }

            .login-form {
                margin-top: 18px;
            }

            .login-label {
                display: block;
                margin-bottom: 7px;
                color: var(--muted);
                font-size: 11px;
                letter-spacing: 0.06em;
                text-transform: uppercase;
            }

            .login-field {
                display: flex;
                align-items: center;
                gap: 8px;
                padding: 0 12px;
                border: 2px solid var(--line-strong);
                background: #080706;
            }

            .login-field:focus-within {
                border-color: var(--orange);
            }

            .login-field span {
                color: var(--orange);
            }

            .login-field input {
                flex: 1;
                min-width: 0;
                padding: 11px 0;
                border: 0;
                outline: 0;
                background: transparent;
                color: var(--text);
                font-size: 14px;
            }

            .login-actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 12px;
                margin-top: 14px;
            }

            .btn-term {
                padding: 9px 16px;
                border: 2px solid #000;
                background: var(--orange);
                color: #140b05;
                font-size: 13px;
                font-weight: 700;
                cursor: pointer;
                box-shadow: 3px 3px 0 #000;
            }

            .btn-term:hover {
                background: var(--orange-bright);
            }

            .login-hint {
                margin-top: 16px;
                color: var(--dim);
                font-size: 11px;
                line-height: 1.7;
            }

            .alert {
                margin-bottom: 14px;
                padding: 9px 11px;
                border: 2px solid var(--red);
                background: #1b0d0c;
                color: #fecaca;
                font-size: 12px;
            }

            @media (max-width: 640px) {
                .term-host,
                .term-server {
                    display: none;
                }

                .term-header {
                    gap: 8px;
                    padding: 0 10px;
                }

                .term-right {
                    gap: 10px;
                }

                .term-main {
                    padding: 8px 10px 0;
                }

                .term-inputline {
                    gap: 7px;
                    min-height: 40px;
                    padding: 0 10px max(6px, env(safe-area-inset-bottom));
                }

                .term-prompt {
                    display: none;
                }

                .term-prompt-short {
                    display: inline;
                }

                .login-server {
                    display: none;
                }

                .login-box {
                    box-shadow: 5px 5px 0 #000;
                }
            }
        </style>
        @yield('head')
    </head>
    <body class="@yield('body-class')">
        @yield('body')
        @yield('scripts')
    </body>
</html>
