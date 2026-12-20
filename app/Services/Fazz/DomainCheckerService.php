<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\DomainCheck;
use Pterodactyl\Models\ServerDomain;
use Pterodactyl\Models\ServerSubdomain;
use Pterodactyl\Services\Subdomains\CloudflareTunnelService;
use Pterodactyl\Services\Subdomains\CustomDomainService;

/**
 * Pemeriksa CNAME/A record dan sertifikat TLS untuk satu server.
 *
 * Satu server hanya memiliki satu domain kustom dan satu subdomain otomatis.
 * Wildcard sengaja tidak didukung.
 */
class DomainCheckerService
{
    private const RESOLVERS = [
        ['url' => 'https://cloudflare-dns.com/dns-query', 'accept' => 'application/dns-json'],
        ['url' => 'https://dns.google/resolve', 'accept' => 'application/json'],
    ];

    /** Cloudflare edge IP: A record proxied tetap valid untuk tunnel. */
    private const CLOUDFLARE_IPV4 = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.182.0/23', '103.31.4.0/22',
        '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
    ];

    public function __construct(
        private CustomDomainService $customDomains,
        private CloudflareTunnelService $subdomains
    ) {
    }

    /**
     * Format lengkap untuk UI: status, DNS, TLS, masalah, dan langkah perbaikan.
     */
    public function payload(Server $server, bool $persist = true): array
    {
        $custom = $this->customDomains->forServer($server);
        $subdomain = $this->subdomains->forServer($server);

        $result = [
            'custom_domain' => $this->describe($server, $custom, 'custom', $persist),
            'subdomain' => $this->describe($server, $subdomain, 'subdomain', $persist),
            'expected_cname' => $this->cnameTarget(),
            'single_domain' => true,
            'wildcard_supported' => false,
        ];

        return $result;
    }

    /**
     * Jalankan pemeriksaan untuk semua server yang punya domain/subdomain.
     */
    public function refreshAll(): array
    {
        $counts = ['checked' => 0, 'issues' => 0];

        Server::query()
            ->whereExists(function ($query) {
                $query->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('server_domains')
                    ->whereColumn('server_domains.server_id', 'servers.id');
            })
            ->orWhereExists(function ($query) {
                $query->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('server_subdomains')
                    ->whereColumn('server_subdomains.server_id', 'servers.id');
            })
            ->chunkById(50, function ($servers) use (&$counts) {
                foreach ($servers as $server) {
                    $payload = $this->payload($server, true);
                    $counts['checked']++;
                    foreach (['custom_domain', 'subdomain'] as $key) {
                        if (!empty($payload[$key]['issues'])) {
                            $counts['issues']++;
                        }
                    }
                }
            });

        return $counts;
    }

    /**
     * @return array<string, mixed>
     */
    private function describe(Server $server, $record, string $kind, bool $persist): array
    {
        $domain = $record instanceof ServerDomain || $record instanceof ServerSubdomain
            ? (string) ($kind === 'custom' ? $record->domain : $record->fqdn)
            : '';

        if ($domain === '') {
            return [
                'domain' => null,
                'status' => 'Belum Ada',
                'detail' => $kind === 'custom'
                    ? 'Belum ada domain kustom. Satu server hanya boleh memiliki satu domain kustom.'
                    : 'Belum ada subdomain otomatis.',
                'dns' => null,
                'tls' => null,
                'issues' => [],
                'expected' => ['cname' => $this->cnameTarget()],
                'checked_at' => null,
            ];
        }

        $dns = $this->checkDns($domain);
        $tls = $this->checkTls($domain);
        $issues = [];

        if (!$dns['ok']) {
            $issues[] = [
                'code' => 'dns_missing',
                'detail' => $dns['detail'],
                'fix' => 'Buat record ' . ($kind === 'custom' ? 'CNAME' : 'CNAME/A') . ' ' . $domain . ' → ' . $this->cnameTarget() . ' dengan proxy Cloudflare aktif.',
            ];
        } elseif (!$dns['tunnel']) {
            $issues[] = [
                'code' => 'dns_target',
                'detail' => 'Record ' . ($dns['type'] ?? 'A') . ' belum mengarah ke Cloudflare Tunnel.',
                'fix' => 'Ubah target menjadi ' . $this->cnameTarget() . ' dan aktifkan proxied (awan oranye).',
            ];
        }

        if ($tls['status'] !== 'ok') {
            $issues[] = [
                'code' => 'tls_error',
                'detail' => $tls['detail'],
                'fix' => 'Pastikan DNS proxied melalui Cloudflare agar sertifikat HTTPS diterbitkan otomatis.',
            ];
        } elseif ($tls['days_remaining'] !== null && $tls['days_remaining'] <= 14) {
            $issues[] = [
                'code' => 'tls_expiring',
                'detail' => 'Sertifikat TLS kedaluwarsa dalam ' . $tls['days_remaining'] . ' hari.',
                'fix' => 'Perbarui sertifikat di Cloudflare atau aktifkan auto-renew SSL.',
            ];
        }

        if ($kind === 'custom' && $record instanceof ServerDomain && $record->status !== 'active') {
            $issues[] = [
                'code' => 'domain_pending',
                'detail' => 'Domain kustom belum diverifikasi.',
                'fix' => 'Buat TXT _fazzlab.' . $domain . ' dengan token dari halaman Domain, lalu klik Verifikasi.',
            ];
        }

        $status = empty($issues) ? 'Aktif' : 'Perlu Perhatian';
        $detail = empty($issues)
            ? 'DNS mengarah ke tunnel dan sertifikat TLS valid.'
            : implode(' ', array_column($issues, 'detail'));

        $expected = ['cname' => $this->cnameTarget()];
        if ($kind === 'custom' && $record instanceof ServerDomain && $record->status !== 'active') {
            $expected['txt_name'] = '_fazzlab.' . $domain;
            $expected['txt_value'] = 'fazzlab-verify-' . substr(hash('sha256', $server->uuid . '.' . $domain), 0, 16);
        }

        if ($persist) {
            $this->persist($server, $domain, $kind, [
                'status' => $status,
                'dns_ok' => $dns['ok'],
                'dns_target' => $dns['target'],
                'tunnel' => $dns['tunnel'],
                'ssl_status' => $tls['status'],
                'days_remaining' => $tls['days_remaining'],
                'detail' => $detail,
                'issues' => $issues,
            ]);
        }

        return [
            'domain' => $domain,
            'status' => $status,
            'detail' => $detail,
            'dns' => $dns,
            'tls' => $tls,
            'issues' => $issues,
            'expected' => $expected,
            'checked_at' => CarbonImmutable::now()->toIso8601String(),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function persist(Server $server, string $hostname, string $kind, array $data): void
    {
        try {
            DomainCheck::query()->create(array_merge([
                'server_id' => $server->id,
                'hostname' => $hostname,
                'kind' => $kind,
                'checked_at' => CarbonImmutable::now(),
            ], $data));

            $ids = DomainCheck::query()
                ->where('server_id', $server->id)
                ->where('kind', $kind)
                ->orderByDesc('id')
                ->pluck('id')
                ->slice(50);

            if ($ids->isNotEmpty()) {
                DomainCheck::query()->whereIn('id', $ids)->delete();
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @return array{ok: bool, found: bool, target: string|null, tunnel: bool, type: string|null, detail: string}
     */
    private function checkDns(string $hostname): array
    {
        foreach (self::RESOLVERS as $resolver) {
            try {
                $records = [];
                foreach (['A', 'CNAME'] as $type) {
                    $response = Http::withHeaders(['Accept' => $resolver['accept']])
                        ->timeout(10)
                        ->get($resolver['url'], ['name' => $hostname, 'type' => $type]);

                    foreach ($response->json('Answer', []) as $answer) {
                        $value = trim((string) ($answer['data'] ?? ''), " \t\n\r\0\x0B\"'.");
                        if ($value !== '') {
                            $records[] = ['type' => $type, 'value' => strtolower($value)];
                        }
                    }
                }

                if ($records === []) {
                    return [
                        'ok' => false,
                        'found' => false,
                        'target' => null,
                        'tunnel' => false,
                        'type' => null,
                        'detail' => 'DNS belum ditemukan untuk hostname ini.',
                    ];
                }

                $cname = collect($records)->firstWhere('type', 'CNAME');
                $a = collect($records)->firstWhere('type', 'A');
                $record = $cname ?? $a;
                $target = (string) $record['value'];
                $tunnel = collect($records)->contains(function (array $item): bool {
                    return str_ends_with($item['value'], '.cfargotunnel.com')
                        || ($item['type'] === 'A' && $this->isCloudflareIp($item['value']));
                });

                return [
                    'ok' => true,
                    'found' => true,
                    'target' => $target,
                    'tunnel' => $tunnel,
                    'type' => (string) $record['type'],
                    'detail' => $tunnel
                        ? ($record['type'] === 'A'
                            ? 'A record proxied melalui Cloudflare.'
                            : 'CNAME mengarah ke Cloudflare Tunnel.')
                        : 'Record ditemukan, tetapi belum mengarah ke Cloudflare Tunnel.',
                ];
            } catch (Throwable $exception) {
                // Coba resolver berikutnya.
            }
        }

        return [
            'ok' => false,
            'found' => false,
            'target' => null,
            'tunnel' => false,
            'type' => null,
            'detail' => 'Gagal memeriksa DNS publik. Periksa kembali koneksi lalu ulangi.',
        ];
    }

    /**
     * @return array{status: string, days_remaining: int|null, expires_at: string|null, detail: string}
     */
    private function checkTls(string $hostname): array
    {
        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => false,
                'verify_peer_name' => false,
                'SNI_enabled' => true,
                'peer_name' => $hostname,
            ],
        ]);

        $client = @stream_socket_client(
            'ssl://' . $hostname . ':443',
            $errno,
            $errstr,
            5,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if ($client === false) {
            return [
                'status' => 'error',
                'days_remaining' => null,
                'expires_at' => null,
                'detail' => 'Sertifikat TLS belum tersedia pada port 443.',
            ];
        }

        try {
            $params = stream_context_get_params($client);
            $certificate = $params['options']['ssl']['peer_certificate'] ?? null;
            $parsed = is_object($certificate) || is_resource($certificate) ? openssl_x509_parse($certificate) : false;
            $validTo = is_array($parsed) ? ($parsed['validTo_time_t'] ?? null) : null;

            if (!is_int($validTo)) {
                return [
                    'status' => 'error',
                    'days_remaining' => null,
                    'expires_at' => null,
                    'detail' => 'Sertifikat TLS tidak dapat dibaca.',
                ];
            }

            $expiresAt = CarbonImmutable::createFromTimestampUTC($validTo);
            $days = (int) CarbonImmutable::now('UTC')->diffInDays($expiresAt, false);

            return [
                'status' => $days < 0 ? 'error' : 'ok',
                'days_remaining' => $days,
                'expires_at' => $expiresAt->toIso8601String(),
                'detail' => $days < 0 ? 'Sertifikat TLS sudah kedaluwarsa.' : 'Sertifikat TLS berlaku ' . $days . ' hari lagi.',
            ];
        } finally {
            fclose($client);
        }
    }

    private function isCloudflareIp(string $ip): bool
    {
        $packed = @inet_pton($ip);
        if ($packed === false || strlen($packed) !== 4) {
            return false;
        }

        $value = unpack('N', $packed)[1] ?? 0;
        foreach (self::CLOUDFLARE_IPV4 as $range) {
            [$network, $bits] = explode('/', $range);
            $bits = (int) $bits;
            $mask = $bits === 0 ? 0 : (~((1 << (32 - $bits)) - 1) & 0xffffffff);

            if (($value & $mask) === ((int) ip2long($network) & $mask)) {
                return true;
            }
        }

        return false;
    }

    private function cnameTarget(): string
    {
        return (string) config('subdomains.cloudflare.tunnel_id') . '.cfargotunnel.com';
    }
}
