import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { ServerContext } from '@/state/server';
import getServerResourceUsage, { ServerStats } from '@/api/server/getServerResourceUsage';
import { bytesToString, mbToBytes } from '@/lib/formatters';
import useResourceAlerts from '@/plugins/useResourceAlerts';

interface MetricSample {
    t: number;
    cpu: number;
    memory: number;
    rx: number;
    tx: number;
}

interface SparklineProps {
    values: number[];
    color: string;
    fill: string;
    label: string;
    current: string;
}

const MAX_SAMPLES = 60;
const POLL_MS = 5000;

const storageKey = (uuid: string) => `fazzlab-metrics-${uuid}`;

const readSamples = (uuid: string): MetricSample[] => {
    try {
        const raw = localStorage.getItem(storageKey(uuid));
        if (!raw) return [];
        const parsed = JSON.parse(raw);
        if (!Array.isArray(parsed)) return [];
        return parsed
            .filter((item) => item && typeof item === 'object')
            .map((item) => ({
                t: Number((item as MetricSample).t) || 0,
                cpu: Number((item as MetricSample).cpu) || 0,
                memory: Number((item as MetricSample).memory) || 0,
                rx: Number((item as MetricSample).rx) || 0,
                tx: Number((item as MetricSample).tx) || 0,
            }))
            .slice(-MAX_SAMPLES);
    } catch {
        return [];
    }
};

const writeSamples = (uuid: string, samples: MetricSample[]) => {
    try {
        localStorage.setItem(storageKey(uuid), JSON.stringify(samples.slice(-MAX_SAMPLES)));
    } catch {
        // Ignore storage errors.
    }
};

const Sparkline = ({ values, color, fill, label, current }: SparklineProps) => {
    const width = 240;
    const height = 56;
    const padding = 4;
    const max = Math.max(1, ...values);
    const min = Math.min(0, ...values);
    const range = Math.max(1, max - min);

    const points = values
        .map((value, index) => {
            const x = padding + (index / Math.max(1, values.length - 1)) * (width - padding * 2);
            const y = height - padding - ((value - min) / range) * (height - padding * 2);
            return `${x.toFixed(2)},${y.toFixed(2)}`;
        })
        .join(' ');

    const areaPoints =
        values.length > 0
            ? `${padding},${height - padding} ${points} ${width - padding},${height - padding}`
            : '';

    return (
        <div className={'rounded border border-cyan-500/20 bg-gray-900/40 p-3'}>
            <div className={'mb-2 flex items-baseline justify-between gap-2'}>
                <p className={'text-xs font-medium uppercase tracking-wide text-gray-400'}>{label}</p>
                <p className={'text-sm font-semibold text-cyan-300'}>{current}</p>
            </div>
            <svg
                viewBox={`0 0 ${width} ${height}`}
                className={'h-14 w-full overflow-visible'}
                preserveAspectRatio={'none'}
                aria-label={label}
                role={'img'}
            >
                <line
                    x1={padding}
                    y1={height - padding}
                    x2={width - padding}
                    y2={height - padding}
                    stroke={'rgba(148, 163, 184, 0.2)'}
                    strokeWidth={'1'}
                />
                {areaPoints && <polygon points={areaPoints} fill={fill} stroke={'none'} />}
                {points && (
                    <polyline
                        points={points}
                        fill={'none'}
                        stroke={color}
                        strokeWidth={'2'}
                        strokeLinejoin={'round'}
                        strokeLinecap={'round'}
                    />
                )}
            </svg>
        </div>
    );
};

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const limits = ServerContext.useStoreState((state) => state.server.data!.limits);
    const status = ServerContext.useStoreState((state) => state.status.value);
    const [samples, setSamples] = useState<MetricSample[]>(() => readSamples(uuid));
    const [latest, setLatest] = useState<ServerStats | null>(null);
    const previousNetworkRef = useRef<{ rx: number; tx: number } | null>(null);

    useEffect(() => {
        setSamples(readSamples(uuid));
        setLatest(null);
        previousNetworkRef.current = null;
    }, [uuid]);

    const appendSample = useCallback(
        (stats: ServerStats) => {
            const prev = previousNetworkRef.current;
            const rxDelta = prev ? Math.max(0, stats.networkRxInBytes - prev.rx) : 0;
            const txDelta = prev ? Math.max(0, stats.networkTxInBytes - prev.tx) : 0;
            previousNetworkRef.current = { rx: stats.networkRxInBytes, tx: stats.networkTxInBytes };

            const sample: MetricSample = {
                t: Date.now(),
                cpu: Math.max(0, stats.cpuUsagePercent),
                memory: Math.max(0, stats.memoryUsageInBytes),
                rx: rxDelta,
                tx: txDelta,
            };

            setSamples((current) => {
                const next = [...current, sample].slice(-MAX_SAMPLES);
                writeSamples(uuid, next);
                return next;
            });
        },
        [uuid]
    );

    useEffect(() => {
        let mounted = true;

        const poll = async () => {
            try {
                const stats = await getServerResourceUsage(uuid);
                if (!mounted) return;
                setLatest(stats);
                appendSample(stats);
            } catch {
                // Ignore polling errors; next interval retries.
            }
        };

        poll().catch(() => undefined);
        const interval = setInterval(poll, POLL_MS);

        return () => {
            mounted = false;
            clearInterval(interval);
        };
    }, [uuid, appendSample]);

    const memoryLimitBytes = useMemo(() => (limits.memory ? mbToBytes(limits.memory) : null), [limits.memory]);
    const diskLimitBytes = useMemo(() => (limits.disk ? mbToBytes(limits.disk) : null), [limits.disk]);

    useResourceAlerts(
        uuid,
        latest
            ? {
                  cpuUsagePercent: latest.cpuUsagePercent,
                  memoryUsageInBytes: latest.memoryUsageInBytes,
                  diskUsageInBytes: latest.diskUsageInBytes,
              }
            : null,
        { cpu: limits.cpu, memory: memoryLimitBytes, disk: diskLimitBytes }
    );

    const cpuValues = samples.map((s) => s.cpu);
    const memoryValues = samples.map((s) => s.memory / (1024 * 1024));
    const networkValues = samples.map((s) => s.rx + s.tx);

    const cpuCurrent = latest ? `${latest.cpuUsagePercent.toFixed(1)}%` : status === 'offline' ? 'Offline' : 'Memuat...';
    const memoryCurrent = latest
        ? memoryLimitBytes
            ? `${bytesToString(latest.memoryUsageInBytes)} / ${bytesToString(memoryLimitBytes)}`
            : bytesToString(latest.memoryUsageInBytes)
        : status === 'offline'
        ? 'Offline'
        : 'Memuat...';
    const latestNetwork = samples[samples.length - 1];
    const networkCurrent = latestNetwork
        ? `↓ ${bytesToString(latestNetwork.rx)}/s · ↑ ${bytesToString(latestNetwork.tx)}/s`
        : status === 'offline'
        ? 'Offline'
        : 'Memuat...';

    return (
        <div className={'mb-4 rounded-lg border border-cyan-500/30 bg-gray-800 p-3 shadow-lg'}>
            <div className={'mb-3 flex items-center justify-between gap-2'}>
                <h3 className={'text-sm font-medium text-gray-100'}>Grafik Resource</h3>
                <p className={'text-xs text-gray-500'}>60 sampel terakhir</p>
            </div>
            <div className={'grid grid-cols-1 gap-3 md:grid-cols-3'}>
                <Sparkline
                    values={cpuValues}
                    color={'rgba(34, 211, 238, 1)'}
                    fill={'rgba(34, 211, 238, 0.12)'}
                    label={'CPU'}
                    current={cpuCurrent}
                />
                <Sparkline
                    values={memoryValues}
                    color={'rgba(251, 191, 36, 1)'}
                    fill={'rgba(251, 191, 36, 0.12)'}
                    label={'RAM'}
                    current={memoryCurrent}
                />
                <Sparkline
                    values={networkValues}
                    color={'rgba(45, 212, 191, 1)'}
                    fill={'rgba(45, 212, 191, 0.12)'}
                    label={'Jaringan'}
                    current={networkCurrent}
                />
            </div>
        </div>
    );
};
