import { Terminal } from 'xterm';
import { FitAddon } from 'xterm-addon-fit';
import { WebLinksAddon } from 'xterm-addon-web-links';
import 'xterm/css/xterm.css';

interface TokenResponse {
    token: string;
    socket: string;
}

interface SocketMessage {
    event: string;
    args?: unknown[];
}

type ConnectionState = 'idle' | 'connecting' | 'connected' | 'disconnected';

const root = document.getElementById('terminal');

if (root) {
    start(root);
}

function start(container: HTMLElement) {
    const serverName = container.dataset.serverName || 'server';
    const serverUuid = container.dataset.serverUuid || 'server';
    const serverAvailable = container.dataset.serverAvailable === '1';
    const finePointer = window.matchMedia?.('(pointer: fine)').matches ?? true;

    const promptElement = document.getElementById('term-prompt');
    const input = document.getElementById('term-input') as HTMLInputElement | null;
    const statusElement = document.getElementById('term-status-text');
    const statusDot = document.getElementById('term-dot');
    const offlineElement = document.getElementById('term-offline');
    const csrfToken =
        (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content || '';

    const term = new Terminal({
        disableStdin: true,
        cursorBlink: false,
        cursorStyle: 'block',
        fontSize: 14,
        lineHeight: 1.2,
        fontFamily:
            '"JetBrains Mono", "Fira Code", ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace',
        scrollback: 8000,
        convertEol: false,
        rightClickSelectsWord: true,
        macOptionIsMeta: true,
        bellStyle: 'none',
        theme: {
            background: '#0a0a0a',
            foreground: '#e7e5e4',
            cursor: '#0a0a0a',
            cursorAccent: '#0a0a0a',
            selection: '#3f3f46',
            black: '#1c1917',
            red: '#ef4444',
            green: '#84cc16',
            yellow: '#eab308',
            blue: '#60a5fa',
            magenta: '#e879f9',
            cyan: '#22d3ee',
            white: '#e7e5e4',
            brightBlack: '#78716c',
            brightRed: '#f87171',
            brightGreen: '#a3e635',
            brightYellow: '#facc15',
            brightBlue: '#93c5fd',
            brightMagenta: '#f0abfc',
            brightCyan: '#67e8f9',
            brightWhite: '#fafaf9',
        },
    });

    const fitAddon = new FitAddon();
    term.loadAddon(fitAddon);
    term.loadAddon(new WebLinksAddon());

    term.open(container);
    fit();
    window.addEventListener('resize', () => requestAnimationFrame(fit));

    if (typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(() => fit());
        observer.observe(container);
    }

    if (document.fonts?.ready) {
        document.fonts.ready.then(() => fit()).catch(() => undefined);
    }

    function fit() {
        try {
            fitAddon.fit();
        } catch {
            // Container mungkin belum punya ukuran; coba lagi pada resize berikutnya.
        }
    }

    const storageKey = `fazzlab:terminal:history:${serverUuid}`;
    let history: string[] = [];
    let historyIndex = 0;
    let draft = '';
    let promptText = '';
    let serverState = '';
    let connectionState: ConnectionState = 'idle';
    let closedByUser = false;
    let socket: WebSocket | null = null;
    let reconnectTimer: number | null = null;
    let reconnectAttempts = 0;
    let refreshingToken = false;
    let logsRequested = false;

    loadHistory();
    renderPrompt();
    applyStatus();
    setInputEnabled(false);

    if (serverAvailable) {
        void connect();
    } else {
        offlineElement?.removeAttribute('hidden');
        connectionState = 'idle';
        applyStatus();
    }

    if (input) {
        input.addEventListener('keydown', handleInputKeyDown);
        input.addEventListener('paste', () => {
            window.setTimeout(() => {
                if (input.value.length > 0) {
                    historyIndex = history.length;
                }
            }, 0);
        });
    }

    container.addEventListener('click', () => {
        // Jangan rebut fokus saat pengguna sedang menyalin teks dari terminal.
        if (window.getSelection?.()?.toString()) {
            return;
        }

        if (input && !input.disabled) {
            input.focus();
        }
    });

    window.addEventListener('beforeunload', () => {
        closedByUser = true;

        if (reconnectTimer !== null) {
            window.clearTimeout(reconnectTimer);
        }

        socket?.close();
    });

    function loadHistory() {
        try {
            const raw = window.localStorage.getItem(storageKey);
            if (!raw) {
                return;
            }

            const parsed = JSON.parse(raw);
            if (Array.isArray(parsed)) {
                history = parsed.filter((value): value is string => typeof value === 'string').slice(-100);
            }
        } catch {
            history = [];
        }

        historyIndex = history.length;
    }

    function persistHistory() {
        try {
            window.localStorage.setItem(storageKey, JSON.stringify(history.slice(-100)));
        } catch {
            // localStorage bisa diblokir; riwayat tetap ada selama halaman terbuka.
        }
    }

    function setInputEnabled(enabled: boolean) {
        if (input) {
            input.disabled = !enabled || !serverAvailable;
        }
    }

    function applyStatus() {
        let text = 'Menunggu…';
        let tone: 'warn' | 'ok' | 'err' = 'warn';

        switch (connectionState) {
            case 'connecting':
                text = 'Menghubungkan…';
                tone = 'warn';
                break;
            case 'connected':
                text = 'Terhubung';
                tone = 'ok';
                break;
            case 'disconnected':
                text = 'Terputus · mencoba ulang';
                tone = 'err';
                break;
            default:
                text = 'Menunggu…';
                tone = 'warn';
                break;
        }

        if (connectionState === 'connected' && serverState !== '') {
            text += ` · ${serverState}`;
        }

        if (!serverAvailable) {
            text = 'Server tidak tersedia';
            tone = 'err';
        }

        if (statusElement) {
            statusElement.textContent = text;
        }

        if (statusDot) {
            statusDot.className = `term-dot ${tone}`;
        }
    }

    function setPrompt(value: string) {
        const next = value.trim();
        if (next === '' || next === promptText) {
            return;
        }

        promptText = next;
        renderPrompt();
    }

    function renderPrompt() {
        if (!promptElement) {
            return;
        }

        promptElement.textContent = '';

        if (promptText === '') {
            promptElement.appendChild(span('$', 'term-prompt-sign'));
            return;
        }

        const match = promptText.match(/^(.*?)(:[^:]*)([$#%>])$/);
        if (match) {
            promptElement.appendChild(span(match[1], 'term-prompt-user'));
            promptElement.appendChild(span(match[2], 'term-prompt-path'));
            promptElement.appendChild(span(match[3], 'term-prompt-sign'));
        } else {
            promptElement.appendChild(span(promptText, 'term-prompt-plain'));
        }
    }

    function span(text: string, className: string): HTMLSpanElement {
        const element = document.createElement('span');
        element.className = className;
        element.textContent = text;

        return element;
    }

    function rememberPrompt(line: string) {
        const plain = normalizeLine(line);
        const match = plain.match(/^(.+?[@:][^\r\n]*?[$#%>])\s+\S/);

        if (!match) {
            return;
        }

        const candidate = match[1].trim();
        if (candidate.length > 0 && candidate.length <= 120) {
            setPrompt(candidate);
        }
    }

    function normalizeLine(line: string): string {
        return line
            .replace(/\x1b\][^\x07]*(?:\x07|\x1b\\)/g, '')
            .replace(/\x1b\[[0-?]*[ -/]*[@-~]/g, '')
            .replace(/\x1b[@-_]/g, '')
            .replace(/\r/g, '')
            .trimEnd();
    }

    function writeLine(line: string) {
        term.writeln(line.replace(/(?:\r\n|\r|\n)$/im, ''));
    }

    function sendEvent(event: string, args: unknown[] = []) {
        if (!socket || socket.readyState !== WebSocket.OPEN) {
            return;
        }

        socket.send(JSON.stringify({ event, args }));
    }

    function sendCommand(command: string) {
        sendEvent('send command', [command]);
    }

    function submitCommand() {
        if (!input || input.disabled) {
            return;
        }

        const command = input.value;
        input.value = '';
        historyIndex = history.length;
        draft = '';

        if (command.trim() === '') {
            // Baris kosong tetap dikirim agar shell mencetak prompt berikutnya.
            sendCommand('');
            return;
        }

        if (history[history.length - 1] !== command) {
            history.push(command);
            history = history.slice(-100);
            persistHistory();
        }

        historyIndex = history.length;
        sendCommand(command);
    }

    function navigateHistory(direction: -1 | 1) {
        if (!input || history.length === 0) {
            return;
        }

        if (historyIndex === history.length) {
            draft = input.value;
        }

        const next = Math.max(0, Math.min(history.length, historyIndex + direction));
        if (next === historyIndex) {
            return;
        }

        historyIndex = next;
        input.value = historyIndex >= history.length ? draft : history[historyIndex] || '';

        requestAnimationFrame(() => {
            if (input) {
                input.setSelectionRange(input.value.length, input.value.length);
            }
        });
    }

    function handleInputKeyDown(event: KeyboardEvent) {
        if (!input) {
            return;
        }

        if (event.key === 'Enter') {
            event.preventDefault();
            submitCommand();
            return;
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            navigateHistory(-1);
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            navigateHistory(1);
            return;
        }

        if (event.key === 'Tab') {
            event.preventDefault();
            return;
        }

        if (!event.ctrlKey || event.metaKey) {
            return;
        }

        const key = event.key.toLowerCase();

        if (key === 'c') {
            event.preventDefault();

            if (input.value !== '') {
                input.value = '';
                historyIndex = history.length;
                draft = '';
            } else {
                // Kirim ETX agar proses yang sedang berjalan bisa dihentikan.
                sendCommand('\u0003');
            }

            return;
        }

        if (key === 'l') {
            event.preventDefault();
            term.clear();
            return;
        }

        if (key === 'u') {
            event.preventDefault();
            input.value = '';
            historyIndex = history.length;
            draft = '';
            return;
        }

        if (key === 'a') {
            // Ctrl+A di terminal = awal baris, bukan memilih semua teks.
            event.preventDefault();
            input.setSelectionRange(0, 0);
            return;
        }

        if (key === 'e') {
            event.preventDefault();
            input.setSelectionRange(input.value.length, input.value.length);
            return;
        }

        if (key === 'k') {
            event.preventDefault();
            const caret = input.selectionStart ?? input.value.length;
            input.value = input.value.slice(0, caret);
            input.setSelectionRange(input.value.length, input.value.length);
            return;
        }

        if (key === 'w') {
            event.preventDefault();
            const caret = input.selectionStart ?? input.value.length;
            const before = input.value.slice(0, caret);
            const after = input.value.slice(caret);
            const trimmed = before.replace(/\s*\S+\s*$/, '');
            input.value = trimmed + after;
            input.setSelectionRange(trimmed.length, trimmed.length);
        }
    }

    async function fetchToken(): Promise<TokenResponse> {
        const response = await fetch('/token', {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (response.status === 401) {
            window.location.assign('/');
            throw new Error('Sesi terminal berakhir.');
        }

        const payload = (await response.json().catch(() => ({}))) as Partial<TokenResponse> & {
            error?: string;
        };

        if (!response.ok || !payload.token || !payload.socket) {
            throw new Error(payload.error || 'Gagal mengambil token terminal.');
        }

        return { token: payload.token, socket: payload.socket };
    }

    async function refreshToken() {
        if (refreshingToken || !socket || socket.readyState !== WebSocket.OPEN) {
            return;
        }

        refreshingToken = true;

        try {
            const data = await fetchToken();
            sendEvent('auth', [data.token]);
        } catch {
            if (!closedByUser) {
                applyStatus();
            }
        } finally {
            refreshingToken = false;
        }
    }

    function scheduleReconnect() {
        if (closedByUser || !serverAvailable || reconnectTimer !== null) {
            return;
        }

        reconnectAttempts++;
        const delay = Math.min(15000, 1000 * Math.pow(1.5, Math.min(reconnectAttempts, 6)));

        reconnectTimer = window.setTimeout(() => {
            reconnectTimer = null;
            void connect();
        }, delay);
    }

    async function connect() {
        if (!serverAvailable || closedByUser) {
            return;
        }

        connectionState = 'connecting';
        applyStatus();
        setInputEnabled(false);

        try {
            const data = await fetchToken();

            if (closedByUser) {
                return;
            }

            socket = new WebSocket(data.socket);

            socket.addEventListener('open', () => {
                sendEvent('auth', [data.token]);
            });

            socket.addEventListener('message', (event) => {
                try {
                    handleMessage(JSON.parse(String(event.data)) as SocketMessage);
                } catch {
                    // Abaikan pesan yang tidak valid.
                }
            });

            socket.addEventListener('close', () => {
                socket = null;

                if (closedByUser) {
                    return;
                }

                connectionState = 'disconnected';
                applyStatus();
                setInputEnabled(false);
                scheduleReconnect();
            });

            socket.addEventListener('error', () => {
                connectionState = 'disconnected';
                applyStatus();
            });
        } catch {
            connectionState = 'disconnected';
            applyStatus();
            setInputEnabled(false);
            scheduleReconnect();
        }
    }

    function handleMessage(message: SocketMessage) {
        if (!message || typeof message.event !== 'string') {
            return;
        }

        const line = typeof message.args?.[0] === 'string' ? (message.args[0] as string) : '';

        switch (message.event) {
            case 'console output':
            case 'install output':
            case 'transfer logs':
                rememberPrompt(line);
                writeLine(line);
                break;
            case 'daemon message':
                writeLine(`\x1b[38;5;245m[daemon]\x1b[0m ${line}`);
                break;
            case 'daemon error':
                writeLine(`\x1b[38;5;203m[daemon error]\x1b[0m ${line}`);
                break;
            case 'status':
                serverState = line;
                applyStatus();
                break;
            case 'auth success':
                connectionState = 'connected';
                reconnectAttempts = 0;
                applyStatus();
                setInputEnabled(true);
                offlineElement?.setAttribute('hidden', 'hidden');

                if (!logsRequested) {
                    logsRequested = true;
                    sendEvent('send logs');
                }

                if (finePointer) {
                    input?.focus();
                }
                break;
            case 'token expiring':
            case 'token expired':
                void refreshToken();
                break;
            case 'jwt error':
                writeLine(`\x1b[38;5;203m[jwt] ${line}\x1b[0m`);
                socket?.close();
                break;
            case 'throttled':
                writeLine('\x1b[38;5;245m[console] Output ditahan sementara oleh Wings.\x1b[0m');
                break;
            case 'install started':
                writeLine('\x1b[38;5;245m[install] Proses instalasi dimulai.\x1b[0m');
                break;
            case 'install completed':
                writeLine('\x1b[38;5;113m[install] Instalasi selesai.\x1b[0m');
                break;
            default:
                break;
        }
    }
}
