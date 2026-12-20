import http from '@/api/http';

export interface ServerSubdomain {
    subdomain: string | null;
    fqdn: string | null;
    url: string | null;
    port: number | null;
    created_at: string | null;
}

export const getServerSubdomain = async (uuid: string): Promise<ServerSubdomain | null> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/subdomain`);

    // Backend mengirim objek berisi field null untuk "tidak ada subdomain".
    return data.data?.subdomain ? (data.data as ServerSubdomain) : null;
};

export const createServerSubdomain = async (uuid: string): Promise<ServerSubdomain> => {
    const { data } = await http.post(`/api/client/servers/${uuid}/subdomain`);

    return data.data;
};

export const deleteServerSubdomain = async (uuid: string): Promise<void> => {
    await http.delete(`/api/client/servers/${uuid}/subdomain`);
};
