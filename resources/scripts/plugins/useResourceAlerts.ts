import { useEffect, useRef } from 'react';
import useFlash from '@/plugins/useFlash';

export interface ResourceAlertLimits {
    cpu: number | null;
    memory: number | null;
    disk: number | null;
}

export interface ResourceAlertStats {
    cpuUsagePercent: number;
    memoryUsageInBytes: number;
    diskUsageInBytes: number;
}

interface Thresholds {
    cpu: number;
    memory: number;
    disk: number;
}

const DEFAULT_THRESHOLDS: Thresholds = {
    cpu: 85,
    memory: 90,
    disk: 90,
};

const COOLDOWN_MS = 10 * 60 * 1000;

const thresholdsKey = (uuid: string) => `fazzlab-alert-thresholds-${uuid}`;
const cooldownKey = (uuid: string, metric: string) => `fazzlab-alert-cooldown-${uuid}-${metric}`;

const clampThreshold = (value: unknown, fallback: number) => {
    const num = Number(value);
    if (!Number.isFinite(num)) return fallback;
    return Math.min(100, Math.max(1, num));
};

const readThresholds = (uuid: string): Thresholds => {
    try {
        const raw = localStorage.getItem(thresholdsKey(uuid));
        if (!raw) return DEFAULT_THRESHOLDS;
        const parsed = JSON.parse(raw) as Partial<Thresholds>;
        return {
            cpu: clampThreshold(parsed.cpu, DEFAULT_THRESHOLDS.cpu),
            memory: clampThreshold(parsed.memory, DEFAULT_THRESHOLDS.memory),
            disk: clampThreshold(parsed.disk, DEFAULT_THRESHOLDS.disk),
        };
    } catch {
        return DEFAULT_THRESHOLDS;
    }
};

const readCooldown = (key: string): number => {
    try {
        const raw = localStorage.getItem(key);
        const num = Number(raw);
        return Number.isFinite(num) ? num : 0;
    } catch {
        return 0;
    }
};

const writeCooldown = (key: string, value: number) => {
    try {
        localStorage.setItem(key, String(value));
    } catch {
        // Ignore storage errors (private mode / quota).
    }
};

const toPercent = (used: number, limit: number | null): number | null => {
    if (!limit || limit <= 0) return null;
    return (used / limit) * 100;
};

export default (uuid: string, stats: ResourceAlertStats | null, limits: ResourceAlertLimits) => {
    const { addToast } = useFlash();
    const lastStatsRef = useRef<ResourceAlertStats | null>(null);

    useEffect(() => {
        if (!stats) return;
        if (lastStatsRef.current === stats) return;
        lastStatsRef.current = stats;

        const thresholds = readThresholds(uuid);
        const now = Date.now();

        const checks: Array<{ metric: 'cpu' | 'memory' | 'disk'; percent: number | null; threshold: number; message: string }> = [
            {
                metric: 'cpu',
                percent: limits.cpu && limits.cpu > 0 ? stats.cpuUsagePercent : stats.cpuUsagePercent,
                threshold: thresholds.cpu,
                message: `CPU server melebihi ${thresholds.cpu}%.`,
            },
            {
                metric: 'memory',
                percent: toPercent(stats.memoryUsageInBytes, limits.memory),
                threshold: thresholds.memory,
                message: `RAM server melebihi ${thresholds.memory}%.`,
            },
            {
                metric: 'disk',
                percent: toPercent(stats.diskUsageInBytes, limits.disk),
                threshold: thresholds.disk,
                message: `Disk server melebihi ${thresholds.disk}%.`,
            },
        ];

        for (const check of checks) {
            if (check.percent === null || !Number.isFinite(check.percent)) continue;
            if (check.percent < check.threshold) continue;

            const key = cooldownKey(uuid, check.metric);
            const last = readCooldown(key);
            if (now - last < COOLDOWN_MS) continue;

            writeCooldown(key, now);
            addToast({
                key: `resource-alert:${uuid}:${check.metric}`,
                type: 'warning',
                title: 'Peringatan Resource',
                message: check.message,
            });
        }
    }, [uuid, stats, limits.cpu, limits.memory, limits.disk, addToast]);
};
