import React, { useEffect, useState } from 'react';
import { format } from 'date-fns';
import { useStoreState } from 'easy-peasy';
import tw from 'twin.macro';
import { ApplicationStore } from '@/state';
import { Button } from '@/components/elements/button/index';
import { Dialog } from '@/components/elements/dialog';
import PageContentBlock from '@/components/elements/PageContentBlock';
import { useFlashKey } from '@/plugins/useFlash';
import http, { httpErrorToHuman } from '@/api/http';
import {
    AccountSession,
    regenerateRecoveryTokens,
    revokeAllSessions,
    revokeSession,
    useSessions,
} from '@/api/account/sessions';

const formatActivity = (timestamp: number): string => {
    if (!timestamp) return '-';

    const date = new Date(timestamp * 1000);
    if (Number.isNaN(date.getTime())) return '-';

    return format(date, 'd MMM yyyy HH:mm');
};

interface HealthOverview {
    average: number | null;
    servers: { id: number; name: string; score: number | null }[];
}

interface SecuritySummary {
    two_factor: boolean;
    last_login_at: string | null;
    api_keys: number;
    sessions: number;
    quota: { max_servers: number | null; servers: number };
}

export default () => {
    const { data: sessions = [], error, isValidating, mutate } = useSessions();
    const twoFactorEnabled = useStoreState((state: ApplicationStore) => state.user.data?.useTotp ?? false);
    const { addToast, clearFlashes, clearAndAddHttpError } = useFlashKey('account:sessions');

    const [revokingId, setRevokingId] = useState<string | null>(null);
    const [confirmAll, setConfirmAll] = useState(false);
    const [busy, setBusy] = useState(false);
    const [recoveryOpen, setRecoveryOpen] = useState(false);
    const [recoveryCode, setRecoveryCode] = useState('');
    const [recoveryPassword, setRecoveryPassword] = useState('');
    const [recoveryTokens, setRecoveryTokens] = useState<string[]>([]);
    const [security, setSecurity] = useState<SecuritySummary | null>(null);
    const [health, setHealth] = useState<HealthOverview | null>(null);

    useEffect(() => {
        http.get('/api/client/account/security')
            .then(({ data }) => setSecurity(data))
            .catch(() => undefined);
        http.get('/api/client/account/health')
            .then(({ data }) => setHealth(data))
            .catch(() => undefined);
    }, []);

    useEffect(() => {
        if (error) {
            clearAndAddHttpError(error);
        }
    }, [error, clearAndAddHttpError]);

    useEffect(() => () => clearFlashes(), [clearFlashes]);

    const revoke = async (session: AccountSession) => {
        setRevokingId(session.id);
        clearFlashes();

        try {
            await revokeSession(session.id);
            addToast(`Sesi pada ${session.deviceLabel} telah dicabut.`, 'Sesi dicabut');
            await mutate();
        } catch (e) {
            clearAndAddHttpError(httpErrorToHuman(e));
        } finally {
            setRevokingId(null);
        }
    };

    const revokeAll = async () => {
        setBusy(true);
        clearFlashes();

        try {
            const deleted = await revokeAllSessions();
            setConfirmAll(false);
            addToast(`${deleted} sesi lain telah dicabut.`, 'Berhasil');
            await mutate();
        } catch (e) {
            clearAndAddHttpError(httpErrorToHuman(e));
        } finally {
            setBusy(false);
        }
    };

    const regenerate = async () => {
        setBusy(true);
        clearFlashes();

        try {
            const tokens = await regenerateRecoveryTokens(recoveryCode, recoveryPassword);
            setRecoveryOpen(false);
            setRecoveryCode('');
            setRecoveryPassword('');
            setRecoveryTokens(tokens);
            addToast('Kode pemulihan 2FA berhasil dibuat ulang.', 'Berhasil');
        } catch (e) {
            clearAndAddHttpError(httpErrorToHuman(e));
        } finally {
            setBusy(false);
        }
    };

    const downloadRecoveryTokens = () => {
        const blob = new Blob([recoveryTokens.join('\n')], { type: 'text/plain;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'fazzlab-2fa-recovery.txt';
        link.click();
        URL.revokeObjectURL(url);
    };

    const otherSessions = sessions.filter((session) => !session.isCurrent).length;

    return (
        <PageContentBlock title={'Pusat Sesi'} showFlashKey={'account:sessions'}>
            {security && (
                <div css={tw`mb-6 grid gap-4 border-2 border-orange-600 bg-gray-800 p-4 sm:grid-cols-2 lg:grid-cols-5`}>
                    <div>
                        <p css={tw`text-xs text-gray-400`}>Verifikasi dua langkah</p>
                        <p css={tw`mt-1 text-sm font-medium text-orange-300`}>
                            {security.two_factor ? 'Aktif' : 'Belum aktif'}
                        </p>
                    </div>
                    <div>
                        <p css={tw`text-xs text-gray-400`}>Login terakhir</p>
                        <p css={tw`mt-1 text-sm font-medium text-gray-100`}>
                            {security.last_login_at
                                ? format(new Date(security.last_login_at), 'd MMM yyyy HH:mm')
                                : '-'}
                        </p>
                    </div>
                    <div>
                        <p css={tw`text-xs text-gray-400`}>Kunci API aktif</p>
                        <p css={tw`mt-1 text-sm font-medium text-gray-100`}>{security.api_keys}</p>
                    </div>
                    <div>
                        <p css={tw`text-xs text-gray-400`}>Server / kuota</p>
                        <p css={tw`mt-1 text-sm font-medium text-gray-100`}>
                            {security.quota.servers}
                            {security.quota.max_servers !== null ? ` / ${security.quota.max_servers}` : ' / ∞'}
                        </p>
                    </div>
                    <div>
                        <p css={tw`text-xs text-gray-400`}>Health Score rata-rata</p>
                        <p css={tw`mt-1 text-sm font-medium text-orange-300`}>
                            {health && health.average !== null ? `${health.average} / 100` : '-'}
                        </p>
                    </div>
                </div>
            )}

            <div css={tw`mb-6 rounded-lg border border-orange-500/30 bg-gray-800 p-4 shadow-lg`}>
                <div css={tw`flex flex-wrap items-center justify-between gap-4`}>
                    <div>
                        <h2 css={tw`font-header text-sm font-medium text-gray-50`}>Perangkat yang masuk</h2>
                        <p css={tw`mt-1 text-xs text-gray-400`}>
                            {sessions.length === 1
                                ? 'Saat ini hanya ada satu sesi aktif.'
                                : `${otherSessions} sesi lain sedang aktif selain perangkat ini.`}
                        </p>
                    </div>
                    <Button.Danger
                        type={'button'}
                        disabled={otherSessions === 0 || busy}
                        onClick={() => setConfirmAll(true)}
                    >
                        Keluar dari semua perangkat
                    </Button.Danger>
                </div>
            </div>

            {!sessions.length && !isValidating && (
                <div css={tw`rounded-lg border border-orange-500/30 bg-gray-800 p-6 text-center text-sm text-gray-400`}>
                    Tidak ada sesi yang dapat ditampilkan. Pastikan sesi disimpan di database.
                </div>
            )}

            {sessions.length > 0 && (
                <div css={tw`overflow-hidden rounded-lg border border-orange-500/30 bg-gray-800 shadow-lg`}>
                    {sessions.map((session) => (
                        <div
                            key={session.id}
                            css={tw`flex flex-wrap items-center justify-between gap-4 border-b border-gray-700 px-4 py-4 last:border-b-0`}
                        >
                            <div css={tw`min-w-0`}>
                                <div css={tw`flex flex-wrap items-center gap-2`}>
                                    <span css={tw`text-sm font-medium text-gray-50`}>{session.deviceLabel}</span>
                                    {session.isCurrent && (
                                        <span
                                            css={tw`rounded-full border border-orange-500/40 bg-orange-500/20 px-2 py-0.5 text-xs text-orange-300`}
                                        >
                                            Perangkat ini
                                        </span>
                                    )}
                                </div>
                                <p css={tw`mt-1 text-xs text-gray-400`}>
                                    IP: {session.ipAddress || 'Tidak diketahui'} &middot; Aktif terakhir:{' '}
                                    {formatActivity(session.lastActivity)}
                                </p>
                                {session.userAgent && (
                                    <p css={tw`mt-1 break-all text-xs text-gray-500`}>{session.userAgent}</p>
                                )}
                            </div>
                            <Button.Text
                                type={'button'}
                                disabled={session.isCurrent || revokingId === session.id}
                                onClick={() => revoke(session)}
                                className={'text-red-300 hover:text-red-200'}
                            >
                                {session.isCurrent ? 'Sesi saat ini' : revokingId === session.id ? 'Mencabut...' : 'Cabut'}
                            </Button.Text>
                        </div>
                    ))}
                </div>
            )}

            <div css={tw`mt-6 rounded-lg border border-orange-500/30 bg-gray-800 p-4 shadow-lg`}>
                <h2 css={tw`font-header text-sm font-medium text-gray-50`}>Kode pemulihan 2FA</h2>
                {twoFactorEnabled ? (
                    <>
                        <p css={tw`mt-1 text-xs text-gray-400`}>
                            Buat ulang kode pemulihan jika kode lama hilang. Kode lama akan berhenti berlaku.
                        </p>
                        <Button type={'button'} size={Button.Sizes.Small} className={'mt-3'} onClick={() => setRecoveryOpen(true)}>
                            Buat ulang kode
                        </Button>
                    </>
                ) : (
                    <p css={tw`mt-1 text-xs text-gray-400`}>
                        Aktifkan verifikasi dua langkah terlebih dahulu untuk membuat kode pemulihan.
                    </p>
                )}
            </div>

            <Dialog
                open={confirmAll}
                onClose={() => setConfirmAll(false)}
                title={'Keluar dari semua perangkat'}
                description={'Sesi lain akan dicabut. Perangkat yang sedang kamu gunakan tetap masuk.'}
            >
                <Dialog.Footer>
                    <Button.Text type={'button'} onClick={() => setConfirmAll(false)}>
                        Batal
                    </Button.Text>
                    <Button.Danger type={'button'} disabled={busy} onClick={revokeAll}>
                        {busy ? 'Memproses...' : 'Keluar dari semua perangkat'}
                    </Button.Danger>
                </Dialog.Footer>
            </Dialog>

            <Dialog
                open={recoveryOpen}
                onClose={() => setRecoveryOpen(false)}
                title={'Kode pemulihan 2FA'}
                description={'Masukkan kata sandi dan kode 2FA saat ini untuk membuat sepuluh kode pemulihan baru.'}
            >
                <div className={'mt-4 space-y-4'}>
                    <label className={'block text-sm text-neutral-300'}>
                        Kode 2FA (6 digit)
                        <input
                            type={'text'}
                            inputMode={'numeric'}
                            autoComplete={'one-time-code'}
                            maxLength={6}
                            value={recoveryCode}
                            onChange={(event) => setRecoveryCode(event.target.value)}
                            className={'mt-1 w-full rounded border border-neutral-600 bg-neutral-900 px-3 py-2 text-neutral-100'}
                            required
                        />
                    </label>
                    <label className={'block text-sm text-neutral-300'}>
                        Kata sandi
                        <input
                            type={'password'}
                            autoComplete={'current-password'}
                            value={recoveryPassword}
                            onChange={(event) => setRecoveryPassword(event.target.value)}
                            className={'mt-1 w-full rounded border border-neutral-600 bg-neutral-900 px-3 py-2 text-neutral-100'}
                            required
                        />
                    </label>
                    <Dialog.Footer>
                        <Button.Text type={'button'} onClick={() => setRecoveryOpen(false)}>
                            Batal
                        </Button.Text>
                        <Button type={'button'} disabled={busy} onClick={regenerate}>
                            {busy ? 'Memproses...' : 'Buat ulang'}
                        </Button>
                    </Dialog.Footer>
                </div>
            </Dialog>

            <Dialog
                open={recoveryTokens.length > 0}
                onClose={() => setRecoveryTokens([])}
                title={'Kode pemulihan 2FA'}
                description={'Simpan kode berikut di tempat yang aman. Kode ini tidak akan ditampilkan lagi.'}
                hideCloseIcon
                preventExternalClose
            >
                <pre className={'mt-4 overflow-x-auto rounded bg-gray-900 p-3 text-xs text-orange-300'}>
                    {recoveryTokens.join('\n')}
                </pre>
                <Dialog.Footer>
                    <Button.Text type={'button'} onClick={downloadRecoveryTokens}>
                        Unduh kode
                    </Button.Text>
                    <Button.Text type={'button'} onClick={() => setRecoveryTokens([])}>
                        Selesai
                    </Button.Text>
                </Dialog.Footer>
            </Dialog>
        </PageContentBlock>
    );
};
