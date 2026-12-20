import React, { lazy } from 'react';
import ServerConsole from '@/components/server/console/ServerConsoleContainer';
import DomainSettingsContainer from '@/components/server/domains/DomainSettingsContainer';
import DatabasesContainer from '@/components/server/databases/DatabasesContainer';
import ScheduleContainer from '@/components/server/schedules/ScheduleContainer';
import UsersContainer from '@/components/server/users/UsersContainer';
import BackupContainer from '@/components/server/backups/BackupContainer';
import NetworkContainer from '@/components/server/network/NetworkContainer';
import StartupContainer from '@/components/server/startup/StartupContainer';
import FileManagerContainer from '@/components/server/files/FileManagerContainer';
import SettingsContainer from '@/components/server/settings/SettingsContainer';
import AccountOverviewContainer from '@/components/dashboard/AccountOverviewContainer';
import AccountApiContainer from '@/components/dashboard/AccountApiContainer';
import AccountSSHContainer from '@/components/dashboard/ssh/AccountSSHContainer';
import ActivityLogContainer from '@/components/dashboard/activity/ActivityLogContainer';
import SessionCenter from '@/components/dashboard/sessions/SessionCenter';
import ServerPoolContainer from '@/components/dashboard/pools/ServerPoolContainer';
import ServerActivityLogContainer from '@/components/server/ServerActivityLogContainer';
import FazzToolsContainer from '@/components/server/fazz/FazzToolsContainer';

// Each of the router files is already code split out appropriately — so
// all of the items above will only be loaded in when that router is loaded.
//
// These specific lazy loaded routes are to avoid loading in heavy screens
// for the server dashboard when they're only needed for specific instances.
const FileEditContainer = lazy(() => import('@/components/server/files/FileEditContainer'));
const ScheduleEditContainer = lazy(() => import('@/components/server/schedules/ScheduleEditContainer'));

interface RouteDefinition {
    path: string;
    // If undefined is passed this route is still rendered into the router itself
    // but no navigation link is displayed in the sub-navigation menu.
    name: string | undefined;
    component: React.ComponentType;
    exact?: boolean;
}

interface ServerRouteDefinition extends RouteDefinition {
    permission: string | string[] | null;
}

interface Routes {
    // All of the routes available under "/account"
    account: RouteDefinition[];
    // All of the routes available under "/server/:id"
    server: ServerRouteDefinition[];
}

export default {
    account: [
        {
            path: '/',
            name: 'Ringkasan Akun',
            component: AccountOverviewContainer,
            exact: true,
        },
        {
            path: '/api',
            name: 'Kredensial API',
            component: AccountApiContainer,
        },
        {
            path: '/ssh',
            name: 'Kunci SSH',
            component: AccountSSHContainer,
        },
        {
            path: '/activity',
            name: 'Aktivitas',
            component: ActivityLogContainer,
        },
        {
            path: '/sessions',
            name: 'Sesi & Keamanan',
            component: SessionCenter,
        },
        {
            path: '/pools',
            name: 'Kuota Kelas/Tim',
            component: ServerPoolContainer,
        },
    ],
    server: [
        {
            path: '/',
            permission: null,
            name: 'Ringkasan',
            component: ServerConsole,
            exact: true,
        },
        {
            path: '/domains',
            permission: 'settings.rename',
            name: 'Domain & Subdomain',
            component: DomainSettingsContainer,
            exact: true,
        },
        {
            path: '/fazz',
            permission: null,
            name: 'Fazz Tools',
            component: FazzToolsContainer,
            exact: true,
        },
        {
            path: '/files',
            permission: 'file.*',
            name: 'File Manager',
            component: FileManagerContainer,
        },
        {
            path: '/files/:action(edit|new)',
            permission: 'file.*',
            name: undefined,
            component: FileEditContainer,
        },
        {
            path: '/databases',
            permission: 'database.*',
            name: 'Database',
            component: DatabasesContainer,
        },
        {
            path: '/schedules',
            permission: 'schedule.*',
            name: 'Jadwal',
            component: ScheduleContainer,
        },
        {
            path: '/schedules/:id',
            permission: 'schedule.*',
            name: undefined,
            component: ScheduleEditContainer,
        },
        {
            path: '/users',
            permission: 'user.*',
            name: 'Pengguna',
            component: UsersContainer,
        },
        {
            path: '/backups',
            permission: 'backup.*',
            name: 'Backup',
            component: BackupContainer,
        },
        {
            path: '/network',
            permission: 'allocation.*',
            name: 'Jaringan & Port',
            component: NetworkContainer,
        },
        {
            path: '/startup',
            permission: 'startup.*',
            name: 'Startup & Env',
            component: StartupContainer,
        },
        {
            path: '/settings',
            permission: ['settings.*', 'file.sftp'],
            name: 'Pengaturan',
            component: SettingsContainer,
        },
        {
            path: '/activity',
            permission: 'activity.*',
            name: 'Aktivitas',
            component: ServerActivityLogContainer,
        },
    ],
} as Routes;
