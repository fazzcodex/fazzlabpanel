import React, { useEffect, useState } from 'react';
import useSWR from 'swr';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faGlobe } from '@fortawesome/free-solid-svg-icons';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import EmptyState from '@/components/elements/EmptyState';
import { Button } from '@/components/elements/button/index';
import { Dialog } from '@/components/elements/dialog';
import CopyOnClick from '@/components/elements/CopyOnClick';
import { useFlashKey } from '@/plugins/useFlash';
import {
    ServerSubdomain,
    createServerSubdomain,
    deleteServerSubdomain,
    getServerSubdomain,
} from '@/api/server/subdomain';

const SubdomainBlock = () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const enabled = useStoreState((state: ApplicationStore) => state.settings.data?.subdomains?.enabled ?? true);
    const { data, mutate } = useSWR<ServerSubdomain | null>(
        ['server:subdomain', uuid],
        () => getServerSubdomain(uuid),
        { revalidateOnFocus: false }
    );
    const [busy, setBusy] = useState(false);
    const [confirm, setConfirm] = useState(false);
    const [copied, setCopied] = useState(false);
    const { clearFlashes, clearAndAddHttpError } = useFlashKey('server:subdomain');

    useEffect(() => {
        if (!copied) return;

        const timeout = setTimeout(() => setCopied(false), 2000);
        return () => clearTimeout(timeout);
    }, [copied]);

    if (!enabled) {
        return null;
    }

    const create = async () => {
        setBusy(true);
        clearFlashes();

        try {
            const subdomain = await createServerSubdomain(uuid);
            await mutate(subdomain, false);
        } catch (error) {
            clearAndAddHttpError(error as Error);
        } finally {
            setBusy(false);
        }
    };

    const remove = async () => {
        setBusy(true);
        clearFlashes();

        try {
            await deleteServerSubdomain(uuid);
            await mutate(null, false);
        } catch (error) {
            clearAndAddHttpError(error as Error);
        } finally {
            setBusy(false);
            setConfirm(false);
        }
    };

    return (
        <div className={'w-full'}>
            <div
                className={
                    'h-full rounded-lg border border-cyan-500/30 border-t-2 border-t-cyan-500 bg-gray-800 p-4 shadow-lg'
                }
            >
                <div className={'flex items-center justify-between gap-2'}>
                    <h3 className={'font-header flex items-center gap-2 text-sm font-medium text-gray-50'}>
                        <FontAwesomeIcon icon={faGlobe} className={'text-cyan-400'} />
                        Website Saya
                    </h3>
                    {data && (
                        <span
                            className={
                                'inline-flex items-center gap-1.5 rounded-full border border-cyan-500/40 ' +
                                'bg-cyan-500/10 px-2 py-0.5 text-xs text-cyan-300'
                            }
                        >
                            <span className={'h-1.5 w-1.5 rounded-full bg-cyan-400'} />
                            Aktif
                        </span>
                    )}
                </div>

                {data ? (
                    <>
                        <p className={'mt-2 text-xs text-gray-400'}>Website kamu bisa diakses di alamat ini:</p>
                        <CopyOnClick text={data.url}>
                            <a
                                href={data.url || '#'}
                                target={'_blank'}
                                rel={'noopener noreferrer'}
                                onClick={() => setCopied(true)}
                                className={'mt-1 block break-all text-sm text-cyan-400 hover:underline'}
                            >
                                {data.fqdn}
                            </a>
                        </CopyOnClick>
                        {copied && <p className={'mt-1 text-xs text-cyan-300'}>Tersalin ✓</p>}
                        <p className={'mt-1 text-xs text-gray-500'}>
                            Port server: {data.port} &middot; HTTPS melalui Cloudflare Tunnel
                        </p>
                        <Can action={'settings.rename'}>
                            <div className={'mt-3 flex space-x-2'}>
                                <Button.Text size={Button.Sizes.Small} disabled={busy} onClick={create}>
                                    Buat Ulang
                                </Button.Text>
                                <Button.Danger size={Button.Sizes.Small} disabled={busy} onClick={() => setConfirm(true)}>
                                    Hapus
                                </Button.Danger>
                            </div>
                        </Can>
                    </>
                ) : (
                    <EmptyState
                        icon={faGlobe}
                        title={'Belum ada subdomain'}
                        description={'Buat alamat website otomatis yang terhubung langsung ke server ini.'}
                        action={
                            <Can action={'settings.rename'}>
                                <Button.Text
                                    className={'mt-3'}
                                    size={Button.Sizes.Small}
                                    disabled={busy}
                                    onClick={create}
                                >
                                    Buat Subdomain
                                </Button.Text>
                            </Can>
                        }
                    />
                )}

                <Dialog.Confirm
                    open={confirm}
                    onClose={() => setConfirm(false)}
                    title={'Hapus Subdomain'}
                    confirm={'Hapus'}
                    onConfirmed={remove}
                >
                    Subdomain <span className={'font-semibold text-gray-50'}>{data?.fqdn}</span> akan langsung berhenti
                    berfungsi. Tindakan ini tidak dapat dibatalkan.
                </Dialog.Confirm>
            </div>
        </div>
    );
};

export default SubdomainBlock;
