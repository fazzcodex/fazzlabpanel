import React from 'react';
import { Link } from 'react-router-dom';
import useSWR from 'swr';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faGlobe, faLink } from '@fortawesome/free-solid-svg-icons';
import { ServerContext } from '@/state/server';
import CopyOnClick from '@/components/elements/CopyOnClick';
import { ServerSubdomain, getServerSubdomain } from '@/api/server/subdomain';
import { ServerDomain, getServerDomain } from '@/api/server/customDomain';

const manageLinkClass =
    'inline-flex shrink-0 items-center rounded border border-cyan-500/40 bg-cyan-500/10 px-2.5 py-1 ' +
    'text-xs font-medium text-cyan-300 no-underline transition-colors hover:border-cyan-400 ' +
    'hover:bg-cyan-500/20 hover:text-cyan-200';

const WebsiteAddressBar = () => {
    const id = ServerContext.useStoreState((state) => state.server.data!.id);
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);

    const { data: subdomain } = useSWR<ServerSubdomain | null>(
        ['server:subdomain', uuid],
        () => getServerSubdomain(uuid),
        { revalidateOnFocus: false }
    );
    const { data: customDomain } = useSWR<ServerDomain | null>(
        ['server:custom-domain', uuid],
        () => getServerDomain(uuid),
        { revalidateOnFocus: false }
    );

    const customActive = customDomain?.status === 'active' && !!customDomain.url;
    const pending = !!customDomain && !customActive;
    const address = (customActive && customDomain?.url) || subdomain?.url || customDomain?.url || null;
    const loading = subdomain === undefined || customDomain === undefined;

    const chipClass = pending
        ? 'inline-flex shrink-0 items-center gap-1.5 rounded-full border border-yellow-500/40 ' +
          'bg-yellow-500/10 px-2 py-0.5 text-xs text-yellow-300'
        : 'inline-flex shrink-0 items-center gap-1.5 rounded-full border border-cyan-500/40 ' +
          'bg-cyan-500/10 px-2 py-0.5 text-xs text-cyan-300';

    return (
        <div
            className={
                'mb-4 flex flex-wrap items-center gap-x-3 gap-y-2 rounded-lg border border-cyan-500/30 ' +
                'bg-gray-800 px-3 py-2 shadow-lg'
            }
        >
            <div className={'flex min-w-0 flex-1 flex-wrap items-center gap-x-2 gap-y-1'}>
                <FontAwesomeIcon
                    icon={customActive ? faLink : faGlobe}
                    className={'shrink-0 text-xs text-cyan-400'}
                />
                <span className={'shrink-0 text-xs font-medium text-gray-300'}>Alamat Website</span>
                {address ? (
                    <CopyOnClick text={address}>
                        <span className={'break-all font-mono text-xs text-cyan-300'}>{address}</span>
                    </CopyOnClick>
                ) : (
                    <span className={'text-xs text-gray-500'}>
                        {loading ? 'Memuat alamat…' : 'Belum ada alamat'}
                    </span>
                )}
                {(address || pending) && (
                    <span className={chipClass}>
                        <span
                            className={
                                pending
                                    ? 'h-1.5 w-1.5 rounded-full bg-yellow-400'
                                    : 'h-1.5 w-1.5 rounded-full bg-cyan-400'
                            }
                        />
                        {pending ? 'Menunggu Verifikasi' : 'Aktif'}
                    </span>
                )}
            </div>
            <Link to={`/server/${id}/domains`} className={manageLinkClass}>
                Kelola Domain
            </Link>
        </div>
    );
};

export default WebsiteAddressBar;
