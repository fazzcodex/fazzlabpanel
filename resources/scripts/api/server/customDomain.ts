import http from '@/api/http';

export interface ServerDomain {
    domain: string | null;
    status: string | null;
    fqdn: string | null;
    url: string | null;
    verification_token: string | null;
    cname_target: string | null;
    instructions: string[] | null;
}

export const getServerDomain = async (uuid: string): Promise<ServerDomain | null> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/custom-domain`);

    // Backend mengirim objek berisi field null untuk "tidak ada domain";
    // perlakukan itu sebagai null agar UI tidak masuk ke status pending palsu.
    return data.data?.domain ? (data.data as ServerDomain) : null;
};

export const requestServerDomain = async (uuid: string, domain: string): Promise<ServerDomain> => {
    const { data } = await http.post(`/api/client/servers/${uuid}/custom-domain`, { domain });

    return data.data;
};

export const verifyServerDomain = async (uuid: string): Promise<ServerDomain> => {
    const { data } = await http.post(`/api/client/servers/${uuid}/custom-domain/verify`);

    return data.data;
};

export const deleteServerDomain = async (uuid: string): Promise<void> => {
    await http.delete(`/api/client/servers/${uuid}/custom-domain`);
};
