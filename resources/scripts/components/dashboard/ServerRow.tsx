import React, { memo, useEffect, useRef, useState } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faEthernet, faHdd, faMemory, faMicrochip, faServer } from '@fortawesome/free-solid-svg-icons';
import { Link } from 'react-router-dom';
import { Server } from '@/api/server/getServer';
import getServerResourceUsage, { ServerPowerState, ServerStats } from '@/api/server/getServerResourceUsage';
import { bytesToString, ip, mbToBytes } from '@/lib/formatters';
import tw from 'twin.macro';
import GreyRowBox from '@/components/elements/GreyRowBox';
import Spinner from '@/components/elements/Spinner';
import styled from 'styled-components/macro';
import isEqual from 'react-fast-compare';

// Determines if the current value is in an alarm threshold so we can show it in red rather
// than the more faded default style.
const isAlarmState = (current: number, limit: number): boolean => limit > 0 && current / (limit * 1024 * 1024) >= 0.9;

const Icon = memo(
    styled(FontAwesomeIcon)<{ $alarm: boolean }>`
        ${(props) => (props.$alarm ? tw`text-red-400` : tw`text-neutral-500`)};
    `,
    isEqual
);

const IconDescription = styled.p<{ $alarm: boolean }>`
    ${tw`text-sm ml-2`};
    ${(props) => (props.$alarm ? tw`text-white` : tw`text-neutral-400`)};
`;

// Mirrors the status-bar colours on the card, with an orange accent for a running server.
const StatusBadge = styled.span<{ $status: ServerPowerState | 'suspended' | undefined }>`
    ${tw`inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-medium leading-tight`};

    ${({ $status }) =>
        !$status || $status === 'offline' || $status === 'suspended'
            ? tw`border-red-500/40 bg-red-500/10 text-red-300`
            : $status === 'running'
            ? tw`border-cyan-500/40 bg-cyan-500/10 text-cyan-300`
            : tw`border-yellow-500/40 bg-yellow-500/10 text-yellow-200`};
`;

const statusLabels: Record<ServerPowerState | 'suspended', string> = {
    running: 'Berjalan',
    offline: 'Mati',
    starting: 'Memulai',
    stopping: 'Menghentikan',
    suspended: 'Ditangguhkan',
};

const ResourceBar = ({ label, percent }: { label: string; percent: number }) => {
    const width = Math.max(0, Math.min(percent, 100));
    const alarm = percent >= 90;

    return (
        <div className={'flex min-w-0 flex-1 items-center gap-1.5'}>
            <span className={'text-xs text-neutral-500'}>{label}</span>
            <div className={'h-1.5 flex-1 overflow-hidden rounded-full bg-neutral-600/60'}>
                <div
                    className={`h-full rounded-full transition-all duration-300 ${
                        alarm ? 'bg-red-400' : 'bg-cyan-400'
                    }`}
                    style={{ width: `${width}%` }}
                />
            </div>
            <span className={`text-xs tabular-nums ${alarm ? 'text-red-300' : 'text-neutral-400'}`}>
                {percent.toFixed(0)} %
            </span>
        </div>
    );
};

const StatusIndicatorBox = styled(GreyRowBox)<{ $status: ServerPowerState | undefined }>`
    ${tw`grid grid-cols-12 gap-4 relative rounded-xl border-neutral-600/60 transition-all duration-150 hover:shadow-lg`};
    padding-left: 1.5rem;

    &:hover {
        box-shadow: 0 10px 15px -3px rgba(6, 182, 212, 0.12), 0 4px 6px -2px rgba(6, 182, 212, 0.06);
    }

    & .status-bar {
        ${tw`w-1 bg-red-500 absolute left-0 top-0 z-20 rounded-r-full opacity-70 transition-all duration-150`};
        height: 100%;

        ${({ $status }) =>
            !$status || $status === 'offline'
                ? tw`bg-red-500`
                : $status === 'running'
                ? tw`bg-green-500`
                : tw`bg-yellow-500`};
    }

    &:hover .status-bar {
        ${tw`opacity-100`};
    }
`;

type Timer = ReturnType<typeof setInterval>;

export default ({ server, className }: { server: Server; className?: string }) => {
    const interval = useRef<Timer>(null) as React.MutableRefObject<Timer>;
    const [isSuspended, setIsSuspended] = useState(server.status === 'suspended');
    const [stats, setStats] = useState<ServerStats | null>(null);

    const getStats = () =>
        getServerResourceUsage(server.uuid)
            .then((data) => setStats(data))
            .catch((error) => console.error(error));

    useEffect(() => {
        setIsSuspended(stats?.isSuspended || server.status === 'suspended');
    }, [stats?.isSuspended, server.status]);

    useEffect(() => {
        // Don't waste a HTTP request if there is nothing important to show to the user because
        // the server is suspended.
        if (isSuspended || server.isNodeUnderMaintenance) return;

        getStats().then(() => {
            interval.current = setInterval(() => getStats(), 30000);
        });

        return () => {
            interval.current && clearInterval(interval.current);
        };
    }, [isSuspended, server.isNodeUnderMaintenance]);

    const alarms = { cpu: false, memory: false, disk: false };
    if (stats) {
        alarms.cpu = server.limits.cpu === 0 ? false : stats.cpuUsagePercent >= server.limits.cpu * 0.9;
        alarms.memory = isAlarmState(stats.memoryUsageInBytes, server.limits.memory);
        alarms.disk = server.limits.disk === 0 ? false : isAlarmState(stats.diskUsageInBytes, server.limits.disk);
    }

    const diskLimit = server.limits.disk !== 0 ? bytesToString(mbToBytes(server.limits.disk)) : 'Tanpa Batas';
    const memoryLimit = server.limits.memory !== 0 ? bytesToString(mbToBytes(server.limits.memory)) : 'Tanpa Batas';
    const cpuLimit = server.limits.cpu !== 0 ? server.limits.cpu + ' %' : 'Tanpa Batas';

    const status: ServerPowerState | 'suspended' = isSuspended ? 'suspended' : stats?.status || 'offline';
    const cpuPercent = stats
        ? server.limits.cpu > 0
            ? (stats.cpuUsagePercent / server.limits.cpu) * 100
            : stats.cpuUsagePercent
        : 0;
    const memoryPercent =
        stats && server.limits.memory > 0
            ? (stats.memoryUsageInBytes / (server.limits.memory * 1024 * 1024)) * 100
            : 0;

    return (
        <StatusIndicatorBox as={Link} to={`/server/${server.id}`} className={className} $status={stats?.status}>
            <div css={tw`flex items-center col-span-12 sm:col-span-5 lg:col-span-6`}>
                <div className={'icon mr-4'}>
                    <FontAwesomeIcon icon={faServer} />
                </div>
                <div>
                    <p css={tw`text-lg break-words`}>{server.name}</p>
                    {!!server.description && (
                        <p css={tw`text-sm text-neutral-300 break-words line-clamp-2`}>{server.description}</p>
                    )}
                    <div className={'mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5'}>
                        <StatusBadge $status={status}>{statusLabels[status]}</StatusBadge>
                        <div className={'flex min-w-0 flex-1 items-center gap-3 sm:max-w-xs'}>
                            <ResourceBar label={'CPU'} percent={cpuPercent} />
                            <ResourceBar label={'RAM'} percent={memoryPercent} />
                        </div>
                    </div>
                </div>
            </div>
            <div css={tw`flex-1 ml-4 lg:block lg:col-span-2 hidden`}>
                <div css={tw`flex justify-center`}>
                    <FontAwesomeIcon icon={faEthernet} css={tw`text-neutral-500`} />
                    <p css={tw`text-sm text-neutral-400 ml-2`}>
                        {server.allocations
                            .filter((alloc) => alloc.isDefault)
                            .map((allocation) => (
                                <React.Fragment key={allocation.ip + allocation.port.toString()}>
                                    {allocation.alias || ip(allocation.ip)}:{allocation.port}
                                </React.Fragment>
                            ))}
                    </p>
                </div>
            </div>
            <div css={tw`hidden col-span-7 lg:col-span-4 sm:flex items-baseline justify-center`}>
                {!stats || isSuspended || server.isNodeUnderMaintenance ? (
                    isSuspended ? (
                        <div css={tw`flex-1 text-center`}>
                            <span css={tw`bg-red-500 rounded px-2 py-1 text-red-100 text-xs`}>
                                {server.status === 'suspended' ? 'Ditangguhkan' : 'Gagal Terhubung'}
                            </span>
                        </div>
                    ) : server.isNodeUnderMaintenance ? (
                        <div css={tw`flex-1 text-center`}>
                            <span css={tw`bg-yellow-500 rounded px-2 py-1 text-yellow-100 text-xs`}>
                                Sedang Pemeliharaan
                            </span>
                        </div>
                    ) : server.isTransferring || server.status ? (
                        <div css={tw`flex-1 text-center`}>
                            <span css={tw`bg-neutral-500 rounded px-2 py-1 text-neutral-100 text-xs`}>
                                {server.isTransferring
                                    ? 'Dipindahkan'
                                    : server.status === 'installing'
                                    ? 'Memasang'
                                    : server.status === 'restoring_backup'
                                    ? 'Memulihkan Backup'
                                    : 'Tidak Tersedia'}
                            </span>
                        </div>
                    ) : (
                        <Spinner size={'small'} />
                    )
                ) : (
                    <React.Fragment>
                        <div css={tw`flex-1 ml-4 sm:block hidden`}>
                            <div css={tw`flex justify-center`}>
                                <Icon icon={faMicrochip} $alarm={alarms.cpu} />
                                <IconDescription $alarm={alarms.cpu}>
                                    {stats.cpuUsagePercent.toFixed(2)} %
                                </IconDescription>
                            </div>
                            <p css={tw`text-xs text-neutral-600 text-center mt-1`}>dari {cpuLimit}</p>
                        </div>
                        <div css={tw`flex-1 ml-4 sm:block hidden`}>
                            <div css={tw`flex justify-center`}>
                                <Icon icon={faMemory} $alarm={alarms.memory} />
                                <IconDescription $alarm={alarms.memory}>
                                    {bytesToString(stats.memoryUsageInBytes)}
                                </IconDescription>
                            </div>
                            <p css={tw`text-xs text-neutral-600 text-center mt-1`}>dari {memoryLimit}</p>
                        </div>
                        <div css={tw`flex-1 ml-4 sm:block hidden`}>
                            <div css={tw`flex justify-center`}>
                                <Icon icon={faHdd} $alarm={alarms.disk} />
                                <IconDescription $alarm={alarms.disk}>
                                    {bytesToString(stats.diskUsageInBytes)}
                                </IconDescription>
                            </div>
                            <p css={tw`text-xs text-neutral-600 text-center mt-1`}>dari {diskLimit}</p>
                        </div>
                    </React.Fragment>
                )}
            </div>
            <div className={'status-bar'} />
        </StatusIndicatorBox>
    );
};
