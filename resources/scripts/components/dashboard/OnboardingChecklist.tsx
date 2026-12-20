import React from 'react';
import { Link } from 'react-router-dom';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faCheck } from '@fortawesome/free-solid-svg-icons';
import { useDashboardOverview } from '@/api/account/dashboardOverview';

interface ChecklistItem {
    id: string;
    label: string;
    hint: string;
    to: string;
    done: boolean;
}

export default () => {
    const { data: overview } = useDashboardOverview();
    const twoFactorEnabled = useStoreState((state: ApplicationStore) => state.user.data?.useTotp ?? false);

    const firstServer = overview?.servers[0]?.server;
    const serverPath = (suffix: string) => (firstServer ? `/server/${firstServer.id}${suffix}` : '/');

    const items: ChecklistItem[] = [
        {
            id: 'two-factor',
            label: 'Aktifkan 2FA',
            hint: 'Amankan akun kamu dengan verifikasi dua langkah.',
            to: '/account',
            done: twoFactorEnabled,
        },
        {
            id: 'first-server',
            label: 'Buat server pertama',
            hint: 'Mulai hosting aplikasi atau game pertamamu.',
            to: '/',
            done: (overview?.totalServers || 0) > 0,
        },
        {
            id: 'domain',
            label: 'Pasang domain',
            hint: 'Hubungkan domain sendiri atau buat subdomain otomatis.',
            to: serverPath('/domains'),
            done: !!overview?.activeWebsite,
        },
        {
            id: 'backup',
            label: 'Backup pertama',
            hint: 'Simpan salinan data server sebelum ada perubahan penting.',
            to: serverPath('/backups'),
            done: !!overview?.hasBackup,
        },
    ];

    const completed = items.filter((item) => item.done).length;
    const progress = (completed / items.length) * 100;

    return (
        <section
            className={'rounded-lg border border-cyan-500/30 bg-gray-800 p-4 shadow-lg'}
            aria-label={'Panduan awal'}
        >
            <div className={'flex items-center justify-between gap-2'}>
                <h3 className={'font-header text-sm font-medium text-gray-50'}>Panduan Memulai</h3>
                <span className={'text-xs text-cyan-300'}>{completed}/4 selesai</span>
            </div>

            <div className={'mt-3 h-2 w-full overflow-hidden rounded-full bg-gray-700'}>
                <div
                    className={'h-full rounded-full bg-cyan-500 transition-all duration-250'}
                    style={{ width: `${progress}%` }}
                />
            </div>

            <div className={'mt-4 space-y-2'}>
                {items.map((item, index) => {
                    const content = (
                        <div className={'flex items-start gap-3'}>
                            <span
                                className={
                                    item.done
                                        ? 'mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full ' +
                                          'border border-cyan-500/40 bg-cyan-500/10 text-cyan-300'
                                        : 'mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full ' +
                                          'border border-gray-500 text-xs text-gray-300'
                                }
                            >
                                {item.done ? <FontAwesomeIcon icon={faCheck} /> : index + 1}
                            </span>
                            <span className={'min-w-0 flex-1'}>
                                <span className={'block text-sm text-gray-50'}>{item.label}</span>
                                <span className={'mt-0.5 block text-xs text-gray-400'}>{item.hint}</span>
                            </span>
                            {!item.done && <FontAwesomeIcon icon={faArrowRight} className={'mt-1 text-cyan-400'} />}
                        </div>
                    );

                    return item.done ? (
                        <div
                            key={item.id}
                            className={'rounded-lg border border-gray-600 bg-gray-700/40 px-3 py-2 opacity-80'}
                        >
                            {content}
                        </div>
                    ) : (
                        <Link
                            key={item.id}
                            to={item.to}
                            className={
                                'block rounded-lg border border-cyan-500/30 bg-gray-700/40 px-3 py-2 ' +
                                'transition-colors hover:border-cyan-500 hover:bg-cyan-500/10'
                            }
                        >
                            {content}
                        </Link>
                    );
                })}
            </div>
        </section>
    );
};
