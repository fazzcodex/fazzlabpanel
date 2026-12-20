import React, { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { IconDefinition } from '@fortawesome/fontawesome-svg-core';
import { faArchive, faClock, faCog, faEllipsisH, faFile, faGlobe } from '@fortawesome/free-solid-svg-icons';
import Can from '@/components/elements/Can';

interface Props {
    serverId: string;
}

interface ActionLinkProps {
    to: string;
    icon: IconDefinition;
    label: string;
    onNavigate: () => void;
}

const ActionLink = ({ to, icon, label, onNavigate }: ActionLinkProps) => (
    <Link
        to={to}
        role={'menuitem'}
        onClick={onNavigate}
        className={
            'flex items-center gap-2 rounded px-3 py-2 text-sm text-gray-200 no-underline transition-colors ' +
            'hover:bg-orange-500/10 hover:text-orange-300'
        }
    >
        <FontAwesomeIcon fixedWidth icon={icon} className={'text-orange-400'} />
        <span>{label}</span>
    </Link>
);

const QuickActionsMenu = ({ serverId }: Props) => {
    const [open, setOpen] = useState(false);
    const wrapperRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) return;

        const handleOutsideClick = (event: MouseEvent) => {
            if (wrapperRef.current && !wrapperRef.current.contains(event.target as Node)) {
                setOpen(false);
            }
        };
        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        };

        document.addEventListener('mousedown', handleOutsideClick);
        document.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('mousedown', handleOutsideClick);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [open]);

    const close = () => setOpen(false);

    return (
        <div className={'relative'} ref={wrapperRef}>
            <button
                type={'button'}
                aria-haspopup={'menu'}
                aria-expanded={open}
                aria-label={'Aksi cepat'}
                onClick={() => setOpen(!open)}
                className={
                    'inline-flex items-center rounded border border-cyan-500/30 bg-gray-800 px-3 py-2 ' +
                    'text-xs text-cyan-300 transition-colors hover:border-orange-500/50 ' +
                    'hover:bg-orange-500/10 hover:text-orange-300'
                }
            >
                <FontAwesomeIcon icon={faEllipsisH} />
                <span className={'ml-2 hidden sm:inline'}>Aksi Cepat</span>
            </button>
            {open && (
                <div
                    role={'menu'}
                    aria-label={'Aksi cepat'}
                    className={
                        'absolute right-0 z-30 mt-2 w-48 rounded-lg border border-cyan-500/30 bg-gray-800 p-1 ' +
                        'shadow-xl'
                    }
                >
                    <Can action={'file.*'}>
                        <ActionLink
                            to={`/server/${serverId}/files`}
                            icon={faFile}
                            label={'File Manager'}
                            onNavigate={close}
                        />
                    </Can>
                    <Can action={'backup.*'}>
                        <ActionLink
                            to={`/server/${serverId}/backups`}
                            icon={faArchive}
                            label={'Backup'}
                            onNavigate={close}
                        />
                    </Can>
                    <Can action={'schedule.*'}>
                        <ActionLink
                            to={`/server/${serverId}/schedules`}
                            icon={faClock}
                            label={'Jadwal'}
                            onNavigate={close}
                        />
                    </Can>
                    <Can action={'settings.*'}>
                        <ActionLink
                            to={`/server/${serverId}/settings`}
                            icon={faCog}
                            label={'Pengaturan'}
                            onNavigate={close}
                        />
                    </Can>
                    <Can action={'settings.rename'}>
                        <ActionLink
                            to={`/server/${serverId}/domains`}
                            icon={faGlobe}
                            label={'Domain'}
                            onNavigate={close}
                        />
                    </Can>
                </div>
            )}
        </div>
    );
};

export default QuickActionsMenu;
