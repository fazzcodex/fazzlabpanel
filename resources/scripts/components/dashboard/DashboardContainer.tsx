import React, { useEffect, useState } from 'react';
import { Server } from '@/api/server/getServer';
import getServers from '@/api/getServers';
import ServerRow from '@/components/dashboard/ServerRow';
import Skeleton from '@/components/elements/Skeleton';
import PageContentBlock from '@/components/elements/PageContentBlock';
import useFlash from '@/plugins/useFlash';
import { useStoreState } from 'easy-peasy';
import { usePersistedState } from '@/plugins/usePersistedState';
import Switch from '@/components/elements/Switch';
import tw from 'twin.macro';
import useSWR from 'swr';
import { PaginatedResult } from '@/api/http';
import Pagination from '@/components/elements/Pagination';
import { useLocation } from 'react-router-dom';
import AnnouncementBanner from '@/components/dashboard/AnnouncementBanner';

type ServerFilter = 'all' | 'active' | 'expired';

const filters: { value: ServerFilter; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'active', label: 'Aktif' },
    { value: 'expired', label: 'Expired' },
];

export default () => {
    const { search } = useLocation();
    const defaultPage = Number(new URLSearchParams(search).get('page') || '1');

    const [page, setPage] = useState(!isNaN(defaultPage) && defaultPage > 0 ? defaultPage : 1);
    const [query, setQuery] = useState('');
    const [filter, setFilter] = useState<ServerFilter>('all');
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const uuid = useStoreState((state) => state.user.data!.uuid);
    const rootAdmin = useStoreState((state) => state.user.data!.rootAdmin);
    const [showOnlyAdmin, setShowOnlyAdmin] = usePersistedState(`${uuid}:show_all_servers`, false);

    const { data: servers, error } = useSWR<PaginatedResult<Server>>(
        ['/api/client/servers', showOnlyAdmin && rootAdmin, page],
        () => getServers({ page, type: showOnlyAdmin && rootAdmin ? 'admin' : undefined })
    );

    useEffect(() => {
        setPage(1);
    }, [showOnlyAdmin]);

    useEffect(() => {
        if (!servers) return;
        if (servers.pagination.currentPage > 1 && !servers.items.length) {
            setPage(1);
        }
    }, [servers?.pagination.currentPage]);

    useEffect(() => {
        // Don't use react-router to handle changing this part of the URL, otherwise it
        // triggers a needless re-render. We just want to track this in the URL incase the
        // user refreshes the page.
        window.history.replaceState(null, document.title, `/${page <= 1 ? '' : `?page=${page}`}`);
    }, [page]);

    useEffect(() => {
        if (error) clearAndAddHttpError({ key: 'dashboard', error });
        if (!error) clearFlashes('dashboard');
    }, [error]);

    return (
        <PageContentBlock title={'Server Saya'} showFlashKey={'dashboard'}>
            <AnnouncementBanner />
            {rootAdmin && (
                <div css={tw`mb-2 flex justify-end items-center`}>
                    <p css={tw`uppercase text-xs text-neutral-400 mr-2`}>
                        {showOnlyAdmin ? 'Menampilkan server pengguna lain' : 'Menampilkan server kamu'}
                    </p>
                    <Switch
                        name={'show_all_servers'}
                        defaultChecked={showOnlyAdmin}
                        onChange={() => setShowOnlyAdmin((s) => !s)}
                    />
                </div>
            )}
            <div css={tw`mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3`}>
                <input
                    type={'search'}
                    value={query}
                    onChange={(event) => setQuery(event.target.value)}
                    placeholder={'Cari server...'}
                    aria-label={'Cari server'}
                    className={
                        'w-full sm:w-72 rounded border border-neutral-600 bg-neutral-700 px-3 py-2 text-sm ' +
                        'text-neutral-100 placeholder-neutral-400 focus:border-cyan-500 focus:ring-cyan-500'
                    }
                />
                <div css={tw`flex flex-wrap gap-2`}>
                    {filters.map((option) => (
                        <button
                            key={option.value}
                            type={'button'}
                            onClick={() => setFilter(option.value)}
                            className={
                                'rounded-full border px-3 py-1 text-xs transition-colors ' +
                                (filter === option.value
                                    ? 'border-cyan-500 bg-cyan-500/10 text-cyan-300'
                                    : 'border-neutral-600 text-neutral-400 hover:border-cyan-500 hover:text-cyan-300')
                            }
                        >
                            {option.label}
                        </button>
                    ))}
                </div>
            </div>
            {!servers ? (
                <div css={tw`space-y-2`} aria-label={'Memuat server'}>
                    {[0, 1, 2].map((index) => (
                        <Skeleton key={index} className={'h-28 w-full rounded-xl'} />
                    ))}
                </div>
            ) : (
                <Pagination data={servers} onPageSelect={setPage}>
                    {({ items }) => {
                        const term = query.trim().toLowerCase();
                        const filtered = items.filter((server) => {
                            const matchesTerm =
                                !term ||
                                [server.name, server.description || '', server.uuid].some((value) =>
                                    value.toLowerCase().includes(term)
                                );
                            if (!matchesTerm) return false;

                            const status = String(server.status ?? '').toLowerCase();
                            if (filter === 'active') return !status || status === 'running';
                            if (filter === 'expired') return status === 'suspended';
                            return true;
                        });

                        return filtered.length > 0 ? (
                            filtered.map((server, index) => (
                                <ServerRow key={server.uuid} server={server} css={index > 0 ? tw`mt-2` : undefined} />
                            ))
                        ) : (
                            <p css={tw`text-center text-sm text-neutral-400`}>
                                {items.length === 0
                                    ? 'Belum ada server.'
                                    : 'Tidak ada server yang cocok dengan pencarian.'}
                            </p>
                        );
                    }}
                </Pagination>
            )}
        </PageContentBlock>
    );
};
