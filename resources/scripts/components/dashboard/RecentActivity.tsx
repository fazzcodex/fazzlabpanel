import React from 'react';
import { Link } from 'react-router-dom';
import { format } from 'date-fns';
import { ActivityLog } from '@definitions/user';
import { ActivityLogFilters, useActivityLogs } from '@/api/account/activity';

const EVENT_LABELS: Record<string, string> = {
    'auth.success': 'Berhasil masuk',
    'auth.fail': 'Gagal masuk',
    'auth.password-reset': 'Kata sandi direset',
    'auth.reset-password': 'Permintaan reset kata sandi',
    'auth.checkpoint': 'Verifikasi dua langkah diminta',
    'auth.token': 'Verifikasi dua langkah selesai',
    'auth.recovery-token': 'Token pemulihan 2FA digunakan',
    'user.account.password-changed': 'Kata sandi diubah',
    'user.account.email-changed': 'Alamat email diubah',
    'user.two-factor.create': '2FA diaktifkan',
    'user.two-factor.delete': '2FA dinonaktifkan',
    'user.api-key.create': 'Kunci API dibuat',
    'user.api-key.delete': 'Kunci API dihapus',
    'user.ssh-key.create': 'Kunci SSH ditambahkan',
    'user.ssh-key.delete': 'Kunci SSH dihapus',
    'server.power.start': 'Server dinyalakan',
    'server.power.stop': 'Server dimatikan',
    'server.power.restart': 'Server di-restart',
    'server.power.kill': 'Proses server dihentikan paksa',
    'server.backup.start': 'Backup dimulai',
    'server.backup.complete': 'Backup selesai',
    'server.backup.delete': 'Backup dihapus',
    'server.backup.restore': 'Backup dipulihkan',
    'server.file.write': 'File diubah',
    'server.file.upload': 'File diunggah',
    'server.file.delete_one': 'File dihapus',
    'server.file.rename_one': 'File diganti nama',
    'server.database.create': 'Database dibuat',
    'server.database.delete': 'Database dihapus',
    'server.subuser.create': 'Pengguna server ditambahkan',
    'server.subuser.delete': 'Pengguna server dihapus',
    'server.settings.rename': 'Server diganti nama',
    'server.reinstall': 'Server dipasang ulang',
};

const labelForEvent = (event: string): string =>
    EVENT_LABELS[event] ||
    event
        .replace(/[:._]/g, ' ')
        .replace(/\b\w/g, (character) => character.toUpperCase());

const linkForActivity = (activity: ActivityLog): string =>
    activity.event.startsWith('user:') ? '/account' : '/account/activity';

const filters: ActivityLogFilters = { page: 1, sorts: { timestamp: -1 } };

export default () => {
    const { data, isValidating } = useActivityLogs(filters, {
        revalidateOnMount: true,
        revalidateOnFocus: false,
    });

    const activities = (data?.items || []).slice(0, 5);

    return (
        <section
            className={'rounded-lg border border-cyan-500/30 bg-gray-800 p-4 shadow-lg'}
            aria-label={'Aktivitas terbaru'}
        >
            <div className={'flex items-center justify-between gap-2'}>
                <h3 className={'font-header text-sm font-medium text-gray-50'}>Aktivitas Terbaru</h3>
                <Link to={'/account/activity'} className={'text-xs text-cyan-400 hover:underline'}>
                    Lihat semua
                </Link>
            </div>

            {!data && isValidating ? (
                <p className={'mt-4 text-sm text-gray-400'}>Memuat aktivitas...</p>
            ) : activities.length === 0 ? (
                <p className={'mt-4 text-sm text-gray-400'}>
                    {data ? 'Belum ada aktivitas.' : 'Aktivitas tidak tersedia.'}
                </p>
            ) : (
                <ul className={'mt-3 divide-y divide-gray-700'}>
                    {activities.map((activity) => (
                        <li key={activity.id}>
                            <Link
                                to={linkForActivity(activity)}
                                className={
                                    'flex items-start justify-between gap-3 py-3 transition-colors hover:text-cyan-300'
                                }
                            >
                                <span className={'min-w-0'}>
                                    <span className={'block text-sm text-gray-50'}>
                                        {labelForEvent(activity.event)}
                                    </span>
                                    <span className={'mt-0.5 block text-xs text-gray-400'}>
                                        {activity.relationships.actor?.username || 'Sistem'}
                                    </span>
                                </span>
                                <span className={'shrink-0 text-xs text-gray-500'}>
                                    {format(activity.timestamp, 'dd/MM/yyyy HH:mm')}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
};
