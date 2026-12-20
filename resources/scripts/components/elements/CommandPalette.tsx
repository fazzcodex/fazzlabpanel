import React, { useEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faSearch } from '@fortawesome/free-solid-svg-icons';
import http from '@/api/http';
import routes from '@/routers/routes';
import { history } from '@/components/history';
import { useFlashKey } from '@/plugins/useFlash';

export const COMMAND_PALETTE_EVENT = 'fazzlab:open-command-palette';

interface PaletteItem {
    label: string;
    path?: string;
    action?: () => Promise<void> | void;
    group: string;
    hint?: string;
}

const CommandPalette = () => {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [busy, setBusy] = useState(false);
    const inputRef = useRef<HTMLInputElement>(null);
    const { addToast, clearAndAddHttpError } = useFlashKey('command-palette');

    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                setOpen((value) => !value);
            } else if (event.key === 'Escape') {
                setOpen(false);
            }
        };
        const onOpenRequest = () => setOpen(true);

        window.addEventListener('keydown', onKeyDown);
        window.addEventListener(COMMAND_PALETTE_EVENT, onOpenRequest);

        return () => {
            window.removeEventListener('keydown', onKeyDown);
            window.removeEventListener(COMMAND_PALETTE_EVENT, onOpenRequest);
        };
    }, []);

    useEffect(() => {
        if (open) {
            setQuery('');
            const frame = window.requestAnimationFrame(() => inputRef.current?.focus());
            return () => window.cancelAnimationFrame(frame);
        }

        return undefined;
    }, [open]);

    const run = async (action: () => Promise<void> | void) => {
        setBusy(true);
        try {
            await action();
            setOpen(false);
        } catch (error) {
            clearAndAddHttpError(error as Error);
        } finally {
            setBusy(false);
        }
    };

    const items = useMemo<PaletteItem[]>(() => {
        const match = window.location.pathname.match(/^\/server\/([^/]+)/);
        const serverId = match ? match[1] : null;
        const serverBase = serverId ? `/server/${serverId}` : null;

        const list: PaletteItem[] = [
            { label: 'Ke Dashboard', path: '/', group: 'Navigasi' },
            { label: 'Akun', path: '/account', group: 'Navigasi' },
            { label: 'Kuota Kelas/Tim', path: '/account/pools', group: 'Akun' },
            { label: 'Tagihan & Batas Belanja', path: '', action: () => window.location.assign('/billing'), group: 'Toko' },
            { label: 'Giveaway Server', path: '', action: () => window.location.assign('/giveaway'), group: 'Toko' },
            { label: 'Pesanan & Invoice', path: '', action: () => window.location.assign('/orders'), group: 'Toko' },
            { label: 'Blueprint Server', path: '', action: () => window.location.assign('/blueprints'), group: 'Toko' },
            { label: 'Timeline Aktivitas', path: '', action: () => window.location.assign('/timeline'), group: 'Toko' },
            { label: 'Status Layanan', path: '', action: () => window.location.assign('/status'), group: 'FazzLab' },
            {
                label: 'Cek kuota server',
                group: 'Akun',
                action: async () => {
                    const { data } = await http.get('/api/client/account/security');
                    const pool = data?.pool;
                    const max = pool?.pool ? pool.limit ?? '∞' : data?.quota?.max_servers ?? '∞';
                    const used = pool?.pool ? pool.used : data?.quota?.servers ?? 0;
                    addToast(`Server aktif ${used} dari ${max}${pool?.pool ? ' (kelas/tim)' : ''}.`, 'Kuota');
                },
            },
            {
                label: 'Cabut semua sesi lain',
                group: 'Keamanan',
                action: async () => {
                    await http.delete('/api/client/account/sessions');
                    addToast('Sesi lain telah dicabut.', 'Keamanan');
                },
            },
        ];

        if (serverBase && serverId) {
            list.push({
                label: 'Domain & Subdomain',
                path: `${serverBase}/domains`,
                group: 'Server',
            });
            list.push({
                label: 'Restart server ini',
                group: 'Server',
                hint: 'restart',
                action: async () => {
                    await http.post(`/api/client/servers/${serverId}/power`, { signal: 'restart' });
                    addToast('Perintah restart dikirim.', 'Server');
                },
            });
            list.push({
                label: 'Buka alamat domain server',
                group: 'Server',
                action: async () => {
                    const { data } = await http.get(`/api/client/servers/${serverId}/subdomain`);
                    const url = data?.data?.url;
                    if (url) {
                        window.open(String(url), '_blank', 'noopener,noreferrer');
                    } else {
                        history.push(`${serverBase}/domains`);
                    }
                },
            });
            list.push({
                label: 'Secrets, Autoheal & Staging',
                path: `${serverBase}/fazz`,
                group: 'Server',
            });
        }

        routes.account.forEach((route) => {
            if (!route.name) {
                return;
            }

            list.push({
                label: route.name,
                path: route.path === '/' ? '/account' : `/account${route.path}`,
                group: 'Akun',
            });
        });

        if (serverBase) {
            routes.server.forEach((route) => {
                if (!route.name || route.name === 'Domain & Subdomain' || route.name === 'Fazz Tools') {
                    return;
                }

                list.push({
                    label: route.name,
                    path: `${serverBase}${route.path === '/' ? '' : route.path}`,
                    group: 'Server',
                });
            });
        }

        return list;
    }, [addToast]);

    const search = query.trim().toLowerCase();
    const results = (search
        ? items.filter(
              (item) =>
                  item.label.toLowerCase().includes(search) ||
                  item.group.toLowerCase().includes(search) ||
                  (item.hint || '').toLowerCase().includes(search)
          )
        : items
    ).slice(0, 12);

    const select = (item: PaletteItem) => {
        if (item.action) {
            void run(item.action);
            return;
        }

        setOpen(false);
        if (item.path) {
            history.push(item.path);
        }
    };

    if (!open) {
        return null;
    }

    return createPortal(
        <div
            className={'fixed inset-0 flex items-center justify-center bg-black/70 px-4 py-8'}
            style={{ zIndex: 60 }}
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    setOpen(false);
                }
            }}
        >
            <div
                role={'dialog'}
                aria-modal={'true'}
                className={'w-full max-w-xl overflow-hidden border-2 border-orange-600 bg-neutral-800'}
                style={{ boxShadow: '5px 5px 0 #ea580c' }}
            >
                <div className={'flex items-center gap-3 border-b-2 border-orange-900 px-4 py-3'}>
                    <FontAwesomeIcon icon={faSearch} className={'text-orange-400'} />
                    <input
                        ref={inputRef}
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        onKeyDown={(event) => {
                            if (event.key === 'Enter' && results.length > 0 && !busy) {
                                event.preventDefault();
                                select(results[0]);
                            }
                        }}
                        placeholder={'Cari halaman atau perintah...'}
                        aria-label={'Cari halaman atau perintah'}
                        className={'w-full bg-transparent text-sm text-neutral-100 outline-none placeholder-neutral-500'}
                    />
                    <kbd className={'border border-neutral-600 px-1.5 py-0.5 text-xs text-neutral-400'}>Esc</kbd>
                </div>
                <div className={'overflow-y-auto p-2'} style={{ maxHeight: '60vh' }}>
                    {results.length ? (
                        results.map((item, index) => (
                            <button
                                key={`${item.group}-${item.path || item.label}-${item.label}`}
                                type={'button'}
                                disabled={busy}
                                onClick={() => select(item)}
                                className={
                                    'flex w-full items-center justify-between px-3 py-2 text-left text-sm ' +
                                    (index === 0
                                        ? 'bg-orange-500/15 text-orange-200'
                                        : 'text-neutral-200 hover:bg-neutral-700 hover:text-orange-300')
                                }
                            >
                                <span>{item.label}</span>
                                <span className={'text-xs text-neutral-500'}>{item.group}</span>
                            </button>
                        ))
                    ) : (
                        <p className={'p-4 text-center text-sm text-neutral-400'}>Tidak ada hasil yang cocok.</p>
                    )}
                </div>
                <div className={'border-t border-neutral-700 px-4 py-2 text-xs text-neutral-500'}>
                    Tekan Enter untuk memilih hasil pertama &middot; Esc untuk menutup
                </div>
            </div>
        </div>,
        document.body
    );
};

export default CommandPalette;
