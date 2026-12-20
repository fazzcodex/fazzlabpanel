import React, { memo, useState } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faChevronDown, faChevronUp } from '@fortawesome/free-solid-svg-icons';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import isEqual from 'react-fast-compare';
import Spinner from '@/components/elements/Spinner';
import Features from '@feature/Features';
import Console from '@/components/server/console/Console';
import StatGraphs from '@/components/server/console/StatGraphs';
import PowerButtons from '@/components/server/console/PowerButtons';
import WebsiteAddressBar from '@/components/server/console/WebsiteAddressBar';
import MaintenanceBanner from '@/components/server/console/MaintenanceBanner';
import ResourceChart from '@/components/server/console/ResourceChart';
import QuickActionsMenu from '@/components/server/console/QuickActionsMenu';
import ServerDetailsBlock from '@/components/server/console/ServerDetailsBlock';
import TerminalAccessBlock from '@/components/server/console/TerminalAccessBlock';
import { Alert } from '@/components/elements/alert';

export type PowerAction = 'start' | 'stop' | 'restart' | 'kill';

const SUMMARY_KEY = 'fazzlab-console-summary';

const readSummaryExpanded = (): boolean => {
    try {
        const stored = localStorage.getItem(SUMMARY_KEY);
        if (stored !== null) {
            return stored === 'true';
        }
    } catch {
        // Ignore storage errors and fall back to the viewport-based default.
    }

    return window.innerWidth >= 1024;
};

const ServerConsoleContainer = () => {
    const id = ServerContext.useStoreState((state) => state.server.data!.id);
    const name = ServerContext.useStoreState((state) => state.server.data!.name);
    const description = ServerContext.useStoreState((state) => state.server.data!.description);
    const isInstalling = ServerContext.useStoreState((state) => state.server.isInstalling);
    const isTransferring = ServerContext.useStoreState((state) => state.server.data!.isTransferring);
    const eggFeatures = ServerContext.useStoreState((state) => state.server.data!.eggFeatures, isEqual);
    const isNodeUnderMaintenance = ServerContext.useStoreState((state) => state.server.data!.isNodeUnderMaintenance);
    const [summaryExpanded, setSummaryExpanded] = useState(readSummaryExpanded);

    const toggleSummary = () => {
        const next = !summaryExpanded;
        setSummaryExpanded(next);
        try {
            localStorage.setItem(SUMMARY_KEY, String(next));
        } catch {
            // Ignore storage errors.
        }
    };

    return (
        <ServerContentBlock title={'Konsol'}>
            {(isNodeUnderMaintenance || isInstalling || isTransferring) && (
                <Alert type={'warning'} className={'mb-4'}>
                    {isNodeUnderMaintenance
                        ? 'Node server ini sedang dalam pemeliharaan dan semua tindakan tidak tersedia.'
                        : isInstalling
                        ? 'Server ini sedang menjalankan proses instalasi dan sebagian besar tindakan tidak tersedia.'
                        : 'Server ini sedang dipindahkan ke node lain dan semua tindakan tidak tersedia.'}
                </Alert>
            )}
            <div className={'grid grid-cols-4 gap-4 mb-4 border-t-2 border-cyan-500/40 pt-4'}>
                <div className={'hidden sm:block sm:col-span-2 lg:col-span-3 pr-4'}>
                    <h1 className={'font-header font-medium text-2xl text-gray-50 leading-relaxed line-clamp-1'}>
                        {name}
                    </h1>
                    <p className={'text-sm line-clamp-2'}>{description}</p>
                </div>
            </div>
            <section className={'mb-4 overflow-hidden rounded-lg border border-cyan-500/30 bg-gray-800/40'}>
                <div className={'flex flex-wrap items-center justify-between gap-2 px-3 py-2'}>
                    <div className={'flex min-w-0 items-center gap-2'}>
                        <h2 className={'text-sm font-medium text-gray-100'}>Ringkasan</h2>
                        {!summaryExpanded && (
                            <span className={'truncate text-xs text-gray-500'}>Ringkasan disembunyikan</span>
                        )}
                    </div>
                    <button
                        type={'button'}
                        aria-expanded={summaryExpanded}
                        aria-controls={'server-console-summary'}
                        aria-label={summaryExpanded ? 'Sembunyikan ringkasan' : 'Tampilkan ringkasan'}
                        title={summaryExpanded ? 'Sembunyikan ringkasan' : 'Tampilkan ringkasan'}
                        onClick={toggleSummary}
                        className={
                            'inline-flex items-center gap-2 rounded border border-cyan-500/30 px-2 py-1 ' +
                            'text-xs text-cyan-300 transition-colors hover:border-orange-500/50 ' +
                            'hover:bg-orange-500/10 hover:text-orange-300'
                        }
                    >
                        <FontAwesomeIcon
                            icon={summaryExpanded ? faChevronUp : faChevronDown}
                            className={'text-xs text-cyan-400'}
                        />
                        <span className={'hidden sm:inline'}>
                            {summaryExpanded ? 'Sembunyikan ringkasan' : 'Ringkasan'}
                        </span>
                    </button>
                </div>
                {summaryExpanded && (
                    <div id={'server-console-summary'} className={'border-t border-cyan-500/20 px-3 py-3'}>
                        <MaintenanceBanner />
                        <WebsiteAddressBar />
                        <ResourceChart />
                    </div>
                )}
            </section>
            <div className={'mb-4'}>
                <TerminalAccessBlock />
            </div>
            <div
                className={
                    'mb-4 flex flex-col gap-3 border-l-2 border-cyan-500/60 pl-3 ' +
                    'sm:flex-row sm:items-center sm:justify-between'
                }
            >
                <div className={'flex flex-wrap items-center gap-2'}>
                    <Can action={['control.start', 'control.stop', 'control.restart']} matchAny>
                        <PowerButtons className={'flex space-x-2'} />
                    </Can>
                </div>
                <div className={'border-t border-cyan-500/20 pt-3 sm:border-l sm:border-t-0 sm:pl-3 sm:pt-0'}>
                    <QuickActionsMenu serverId={id} />
                </div>
            </div>
            <div className={'grid grid-cols-4 gap-2 sm:gap-4 mb-4'}>
                <div className={'flex col-span-4 lg:col-span-3'}>
                    <Spinner.Suspense>
                        <Console />
                    </Spinner.Suspense>
                </div>
                <div
                    className={
                        'col-span-4 lg:col-span-1 order-last lg:order-none flex flex-col space-y-2 sm:space-y-4'
                    }
                >
                    <ServerDetailsBlock />
                </div>
            </div>
            <div className={'grid grid-cols-1 md:grid-cols-3 gap-2 sm:gap-4'}>
                <Spinner.Suspense>
                    <StatGraphs />
                </Spinner.Suspense>
            </div>
            <Features enabled={eggFeatures} />
        </ServerContentBlock>
    );
};

export default memo(ServerConsoleContainer, isEqual);
