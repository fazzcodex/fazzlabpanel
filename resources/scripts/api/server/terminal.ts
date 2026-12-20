import http, { httpErrorToHuman } from '@/api/http';

export interface TerminalAccess {
    enabled: boolean;
    host: string | null;
    url: string | null;
    slug: string | null;
    has_password: boolean;
    last_used_at: string | null;
}

interface TerminalAccessResponse {
    data: TerminalAccess;
    message?: string;
}

const normalize = (data: TerminalAccess): TerminalAccess => ({
    enabled: !!data.enabled,
    host: data.host ?? null,
    url: data.url ?? null,
    slug: data.slug ?? null,
    has_password: !!data.has_password,
    last_used_at: data.last_used_at ?? null,
});

export const getTerminalAccess = async (uuid: string): Promise<TerminalAccess> => {
    const { data } = await http.get<TerminalAccessResponse>(`/api/client/servers/${uuid}/terminal`);

    return normalize(data.data);
};

export const setTerminalPassword = async (
    uuid: string,
    password: string,
    confirmation: string
): Promise<TerminalAccess> => {
    const { data } = await http.post<TerminalAccessResponse>(`/api/client/servers/${uuid}/terminal`, {
        password,
        password_confirmation: confirmation,
    });

    return normalize(data.data);
};

export const disableTerminal = async (uuid: string): Promise<TerminalAccess> => {
    const { data } = await http.delete<TerminalAccessResponse>(`/api/client/servers/${uuid}/terminal`);

    return normalize(data.data);
};

export { httpErrorToHuman };
