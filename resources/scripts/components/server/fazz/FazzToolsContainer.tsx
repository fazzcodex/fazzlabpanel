import React, { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import http from '@/api/http';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { useFlashKey } from '@/plugins/useFlash';

interface SecretItem {
    id: number;
    key: string;
    masked: string;
    version: number;
    is_active: boolean;
    note: string | null;
    updated_at: string | null;
}

interface SecretKey {
    key: string;
    name: string;
    description: string | null;
    has_secret: boolean;
}

interface HistoryItem {
    id: number;
    version: number;
    masked: string;
    note: string | null;
    is_active: boolean;
    created_at: string | null;
}

interface CloneItem {
    id: number;
    status: string;
    domain: string | null;
    staging_server_id: number | null;
    created_at: string | null;
}

interface EggRule {
    id: number;
    enabled: boolean;
    failure_threshold: number;
    cooldown_minutes: number;
    restart_limit: number;
    notify_telegram: boolean;
    auto_snapshot: boolean;
}

interface AutohealState {
    enabled: boolean;
    cooldown_minutes: number;
    max_restarts: number;
    failure_threshold: number;
    failure_count: number;
    notify_telegram: boolean;
    auto_snapshot: boolean;
    use_egg_rule: boolean;
    restarts_count: number;
    last_restarted_at: string | null;
    egg_rule: EggRule;
}

interface BackupState {
    enabled: boolean;
    frequency: string;
    retention_days: number;
    keep_daily: number;
    keep_weekly: number;
    keep_monthly: number;
    next_run_at: string | null;
    last_run_at: string | null;
}

interface BackupPreview {
    backup: { id: number; name: string; bytes: number; created_at: string | null };
    files: ArchiveFile[];
    total: number;
    truncated: boolean;
    prefix: string;
    note: string;
}

interface TelegramDeliveryState {
    enabled: boolean;
    chat_id: string | null;
    interval_days: number;
    last_sent_at: string | null;
    next_send_at: string | null;
    last_error: string | null;
}

interface PowerSchedule {
    id: number;
    server_id: number;
    server_name: string;
    name: string;
    days: number[];
    start_time: string;
    end_time: string;
    action: 'power' | 'suspend';
    enabled: boolean;
    state: string;
    last_error: string | null;
}

interface FileBackup {
    id: number;
    name: string;
    bytes: number;
    created_at: string | null;
}

interface FileRestore {
    id: number;
    path: string;
    action: string;
    details: Record<string, unknown>;
    created_at: string | null;
}

interface FileHistoryState {
    backups: FileBackup[];
    restores: FileRestore[];
}

interface ArchiveFile {
    path: string;
    size: number;
}

interface BandwidthState {
    limit_bytes: number | null;
    used_bytes: number;
    remaining_bytes: number | null;
    percent: number | null;
    reset_at: string | null;
    price_per_gb: number;
}

interface HealthState {
    score: number;
    checked_at: string | null;
    details: Record<string, { score: number; [key: string]: unknown }>;
}

interface ExamState {
    active: boolean;
    ends_at: string | null;
    reason: string | null;
    servers: number;
}

type Tab = 'secrets' | 'autoheal' | 'backup' | 'files' | 'bandwidth' | 'staging' | 'health' | 'jadwal';

const tabs: { key: Tab; label: string }[] = [
    { key: 'secrets', label: 'Secrets Vault' },
    { key: 'autoheal', label: 'Autoheal' },
    { key: 'backup', label: 'Backup Vault' },
    { key: 'files', label: 'Riwayat File' },
    { key: 'bandwidth', label: 'Bandwidth' },
    { key: 'staging', label: 'Staging' },
    { key: 'health', label: 'Health Score' },
    { key: 'jadwal', label: 'Jadwal / Ujian' },
];

const formatBytes = (bytes: number | null): string => {
    if (bytes === null) return 'Tanpa batas';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1073741824) return `${(bytes / 1048576).toFixed(1)} MB`;
    return `${(bytes / 1073741824).toFixed(2)} GB`;
};

const FazzToolsContainer = () => {
    const { id } = useParams<{ id: string }>();
    const base = `/api/client/servers/${id}/fazz`;
    const flash = useFlashKey('server:fazz');

    const [tab, setTab] = useState<Tab>('secrets');
    const [secrets, setSecrets] = useState<SecretItem[]>([]);
    const [keys, setKeys] = useState<SecretKey[]>([]);
    const [history, setHistory] = useState<{ key: string; items: HistoryItem[] } | null>(null);
    const [secretKey, setSecretKey] = useState('');
    const [secretValue, setSecretValue] = useState('');
    const [secretNote, setSecretNote] = useState('');
    const [autoheal, setAutoheal] = useState<AutohealState>({
        enabled: false,
        cooldown_minutes: 10,
        max_restarts: 3,
        failure_threshold: 3,
        failure_count: 0,
        notify_telegram: true,
        auto_snapshot: false,
        use_egg_rule: true,
        restarts_count: 0,
        last_restarted_at: null,
        egg_rule: {
            id: 0,
            enabled: false,
            failure_threshold: 3,
            cooldown_minutes: 10,
            restart_limit: 3,
            notify_telegram: true,
            auto_snapshot: false,
        },
    });
    const [backup, setBackup] = useState<BackupState>({
        enabled: false,
        frequency: 'daily',
        retention_days: 7,
        keep_daily: 7,
        keep_weekly: 4,
        keep_monthly: 3,
        next_run_at: null,
        last_run_at: null,
    });
    const [telegramDelivery, setTelegramDelivery] = useState<TelegramDeliveryState>({
        enabled: false,
        chat_id: null,
        interval_days: 15,
        last_sent_at: null,
        next_send_at: null,
        last_error: null,
    });
    const [clones, setClones] = useState<CloneItem[]>([]);
    const [health, setHealth] = useState<HealthState | null>(null);
    const [bandwidth, setBandwidth] = useState<BandwidthState | null>(null);
    const [bandwidthGb, setBandwidthGb] = useState('5');
    const [fileHistory, setFileHistory] = useState<FileHistoryState>({ backups: [], restores: [] });
    const [selectedBackup, setSelectedBackup] = useState('');
    const [filePrefix, setFilePrefix] = useState('');
    const [archiveFiles, setArchiveFiles] = useState<ArchiveFile[]>([]);
    const [backupPreview, setBackupPreview] = useState<BackupPreview | null>(null);
    const [restorePath, setRestorePath] = useState('');
    const [restoreTarget, setRestoreTarget] = useState('');
    const [decompressRoot, setDecompressRoot] = useState('/');
    const [decompressFile, setDecompressFile] = useState('');
    const [powerSchedules, setPowerSchedules] = useState<PowerSchedule[]>([]);
    const [exam, setExam] = useState<ExamState>({ active: false, ends_at: null, reason: null, servers: 0 });
    const [powerServers, setPowerServers] = useState<{ id: number; name: string }[]>([]);
    const [newSchedule, setNewSchedule] = useState({
        server_id: 0,
        name: 'Mode malam',
        days: [] as number[],
        start_time: '22:00',
        end_time: '06:00',
        action: 'power' as 'power' | 'suspend',
    });
    const [examHours, setExamHours] = useState(2);
    const [loading, setLoading] = useState(true);

    const load = async () => {
        setLoading(true);
        try {
            // Setiap fitur bisa dinonaktifkan pada paket; gagal satu endpoint tidak boleh mematikan tab lain.
            const results = await Promise.allSettled([
                http.get(`${base}/secrets`),
                http.get(`${base}/autoheal`),
                http.get(`${base}/backup-schedule`),
                http.get(`${base}/backup-telegram`),
                http.get(`${base}/clones`),
                http.get(`${base}/health`),
                http.get(`${base}/bandwidth`),
                http.get('/api/client/account/power'),
                http.get(`${base}/file-history`),
            ]);
            const data = <T,>(index: number): T | null => {
                const result = results[index];
                return result.status === 'fulfilled' ? (result.value.data as T) : null;
            };

            const secretData = data<{ secrets?: SecretItem[]; keys?: SecretKey[] }>(0);
            const secretList = secretData?.secrets;
            const secretKeys = secretData?.keys;
            setSecrets(Array.isArray(secretList) ? secretList : []);
            setKeys(Array.isArray(secretKeys) ? secretKeys : []);
            const autohealData = data<Partial<AutohealState>>(1);
            if (autohealData) setAutoheal({ ...autoheal, ...autohealData });
            const backupData = data<Partial<BackupState>>(2);
            if (backupData) setBackup({ ...backup, ...backupData });
            const telegramData = data<Partial<TelegramDeliveryState>>(3);
            if (telegramData) setTelegramDelivery({ ...telegramDelivery, ...telegramData });
            const cloneData = data<{ data?: CloneItem[] }>(4);
            const cloneList = cloneData?.data;
            setClones(Array.isArray(cloneList) ? cloneList : []);
            setHealth(data<HealthState>(5));
            setBandwidth(data<BandwidthState>(6));

            const power = data<{
                data?: PowerSchedule[];
                exam?: ExamState;
                servers?: { id: number; name: string }[];
            }>(7);
            const scheduleList = power?.data;
            setPowerSchedules(Array.isArray(scheduleList) ? scheduleList : []);
            setExam(power?.exam || { active: false, ends_at: null, reason: null, servers: 0 });
            const powerServersList = power?.servers;
            const servers = Array.isArray(powerServersList) ? powerServersList : [];
            setPowerServers(servers);
            if (servers.length > 0 && !newSchedule.server_id) {
                setNewSchedule((previous) => ({ ...previous, server_id: servers[0].id }));
            }
            const historyData = data<FileHistoryState>(8);
            const backupList = historyData?.backups;
            const restoreList = historyData?.restores;
            setFileHistory({
                backups: Array.isArray(backupList) ? backupList : [],
                restores: Array.isArray(restoreList) ? restoreList : [],
            });
            if (Array.isArray(backupList) && backupList.length > 0 && !selectedBackup) {
                setSelectedBackup(String(backupList[0].id));
            }
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        void load();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [id]);

    const saveSecret = async (event: React.FormEvent) => {
        event.preventDefault();
        try {
            await http.post(`${base}/secrets`, { key: secretKey, value: secretValue, note: secretNote || null });
            setSecretValue('');
            setSecretNote('');
            flash.addToast('Rahasia tersimpan.', 'Secrets Vault');
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const loadHistory = async (key: string) => {
        try {
            const { data } = await http.get(`${base}/secrets/${encodeURIComponent(key)}/history`);
            setHistory({ key, items: Array.isArray(data?.data) ? data.data : [] });
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const rollback = async (secretId: number) => {
        try {
            await http.post(`${base}/secrets/${secretId}/rollback`);
            flash.addToast('Versi rahasia dikembalikan.', 'Secrets Vault');
            setHistory(null);
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const saveAutoheal = async () => {
        try {
            await http.put(`${base}/autoheal`, autoheal);
            flash.addToast('Pengaturan autoheal disimpan.', 'Autoheal');
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const saveBackup = async () => {
        try {
            await http.put(`${base}/backup-schedule`, backup);
            flash.addToast('Jadwal backup disimpan.', 'Backup Vault');
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const saveTelegramDelivery = async () => {
        try {
            await http.put(`${base}/backup-telegram`, telegramDelivery);
            flash.addToast('Pengiriman backup Telegram disimpan.', 'Backup Vault');
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const sendBackupNow = async () => {
        try {
            const { data } = await http.post(`${base}/backup-telegram/send`);
            if (data?.success) {
                flash.addToast('Backup dikirim ke Telegram.', 'Backup Vault');
            } else {
                flash.addToast(data?.message || 'Gagal mengirim backup.', 'Backup Vault');
            }
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const createClone = async () => {
        try {
            await http.post(`${base}/clones`);
            flash.addToast('Server staging dibuat.', 'Staging');
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const promoteClone = async (clone: CloneItem) => {
        try {
            await http.post(`${base}/clones/${clone.id}/promote`);
            flash.addToast('Staging dipromosikan ke produksi.', 'Staging');
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const destroyClone = async (clone: CloneItem) => {
        try {
            await http.delete(`${base}/clones/${clone.id}`);
            flash.addToast('Staging dihapus.', 'Staging');
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const refreshHealth = async () => {
        try {
            const { data } = await http.get(`${base}/health?refresh=1`);
            setHealth(data);
            flash.addToast('Health Score diperbarui.', 'Health Score');
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const loadArchiveFiles = async () => {
        if (!selectedBackup) {
            flash.addToast('Pilih backup terlebih dahulu.', 'Riwayat File');
            return;
        }
        try {
            const { data } = await http.get(`${base}/file-history/files`, {
                params: { backup_id: Number(selectedBackup), prefix: filePrefix || undefined },
            });
            setArchiveFiles(Array.isArray(data?.files) ? data.files : []);
            flash.addToast('Daftar file backup dimuat.', 'Riwayat File');
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const previewBackup = async () => {
        if (!selectedBackup) {
            flash.addToast('Pilih backup terlebih dahulu.', 'Backup Vault');
            return;
        }
        try {
            const { data } = await http.post(`${base}/backup-schedule/preview`, {
                backup_id: Number(selectedBackup),
                prefix: filePrefix || undefined,
            });
            setBackupPreview(data as BackupPreview);
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const restoreSelectedFile = async (event: React.FormEvent) => {
        event.preventDefault();
        try {
            const { data } = await http.post(`${base}/file-history/restore`, {
                backup_id: Number(selectedBackup),
                path: restorePath,
                target: restoreTarget || undefined,
            });
            flash.addToast(`File ${data?.path || restorePath} berhasil dipulihkan.`, 'Riwayat File');
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const decompressSelected = async (event: React.FormEvent) => {
        event.preventDefault();
        try {
            await http.post(`${base}/file-history/decompress`, { root: decompressRoot, file: decompressFile });
            flash.addToast('Arsip berhasil diekstrak.', 'Riwayat File');
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const refreshBandwidth = async () => {
        try {
            const { data } = await http.get(`${base}/bandwidth?sync=1`);
            setBandwidth(data);
            flash.addToast('Meteran bandwidth diperbarui dari node.', 'Bandwidth');
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const topupBandwidth = async (event: React.FormEvent) => {
        event.preventDefault();
        try {
            const { data } = await http.post(`${base}/bandwidth/topup`, { gb: Number(bandwidthGb) });
            setBandwidth(data);
            flash.addToast('Kuota bandwidth berhasil ditambahkan.', 'Bandwidth');
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const saveSchedule = async () => {
        if (!newSchedule.server_id) {
            flash.addToast('Pilih server terlebih dahulu.', 'Jadwal / Ujian');
            return;
        }
        try {
            await http.post('/api/client/account/power', newSchedule);
            flash.addToast('Jadwal ON/OFF disimpan.', 'Jadwal / Ujian');
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const removeSchedule = async (schedule: PowerSchedule) => {
        try {
            await http.delete(`/api/client/account/power/${schedule.id}`);
            flash.addToast('Jadwal dihapus.', 'Jadwal / Ujian');
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const activateExamMode = async () => {
        try {
            const { data } = await http.post('/api/client/account/exam', { hours: examHours, reason: 'Mode ujian' });
            flash.addToast(
                `Mode ujian aktif sampai ${
                    data?.ends_at ? new Date(data.ends_at).toLocaleString('id-ID') : 'waktu yang ditentukan'
                }.`,
                'Jadwal / Ujian'
            );
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const deactivateExamMode = async () => {
        try {
            await http.delete('/api/client/account/exam');
            flash.addToast('Mode ujian dinonaktifkan.', 'Jadwal / Ujian');
            await load();
        } catch (error) {
            flash.clearAndAddHttpError(error as Error);
        }
    };

    const toggleDay = (day: number) => {
        setNewSchedule((previous) => ({
            ...previous,
            days: previous.days.includes(day)
                ? previous.days.filter((item) => item !== day)
                : [...previous.days, day].sort(),
        }));
    };

    return (
        <ServerContentBlock title={'Fazz Tools'}>
            <p className={'mb-4 text-sm text-neutral-400'}>
                Secrets Vault, Autoheal, Backup Vault, Riwayat File, Bandwidth, Health Score, Jadwal, dan Staging dalam
                satu tempat. Nilai rahasia tidak pernah ditampilkan lagi setelah disimpan.
            </p>

            <div className={'mb-5 flex flex-wrap gap-2'}>
                {tabs.map((item) => (
                    <button
                        key={item.key}
                        type={'button'}
                        onClick={() => setTab(item.key)}
                        className={
                            'border px-3 py-2 text-xs font-semibold transition-colors ' +
                            (tab === item.key
                                ? 'border-orange-500 bg-orange-500 text-white'
                                : 'border-orange-500/40 text-orange-300 hover:bg-orange-500/10')
                        }
                    >
                        {item.label}
                    </button>
                ))}
            </div>

            {loading ? (
                <p className={'text-sm text-neutral-500'}>Memuat...</p>
            ) : tab === 'secrets' ? (
                <div className={'grid gap-4 lg:grid-cols-2'}>
                    <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                        <h3 className={'mb-4 text-sm font-bold text-orange-300'}>Simpan Rahasia</h3>
                        <form onSubmit={saveSecret} className={'space-y-4'}>
                            <label className={'block'}>
                                <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Kunci</span>
                                <select
                                    value={secretKey}
                                    onChange={(event) => setSecretKey(event.target.value)}
                                    className={
                                        'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                    }
                                    required
                                >
                                    <option value={''}>Pilih variabel</option>
                                    {keys.map((item) => (
                                        <option key={item.key} value={item.key}>
                                            {item.name} ({item.key})
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label className={'block'}>
                                <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Nilai</span>
                                <input
                                    type={'password'}
                                    value={secretValue}
                                    onChange={(event) => setSecretValue(event.target.value)}
                                    className={
                                        'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                    }
                                    required
                                />
                            </label>
                            <label className={'block'}>
                                <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Catatan</span>
                                <input
                                    value={secretNote}
                                    onChange={(event) => setSecretNote(event.target.value)}
                                    className={
                                        'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                    }
                                />
                            </label>
                            <button
                                type={'submit'}
                                className={
                                    'border-2 border-orange-500 bg-orange-600 px-4 py-2 text-sm font-bold text-white'
                                }
                            >
                                Simpan Versi Baru
                            </button>
                        </form>
                    </div>

                    <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                        <h3 className={'mb-4 text-sm font-bold text-orange-300'}>Rahasia Tersimpan</h3>
                        {secrets.length === 0 ? (
                            <p className={'text-sm text-neutral-500'}>Belum ada rahasia.</p>
                        ) : (
                            <ul className={'space-y-3'}>
                                {secrets.map((secret) => (
                                    <li key={secret.id} className={'border border-orange-500/30 p-3'}>
                                        <div className={'flex items-center justify-between gap-2'}>
                                            <span className={'text-sm font-semibold text-neutral-100'}>
                                                {secret.key}
                                            </span>
                                            <span className={'text-xs text-orange-300'}>v{secret.version}</span>
                                        </div>
                                        <p className={'mt-1 text-xs text-neutral-500'}>
                                            {secret.masked} {secret.is_active ? '&middot; aktif' : ''}
                                        </p>
                                        <div className={'mt-2 flex gap-3 text-xs text-orange-300'}>
                                            <button type={'button'} onClick={() => void loadHistory(secret.key)}>
                                                Riwayat
                                            </button>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>

                    {history && (
                        <div className={'border-2 border-orange-500 bg-neutral-800 p-5 lg:col-span-2'}>
                            <div className={'mb-4 flex items-center justify-between'}>
                                <h3 className={'text-sm font-bold text-orange-300'}>Riwayat {history.key}</h3>
                                <button
                                    type={'button'}
                                    onClick={() => setHistory(null)}
                                    className={'text-xs text-neutral-400'}
                                >
                                    Tutup
                                </button>
                            </div>
                            <ul className={'space-y-2'}>
                                {history.items.map((item) => (
                                    <li
                                        key={item.id}
                                        className={
                                            'flex items-center justify-between border border-orange-500/20 p-3 text-sm'
                                        }
                                    >
                                        <span className={'text-neutral-300'}>
                                            v{item.version} &middot; {item.masked}{' '}
                                            {item.note ? `&middot; ${item.note}` : ''}
                                        </span>
                                        {!item.is_active && (
                                            <button
                                                type={'button'}
                                                onClick={() => void rollback(item.id)}
                                                className={'text-xs font-semibold text-orange-300'}
                                            >
                                                Kembalikan
                                            </button>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </div>
            ) : tab === 'autoheal' ? (
                <div className={'max-w-2xl border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                    <h3 className={'mb-2 text-sm font-bold text-orange-300'}>Autoheal</h3>
                    <p className={'mb-4 text-xs text-neutral-400'}>
                        Aturan egg: restart setelah {autoheal.egg_rule.failure_threshold} kali offline, cooldown{' '}
                        {autoheal.egg_rule.cooldown_minutes} menit, maksimal {autoheal.egg_rule.restart_limit} kali.{' '}
                        {autoheal.use_egg_rule ? 'Server mengikuti aturan egg.' : 'Server memakai pengaturan manual.'}
                    </p>
                    <label className={'mb-4 flex items-center gap-2 text-sm text-neutral-200'}>
                        <input
                            type={'checkbox'}
                            checked={autoheal.enabled}
                            onChange={(event) => setAutoheal({ ...autoheal, enabled: event.target.checked })}
                        />
                        Aktifkan autoheal
                    </label>
                    <label className={'mb-4 flex items-center gap-2 text-sm text-neutral-200'}>
                        <input
                            type={'checkbox'}
                            checked={autoheal.notify_telegram}
                            onChange={(event) => setAutoheal({ ...autoheal, notify_telegram: event.target.checked })}
                        />
                        Notifikasi Telegram, email &amp; WhatsApp
                    </label>
                    <label className={'mb-4 flex items-center gap-2 text-sm text-neutral-200'}>
                        <input
                            type={'checkbox'}
                            checked={autoheal.auto_snapshot}
                            onChange={(event) => setAutoheal({ ...autoheal, auto_snapshot: event.target.checked })}
                        />
                        Buat snapshot sebelum restart
                    </label>
                    <div className={'grid gap-4 sm:grid-cols-3'}>
                        <label className={'block'}>
                            <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Offline ke-</span>
                            <input
                                type={'number'}
                                min={1}
                                max={20}
                                value={autoheal.failure_threshold}
                                onChange={(event) =>
                                    setAutoheal({ ...autoheal, failure_threshold: Number(event.target.value) })
                                }
                                className={
                                    'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                }
                            />
                        </label>
                        <label className={'block'}>
                            <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Cooldown (menit)</span>
                            <input
                                type={'number'}
                                min={1}
                                max={120}
                                value={autoheal.cooldown_minutes}
                                onChange={(event) =>
                                    setAutoheal({ ...autoheal, cooldown_minutes: Number(event.target.value) })
                                }
                                className={
                                    'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                }
                            />
                        </label>
                        <label className={'block'}>
                            <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Maksimal restart</span>
                            <input
                                type={'number'}
                                min={1}
                                max={50}
                                value={autoheal.max_restarts}
                                onChange={(event) =>
                                    setAutoheal({ ...autoheal, max_restarts: Number(event.target.value) })
                                }
                                className={
                                    'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                }
                            />
                        </label>
                    </div>
                    <p className={'mt-4 text-xs text-neutral-500'}>
                        Offline berurutan: {autoheal.failure_count} &middot; Restart: {autoheal.restarts_count} /{' '}
                        {autoheal.max_restarts}
                    </p>
                    <button
                        type={'button'}
                        onClick={() => void saveAutoheal()}
                        className={
                            'mt-4 border-2 border-orange-500 bg-orange-600 px-4 py-2 text-sm font-bold text-white'
                        }
                    >
                        Simpan Autoheal Manual
                    </button>
                </div>
            ) : tab === 'backup' ? (
                <div className={'grid gap-4 lg:grid-cols-2'}>
                    <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                        <h3 className={'mb-4 text-sm font-bold text-orange-300'}>Backup Vault</h3>
                        <label className={'mb-4 flex items-center gap-2 text-sm text-neutral-200'}>
                            <input
                                type={'checkbox'}
                                checked={backup.enabled}
                                onChange={(event) => setBackup({ ...backup, enabled: event.target.checked })}
                            />
                            Aktifkan backup otomatis
                        </label>
                        <div className={'grid gap-4 sm:grid-cols-2'}>
                            <label className={'block'}>
                                <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Frekuensi</span>
                                <select
                                    value={backup.frequency}
                                    onChange={(event) => setBackup({ ...backup, frequency: event.target.value })}
                                    className={
                                        'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                    }
                                >
                                    <option value={'daily'}>Harian</option>
                                    <option value={'weekly'}>Mingguan</option>
                                    <option value={'monthly'}>Bulanan</option>
                                    <option value={'every_15_days'}>Tiap 15 hari</option>
                                </select>
                            </label>
                            <label className={'block'}>
                                <span className={'mb-1 block text-xs font-semibold text-orange-200'}>
                                    Batas umur (hari)
                                </span>
                                <input
                                    type={'number'}
                                    min={1}
                                    max={365}
                                    value={backup.retention_days}
                                    onChange={(event) =>
                                        setBackup({ ...backup, retention_days: Number(event.target.value) })
                                    }
                                    className={
                                        'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                    }
                                />
                            </label>
                        </div>
                        <div className={'mt-4 grid gap-4 sm:grid-cols-3'}>
                            <label className={'block'}>
                                <span className={'mb-1 block text-xs font-semibold text-orange-200'}>
                                    Simpan harian
                                </span>
                                <input
                                    type={'number'}
                                    min={1}
                                    max={90}
                                    value={backup.keep_daily}
                                    onChange={(event) =>
                                        setBackup({ ...backup, keep_daily: Number(event.target.value) })
                                    }
                                    className={
                                        'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                    }
                                />
                            </label>
                            <label className={'block'}>
                                <span className={'mb-1 block text-xs font-semibold text-orange-200'}>
                                    Simpan mingguan
                                </span>
                                <input
                                    type={'number'}
                                    min={0}
                                    max={52}
                                    value={backup.keep_weekly}
                                    onChange={(event) =>
                                        setBackup({ ...backup, keep_weekly: Number(event.target.value) })
                                    }
                                    className={
                                        'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                    }
                                />
                            </label>
                            <label className={'block'}>
                                <span className={'mb-1 block text-xs font-semibold text-orange-200'}>
                                    Simpan bulanan
                                </span>
                                <input
                                    type={'number'}
                                    min={0}
                                    max={36}
                                    value={backup.keep_monthly}
                                    onChange={(event) =>
                                        setBackup({ ...backup, keep_monthly: Number(event.target.value) })
                                    }
                                    className={
                                        'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                    }
                                />
                            </label>
                        </div>
                        <p className={'mt-4 text-xs text-neutral-500'}>
                            Berikutnya:{' '}
                            {backup.next_run_at ? new Date(backup.next_run_at).toLocaleString('id-ID') : 'segera'}
                        </p>
                        <button
                            type={'button'}
                            onClick={() => void saveBackup()}
                            className={
                                'mt-4 border-2 border-orange-500 bg-orange-600 px-4 py-2 text-sm font-bold text-white'
                            }
                        >
                            Simpan Jadwal
                        </button>
                    </div>

                    <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                        <h3 className={'mb-4 text-sm font-bold text-orange-300'}>Backup ke Telegram</h3>
                        <p className={'mb-4 text-xs text-neutral-400'}>
                            Berkas backup dikirim otomatis setiap {telegramDelivery.interval_days} hari. Kosongkan Chat
                            ID untuk memakai chat owner panel.
                        </p>
                        <label className={'mb-4 flex items-center gap-2 text-sm text-neutral-200'}>
                            <input
                                type={'checkbox'}
                                checked={telegramDelivery.enabled}
                                onChange={(event) =>
                                    setTelegramDelivery({ ...telegramDelivery, enabled: event.target.checked })
                                }
                            />
                            Aktifkan pengiriman berkas backup
                        </label>
                        <label className={'mb-4 block'}>
                            <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Chat ID Telegram</span>
                            <input
                                type={'text'}
                                maxLength={255}
                                value={telegramDelivery.chat_id || ''}
                                onChange={(event) =>
                                    setTelegramDelivery({ ...telegramDelivery, chat_id: event.target.value || null })
                                }
                                placeholder={'misalnya 123456789'}
                                className={
                                    'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                }
                            />
                        </label>
                        <label className={'mb-4 block'}>
                            <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Interval (hari)</span>
                            <input
                                type={'number'}
                                min={1}
                                max={90}
                                value={telegramDelivery.interval_days}
                                onChange={(event) =>
                                    setTelegramDelivery({
                                        ...telegramDelivery,
                                        interval_days: Number(event.target.value),
                                    })
                                }
                                className={
                                    'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                }
                            />
                        </label>
                        <p className={'mt-2 text-xs text-neutral-500'}>
                            Terakhir dikirim:{' '}
                            {telegramDelivery.last_sent_at
                                ? new Date(telegramDelivery.last_sent_at).toLocaleString('id-ID')
                                : 'belum pernah'}
                            {' · '}Berikutnya:{' '}
                            {telegramDelivery.next_send_at
                                ? new Date(telegramDelivery.next_send_at).toLocaleString('id-ID')
                                : 'segera'}
                        </p>
                        {telegramDelivery.last_error && (
                            <p
                                className={
                                    'mt-2 border-l-4 border-orange-500 bg-orange-500/10 p-2 text-xs text-orange-200'
                                }
                            >
                                {telegramDelivery.last_error}
                            </p>
                        )}
                        <div className={'mt-4 flex flex-wrap gap-2'}>
                            <button
                                type={'button'}
                                onClick={() => void saveTelegramDelivery()}
                                className={
                                    'border-2 border-orange-500 bg-orange-600 px-4 py-2 text-sm font-bold text-white'
                                }
                            >
                                Simpan Telegram
                            </button>
                            <button
                                type={'button'}
                                onClick={() => void sendBackupNow()}
                                className={'border-2 border-orange-500 px-4 py-2 text-sm font-bold text-orange-300'}
                            >
                                Kirim Sekarang
                            </button>
                        </div>
                    </div>
                </div>
            ) : tab === 'files' ? (
                <div className={'space-y-4'}>
                    <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                        <h3 className={'mb-4 text-sm font-bold text-orange-300'}>Riwayat File dari Backup Vault</h3>
                        {fileHistory.backups.length === 0 ? (
                            <p className={'text-sm text-neutral-500'}>
                                Belum ada backup yang selesai. Buat backup di tab Backup Vault.
                            </p>
                        ) : (
                            <div className={'flex flex-wrap items-end gap-3'}>
                                <label className={'block flex-1'}>
                                    <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Backup</span>
                                    <select
                                        value={selectedBackup}
                                        onChange={(event) => setSelectedBackup(event.target.value)}
                                        className={
                                            'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                        }
                                    >
                                        {fileHistory.backups.map((item) => (
                                            <option key={item.id} value={item.id}>
                                                {item.name} &middot;{' '}
                                                {item.created_at
                                                    ? new Date(item.created_at).toLocaleString('id-ID')
                                                    : '-'}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                                <label className={'block'}>
                                    <span className={'mb-1 block text-xs font-semibold text-orange-200'}>
                                        Filter folder (opsional)
                                    </span>
                                    <input
                                        value={filePrefix}
                                        onChange={(event) => setFilePrefix(event.target.value)}
                                        placeholder={'contoh: config'}
                                        className={
                                            'w-48 border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                        }
                                    />
                                </label>
                                <button
                                    type={'button'}
                                    onClick={() => void loadArchiveFiles()}
                                    className={'border-2 border-orange-500 px-4 py-2 text-xs font-bold text-orange-300'}
                                >
                                    Muat Daftar File
                                </button>
                                <button
                                    type={'button'}
                                    onClick={() => void previewBackup()}
                                    className={
                                        'border-2 border-orange-500 bg-orange-600 px-4 py-2 text-xs font-bold text-white'
                                    }
                                >
                                    Pratinjau Restore
                                </button>
                            </div>
                        )}
                        {backupPreview && (
                            <div className={'mt-4 border-2 border-orange-500 bg-neutral-900 p-4'}>
                                <div className={'flex flex-wrap items-center justify-between gap-2'}>
                                    <p className={'text-xs font-bold text-orange-300'}>
                                        Pratinjau {backupPreview.backup.name} &middot; {backupPreview.total} file
                                    </p>
                                    <button
                                        type={'button'}
                                        onClick={() => setBackupPreview(null)}
                                        className={'text-xs text-neutral-400'}
                                    >
                                        Tutup
                                    </button>
                                </div>
                                <p className={'mt-1 text-[11px] text-neutral-500'}>{backupPreview.note}</p>
                                {backupPreview.truncated && (
                                    <p className={'mt-1 text-[11px] text-yellow-300'}>
                                        Daftar dipotong. Gunakan filter folder untuk menyempitkan.
                                    </p>
                                )}
                                <div className={'mt-3 max-h-56 overflow-y-auto border border-orange-500/30'}>
                                    {backupPreview.files.map((item) => (
                                        <button
                                            key={item.path}
                                            type={'button'}
                                            onClick={() => {
                                                setRestorePath(item.path);
                                                setRestoreTarget(item.path);
                                            }}
                                            className={
                                                'flex w-full justify-between gap-4 border-b border-orange-500/20 px-3 py-2 text-left text-xs text-neutral-200 hover:bg-orange-500/10'
                                            }
                                        >
                                            <span className={'truncate'}>{item.path}</span>
                                            <span className={'shrink-0 text-neutral-500'}>
                                                {formatBytes(item.size)}
                                            </span>
                                        </button>
                                    ))}
                                </div>
                                <p className={'mt-2 text-[11px] text-neutral-500'}>
                                    Klik file untuk mengisi path pemulihan di bawah.
                                </p>
                            </div>
                        )}
                        {archiveFiles.length > 0 && (
                            <div className={'mt-4 max-h-64 overflow-y-auto border border-orange-500/30'}>
                                {archiveFiles.map((item) => (
                                    <button
                                        key={item.path}
                                        type={'button'}
                                        onClick={() => {
                                            setRestorePath(item.path);
                                            setRestoreTarget(item.path);
                                        }}
                                        className={
                                            'flex w-full justify-between gap-4 border-b border-orange-500/20 px-3 py-2 text-left text-xs text-neutral-200 hover:bg-orange-500/10'
                                        }
                                    >
                                        <span className={'truncate'}>{item.path}</span>
                                        <span className={'shrink-0 text-neutral-500'}>{formatBytes(item.size)}</span>
                                    </button>
                                ))}
                            </div>
                        )}
                        {archiveFiles.length === 0 && selectedBackup && (
                            <p className={'mt-3 text-xs text-neutral-500'}>
                                Klik &ldquo;Muat Daftar File&rdquo; untuk melihat isi backup.
                            </p>
                        )}
                    </div>

                    <div className={'grid gap-4 lg:grid-cols-2'}>
                        <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                            <h3 className={'mb-4 text-sm font-bold text-orange-300'}>Pulihkan Satu File</h3>
                            <form onSubmit={restoreSelectedFile} className={'space-y-3'}>
                                <label className={'block'}>
                                    <span className={'mb-1 block text-xs font-semibold text-orange-200'}>
                                        Path di dalam backup
                                    </span>
                                    <input
                                        value={restorePath}
                                        onChange={(event) => setRestorePath(event.target.value)}
                                        className={
                                            'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                        }
                                        required
                                    />
                                </label>
                                <label className={'block'}>
                                    <span className={'mb-1 block text-xs font-semibold text-orange-200'}>
                                        Tujuan di server (opsional)
                                    </span>
                                    <input
                                        value={restoreTarget}
                                        onChange={(event) => setRestoreTarget(event.target.value)}
                                        placeholder={'Sama seperti path'}
                                        className={
                                            'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                        }
                                    />
                                </label>
                                <button
                                    type={'submit'}
                                    className={
                                        'border-2 border-orange-500 bg-orange-500 px-4 py-2 text-xs font-bold text-white'
                                    }
                                >
                                    Pulihkan File
                                </button>
                                <p className={'text-xs text-neutral-500'}>
                                    Maksimal 10 MB per file. File teks/konfigurasi didukung penuh; untuk file biner
                                    gunakan restore penuh.
                                </p>
                            </form>
                        </div>
                        <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                            <h3 className={'mb-4 text-sm font-bold text-orange-300'}>Ekstrak Arsip di Server</h3>
                            <form onSubmit={decompressSelected} className={'space-y-3'}>
                                <label className={'block'}>
                                    <span className={'mb-1 block text-xs font-semibold text-orange-200'}>
                                        Folder arsip
                                    </span>
                                    <input
                                        value={decompressRoot}
                                        onChange={(event) => setDecompressRoot(event.target.value)}
                                        className={
                                            'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                        }
                                        required
                                    />
                                </label>
                                <label className={'block'}>
                                    <span className={'mb-1 block text-xs font-semibold text-orange-200'}>
                                        Nama file arsip
                                    </span>
                                    <input
                                        value={decompressFile}
                                        onChange={(event) => setDecompressFile(event.target.value)}
                                        placeholder={'backup.zip'}
                                        className={
                                            'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                        }
                                        required
                                    />
                                </label>
                                <button
                                    type={'submit'}
                                    className={'border-2 border-orange-500 px-4 py-2 text-xs font-bold text-orange-300'}
                                >
                                    Ekstrak
                                </button>
                                <p className={'text-xs text-neutral-500'}>
                                    Menggunakan API node /files/decompress untuk arsip yang sudah diunggah ke File
                                    Manager.
                                </p>
                            </form>
                        </div>
                    </div>

                    <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                        <h3 className={'mb-4 text-sm font-bold text-orange-300'}>Aktivitas Pemulihan Terbaru</h3>
                        {fileHistory.restores.length === 0 ? (
                            <p className={'text-sm text-neutral-500'}>Belum ada pemulihan file.</p>
                        ) : (
                            <div className={'space-y-2'}>
                                {fileHistory.restores.map((item) => (
                                    <div
                                        key={item.id}
                                        className={
                                            'flex flex-wrap justify-between gap-2 border border-orange-500/30 px-3 py-2 text-xs'
                                        }
                                    >
                                        <span className={'text-neutral-200'}>
                                            {item.action} &middot; {item.path}
                                        </span>
                                        <span className={'text-neutral-500'}>
                                            {item.created_at ? new Date(item.created_at).toLocaleString('id-ID') : '-'}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            ) : tab === 'bandwidth' ? (
                <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                    <div className={'mb-4 flex flex-wrap items-center justify-between gap-4'}>
                        <h3 className={'text-sm font-bold text-orange-300'}>Meteran Bandwidth</h3>
                        <button
                            type={'button'}
                            onClick={() => void refreshBandwidth()}
                            className={'border-2 border-orange-500 px-4 py-2 text-xs font-bold text-orange-300'}
                        >
                            Sinkronkan
                        </button>
                    </div>
                    {!bandwidth ? (
                        <p className={'text-sm text-neutral-500'}>Meteran bandwidth belum tersedia.</p>
                    ) : (
                        <>
                            <div className={'mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4'}>
                                <div>
                                    <p className={'text-xs text-neutral-500'}>Terpakai</p>
                                    <p className={'mt-1 text-sm font-bold text-neutral-100'}>
                                        {formatBytes(bandwidth.used_bytes)}
                                    </p>
                                </div>
                                <div>
                                    <p className={'text-xs text-neutral-500'}>Kuota</p>
                                    <p className={'mt-1 text-sm font-bold text-neutral-100'}>
                                        {formatBytes(bandwidth.limit_bytes)}
                                    </p>
                                </div>
                                <div>
                                    <p className={'text-xs text-neutral-500'}>Sisa</p>
                                    <p className={'mt-1 text-sm font-bold text-neutral-100'}>
                                        {formatBytes(bandwidth.remaining_bytes)}
                                    </p>
                                </div>
                                <div>
                                    <p className={'text-xs text-neutral-500'}>Penggunaan</p>
                                    <p className={'mt-1 text-sm font-bold text-orange-300'}>
                                        {bandwidth.percent === null ? '-' : `${bandwidth.percent}%`}
                                    </p>
                                </div>
                            </div>
                            <div className={'mb-4 h-2 bg-neutral-900'}>
                                <div
                                    className={'h-2 bg-orange-500'}
                                    style={{ width: `${Math.max(0, Math.min(100, bandwidth.percent ?? 0))}%` }}
                                />
                            </div>
                            <p className={'mb-4 text-xs text-neutral-500'}>
                                Kuota dihitung ulang otomatis setiap bulan
                                {bandwidth.reset_at
                                    ? ` (${new Date(bandwidth.reset_at).toLocaleDateString('id-ID')})`
                                    : ''}
                                .
                            </p>
                            <form
                                onSubmit={topupBandwidth}
                                className={'flex flex-wrap items-end gap-3 border-t border-orange-500/30 pt-4'}
                            >
                                <label className={'block'}>
                                    <span className={'mb-1 block text-xs font-semibold text-orange-200'}>
                                        Tambah kuota (GB)
                                    </span>
                                    <input
                                        type={'number'}
                                        min={1}
                                        max={100}
                                        step={1}
                                        value={bandwidthGb}
                                        onChange={(event) => setBandwidthGb(event.target.value)}
                                        className={
                                            'w-40 border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                        }
                                        required
                                    />
                                </label>
                                <button
                                    type={'submit'}
                                    className={
                                        'border-2 border-orange-500 bg-orange-500 px-4 py-2 text-xs font-bold text-white'
                                    }
                                >
                                    Top Up
                                </button>
                                <p className={'w-full text-xs text-neutral-500'}>
                                    Rp {Number(bandwidth.price_per_gb).toLocaleString('id-ID')} per GB, dibiayai dari
                                    saldo. Batas belanja bulanan tetap berlaku.
                                </p>
                            </form>
                        </>
                    )}
                </div>
            ) : tab === 'health' ? (
                <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                    <div className={'mb-4 flex flex-wrap items-center justify-between gap-4'}>
                        <h3 className={'text-sm font-bold text-orange-300'}>Health Score</h3>
                        <button
                            type={'button'}
                            onClick={() => void refreshHealth()}
                            className={'border-2 border-orange-500 px-4 py-2 text-xs font-bold text-orange-300'}
                        >
                            Hitung Ulang
                        </button>
                    </div>
                    {!health ? (
                        <p className={'text-sm text-neutral-500'}>Health Score belum tersedia.</p>
                    ) : (
                        <>
                            <div className={'mb-5 flex items-end gap-3'}>
                                <span className={'text-5xl font-black text-orange-400'}>{health.score}</span>
                                <span className={'mb-2 text-sm text-neutral-400'}>/ 100</span>
                            </div>
                            <p className={'mb-4 text-xs text-neutral-500'}>
                                Diperiksa{' '}
                                {health.checked_at ? new Date(health.checked_at).toLocaleString('id-ID') : '-'}
                            </p>
                            <div className={'space-y-3'}>
                                {Object.entries(health.details).map(([key, value]) => (
                                    <div key={key} className={'border border-orange-500/30 p-3'}>
                                        <div className={'flex items-center justify-between text-sm'}>
                                            <span className={'font-semibold text-neutral-100'}>{key}</span>
                                            <span className={'font-bold text-orange-300'}>{value.score}</span>
                                        </div>
                                        <div className={'mt-2 h-2 bg-neutral-900'}>
                                            <div
                                                className={'h-2 bg-orange-500'}
                                                style={{ width: `${Math.max(0, Math.min(100, value.score))}%` }}
                                            />
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </>
                    )}
                </div>
            ) : tab === 'jadwal' ? (
                <div className={'space-y-5'}>
                    <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                        <h3 className={'mb-4 text-sm font-bold text-orange-300'}>Jadwal ON/OFF Server</h3>
                        <p className={'mb-4 text-xs text-neutral-400'}>
                            Matikan atau suspend server otomatis pada jam tertentu. Kosongkan hari untuk setiap hari.
                        </p>
                        <div className={'mb-4 grid gap-3 md:grid-cols-2'}>
                            <label className={'block'}>
                                <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Server</span>
                                <select
                                    value={newSchedule.server_id}
                                    onChange={(event) =>
                                        setNewSchedule({ ...newSchedule, server_id: Number(event.target.value) })
                                    }
                                    className={
                                        'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                    }
                                >
                                    <option value={0}>Pilih server</option>
                                    {powerServers.map((server) => (
                                        <option key={server.id} value={server.id}>
                                            {server.name}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label className={'block'}>
                                <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Nama jadwal</span>
                                <input
                                    type={'text'}
                                    maxLength={120}
                                    value={newSchedule.name}
                                    onChange={(event) => setNewSchedule({ ...newSchedule, name: event.target.value })}
                                    className={
                                        'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                    }
                                />
                            </label>
                            <label className={'block'}>
                                <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Mulai</span>
                                <input
                                    type={'time'}
                                    value={newSchedule.start_time}
                                    onChange={(event) =>
                                        setNewSchedule({ ...newSchedule, start_time: event.target.value })
                                    }
                                    className={
                                        'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                    }
                                />
                            </label>
                            <label className={'block'}>
                                <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Selesai</span>
                                <input
                                    type={'time'}
                                    value={newSchedule.end_time}
                                    onChange={(event) =>
                                        setNewSchedule({ ...newSchedule, end_time: event.target.value })
                                    }
                                    className={
                                        'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                    }
                                />
                            </label>
                        </div>
                        <div className={'mb-4'}>
                            <span className={'mb-2 block text-xs font-semibold text-orange-200'}>Hari aktif</span>
                            <div className={'flex flex-wrap gap-2'}>
                                {['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'].map((label, day) => (
                                    <label
                                        key={label}
                                        className={
                                            'flex items-center gap-1 border border-orange-500/40 px-2 py-1 text-xs text-neutral-200'
                                        }
                                    >
                                        <input
                                            type={'checkbox'}
                                            checked={newSchedule.days.includes(day)}
                                            onChange={() => toggleDay(day)}
                                        />
                                        {label}
                                    </label>
                                ))}
                            </div>
                        </div>
                        <label className={'mb-4 block'}>
                            <span className={'mb-1 block text-xs font-semibold text-orange-200'}>Tindakan</span>
                            <select
                                value={newSchedule.action}
                                onChange={(event) =>
                                    setNewSchedule({
                                        ...newSchedule,
                                        action: event.target.value as 'power' | 'suspend',
                                    })
                                }
                                className={
                                    'w-full border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                }
                            >
                                <option value={'power'}>Stop / start container</option>
                                <option value={'suspend'}>Suspend / unsuspend akses</option>
                            </select>
                        </label>
                        <button
                            type={'button'}
                            onClick={() => void saveSchedule()}
                            className={
                                'border-2 border-orange-500 bg-orange-600 px-4 py-2 text-sm font-bold text-white'
                            }
                        >
                            Simpan Jadwal
                        </button>
                        {powerSchedules.length === 0 ? (
                            <p className={'mt-4 text-sm text-neutral-500'}>Belum ada jadwal.</p>
                        ) : (
                            <ul className={'mt-4 space-y-3'}>
                                {powerSchedules.map((schedule) => (
                                    <li
                                        key={schedule.id}
                                        className={
                                            'flex flex-wrap items-center justify-between gap-3 border border-orange-500/30 p-3'
                                        }
                                    >
                                        <div>
                                            <p className={'text-sm font-semibold text-neutral-100'}>
                                                {schedule.name} &middot; {schedule.server_name}
                                            </p>
                                            <p className={'text-xs text-neutral-500'}>
                                                {schedule.start_time} - {schedule.end_time} &middot; {schedule.action}{' '}
                                                &middot; {schedule.state}
                                            </p>
                                            {schedule.last_error && (
                                                <p className={'text-xs text-orange-300'}>{schedule.last_error}</p>
                                            )}
                                        </div>
                                        <button
                                            type={'button'}
                                            onClick={() => void removeSchedule(schedule)}
                                            className={'text-xs text-orange-300'}
                                        >
                                            Hapus
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>

                    <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                        <h3 className={'mb-4 text-sm font-bold text-orange-300'}>Mode Ujian</h3>
                        <p className={'mb-4 text-xs text-neutral-400'}>
                            Semua server kamu disuspend sementara, lalu dinyalakan kembali otomatis setelah waktu habis.
                        </p>
                        {exam.active ? (
                            <div className={'space-y-3'}>
                                <p className={'text-sm text-neutral-200'}>
                                    Aktif sampai {exam.ends_at ? new Date(exam.ends_at).toLocaleString('id-ID') : '-'}{' '}
                                    &middot; {exam.servers} server tersuspend.
                                </p>
                                <button
                                    type={'button'}
                                    onClick={() => void deactivateExamMode()}
                                    className={'border-2 border-orange-500 px-4 py-2 text-sm font-bold text-orange-300'}
                                >
                                    Akhiri Sekarang
                                </button>
                            </div>
                        ) : (
                            <div className={'flex flex-wrap items-end gap-3'}>
                                <label className={'block'}>
                                    <span className={'mb-1 block text-xs font-semibold text-orange-200'}>
                                        Durasi (jam)
                                    </span>
                                    <input
                                        type={'number'}
                                        min={1}
                                        max={24}
                                        value={examHours}
                                        onChange={(event) => setExamHours(Number(event.target.value))}
                                        className={
                                            'w-28 border-2 border-orange-900 bg-black px-3 py-2 text-sm text-neutral-100'
                                        }
                                    />
                                </label>
                                <button
                                    type={'button'}
                                    onClick={() => void activateExamMode()}
                                    className={
                                        'border-2 border-orange-500 bg-orange-600 px-4 py-2 text-sm font-bold text-white'
                                    }
                                >
                                    Aktifkan Mode Ujian
                                </button>
                            </div>
                        )}
                    </div>
                </div>
            ) : (
                <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                    <div className={'mb-4 flex items-center justify-between gap-4'}>
                        <h3 className={'text-sm font-bold text-orange-300'}>Server Staging</h3>
                        <button
                            type={'button'}
                            onClick={() => void createClone()}
                            className={
                                'border-2 border-orange-500 bg-orange-600 px-4 py-2 text-xs font-bold text-white'
                            }
                        >
                            Buat Staging
                        </button>
                    </div>
                    {clones.length === 0 ? (
                        <p className={'text-sm text-neutral-500'}>Belum ada staging.</p>
                    ) : (
                        <ul className={'space-y-3'}>
                            {clones.map((clone) => (
                                <li
                                    key={clone.id}
                                    className={
                                        'flex flex-wrap items-center justify-between gap-3 border border-orange-500/30 p-3'
                                    }
                                >
                                    <div>
                                        <p className={'text-sm font-semibold text-neutral-100'}>
                                            #{clone.id} &middot; {clone.status}
                                        </p>
                                        <p className={'text-xs text-neutral-500'}>
                                            {clone.domain || 'Subdomain belum tersedia'}
                                        </p>
                                    </div>
                                    <div className={'flex gap-3 text-xs text-orange-300'}>
                                        {clone.status === 'active' && (
                                            <button type={'button'} onClick={() => void promoteClone(clone)}>
                                                Promosikan
                                            </button>
                                        )}
                                        <button type={'button'} onClick={() => void destroyClone(clone)}>
                                            Hapus
                                        </button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            )}
        </ServerContentBlock>
    );
};

export default FazzToolsContainer;
