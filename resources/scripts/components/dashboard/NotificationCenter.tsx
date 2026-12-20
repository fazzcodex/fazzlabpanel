import React, { useEffect, useMemo, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { IconDefinition } from '@fortawesome/fontawesome-svg-core';
import {
    faBell,
    faExclamationTriangle,
    faGlobe,
    faPowerOff,
    faShieldAlt,
    faWrench,
} from '@fortawesome/free-solid-svg-icons';
import { useDashboardOverview } from '@/api/account/dashboardOverview';

interface Notification {
    id: string;
    title: string;
    description: string;
    to: string;
    icon: IconDefinition;
    tone: 'red' | 'yellow' | 'cyan';
}

const toneClasses: Record<Notification['tone'], string> = {
    red: 'border-red-500/30 bg-red-500/10 text-red-300',
    yellow: 'border-yellow-500/30 bg-yellow-500/10 text-yellow-300',
    cyan: 'border-cyan-500/30 bg-cyan-500/10 text-cyan-300',
};

export default () => {
    const { data: overview } = useDashboardOverview();
    const twoFactorEnabled = useStoreState((state: ApplicationStore) => state.user.data?.useTotp ?? false);
    const [open, setOpen] = useState(false);
    const [readIds, setReadIds] = useState<string[]>([]);
    const wrapperRef = useRef<HTMLDivElement>(null);

    const notifications = useMemo(() => {
        const items: Notification[] = [];

        if (overview?.suspendedServers.length) {
            items.push({
                id: 'suspended-servers',
                title: 'Server ditangguhkan',
                description: `${overview.suspendedServers.length} server kamu sedang ditangguhkan.`,
                to: '/',
                icon: faExclamationTriangle,
                tone: 'red',
            });
        }

        if (overview?.offlineServers.length) {
            items.push({
                id: 'offline-servers',
                title: 'Server offline',
                description: `${overview.offlineServers.length} server sedang tidak berjalan.`,
                to: '/',
                icon: faPowerOff,
                tone: 'yellow',
            });
        }

        if (overview?.pendingDomains.length) {
            const pending = overview.pendingDomains[0];
            items.push({
                id: 'pending-domains',
                title: 'Domain menunggu verifikasi',
                description:
                    overview.pendingDomains.length === 1
                        ? `${pending.domain} belum terverifikasi.`
                        : `${pending.domain} dan ${overview.pendingDomains.length - 1} ` +
                          'domain lain belum terverifikasi.',
                to: `/server/${pending.server.id}/domains`,
                icon: faGlobe,
                tone: 'yellow',
            });
        }

        if (!twoFactorEnabled) {
            items.push({
                id: 'two-factor',
                title: 'Aktifkan 2FA',
                description: 'Akun kamu belum dilindungi verifikasi dua langkah.',
                to: '/account',
                icon: faShieldAlt,
                tone: 'cyan',
            });
        }

        if (overview?.maintenanceServers.length) {
            const server = overview.maintenanceServers[0];
            items.push({
                id: 'node-maintenance',
                title: 'Node sedang pemeliharaan',
                description: `${server.name} berada di node yang sedang pemeliharaan.`,
                to: `/server/${server.id}`,
                icon: faWrench,
                tone: 'yellow',
            });
        }

        return items;
    }, [overview, twoFactorEnabled]);

    const unreadCount = notifications.filter((notification) => !readIds.includes(notification.id)).length;

    useEffect(() => {
        if (!open) return;

        const handleOutsideClick = (event: MouseEvent) => {
            if (wrapperRef.current && !wrapperRef.current.contains(event.target as Node)) {
                setOpen(false);
            }
        };

        document.addEventListener('mousedown', handleOutsideClick);
        return () => document.removeEventListener('mousedown', handleOutsideClick);
    }, [open]);

    const toggleDropdown = () => {
        if (!open) {
            setReadIds(notifications.map((notification) => notification.id));
        }
        setOpen(!open);
    };

    return (
        <section
            className={'rounded-lg border border-cyan-500/30 bg-gray-800 p-4 shadow-lg'}
            aria-label={'Pusat notifikasi'}
        >
            <div className={'flex items-start justify-between gap-3'}>
                <div className={'min-w-0'}>
                    <h3 className={'font-header text-sm font-medium text-gray-50'}>Pusat Notifikasi</h3>
                    <p className={'mt-1 text-xs text-gray-400'}>{unreadCount} notifikasi belum dibaca</p>
                </div>
                <div className={'relative'} ref={wrapperRef}>
                    <button
                        type={'button'}
                        aria-label={'Buka notifikasi'}
                        aria-expanded={open}
                        onClick={toggleDropdown}
                        className={
                            'relative rounded-lg border border-cyan-500/30 bg-gray-700/60 p-2 text-cyan-400 ' +
                            'transition-colors hover:bg-cyan-500/10'
                        }
                    >
                        <FontAwesomeIcon icon={faBell} />
                        {unreadCount > 0 && (
                            <span
                                className={
                                    'absolute -right-2 -top-2 flex h-5 w-5 items-center justify-center ' +
                                    'rounded-full bg-cyan-500 px-1 text-xs font-semibold text-gray-900'
                                }
                            >
                                {unreadCount}
                            </span>
                        )}
                    </button>

                    {open && (
                        <div
                            className={
                                'absolute right-0 z-20 mt-2 w-72 overflow-hidden rounded-lg ' +
                                'border border-cyan-500/30 bg-gray-800 shadow-xl sm:w-80'
                            }
                        >
                            <p className={'border-b border-gray-700 px-3 py-2 text-xs text-gray-400'}>Notifikasi</p>
                            {notifications.length === 0 ? (
                                <p className={'px-3 py-6 text-center text-sm text-gray-400'}>Tidak ada notifikasi</p>
                            ) : (
                                <div className={'max-h-80 overflow-y-auto'}>
                                    {notifications.map((notification) => (
                                        <Link
                                            key={notification.id}
                                            to={notification.to}
                                            onClick={() => setOpen(false)}
                                            className={
                                                'flex gap-3 border-b border-gray-700 px-3 py-3 transition-colors ' +
                                                'last:border-0 hover:bg-gray-700/70'
                                            }
                                        >
                                            <span
                                                className={
                                                    'mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center ' +
                                                    `rounded-full border ${toneClasses[notification.tone]}`
                                                }
                                            >
                                                <FontAwesomeIcon icon={notification.icon} />
                                            </span>
                                            <span className={'min-w-0'}>
                                                <span className={'block text-sm text-gray-50'}>
                                                    {notification.title}
                                                </span>
                                                <span className={'mt-0.5 block text-xs text-gray-400'}>
                                                    {notification.description}
                                                </span>
                                            </span>
                                        </Link>
                                    ))}
                                </div>
                            )}
                        </div>
                    )}
                </div>
            </div>
            <p className={'mt-4 text-xs text-gray-400'}>
                Klik ikon lonceng untuk melihat notifikasi yang perlu kamu tindaklanjuti.
            </p>
        </section>
    );
};
