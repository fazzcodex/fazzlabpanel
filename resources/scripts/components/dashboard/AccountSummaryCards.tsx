import React, { useMemo } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { IconDefinition } from '@fortawesome/fontawesome-svg-core';
import { faGlobe, faHdd, faMemory, faMicrochip, faServer } from '@fortawesome/free-solid-svg-icons';
import { useDashboardOverview } from '@/api/account/dashboardOverview';
import { bytesToString, mbToBytes } from '@/lib/formatters';

const cardClass = 'rounded-lg border border-cyan-500/30 border-t-2 border-t-cyan-500 bg-gray-800 p-4 shadow-lg';
const labelClass = 'text-xs uppercase tracking-wide text-gray-400';

interface SummaryCardProps {
    label: string;
    value: string;
    detail: string;
    icon: IconDefinition;
}

const SummaryCard = ({ label, value, detail, icon }: SummaryCardProps) => (
    <div className={cardClass}>
        <div className={'flex items-center justify-between gap-2'}>
            <p className={labelClass}>{label}</p>
            <FontAwesomeIcon icon={icon} className={'text-cyan-400'} />
        </div>
        <p className={'mt-2 font-header text-2xl font-semibold text-gray-50'}>{value}</p>
        <p className={'mt-1 text-xs text-gray-400'}>{detail}</p>
    </div>
);

export default () => {
    const { data: overview } = useDashboardOverview();

    const summary = useMemo(() => {
        const entries = overview?.servers || [];
        const available = entries.filter((entry) => !!entry.stats);

        const cpuLimit = entries.reduce(
            (total, entry) => total + Math.max(0, Number(entry.server.limits?.cpu) || 0),
            0
        );
        const cpuUsed = available.reduce((total, entry) => total + entry.stats!.cpuUsagePercent, 0);
        const memoryLimitBytes = entries.reduce(
            (total, entry) => total + mbToBytes(Math.max(0, Number(entry.server.limits?.memory) || 0)),
            0
        );
        const memoryUsedBytes = available.reduce((total, entry) => total + entry.stats!.memoryUsageInBytes, 0);
        const diskLimitBytes = entries.reduce(
            (total, entry) => total + mbToBytes(Math.max(0, Number(entry.server.limits?.disk) || 0)),
            0
        );
        const diskUsedBytes = available.reduce((total, entry) => total + entry.stats!.diskUsageInBytes, 0);

        const cpuValue = !available.length
            ? '—'
            : `${(cpuLimit > 0 ? (cpuUsed / cpuLimit) * 100 : cpuUsed).toFixed(1)}%`;
        const memoryValue = !available.length
            ? '—'
            : `${bytesToString(memoryUsedBytes)}${memoryLimitBytes > 0 ? ` / ${bytesToString(memoryLimitBytes)}` : ''}`;
        const diskValue = !available.length
            ? '—'
            : `${bytesToString(diskUsedBytes)}${diskLimitBytes > 0 ? ` / ${bytesToString(diskLimitBytes)}` : ''}`;

        return {
            cpuValue,
            cpuDetail: cpuLimit > 0 ? `dari total batas ${cpuLimit}%` : 'Tanpa batas CPU',
            memoryValue,
            diskValue,
            unavailable: !available.length,
        };
    }, [overview]);

    const pendingCount = overview?.pendingDomains.length || 0;
    const website = overview?.activeWebsite;

    return (
        <section aria-label={'Ringkasan akun'}>
            <div className={'grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4'}>
                <SummaryCard
                    label={'Server'}
                    value={overview ? String(overview.totalServers) : '—'}
                    detail={'Total server yang kamu miliki'}
                    icon={faServer}
                />
                <SummaryCard label={'CPU'} value={summary.cpuValue} detail={summary.cpuDetail} icon={faMicrochip} />
                <SummaryCard
                    label={'Memory'}
                    value={summary.memoryValue}
                    detail={summary.unavailable ? 'Data penggunaan tidak tersedia' : 'Penggunaan memori server'}
                    icon={faMemory}
                />
                <SummaryCard
                    label={'Disk'}
                    value={summary.diskValue}
                    detail={summary.unavailable ? 'Data penggunaan tidak tersedia' : 'Penyimpanan yang terpakai'}
                    icon={faHdd}
                />
            </div>

            <div className={'mt-3 rounded-lg border border-cyan-500/30 bg-gray-800 p-4 shadow-lg'}>
                <div className={'flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between'}>
                    <div className={'min-w-0'}>
                        <p className={labelClass}>Alamat website aktif</p>
                        {website ? (
                            <a
                                href={website.url}
                                target={'_blank'}
                                rel={'noopener noreferrer'}
                                className={'mt-1 block break-all text-sm text-cyan-400 hover:underline'}
                            >
                                {website.url}
                            </a>
                        ) : (
                            <p className={'mt-1 text-sm text-gray-300'}>Belum ada domain aktif</p>
                        )}
                    </div>
                    <div className={'shrink-0 sm:text-right'}>
                        <p className={labelClass}>Menunggu verifikasi</p>
                        <p className={'mt-1 text-sm text-gray-50'}>
                            <FontAwesomeIcon icon={faGlobe} className={'mr-1 text-cyan-400'} />
                            {pendingCount} domain
                        </p>
                    </div>
                </div>
            </div>
        </section>
    );
};
