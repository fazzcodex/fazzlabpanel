import useSWR, { ConfigInterface } from 'swr';
import { AxiosError } from 'axios';
import http from '@/api/http';
import { useUserSWRKey } from '@/plugins/useSWRKey';

export interface AccountSession {
    id: string;
    ipAddress: string | null;
    userAgent: string | null;
    lastActivity: number;
    deviceLabel: string;
    isCurrent: boolean;
}

interface RawAccountSession {
    id?: string;
    ip_address?: string | null;
    user_agent?: string | null;
    last_activity?: number;
    device_label?: string;
    is_current?: boolean;
}

const toSession = (raw: RawAccountSession): AccountSession => ({
    id: String(raw.id || ''),
    ipAddress: raw.ip_address || null,
    userAgent: raw.user_agent || null,
    lastActivity: Number(raw.last_activity || 0),
    deviceLabel: raw.device_label || 'Perangkat tidak dikenal',
    isCurrent: Boolean(raw.is_current),
});

export const getSessions = async (): Promise<AccountSession[]> => {
    const { data } = await http.get('/api/client/account/sessions');

    return (Array.isArray(data?.data) ? data.data : []).map((entry: RawAccountSession) => toSession(entry));
};

export const useSessions = (config?: ConfigInterface<AccountSession[], AxiosError>) => {
    const key = useUserSWRKey(['account', 'sessions']);

    return useSWR<AccountSession[], AxiosError>(key, getSessions, {
        revalidateOnMount: true,
        revalidateOnFocus: false,
        ...(config || {}),
    });
};

export const revokeSession = async (id: string): Promise<void> => {
    await http.delete(`/api/client/account/sessions/${encodeURIComponent(id)}`);
};

export const revokeAllSessions = async (): Promise<number> => {
    const { data } = await http.delete('/api/client/account/sessions');

    return Number(data?.data?.deleted || 0);
};

/**
 * Endpoint 2FA bawaan menghasilkan kode pemulihan baru ketika 2FA sudah aktif.
 * Permintaan ini tetap memerlukan kata sandi dan kode 2FA yang masih berlaku.
 */
export const regenerateRecoveryTokens = async (code: string, password: string): Promise<string[]> => {
    const { data } = await http.post('/api/client/account/two-factor', { code, password });
    const tokens = data?.attributes?.tokens;

    return Array.isArray(tokens) ? tokens.map((token: unknown) => String(token)) : [];
};
