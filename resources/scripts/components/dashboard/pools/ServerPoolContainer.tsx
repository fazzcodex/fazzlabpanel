import React, { useEffect, useState } from 'react';
import http from '@/api/http';
import PageContentBlock from '@/components/elements/PageContentBlock';

interface PoolReport {
    enabled: boolean;
    pool: {
        id: number;
        uuid: string;
        name: string;
        description: string | null;
        max_servers: number | null;
    } | null;
    limit: number | null;
    used: number;
    members: { id: number; username: string; role: string; servers: number }[];
}

const ServerPoolContainer = () => {
    const [report, setReport] = useState<PoolReport | null>(null);

    useEffect(() => {
        http.get('/api/client/account/pools')
            .then(({ data }) => setReport(data))
            .catch(() => undefined);
    }, []);

    return (
        <PageContentBlock title={'Kuota Kelas/Tim'}>
            <p className={'mb-4 text-sm text-neutral-400'}>
                Server yang dibuat oleh seluruh anggota dihitung bersama terhadap satu kuota. Administrator tidak
                terkena kuota.
            </p>
            {!report ? (
                <p className={'text-sm text-neutral-500'}>Memuat...</p>
            ) : (
                <>
                    <div className={'mb-5 grid gap-4 border-2 border-orange-600 bg-neutral-800 p-4 sm:grid-cols-3'}>
                        <div>
                            <p className={'text-xs text-neutral-500'}>Kelas/Tim</p>
                            <p className={'mt-1 text-sm font-bold text-orange-300'}>{report.pool?.name || 'Tidak ada'}</p>
                        </div>
                        <div>
                            <p className={'text-xs text-neutral-500'}>Kuota bersama</p>
                            <p className={'mt-1 text-sm font-bold text-orange-300'}>
                                {report.used}{report.limit !== null ? ` / ${report.limit}` : ' / ∞'}
                            </p>
                        </div>
                        <div>
                            <p className={'text-xs text-neutral-500'}>Anggota</p>
                            <p className={'mt-1 text-sm font-bold text-neutral-100'}>{report.members.length}</p>
                        </div>
                    </div>
                    {!report.enabled && (
                        <p className={'mb-4 border-2 border-orange-500/40 bg-neutral-800 p-3 text-xs text-orange-300'}>
                            Fitur kuota bersama tidak tersedia pada paket ini. Kuota per akun tetap berlaku.
                        </p>
                    )}
                    <div className={'border-2 border-orange-500/60 bg-neutral-800 p-5'}>
                        <h3 className={'mb-4 text-sm font-bold text-orange-300'}>Anggota</h3>
                        {report.members.length === 0 ? (
                            <p className={'text-sm text-neutral-500'}>Kamu belum bergabung ke kelas/tim mana pun.</p>
                        ) : (
                            <div className={'space-y-2'}>
                                {report.members.map((member) => (
                                    <div
                                        key={member.id}
                                        className={'flex flex-wrap justify-between gap-2 border border-orange-500/30 px-3 py-2 text-xs'}
                                    >
                                        <span className={'text-neutral-200'}>{member.username} <span className={'text-neutral-500'}>({member.role})</span></span>
                                        <span className={'text-orange-300'}>{member.servers} server</span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </>
            )}
        </PageContentBlock>
    );
};

export default ServerPoolContainer;
