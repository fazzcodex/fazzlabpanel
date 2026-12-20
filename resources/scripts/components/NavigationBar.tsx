import * as React from 'react';
import { useEffect, useState } from 'react';
import { Link, NavLink } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import {
    faCompress,
    faCogs,
    faCreditCard,
    faEllipsisH,
    faInbox,
    faLayerGroup,
    faMoon,
    faPalette,
    faReceipt,
    faSignOutAlt,
    faStore,
    faSun,
    faTags,
    faTerminal,
    faTicketAlt,
    faTextHeight,
    faTrophy,
    faWallet,
    faQuestionCircle,
} from '@fortawesome/free-solid-svg-icons';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import SearchContainer from '@/components/dashboard/search/SearchContainer';
import tw, { theme } from 'twin.macro';
import styled from 'styled-components/macro';
import http from '@/api/http';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import Tooltip from '@/components/elements/tooltip/Tooltip';
import NavMenu from '@/components/elements/NavMenu';
import Avatar from '@/components/Avatar';
import useDisplaySettings from '@/plugins/useDisplaySettings';
import { COMMAND_PALETTE_EVENT } from '@/components/elements/CommandPalette';

const RightNavigation = styled.div`
    & > a,
    & > button,
    & > .navigation-link {
        ${tw`flex items-center h-full no-underline text-neutral-300 px-6 cursor-pointer transition-all duration-150`};

        &:active,
        &:hover {
            ${tw`text-neutral-100 bg-black`};
        }

        &:active,
        &:hover,
        &.active {
            box-shadow: inset 0 -2px ${theme`colors.cyan.600`.toString()};
        }
    }
`;

type Theme = 'light' | 'dark';

export default () => {
    const name = useStoreState((state: ApplicationStore) => state.settings.data!.name);
    const rootAdmin = useStoreState((state: ApplicationStore) => state.user.data!.rootAdmin);
    const [isLoggingOut, setIsLoggingOut] = useState(false);
    const [activeTheme, setActiveTheme] = useState<Theme>('dark');
    const { compact, font, toggleCompact, cycleFont } = useDisplaySettings();

    useEffect(() => {
        const stored = localStorage.getItem('fazzlab-theme');
        const initial: Theme = stored === 'light' ? 'light' : 'dark';
        setActiveTheme(initial);
        document.documentElement.dataset.theme = initial;
    }, []);

    const toggleTheme = () => {
        const next: Theme = activeTheme === 'dark' ? 'light' : 'dark';
        setActiveTheme(next);
        localStorage.setItem('fazzlab-theme', next);
        document.documentElement.dataset.theme = next;
    };

    const onTriggerLogout = () => {
        setIsLoggingOut(true);
        http.post('/auth/logout').finally(() => {
            // @ts-expect-error this is valid
            window.location = '/';
        });
    };

    return (
        <div
            className={'sticky top-0 z-40 w-full bg-neutral-900 shadow-md overflow-x-auto border-b border-cyan-500/20'}
        >
            <SpinnerOverlay visible={isLoggingOut} />
            <div className={'mx-auto w-full flex items-center h-[3.5rem] max-w-[1200px]'}>
                <div id={'logo'} className={'flex-1'}>
                    <Link
                        to={'/'}
                        className={
                            'flex items-center gap-2 text-2xl font-header font-medium px-4 no-underline text-neutral-200 hover:text-cyan-300 transition-colors duration-150'
                        }
                    >
                        <img src={'/assets/svgs/fazzlab.svg'} alt={'FazzLab'} className={'h-7 w-auto'} />
                        <span>{name}</span>
                    </Link>
                </div>
                <RightNavigation className={'flex h-full items-center justify-center'}>
                    <SearchContainer />
                    <Tooltip placement={'bottom'} content={'Cari (Ctrl+K)'}>
                        <button
                            aria-label={'Buka pencarian'}
                            onClick={() => window.dispatchEvent(new CustomEvent(COMMAND_PALETTE_EVENT))}
                        >
                            <FontAwesomeIcon icon={faTerminal} />
                        </button>
                    </Tooltip>
                    <Tooltip placement={'bottom'} content={'Beranda'}>
                        <NavLink to={'/'} exact>
                            <FontAwesomeIcon icon={faLayerGroup} />
                        </NavLink>
                    </Tooltip>
                    {rootAdmin && (
                        <Tooltip placement={'bottom'} content={'Admin'}>
                            <a href={'/admin'} rel={'noreferrer'}>
                                <FontAwesomeIcon icon={faCogs} />
                            </a>
                        </Tooltip>
                    )}
                    <Tooltip placement={'bottom'} content={'Akun'}>
                        <NavLink to={'/account'}>
                            <span className={'flex items-center w-5 h-5'}>
                                <Avatar.User />
                            </span>
                        </NavLink>
                    </Tooltip>
                    <NavMenu
                        label={'Lainnya'}
                        icon={faEllipsisH}
                        items={[
                            { label: 'Paket & Harga', icon: faTags, href: '/pricing' },
                            { label: 'Giveaway', icon: faTrophy, href: '/giveaway' },
                            { label: 'Pesanan Saya', icon: faReceipt, href: '/orders' },
                            { label: 'Saldo & Referral', icon: faWallet, href: '/wallet' },
                            { label: 'Metode Bayar', icon: faCreditCard, href: '/payment-methods' },
                            { label: 'Bantuan', icon: faQuestionCircle, href: '/bantuan' },
                            { label: 'Ajukan Server', icon: faInbox, href: '/server-request' },
                            { label: 'Marketplace', icon: faStore, href: '/marketplace' },
                            { label: 'Tiket Dukungan', icon: faTicketAlt, href: '/tickets' },
                        ]}
                    />
                    <NavMenu
                        label={'Tampilan'}
                        icon={faPalette}
                        items={[
                            {
                                label: activeTheme === 'dark' ? 'Mode Terang' : 'Mode Gelap',
                                icon: activeTheme === 'dark' ? faSun : faMoon,
                                onClick: toggleTheme,
                                active: true,
                            },
                            {
                                label: compact ? 'Mode Kompak (Aktif)' : 'Mode Kompak',
                                icon: faCompress,
                                onClick: toggleCompact,
                                active: compact,
                            },
                            {
                                label: font === 'large' ? 'Ukuran Teks (Besar)' : 'Ukuran Teks',
                                icon: faTextHeight,
                                onClick: cycleFont,
                                active: font === 'large',
                            },
                        ]}
                    />
                    <Tooltip placement={'bottom'} content={'Keluar'}>
                        <button onClick={onTriggerLogout}>
                            <FontAwesomeIcon icon={faSignOutAlt} />
                        </button>
                    </Tooltip>
                </RightNavigation>
            </div>
        </div>
    );
};
