import React, { useEffect, useMemo, useRef, useState } from 'react';
import { ITerminalOptions, Terminal } from 'xterm';
import { FitAddon } from 'xterm-addon-fit';
import { SearchAddon } from 'xterm-addon-search';
import { SearchBarAddon } from 'xterm-addon-search-bar';
import { WebLinksAddon } from 'xterm-addon-web-links';
import { Unicode11Addon } from 'xterm-addon-unicode11';
import { ScrollDownHelperAddon } from '@/plugins/XtermScrollDownHelperAddon';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import { ServerContext } from '@/state/server';
import { usePermissions } from '@/plugins/usePermissions';
import { theme as th } from 'twin.macro';
import useEventListener from '@/plugins/useEventListener';
import useWebsocketEvent from '@/plugins/useWebsocketEvent';
import { bytesToString, ip, mbToBytes } from '@/lib/formatters';
import { debounce } from 'debounce';
import { usePersistedState } from '@/plugins/usePersistedState';
import { SocketEvent, SocketRequest } from '@/components/server/events';
import classNames from 'classnames';
import { ChevronDoubleRightIcon } from '@heroicons/react/solid';

import 'xterm/css/xterm.css';
import styles from './style.module.css';

const theme = {
    background: th`colors.black`.toString(),
    cursor: 'transparent',
    black: th`colors.black`.toString(),
    red: '#E54B4B',
    green: '#9ECE58',
    yellow: '#FAED70',
    blue: '#396FE2',
    magenta: '#BB80B3',
    cyan: '#2DDAFD',
    white: '#d0d0d0',
    brightBlack: 'rgba(255, 255, 255, 0.2)',
    brightRed: '#FF5370',
    brightGreen: '#C3E88D',
    brightYellow: '#FFCB6B',
    brightBlue: '#82AAFF',
    brightMagenta: '#C792EA',
    brightCyan: '#89DDFF',
    brightWhite: '#ffffff',
    selection: '#FAF089',
};

const terminalProps: ITerminalOptions = {
    disableStdin: true,
    cursorStyle: 'underline',
    allowTransparency: true,
    fontSize: 12,
    fontFamily: th('fontFamily.mono'),
    rows: 30,
    theme: theme,
};

const formatUptime = (seconds: number) => {
    if (!seconds || seconds <= 0) {
        return 'offline';
    }

    const days = Math.floor(seconds / 86400);
    const hours = Math.floor((seconds % 86400) / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);

    return [days > 0 ? `${days} hari` : '', hours > 0 ? `${hours} jam` : '', `${minutes} mnt`]
        .filter(Boolean)
        .join(' ');
};

export default () => {
    const TERMINAL_PRELUDE = '\u001b[1m\u001b[38;5;208mcontainer@fazzlab~ \u001b[0m';
    const ref = useRef<HTMLDivElement>(null);
    const terminal = useMemo(() => new Terminal({ ...terminalProps }), []);
    const fitAddon = new FitAddon();
    const searchAddon = new SearchAddon();
    const searchBar = new SearchBarAddon({ searchAddon });
    const webLinksAddon = new WebLinksAddon();
    const unicode11Addon = new Unicode11Addon();
    const scrollDownHelperAddon = new ScrollDownHelperAddon();
    const { connected, instance } = ServerContext.useStoreState((state) => state.socket);
    const [canSendCommands] = usePermissions(['control.console']);
    const serverId = ServerContext.useStoreState((state) => state.server.data!.id);
    const serverName = ServerContext.useStoreState((state) => state.server.data!.name);
    const nodeName = ServerContext.useStoreState((state) => state.server.data!.node);
    const limits = ServerContext.useStoreState((state) => state.server.data!.limits);
    const dockerImage = ServerContext.useStoreState((state) => state.server.data!.dockerImage);
    const variables = ServerContext.useStoreState((state) => state.server.data!.variables);
    const expiresAt = ServerContext.useStoreState((state) => state.server.data!.expiresAt);
    const serverStatus = ServerContext.useStoreState((state) => state.status.value);
    const allocation = ServerContext.useStoreState((state) => {
        const match = state.server.data!.allocations.find((item) => item.isDefault);

        return !match ? 'n/a' : `${match.alias || ip(match.ip)}:${match.port}`;
    });
    const isTransferring = ServerContext.useStoreState((state) => state.server.data!.isTransferring);
    const [history, setHistory] = usePersistedState<string[]>(`${serverId}:command_history`, []);
    const [historyIndex, setHistoryIndex] = useState(-1);
    const [stats, setStats] = useState<{ cpu: number; memory: number; disk: number; uptime: number } | null>(null);
    const statsRef = useRef<{ cpu: number; memory: number; disk: number; uptime: number } | null>(null);
    const statsWritten = useRef(false);

    useWebsocketEvent(SocketEvent.STATS, (data) => {
        try {
            const parsed = JSON.parse(data);

            const next = {
                cpu: Number(parsed.cpu_absolute) || 0,
                memory: Number(parsed.memory_bytes) || 0,
                disk: Number(parsed.disk_bytes) || 0,
                uptime: Number(parsed.uptime) || 0,
            };

            statsRef.current = next;
            setStats(next);
        } catch {
            // Abaikan payload statistik yang tidak valid.
        }
    });

    const customBanner = useMemo(() => {
        const variable = variables.find((item) =>
            ['FAZZLAB_BANNER', 'SERVER_BANNER'].includes(item.envVariable.toUpperCase())
        );
        const value = variable?.serverValue || variable?.defaultValue || '';

        return value
            .replace(/\\n/g, '\n')
            .split('\n')
            .map((line) => line.trim())
            .filter((line) => line.length > 0)
            .slice(0, 4);
    }, [variables]);

    const expiry = useMemo(() => {
        if (!expiresAt) {
            return { label: 'tanpa batas', color: '90' };
        }

        const remaining = expiresAt.getTime() - Date.now();
        const days = Math.ceil(remaining / 86400000);

        if (remaining <= 0) {
            return { label: 'kedaluwarsa', color: '31' };
        }

        if (days <= 7) {
            return { label: `${days} hari lagi`, color: '214' };
        }

        return {
            label: expiresAt.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }),
            color: '90',
        };
    }, [expiresAt]);

    // SearchBarAddon has hardcoded z-index: 999 :(
    const zIndex = `
    .xterm-search-bar__addon {
        z-index: 10;
    }`;

    const daemonMessages: Array<[string, string]> = [
        ['Checking server disk space usage, this could take a few seconds...', 'Memeriksa ruang disk server...'],
        ['Updating process configuration files...', 'Menyiapkan konfigurasi server...'],
        [
            'Ensuring file permissions are set correctly, this could take a few seconds...',
            'Menyiapkan izin file server...',
        ],
        [
            'Pulling Docker container image, this could take a few minutes to complete...',
            'Menarik image Docker, mohon tunggu...',
        ],
        ['Finished pulling Docker container image', 'Image Docker siap.'],
        [
            'Server is outputting console data too quickly -- throttling...',
            'Output console terlalu cepat, sementara dibatasi...',
        ],
        [
            '---------- Detected server process in a crashed state! ----------',
            '---------- Server terdeteksi berhenti karena crash! ----------',
        ],
        [
            'Aborting automatic restart, crash detection is disabled for this instance.',
            'Restart otomatis dibatalkan, deteksi crash nonaktif untuk server ini.',
        ],
        [
            'Server is exceeding the assigned disk space limit, stopping process now.',
            'Pemakaian disk melebihi batas, server dihentikan.',
        ],
    ];

    const brandDaemonLine = (line: string) =>
        daemonMessages
            .reduce((output, [source, translation]) => output.split(source).join(translation), line)
            .split(' Daemon]:')
            .join(']:');

    const handleConsoleOutput = (line: string, prelude = false) =>
        terminal.writeln(
            (prelude ? TERMINAL_PRELUDE : '') + brandDaemonLine(line).replace(/(?:\r\n|\r|\n)$/im, '') + '\u001b[0m'
        );

    const writeBanner = () => {
        const logo = ['███████╗', '██╔════╝', '█████╗  ', '██╔══╝  ', '██║     ', '╚═╝     '];
        const logoWidth = 8;
        const statusLabels: Record<string, string> = {
            running: 'online',
            starting: 'menyala',
            stopping: 'berhenti',
            offline: 'offline',
        };
        const statusLabel = serverStatus ? statusLabels[serverStatus] ?? serverStatus : 'offline';
        const formatLimit = (value: number, unit: '%' | 'MB') =>
            value > 0 ? (unit === '%' ? `${value}%` : bytesToString(mbToBytes(value))) : '∞';
        const row = (label: string, value: string, color = '90') =>
            `\u001b[${color}m${label.padEnd(8)}\u001b[0m${value}`;
        const divider = '\u001b[90m────────────────────────────\u001b[0m';
        const header = `\u001b[1m\u001b[38;5;208mfazzlab\u001b[0m\u001b[90m@\u001b[0m\u001b[1m${nodeName
            .toLowerCase()
            .replace(/\s+/g, '-')}\u001b[0m`;
        const uptime = formatUptime(statsRef.current?.uptime ?? 0);
        const checklist = [
            `\u001b[32m✓\u001b[0m image`,
            `\u001b[32m✓\u001b[0m alokasi`,
            expiry.color === '31' ? `\u001b[31m✗\u001b[0m masa aktif` : `\u001b[32m✓\u001b[0m masa aktif`,
            `\u001b[32m✓\u001b[0m panel`,
        ].join('\u001b[90m · \u001b[0m');
        const info = [
            header,
            divider,
            row('os', 'FazzLab Panel'),
            row('host', serverName),
            row('node', nodeName),
            row('image', dockerImage.split('/').pop() || dockerImage),
            row('cpu', formatLimit(limits.cpu, '%')),
            row('ram', formatLimit(limits.memory, 'MB')),
            row('disk', formatLimit(limits.disk, 'MB')),
            row('alamat', allocation),
            row('status', statusLabel),
            row('uptime', uptime),
            row('aktif', expiry.label, expiry.color),
            divider,
            row('startup', checklist),
        ];

        customBanner.forEach((line) => terminal.writeln(`\u001b[38;5;208m${line}\u001b[0m`));

        if ((terminal.cols || 80) >= 56) {
            info.forEach((line, index) => {
                const left = (logo[index] || '').padEnd(logoWidth);
                terminal.writeln(`\u001b[38;5;208m${left}\u001b[0m  ${line}`);
            });
        } else {
            info.forEach((line) => terminal.writeln(line));
        }

        if (expiry.color !== '90') {
            terminal.writeln(
                `\u001b[38;5;${expiry.color}m⚠ Masa aktif ${expiry.label}. Perpanjang di pnl.fazzlab.cloud/orders\u001b[0m`
            );
        }

        terminal.writeln('\u001b[90mketik perintah di bawah · panel pnl.fazzlab.cloud\u001b[0m');
    };

    const handleTransferStatus = (status: string) => {
        switch (status) {
            // Sent by either the source or target node if a failure occurs.
            case 'failure':
                terminal.writeln(TERMINAL_PRELUDE + 'Transfer has failed.\u001b[0m');
                return;
        }
    };

    const handleDaemonErrorOutput = (line: string) =>
        terminal.writeln(
            TERMINAL_PRELUDE + '\u001b[1m\u001b[41m' + line.replace(/(?:\r\n|\r|\n)$/im, '') + '\u001b[0m'
        );

    const handlePowerChangeEvent = (state: string) => {
        const labels: Record<string, string> = {
            starting: 'Server FazzLab dinyalakan...',
            running: 'Server FazzLab online.',
            stopping: 'Server FazzLab dimatikan...',
            offline: 'Server FazzLab offline.',
        };

        terminal.writeln(TERMINAL_PRELUDE + (labels[state] ?? `Status server: ${state}`) + '\u001b[0m');
    };

    const handleCommandKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'ArrowUp') {
            const newIndex = Math.min(historyIndex + 1, history!.length - 1);

            setHistoryIndex(newIndex);
            e.currentTarget.value = history![newIndex] || '';

            // By default up arrow will also bring the cursor to the start of the line,
            // so we'll preventDefault to keep it at the end.
            e.preventDefault();
        }

        if (e.key === 'ArrowDown') {
            const newIndex = Math.max(historyIndex - 1, -1);

            setHistoryIndex(newIndex);
            e.currentTarget.value = history![newIndex] || '';
        }

        const command = e.currentTarget.value;
        if (e.key === 'Enter' && command.length > 0) {
            setHistory((prevHistory) => [command, ...prevHistory!].slice(0, 32));
            setHistoryIndex(-1);

            instance && instance.send('send command', command);
            e.currentTarget.value = '';
        }
    };

    useEffect(() => {
        if (connected && ref.current && !terminal.element) {
            terminal.loadAddon(fitAddon);
            terminal.loadAddon(searchAddon);
            terminal.loadAddon(searchBar);
            terminal.loadAddon(webLinksAddon);
            terminal.loadAddon(unicode11Addon);
            terminal.loadAddon(scrollDownHelperAddon);

            terminal.open(ref.current);

            // Activate Unicode 11 for proper emoji and special character width handling
            terminal.unicode.activeVersion = '11';

            fitAddon.fit();
            searchBar.addNewStyle(zIndex);

            // Add support for capturing keys
            terminal.attachCustomKeyEventHandler((e: KeyboardEvent) => {
                if ((e.ctrlKey || e.metaKey) && e.key === 'c') {
                    document.execCommand('copy');
                    return false;
                } else if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                    e.preventDefault();
                    searchBar.show();
                    return false;
                } else if (e.key === 'Escape') {
                    searchBar.hidden();
                }
                return true;
            });
        }
    }, [terminal, connected]);

    useEventListener(
        'resize',
        debounce(() => {
            if (terminal.element) {
                fitAddon.fit();
            }
        }, 100)
    );

    useEffect(() => {
        const listeners: Record<string, (s: string) => void> = {
            [SocketEvent.STATUS]: handlePowerChangeEvent,
            [SocketEvent.CONSOLE_OUTPUT]: handleConsoleOutput,
            [SocketEvent.INSTALL_OUTPUT]: handleConsoleOutput,
            [SocketEvent.TRANSFER_LOGS]: handleConsoleOutput,
            [SocketEvent.TRANSFER_STATUS]: handleTransferStatus,
            [SocketEvent.DAEMON_MESSAGE]: (line) => handleConsoleOutput(line, true),
            [SocketEvent.DAEMON_ERROR]: handleDaemonErrorOutput,
        };

        if (connected && instance) {
            statsWritten.current = false;
            statsRef.current = null;
            setStats(null);

            // Do not clear the console if the server is being transferred.
            if (!isTransferring) {
                terminal.clear();
                writeBanner();
            }

            Object.keys(listeners).forEach((key: string) => {
                instance.addListener(key, listeners[key]);
            });
            instance.send(SocketRequest.SEND_LOGS);
            instance.send(SocketRequest.SEND_STATS);
        }

        return () => {
            if (instance) {
                Object.keys(listeners).forEach((key: string) => {
                    instance.removeListener(key, listeners[key]);
                });
            }
        };
    }, [connected, instance, serverName, nodeName]);

    useEffect(() => {
        if (!stats || statsWritten.current || !terminal.element) {
            return;
        }

        statsWritten.current = true;
        terminal.writeln(
            `\u001b[90mterpakai  \u001b[0mCPU ${stats.cpu.toFixed(1)}% · RAM ${bytesToString(
                stats.memory
            )} · disk ${bytesToString(stats.disk)} · uptime ${formatUptime(stats.uptime)}`
        );
    }, [stats, terminal]);

    return (
        <div className={classNames(styles.terminal, 'relative')}>
            <SpinnerOverlay visible={!connected} size={'large'} />
            <div
                className={classNames(styles.container, styles.overflows_container, { 'rounded-b': !canSendCommands })}
            >
                <div className={'h-full'}>
                    <div id={styles.terminal} ref={ref} />
                </div>
            </div>
            {canSendCommands && (
                <div className={classNames('relative', styles.overflows_container)}>
                    <input
                        className={classNames('peer', styles.command_input)}
                        type={'text'}
                        placeholder={'Ketik perintah server...'}
                        aria-label={'Console command input.'}
                        disabled={!instance || !connected}
                        onKeyDown={handleCommandKeyDown}
                        autoCorrect={'off'}
                        autoCapitalize={'none'}
                    />
                    <div
                        className={classNames(
                            'text-gray-100 peer-focus:text-gray-50 peer-focus:animate-pulse',
                            styles.command_icon
                        )}
                    >
                        <ChevronDoubleRightIcon className={'w-4 h-4'} />
                    </div>
                </div>
            )}
        </div>
    );
};
