import React, { FormEvent, useState } from 'react';
import useSWR from 'swr';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faExternalLinkAlt, faKey, faPowerOff, faTerminal } from '@fortawesome/free-solid-svg-icons';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import CopyOnClick from '@/components/elements/CopyOnClick';
import { httpErrorToHuman } from '@/api/http';
import {
    TerminalAccess,
    disableTerminal,
    getTerminalAccess,
    setTerminalPassword,
} from '@/api/server/terminal';

const primaryButton =
    'inline-flex items-center justify-center gap-2 border-2 border-black bg-orange-600 px-3 py-1.5 ' +
    'text-xs font-semibold text-black shadow-[4px_4px_0_#000] hover:bg-orange-500 ' +
    'disabled:cursor-not-allowed disabled:opacity-50';

const secondaryButton =
    'inline-flex items-center justify-center gap-2 border-2 border-orange-500/50 bg-transparent px-3 py-1.5 ' +
    'text-xs font-semibold text-orange-200 hover:border-orange-400 hover:bg-orange-500/10 ' +
    'disabled:cursor-not-allowed disabled:opacity-50';

const dangerButton =
    'inline-flex items-center justify-center gap-2 border-2 border-red-500/60 bg-red-500/10 px-3 py-1.5 ' +
    'text-xs font-semibold text-red-200 hover:border-red-400 hover:bg-red-500/20 ' +
    'disabled:cursor-not-allowed disabled:opacity-50';

const fieldClass =
    'mt-1 w-full border-2 border-orange-500/40 bg-gray-950 px-3 py-2 font-mono text-sm text-gray-100 ' +
    'outline-none focus:border-orange-500';

const formatLastUsed = (value: string | null): string => {
    if (!value) {
        return 'belum pernah dipakai';
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return 'belum pernah dipakai';
    }

    return date.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const TerminalAccessBlock = () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const { data, mutate } = useSWR<TerminalAccess>(['server:terminal', uuid], () => getTerminalAccess(uuid), {
        revalidateOnFocus: false,
    });

    const [editing, setEditing] = useState(false);
    const [password, setPassword] = useState('');
    const [confirmation, setConfirmation] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [notice, setNotice] = useState<string | null>(null);
    const [confirmingDisable, setConfirmingDisable] = useState(false);

    const resetForm = () => {
        setEditing(false);
        setPassword('');
        setConfirmation('');
        setError(null);
    };

    const save = async (event: FormEvent) => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        setNotice(null);

        try {
            const next = await setTerminalPassword(uuid, password, confirmation);
            await mutate(next, false);
            resetForm();
            setNotice('Password terminal aktif. Alamat terminal bisa dipakai dalam 2–5 menit (propagasi DNS). Bagikan hanya kepada pengguna yang berhak.');
        } catch (exception) {
            setError(httpErrorToHuman(exception));
        } finally {
            setBusy(false);
        }
    };

    const remove = async () => {
        setBusy(true);
        setError(null);
        setNotice(null);

        try {
            const next = await disableTerminal(uuid);
            await mutate(next, false);
            setConfirmingDisable(false);
            resetForm();
            setNotice('Terminal web dinonaktifkan dan alamat terminal dicabut.');
        } catch (exception) {
            setError(httpErrorToHuman(exception));
        } finally {
            setBusy(false);
        }
    };

    const enabled = !!data?.enabled;

    return (
        <div className={'w-full'}>
            <div
                className={'border-2 border-orange-500/50 bg-gray-900 p-4'}
                style={{ boxShadow: '6px 6px 0 #000' }}
            >
                <div className={'flex flex-wrap items-center justify-between gap-2'}>
                    <h3 className={'font-header flex items-center gap-2 text-sm font-medium text-gray-50'}>
                        <FontAwesomeIcon icon={faTerminal} className={'text-orange-400'} />
                        Terminal Web
                    </h3>
                    <span
                        className={
                            'inline-flex items-center gap-1.5 border-2 px-2 py-0.5 text-xs ' +
                            (enabled
                                ? 'border-lime-500/50 bg-lime-500/10 text-lime-200'
                                : 'border-gray-600 bg-gray-800 text-gray-400')
                        }
                    >
                        <span
                            className={
                                'h-2 w-2 border border-black ' + (enabled ? 'bg-lime-400' : 'bg-gray-500')
                            }
                        />
                        {enabled ? 'Aktif' : 'Nonaktif'}
                    </span>
                </div>

                {enabled ? (
                    <>
                        <p className={'mt-2 text-xs text-gray-400'}>
                            Buka konsol server langsung dari browser. Setiap server memiliki password sendiri dan
                            alamat HTTPS terpisah. Tidak memerlukan SSH. Jika alamat baru diaktifkan, tunggu 2–5 menit
                            agar DNS terminal menyebar.
                        </p>
                        <CopyOnClick text={data?.url || ''}>
                            <a
                                href={data?.url || '#'}
                                target={'_blank'}
                                rel={'noopener noreferrer'}
                                className={'mt-2 block break-all font-mono text-sm text-orange-300 hover:underline'}
                            >
                                {data?.host}
                            </a>
                        </CopyOnClick>
                        <p className={'mt-1 font-mono text-xs text-gray-500'}>
                            Terakhir dipakai: {formatLastUsed(data?.last_used_at ?? null)}
                        </p>

                        <div className={'mt-3 flex flex-wrap gap-2'}>
                            <a href={data?.url || '#'} target={'_blank'} rel={'noopener noreferrer'} className={primaryButton}>
                                <FontAwesomeIcon icon={faExternalLinkAlt} />
                                Buka Terminal
                            </a>
                            <Can action={'settings.rename'}>
                                <button
                                    type={'button'}
                                    className={secondaryButton}
                                    disabled={busy}
                                    onClick={() => {
                                        setEditing(true);
                                        setConfirmingDisable(false);
                                        setError(null);
                                        setNotice(null);
                                    }}
                                >
                                    <FontAwesomeIcon icon={faKey} />
                                    Ganti Password
                                </button>
                                <button
                                    type={'button'}
                                    className={dangerButton}
                                    disabled={busy}
                                    onClick={() => {
                                        setConfirmingDisable(true);
                                        setEditing(false);
                                        setError(null);
                                        setNotice(null);
                                    }}
                                >
                                    <FontAwesomeIcon icon={faPowerOff} />
                                    Nonaktifkan
                                </button>
                            </Can>
                        </div>
                    </>
                ) : (
                    <>
                        <p className={'mt-2 text-xs text-gray-400'}>
                            Aktifkan terminal web agar server ini bisa diakses lewat browser memakai password khusus.
                            Terminal memakai Konsol Wings, tanpa port SSH terbuka. Alamat terminal aktif sekitar 2–5
                            menit setelah password dibuat.
                        </p>
                        <div className={'mt-3'}>
                            <Can action={'settings.rename'}>
                                <button
                                    type={'button'}
                                    className={primaryButton}
                                    disabled={busy}
                                    onClick={() => {
                                        setEditing(true);
                                        setError(null);
                                        setNotice(null);
                                    }}
                                >
                                    <FontAwesomeIcon icon={faKey} />
                                    Buat Password Terminal
                                </button>
                            </Can>
                        </div>
                    </>
                )}

                {notice && (
                    <p className={'mt-3 border-2 border-lime-500/40 bg-lime-500/10 px-3 py-2 text-xs text-lime-100'}>
                        {notice}
                    </p>
                )}
                {error && (
                    <p className={'mt-3 border-2 border-red-500/50 bg-red-500/10 px-3 py-2 text-xs text-red-100'}>
                        {error}
                    </p>
                )}

                {editing && (
                    <form className={'mt-4 border-t-2 border-orange-500/30 pt-4'} onSubmit={save}>
                        <p className={'text-xs text-gray-300'}>
                            {enabled ? 'Ganti password terminal server ini.' : 'Buat password untuk mengaktifkan terminal.'}{' '}
                            Minimal 10 karakter.
                        </p>
                        <label className={'mt-3 block text-xs font-medium text-gray-300'}>
                            Password baru
                            <input
                                type={'password'}
                                className={fieldClass}
                                value={password}
                                onChange={(event) => setPassword(event.target.value)}
                                autoComplete={'new-password'}
                                minLength={10}
                                maxLength={100}
                                required
                            />
                        </label>
                        <label className={'mt-3 block text-xs font-medium text-gray-300'}>
                            Konfirmasi password
                            <input
                                type={'password'}
                                className={fieldClass}
                                value={confirmation}
                                onChange={(event) => setConfirmation(event.target.value)}
                                autoComplete={'new-password'}
                                minLength={10}
                                maxLength={100}
                                required
                            />
                        </label>
                        <div className={'mt-3 flex flex-wrap gap-2'}>
                            <button type={'submit'} className={primaryButton} disabled={busy}>
                                {busy ? 'Menyimpan…' : enabled ? 'Simpan Password Baru' : 'Aktifkan Terminal'}
                            </button>
                            <button
                                type={'button'}
                                className={secondaryButton}
                                disabled={busy}
                                onClick={resetForm}
                            >
                                Batal
                            </button>
                        </div>
                    </form>
                )}

                {confirmingDisable && (
                    <div className={'mt-4 border-2 border-red-500/50 bg-red-500/5 p-3'}>
                        <p className={'text-xs text-red-100'}>
                            Alamat <span className={'font-mono'}>{data?.host}</span> akan langsung berhenti
                            berfungsi dan password lama tidak bisa dipakai lagi.
                        </p>
                        <div className={'mt-3 flex flex-wrap gap-2'}>
                            <button type={'button'} className={dangerButton} disabled={busy} onClick={remove}>
                                {busy ? 'Menonaktifkan…' : 'Ya, Nonaktifkan'}
                            </button>
                            <button
                                type={'button'}
                                className={secondaryButton}
                                disabled={busy}
                                onClick={() => setConfirmingDisable(false)}
                            >
                                Batal
                            </button>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
};

export default TerminalAccessBlock;
