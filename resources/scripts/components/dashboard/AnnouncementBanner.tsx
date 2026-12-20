import React, { useMemo, useState } from 'react';
import { format } from 'date-fns';
import { Announcement, AnnouncementType, useAnnouncements } from '@/api/account/announcements';

const STORAGE_KEY = 'pterodactyl:announcements:dismissed';

const toneClasses: Record<AnnouncementType, string> = {
    info: 'text-cyan-300',
    warning: 'text-orange-300',
    success: 'text-green-300',
    danger: 'text-red-300',
};

const typeLabels: Record<AnnouncementType, string> = {
    info: 'Informasi',
    warning: 'Peringatan',
    success: 'Berhasil',
    danger: 'Penting',
};

const readDismissed = (): number[] => {
    try {
        const parsed = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');

        return Array.isArray(parsed) ? parsed.map(Number).filter(Number.isFinite) : [];
    } catch (error) {
        return [];
    }
};

const formatDate = (value: string | null): string | null => {
    if (!value) return null;

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return null;

    return format(date, 'd MMM yyyy HH:mm');
};

const windowLabel = (announcement: Announcement): string | null => {
    const start = formatDate(announcement.startsAt);
    const end = formatDate(announcement.endsAt);

    if (start && end) return `Berlaku ${start} sampai ${end}`;
    if (start) return `Mulai ${start}`;
    if (end) return `Berlaku sampai ${end}`;

    return null;
};

export default () => {
    const { data: announcements = [] } = useAnnouncements();
    const [dismissed, setDismissed] = useState<number[]>(readDismissed);

    const visible = useMemo(
        () => announcements.filter((announcement) => !dismissed.includes(announcement.id)),
        [announcements, dismissed]
    );

    const dismiss = (id: number) => {
        const next = [...dismissed, id];
        setDismissed(next);

        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
        } catch (error) {
            // Penyimpanan lokal mungkin dinonaktifkan; cukup sembunyikan untuk sesi ini.
        }
    };

    if (visible.length === 0) return null;

    return (
        <div className={'mb-6 space-y-3'} aria-label={'Pengumuman'}>
            {visible.map((announcement) => {
                const type: AnnouncementType = toneClasses[announcement.type] ? announcement.type : 'info';
                const period = windowLabel(announcement);

                return (
                    <section
                        key={announcement.id}
                        className={
                            'relative rounded-lg border border-cyan-500/30 border-l-4 border-l-cyan-500 ' +
                            'bg-cyan-500/10 p-4 pr-10 shadow-lg'
                        }
                    >
                        <div className={'flex flex-wrap items-center gap-2'}>
                            <span
                                className={
                                    'rounded-full border border-cyan-500/40 bg-cyan-500/20 px-2 py-0.5 ' +
                                    'text-xs font-semibold uppercase tracking-wide text-cyan-300'
                                }
                            >
                                {typeLabels[type]}
                            </span>
                            <h2 className={'font-header text-sm font-semibold text-gray-50'}>{announcement.title}</h2>
                        </div>
                        <p className={`mt-2 whitespace-pre-wrap text-sm ${toneClasses[type]}`}>{announcement.body}</p>
                        {period && <p className={'mt-2 text-xs text-gray-400'}>{period}</p>}
                        <button
                            type={'button'}
                            aria-label={'Tutup pengumuman'}
                            title={'Tutup pengumuman'}
                            onClick={() => dismiss(announcement.id)}
                            className={
                                'absolute right-3 top-3 rounded p-1 text-cyan-400 transition-colors ' +
                                'hover:bg-cyan-500/20 hover:text-cyan-200'
                            }
                        >
                            <svg
                                xmlns={'http://www.w3.org/2000/svg'}
                                className={'h-4 w-4'}
                                fill={'none'}
                                viewBox={'0 0 24 24'}
                                stroke={'currentColor'}
                                strokeWidth={2}
                            >
                                <path strokeLinecap={'round'} strokeLinejoin={'round'} d={'M6 18L18 6M6 6l12 12'} />
                            </svg>
                        </button>
                    </section>
                );
            })}
        </div>
    );
};
