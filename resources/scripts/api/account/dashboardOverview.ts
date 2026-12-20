import useSWR from 'swr';
import getServers from '@/api/getServers';
import { Server } from '@/api/server/getServer';
import getServerResourceUsage, { ServerStats } from '@/api/server/getServerResourceUsage';
import { getServerDomain, ServerDomain } from '@/api/server/customDomain';
import { getServerSubdomain, ServerSubdomain } from '@/api/server/subdomain';
import http from '@/api/http';

/**
 * Batasi jumlah halaman yang diambil untuk ringkasan: cukup untuk kebutuhan
 * dashboard tanpa melakukan ratusan permintaan bagi akun dengan banyak server.
 */
const MAX_SERVER_PAGES = 5;

export interface DashboardServerDetail {
    server: Server;
    stats: ServerStats | null;
    domain: ServerDomain | null;
    subdomain: ServerSubdomain | null;
    hasBackup: boolean;
}

export interface DashboardWebsite {
    url: string;
    name: string;
    server: Server;
    type: 'domain' | 'subdomain';
}

export interface DashboardPendingDomain {
    domain: string;
    server: Server;
}

export interface DashboardOverview {
    servers: DashboardServerDetail[];
    totalServers: number;
    hasBackup: boolean;
    activeWebsite: DashboardWebsite | null;
    pendingDomains: DashboardPendingDomain[];
    suspendedServers: Server[];
    offlineServers: Server[];
    maintenanceServers: Server[];
}

const ignoreErrors = <T>(promise: Promise<T>): Promise<T | null> =>
    promise.then((value) => value).catch(() => null);

const fetchServerList = async (): Promise<{ items: Server[]; total: number }> => {
    const firstPage = await getServers({});
    const pageCount = Math.min(Math.max(firstPage.pagination.totalPages, 1), MAX_SERVER_PAGES);

    const remainingPages: Promise<Server[]>[] = [];
    for (let page = 2; page <= pageCount; page++) {
        remainingPages.push(getServers({ page }).then((result) => result.items).catch(() => [] as Server[]));
    }

    const loadedPages = await Promise.all(remainingPages);
    const items = loadedPages.reduce((all, pageItems) => all.concat(pageItems), firstPage.items.slice());

    return {
        items,
        total: firstPage.pagination.total || items.length,
    };
};

const serverHasBackup = async (uuid: string): Promise<boolean> => {
    try {
        const { data } = await http.get(`/api/client/servers/${uuid}/backups`, { params: { page: 1 } });
        const entries = data?.data;
        const backupCount = Number(data?.meta?.backup_count || 0);

        return (Array.isArray(entries) && entries.length > 0) || backupCount > 0;
    } catch (error) {
        // 403/404 (dan error jaringan) dianggap "tidak ada backup" agar checklist tetap bisa dipakai.
        return false;
    }
};

const fetchDashboardOverview = async (): Promise<DashboardOverview> => {
    const { items, total } = await fetchServerList();

    const servers = await Promise.all(
        items.map(async (server) => {
            const [stats, domain, subdomain, hasBackup] = await Promise.all([
                ignoreErrors(getServerResourceUsage(server.uuid)),
                ignoreErrors(getServerDomain(server.uuid)),
                ignoreErrors(getServerSubdomain(server.uuid)),
                serverHasBackup(server.uuid),
            ]);

            return { server, stats, domain, subdomain, hasBackup } as DashboardServerDetail;
        })
    );

    const activeCustomDomain = servers.find((entry) => entry.domain?.status === 'active' && !!entry.domain.url);
    const activeSubdomain = servers.find((entry) => !!entry.subdomain?.url);
    const preferred = activeCustomDomain || activeSubdomain;

    const activeWebsite: DashboardWebsite | null = preferred
        ? {
              url: (activeCustomDomain ? preferred.domain?.url : preferred.subdomain?.url) || '',
              name: activeCustomDomain ? preferred.domain?.domain || '' : preferred.subdomain?.fqdn || '',
              server: preferred.server,
              type: activeCustomDomain ? 'domain' : 'subdomain',
          }
        : null;

    const suspendedServers: Server[] = [];
    const offlineServers: Server[] = [];
    const maintenanceServers: Server[] = [];
    const pendingDomains: DashboardPendingDomain[] = [];
    let hasBackup = false;

    servers.forEach((entry) => {
        if (entry.stats?.isSuspended || entry.server.status === 'suspended') {
            suspendedServers.push(entry.server);
        }
        if (entry.stats?.status === 'offline') {
            offlineServers.push(entry.server);
        }
        if (entry.server.isNodeUnderMaintenance) {
            maintenanceServers.push(entry.server);
        }
        if (entry.domain?.domain && entry.domain.status !== 'active') {
            pendingDomains.push({ domain: entry.domain.domain, server: entry.server });
        }
        if (entry.hasBackup) {
            hasBackup = true;
        }
    });

    return {
        servers,
        totalServers: total,
        hasBackup,
        activeWebsite,
        pendingDomains,
        suspendedServers,
        offlineServers,
        maintenanceServers,
    };
};

/**
 * Satu permintaan bersama untuk seluruh kartu ringkasan, checklist, dan notifikasi.
 * Semua data berasal dari endpoint klien yang sudah ada.
 */
export const useDashboardOverview = () =>
    useSWR<DashboardOverview>('account:dashboard-overview', fetchDashboardOverview, {
        revalidateOnMount: true,
        revalidateOnFocus: false,
    });

export default useDashboardOverview;
