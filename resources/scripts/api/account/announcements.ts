import useSWR, { ConfigInterface } from 'swr';
import { AxiosError } from 'axios';
import http from '@/api/http';

export type AnnouncementType = 'info' | 'warning' | 'success' | 'danger';

export interface Announcement {
    id: number;
    title: string;
    body: string;
    type: AnnouncementType;
    startsAt: string | null;
    endsAt: string | null;
    createdAt: string;
}

interface RawAnnouncement {
    id: number;
    title: string;
    body: string;
    type?: string;
    starts_at?: string | null;
    ends_at?: string | null;
    created_at?: string | null;
}

const toAnnouncement = (raw: RawAnnouncement): Announcement => ({
    id: Number(raw.id),
    title: String(raw.title || ''),
    body: String(raw.body || ''),
    type: (raw.type || 'info') as AnnouncementType,
    startsAt: raw.starts_at || null,
    endsAt: raw.ends_at || null,
    createdAt: raw.created_at || new Date().toISOString(),
});

export const getAnnouncements = async (): Promise<Announcement[]> => {
    const { data } = await http.get('/api/client/announcements');

    return (Array.isArray(data?.data) ? data.data : []).map((entry: RawAnnouncement) => toAnnouncement(entry));
};

export const useAnnouncements = (config?: ConfigInterface<Announcement[], AxiosError>) =>
    useSWR<Announcement[], AxiosError>('announcements', getAnnouncements, {
        revalidateOnMount: true,
        revalidateOnFocus: false,
        ...(config || {}),
    });

export default useAnnouncements;
