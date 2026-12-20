import React, { useEffect, useState } from 'react';
import http, { httpErrorToHuman } from '@/api/http';
import { ServerContext } from '@/state/server';
import { Button } from '@/components/elements/button/index';
import Spinner from '@/components/elements/Spinner';

interface DnsResult {
    ok: boolean;
    found: boolean;
    target: string | null;
    tunnel: boolean;
    type: string | null;
    detail: string;
}

interface TlsResult {
    status: string;
    days_remaining: number | null;
    expires_at: string | null;
    detail: string;
}

interface DomainIssue {
    code: string;
    detail: string;
    fix: string;
}

interface DomainHealthItem {
    domain: string | null;
    status: string;
    detail: string;
    dns: DnsResult | null;
    tls: TlsResult | null;
    issues: DomainIssue[];
    expected: { cname?: string; txt_name?: string; txt_value?: string };
    checked_at: string | null;
}

interface DomainHealthResponse {
    custom_domain: DomainHealthItem;
    subdomain: DomainHealthItem;
    expected_cname: string;
    single_domain: boolean;
    wildcard_supported: boolean;
}

const statusLabel = (status: string) => {
    if (status === 'Aktif') return 'AKTIF';
    if (status === 'Perlu Perhatian') return 'PERLU PERHATIAN';
    if (status === 'Belum Ada') return 'BELUM ADA';
    return status.toUpperCase();
};

const statusColor = (status: string) => {
    if (status === 'Aktif') return 'text-orange-300 border-orange-500 bg-orange-500/10';
    if (status === 'Perlu Perhatian') return 'text-yellow-300 border-yellow-500 bg-yellow-500/10';
    return 'text-neutral-400 border-neutral-600 bg-neutral-700/30';
};

const DetailRow = ({ label, value }: { label: string; value: React.ReactNode }) => (
    <div className={'flex flex-wrap justify-between gap-2 border-b border-orange-500/20 py-1'}>
        <span className={'text-xs text-neutral-500'}>{label}</span>
        <span className={'break-all text-xs text-neutral-200'}>{value}</span>
    </div>
);

const HealthCard = ({ title, item, expectedCname }: { title: string; item: DomainHealthItem; expectedCname: string }) => (
    <div className={'border-2 border-orange-500/50 bg-neutral-900 p-4'}>
        <div className={'mb-3 flex flex-wrap items-start justify-between gap-2'}>
            <div>
                <p className={'text-xs font-bold uppercase tracking-wide text-orange-400'}>{title}</p>
                <p className={'mt-1 break-all text-sm font-semibold text-neutral-100'}>{item.domain || 'Belum dikonfigurasi'}</p>
            </div>
            <span className={`border px-2 py-1 text-[10px] font-bold ${statusColor(item.status)}`}>
                {statusLabel(item.status)}
            </span>
        </div>

        {item.checked_at && (
            <p className={'mb-2 text-[11px] text-neutral-500'}>
                Dicek {new Date(item.checked_at).toLocaleString('id-ID')}
            </p>
        )}
        <p className={'text-xs text-neutral-400'}>{item.detail}</p>

        {item.issues.length > 0 && (
            <div className={'mt-3 border-l-4 border-yellow-500 bg-yellow-500/5 p-3'}>
                <p className={'mb-2 text-xs font-bold text-yellow-300'}>Masalah &amp; perbaikan</p>
                <ul className={'space-y-2'}>
                    {item.issues.map((issue) => (
                        <li key={issue.code} className={'text-xs text-neutral-300'}>
                            <span className={'font-semibold text-yellow-200'}>{issue.detail}</span>
                            <br />
                            <span className={'text-neutral-400'}>{issue.fix}</span>
                        </li>
                    ))}
                </ul>
            </div>
        )}

        <div className={'mt-3 border border-orange-500/30 p-3'}>
            <p className={'mb-2 text-xs font-bold text-orange-300'}>Detail teknis</p>
            {item.dns ? (
                <>
                    <DetailRow label={'DNS'} value={item.dns.detail} />
                    <DetailRow label={'Tipe'} value={item.dns.type || '-'} />
                    <DetailRow label={'Target'} value={item.dns.target || '-'} />
                    <DetailRow label={'Tunnel'} value={item.dns.tunnel ? 'Ya' : 'Tidak'} />
                </>
            ) : (
                <DetailRow label={'DNS'} value={'-'} />
            )}
            {item.tls && (
                <>
                    <DetailRow label={'TLS'} value={item.tls.detail} />
                    <DetailRow label={'Sisa'} value={`${item.tls.days_remaining ?? '-'} hari`} />
                </>
            )}
            {item.expected.txt_name && (
                <>
                    <DetailRow label={'TXT name'} value={item.expected.txt_name} />
                    <DetailRow label={'TXT value'} value={item.expected.txt_value || '-'} />
                </>
            )}
            <DetailRow label={'CNAME yang diharapkan'} value={item.expected.cname || expectedCname} />
        </div>
    </div>
);

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [result, setResult] = useState<DomainHealthResponse | null>(null);
    const [copied, setCopied] = useState<string | null>(null);

    const checkHealth = async (retry = false) => {
        setLoading(true);
        setError(null);
        try {
            const { data } = retry
                ? await http.post(`/api/client/servers/${uuid}/domain-health/retry`)
                : await http.get(`/api/client/servers/${uuid}/domain-health`);
            setResult(data.data as DomainHealthResponse);
        } catch (e) {
            setError(httpErrorToHuman(e));
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        void checkHealth();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [uuid]);

    const copy = async (value: string) => {
        try {
            await navigator.clipboard.writeText(value);
            setCopied(value);
            window.setTimeout(() => setCopied(null), 1500);
        } catch {
            setError('Browser tidak mengizinkan menyalin. Pilih teks secara manual.');
        }
    };

    return (
        <div className={'mt-4 border-2 border-orange-500/50 bg-neutral-800 p-4'}>
            <div className={'flex flex-wrap items-center justify-between gap-3'}>
                <div>
                    <h3 className={'text-sm font-bold text-orange-300'}>Pemeriksaan Domain</h3>
                    <p className={'mt-1 text-xs text-neutral-400'}>
                        Cek CNAME/A record dan TLS otomatis. Satu server hanya satu domain, wildcard tidak didukung.
                    </p>
                </div>
                <div className={'flex gap-2'}>
                    <Button.Text size={Button.Sizes.Small} onClick={() => void checkHealth(false)} disabled={loading}>
                        {loading ? <Spinner size={'small'} /> : 'Segarkan'}
                    </Button.Text>
                    <Button.Text size={Button.Sizes.Small} onClick={() => void checkHealth(true)} disabled={loading}>
                        Retry Masalah
                    </Button.Text>
                </div>
            </div>

            {error && (
                <div className={'mt-3 border-l-4 border-red-500 bg-red-500/10 p-2 text-xs text-red-300'}>{error}</div>
            )}

            {result && (
                <>
                    <div className={'mt-4 grid grid-cols-1 gap-3 lg:grid-cols-2'}>
                        <HealthCard title={'Domain Kustom'} item={result.custom_domain} expectedCname={result.expected_cname} />
                        <HealthCard title={'Subdomain Otomatis'} item={result.subdomain} expectedCname={result.expected_cname} />
                    </div>
                    <div className={'mt-3 flex flex-wrap items-center gap-2 border border-orange-500/30 p-3'}>
                        <span className={'text-xs text-neutral-400'}>Target CNAME:</span>
                        <code className={'break-all text-xs text-orange-300'}>{result.expected_cname}</code>
                        <button
                            type={'button'}
                            onClick={() => void copy(result.expected_cname)}
                            className={'border border-orange-500 px-2 py-1 text-[10px] font-bold text-orange-300'}
                        >
                            {copied === result.expected_cname ? 'TERSALIN' : 'SALIN'}
                        </button>
                    </div>
                </>
            )}
        </div>
    );
};
