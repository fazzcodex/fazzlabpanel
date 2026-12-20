import http from '@/api/http';

export interface ServerSshDetails {
    enabled: boolean;
    host: string;
    port: number;
    username: string;
    manageable: boolean;
    has_private_key: boolean;
    private: boolean;
}

interface ServerSshResponse {
    data: ServerSshDetails;
    message?: string;
}

export const getServerSsh = async (uuid: string): Promise<ServerSshDetails> => {
    const { data } = await http.get<ServerSshResponse>(`/api/client/servers/${uuid}/ssh`);

    return data.data;
};

export const getServerSshKey = async (uuid: string): Promise<string> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/ssh/key`, {
        responseType: 'text',
        transformResponse: [(value) => value],
    });

    return data;
};

export const rotateServerSshKey = async (uuid: string): Promise<ServerSshDetails> => {
    const { data } = await http.post<ServerSshResponse>(`/api/client/servers/${uuid}/ssh/rotate`);

    return data.data;
};

export const syncServerSshKeys = async (uuid: string): Promise<ServerSshDetails> => {
    const { data } = await http.post<ServerSshResponse>(`/api/client/servers/${uuid}/ssh/sync`);

    return data.data;
};
