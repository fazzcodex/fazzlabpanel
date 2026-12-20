import React, { useState } from 'react';
import useSWR from 'swr';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faDownload, faKey, faSync, faTerminal } from '@fortawesome/free-solid-svg-icons';
import { ServerContext } from '@/state/server';
import { Button } from '@/components/elements/button/index';
import CopyOnClick from '@/components/elements/CopyOnClick';
import { Dialog } from '@/components/elements/dialog';
import { useFlashKey } from '@/plugins/useFlash';
import { getServerSsh, getServerSshKey, rotateServerSshKey, syncServerSshKeys, ServerSshDetails } from '@/api/server/ssh';

const SshAccessBlock = () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const { data, mutate } = useSWR<ServerSshDetails>(['server:ssh', uuid], () => getServerSsh(uuid), {
        revalidateOnFocus: false,
    });
    const [busy, setBusy] = useState(false);
    const [confirmRotate, setConfirmRotate] = useState(false);
    const { clearFlashes, clearAndAddHttpError } = useFlashKey('server:ssh');

    if (!data?.enabled) {
        return null;
    }

    const fileName = `fazzlab-${uuid.slice(0, 8)}.key`;
    const command = `ssh -i ${fileName} -p ${data.port} ${data.username}@${data.host}`;
    const privateHost =
        data.private ||
        /^(10\.|127\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\.)/.test(
            data.host
        ) ||
        /^(fc|fd)[0-9a-f]{2}:/i.test(data.host) ||
        data.host === 'localhost' ||
        data.host.endsWith('.internal') ||
        data.host.endsWith('.local');

    const downloadKey = async () => {
        setBusy(true);
        clearFlashes();

        try {
            const key = await getServerSshKey(uuid);
            const blob = new Blob([key], { type: 'application/x-pem-file' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');

            link.href = url;
            link.download = fileName;
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
        } catch (error) {
            clearAndAddHttpError(error as Error);
        } finally {
            setBusy(false);
        }
    };

    const syncKeys = async () => {
        setBusy(true);
        clearFlashes();

        try {
            const next = await syncServerSshKeys(uuid);
            await mutate(next, false);
        } catch (error) {
            clearAndAddHttpError(error as Error);
        } finally {
            setBusy(false);
        }
    };

    const rotateKey = async () => {
        setBusy(true);
        clearFlashes();
        setConfirmRotate(false);

        try {
            const next = await rotateServerSshKey(uuid);
            await mutate(next, false);
            await downloadKey();
        } catch (error) {
            clearAndAddHttpError(error as Error);
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className={'rounded-lg border border-orange-500/30 border-t-2 border-t-orange-500 bg-gray-800 p-4 shadow-lg'}>
            <div className={'flex flex-wrap items-center justify-between gap-2'}>
                <h3 className={'font-header flex items-center gap-2 text-sm font-medium text-gray-50'}>
                    <FontAwesomeIcon icon={faTerminal} className={'text-orange-400'} />
                    Akses SSH VPS
                </h3>
                <span
                    className={
                        'inline-flex items-center gap-1.5 rounded-full border border-orange-500/40 ' +
                        'bg-orange-500/10 px-2 py-0.5 text-xs text-orange-300'
                    }
                >
                    <span className={'h-1.5 w-1.5 rounded-full bg-orange-400'} />
                    Aktif
                </span>
            </div>

            <p className={'mt-2 text-xs text-gray-400'}>
                Masuk ke server memakai SSH key. Unduh kunci di bawah, simpan di komputer, lalu jalankan perintah
                koneksi.
            </p>

            <div className={'mt-3 grid gap-2 sm:grid-cols-3'}>
                <div className={'rounded border border-gray-700 bg-gray-900/60 px-3 py-2'}>
                    <p className={'text-[10px] uppercase tracking-wide text-gray-500'}>Host</p>
                    <CopyOnClick text={data.host}>
                        <span className={'block break-all text-sm text-gray-200'}>{data.host || 'n/a'}</span>
                    </CopyOnClick>
                </div>
                <div className={'rounded border border-gray-700 bg-gray-900/60 px-3 py-2'}>
                    <p className={'text-[10px] uppercase tracking-wide text-gray-500'}>Port</p>
                    <CopyOnClick text={data.port}>
                        <span className={'block text-sm text-gray-200'}>{data.port}</span>
                    </CopyOnClick>
                </div>
                <div className={'rounded border border-gray-700 bg-gray-900/60 px-3 py-2'}>
                    <p className={'text-[10px] uppercase tracking-wide text-gray-500'}>User</p>
                    <CopyOnClick text={data.username}>
                        <span className={'block text-sm text-gray-200'}>{data.username}</span>
                    </CopyOnClick>
                </div>
            </div>

            {data.manageable ? (
                <>
                    <div className={'mt-3 flex flex-wrap gap-2'}>
                        <Button.Text size={Button.Sizes.Small} disabled={busy} onClick={downloadKey}>
                            <FontAwesomeIcon icon={faDownload} className={'mr-2'} />
                            Unduh Kunci
                        </Button.Text>
                        <Button.Text size={Button.Sizes.Small} disabled={busy} onClick={syncKeys}>
                            <FontAwesomeIcon icon={faSync} className={'mr-2'} />
                            Sinkronkan Kunci Akun
                        </Button.Text>
                        <Button.Danger size={Button.Sizes.Small} disabled={busy} onClick={() => setConfirmRotate(true)}>
                            <FontAwesomeIcon icon={faKey} className={'mr-2'} />
                            Buat Ulang Kunci
                        </Button.Danger>
                    </div>

                    <CopyOnClick text={command}>
                        <code
                            className={
                                'mt-3 block break-all rounded border border-gray-700 bg-black/40 px-3 py-2 ' +
                                'text-xs text-orange-300'
                            }
                            title={'Klik untuk menyalin perintah'}
                        >
                            {command}
                        </code>
                    </CopyOnClick>

                    {privateHost ? (
                        <p
                            className={
                                'mt-2 rounded border border-amber-500/30 bg-amber-500/10 px-3 py-2 ' +
                                'text-xs text-amber-300'
                            }
                        >
                            Host ini berada di jaringan privat FazzLab (Tailscale/VPN). Koneksi hanya berlaku dari
                            perangkat yang terhubung ke jaringan tersebut. Untuk akses publik, node perlu memiliki
                            port inbound.
                        </p>
                    ) : (
                        <p className={'mt-2 text-xs text-gray-500'}>
                            Jika koneksi ditolak, pastikan port SSH terbuka di node atau gunakan Konsol sebagai
                            terminal.
                        </p>
                    )}

                    <p className={'mt-2 text-xs text-gray-500'}>
                        Setelah diunduh jalankan <code className={'text-gray-300'}>chmod 600 {fileName}</code>. Kunci
                        ini hanya untuk server ini; jangan dibagikan.
                    </p>
                </>
            ) : (
                <p className={'mt-3 text-xs text-gray-500'}>
                    Hanya pemilik server yang dapat mengunduh dan mengelola kunci SSH.
                </p>
            )}

            <Dialog.Confirm
                open={confirmRotate}
                onClose={() => setConfirmRotate(false)}
                title={'Buat Ulang Kunci SSH'}
                confirm={'Buat Ulang'}
                onConfirmed={rotateKey}
            >
                Kunci lama akan langsung tidak berlaku. Kunci baru otomatis diunduh setelah dibuat.
            </Dialog.Confirm>
        </div>
    );
};

export default SshAccessBlock;
