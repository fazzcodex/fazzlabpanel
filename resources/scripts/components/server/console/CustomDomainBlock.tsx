import React, { useState } from 'react';
import useSWR from 'swr';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faLink } from '@fortawesome/free-solid-svg-icons';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import EmptyState from '@/components/elements/EmptyState';
import { Button } from '@/components/elements/button/index';
import { Dialog } from '@/components/elements/dialog';
import CopyOnClick from '@/components/elements/CopyOnClick';
import InputField from '@/components/elements/inputs/InputField';
import FlashMessageRender from '@/components/FlashMessageRender';
import { useFlashKey } from '@/plugins/useFlash';
import {
    ServerDomain,
    deleteServerDomain,
    getServerDomain,
    requestServerDomain,
    verifyServerDomain,
} from '@/api/server/customDomain';

const CustomDomainBlock = () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const { data, mutate } = useSWR<ServerDomain | null>(
        ['server:custom-domain', uuid],
        () => getServerDomain(uuid),
        { revalidateOnFocus: false }
    );
    const [domain, setDomain] = useState('');
    const [busy, setBusy] = useState(false);
    const [confirm, setConfirm] = useState(false);
    const { clearFlashes, clearAndAddHttpError } = useFlashKey('server:custom-domain');

    const create = async () => {
        setBusy(true);
        clearFlashes();

        try {
            const result = await requestServerDomain(uuid, domain);
            await mutate(result, false);
            setDomain('');
        } catch (error) {
            clearAndAddHttpError(error as Error);
        } finally {
            setBusy(false);
        }
    };

    const verify = async () => {
        setBusy(true);
        clearFlashes();

        try {
            const result = await verifyServerDomain(uuid);
            await mutate(result, false);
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
            await deleteServerDomain(uuid);
            await mutate(null, false);
            setDomain('');
        } catch (error) {
            clearAndAddHttpError(error as Error);
        } finally {
            setBusy(false);
            setConfirm(false);
        }
    };

    const isActive = data?.status === 'active';
    const dotClass = isActive ? 'h-1.5 w-1.5 rounded-full bg-cyan-400' : 'h-1.5 w-1.5 rounded-full bg-yellow-400';
    const recordClass = 'block break-all rounded bg-gray-900 px-2 py-1 font-mono text-xs text-cyan-300';
    const targetClass = 'break-all font-mono text-cyan-300';

    return (
        <div className={'w-full'}>
            <div
                className={
                    'h-full rounded-lg border border-cyan-500/30 border-t-2 border-t-cyan-500 bg-gray-800 p-4 shadow-lg'
                }
            >
                <div className={'flex items-center justify-between gap-2'}>
                    <h3 className={'font-header flex items-center gap-2 text-sm font-medium text-gray-50'}>
                        <FontAwesomeIcon icon={faLink} className={'text-cyan-400'} />
                        Domain Sendiri
                    </h3>
                    {data && (
                        <span
                            className={
                                isActive
                                    ? 'inline-flex items-center gap-1.5 rounded-full border border-cyan-500/40 ' +
                                      'bg-cyan-500/10 px-2 py-0.5 text-xs text-cyan-300'
                                    : 'inline-flex items-center gap-1.5 rounded-full border border-yellow-500/40 ' +
                                      'bg-yellow-500/10 px-2 py-0.5 text-xs text-yellow-300'
                            }
                        >
                            <span className={dotClass} />
                            {isActive ? 'Aktif' : 'Menunggu Verifikasi'}
                        </span>
                    )}
                </div>

                {data ? (
                    <>
                        {isActive ? (
                            <>
                                <p className={'mt-2 text-xs text-gray-400'}>Website kamu bisa diakses di alamat ini:</p>
                                <CopyOnClick text={data.url}>
                                    <a
                                        href={data.url || '#'}
                                        target={'_blank'}
                                        rel={'noopener noreferrer'}
                                        className={'mt-1 block break-all text-sm text-cyan-400 hover:underline'}
                                    >
                                        {data.url}
                                    </a>
                                </CopyOnClick>
                                <p className={'mt-1 text-xs text-gray-500'}>HTTPS otomatis melalui Cloudflare Tunnel</p>
                            </>
                        ) : (
                            <>
                                <p className={'mt-2 text-xs text-gray-400'}>
                                    Domain <span className={'font-semibold text-gray-50'}>{data.domain}</span> menunggu
                                    verifikasi kepemilikan.
                                </p>
                                <p className={'mt-2 text-xs text-gray-400'}>Buat record TXT berikut:</p>
                                <div className={'mt-1 space-y-1'}>
                                    <div>
                                        <p className={'text-xs text-gray-500'}>Nama</p>
                                        <CopyOnClick text={data.fqdn ? `_fazzlab.${data.fqdn}` : null}>
                                            <code className={recordClass}>
                                                _fazzlab.{data.domain}
                                            </code>
                                        </CopyOnClick>
                                    </div>
                                    <div>
                                        <p className={'text-xs text-gray-500'}>Nilai</p>
                                        <CopyOnClick text={data.verification_token}>
                                            <code className={recordClass}>
                                                {data.verification_token}
                                            </code>
                                        </CopyOnClick>
                                    </div>
                                </div>
                                <p className={'mt-2 text-xs text-gray-500'}>
                                    Setelah verifikasi, CNAME ke{' '}
                                    <span className={targetClass}>{data.cname_target}</span>{' '}
                                    akan dipasang (dibuat otomatis jika zone ada di akun kami).
                                </p>
                            </>
                        )}
                        {data.instructions && data.instructions.length > 0 && (
                            <ul className={'mt-2 space-y-1 text-xs text-gray-400'}>
                                {data.instructions.map((line, index) => (
                                    <li key={index}>{line}</li>
                                ))}
                            </ul>
                        )}
                        <Can action={'settings.rename'}>
                            <div className={'mt-3 flex flex-wrap gap-2'}>
                                {!isActive && (
                                    <Button.Text size={Button.Sizes.Small} disabled={busy} onClick={verify}>
                                        Sudah Pasang? Verifikasi
                                    </Button.Text>
                                )}
                                <Button.Danger
                                    size={Button.Sizes.Small}
                                    disabled={busy}
                                    onClick={() => setConfirm(true)}
                                >
                                    Hapus
                                </Button.Danger>
                            </div>
                        </Can>
                    </>
                ) : (
                    <EmptyState
                        icon={faLink}
                        title={'Belum ada domain sendiri'}
                        description={'Pakai domain sendiri. Kami bantu buatkan SSL otomatis lewat Cloudflare.'}
                        action={
                            <Can action={'settings.rename'}>
                                <div className={'mt-3 w-full max-w-xs space-y-2'}>
                                    <InputField
                                        type={'text'}
                                        value={domain}
                                        disabled={busy}
                                        placeholder={'mis. web.domainkamu.com'}
                                        onChange={(e: React.ChangeEvent<HTMLInputElement>) =>
                                            setDomain(e.currentTarget.value)
                                        }
                                    />
                                    <Button.Text
                                        size={Button.Sizes.Small}
                                        disabled={busy || domain.trim() === ''}
                                        onClick={create}
                                    >
                                        Tambahkan Domain
                                    </Button.Text>
                                </div>
                            </Can>
                        }
                    />
                )}

                <FlashMessageRender byKey={'server:custom-domain'} className={'mt-3'} />

                <Dialog.Confirm
                    open={confirm}
                    onClose={() => setConfirm(false)}
                    title={'Hapus Domain'}
                    confirm={'Hapus'}
                    onConfirmed={remove}
                >
                    Domain <span className={'font-semibold text-gray-50'}>{data?.domain}</span> akan langsung berhenti
                    berfungsi. Tindakan ini tidak dapat dibatalkan.
                </Dialog.Confirm>
            </div>
        </div>
    );
};

export default CustomDomainBlock;
