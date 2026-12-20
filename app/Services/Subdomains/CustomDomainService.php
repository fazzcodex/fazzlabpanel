<?php

namespace Pterodactyl\Services\Subdomains;

use RuntimeException;
use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\Http;
use Pterodactyl\Models\ServerDomain;

/**
 * Domain kustom untuk sebuah server, diverifikasi lewat TXT record dan lalu
 * dipetakan ke Cloudflare Tunnel yang sama dengan fitur auto subdomain.
 *
 * Kredensial Cloudflare hanya dipakai di server, tidak pernah dikirim ke UI.
 */
class CustomDomainService
{
    private const API_BASE = 'https://api.cloudflare.com/client/v4';

    /**
     * Hostname panel tidak boleh pernah dihapus atau diubah oleh fitur ini.
     */
    private const PROTECTED_HOSTNAMES = ['pnl.fazzlab.cloud', 'node-pnl.fazzlab.cloud'];

    public function forServer(Server $server): ?ServerDomain
    {
        return ServerDomain::query()->where('server_id', $server->id)->first();
    }

    /**
     * Format data yang dikirim ke UI console.
     */
    public function payload(?ServerDomain $domain): array
    {
        if (is_null($domain)) {
            return [
                'domain' => null,
                'status' => null,
                'fqdn' => null,
                'url' => null,
                'verification_token' => null,
                'cname_target' => null,
                'instructions' => null,
            ];
        }

        if ($domain->status === 'active') {
            $managed = false;
            try {
                $managed = $this->findZoneId($domain->domain) !== null;
            } catch (\Throwable $exception) {
                // Jika API tidak bisa dijangkau, tampilkan petunjuk manual saja.
            }

            $proxied = true;
            if (!$managed) {
                try {
                    $response = Http::withHeaders(['Accept' => 'application/dns-json'])
                        ->timeout(10)
                        ->get('https://cloudflare-dns.com/dns-query', ['name' => $domain->domain, 'type' => 'A']);
                    $proxied = collect($response->json('Answer', []))
                        ->contains(fn ($answer): bool => (int) ($answer['type'] ?? 0) === 1);
                } catch (\Throwable $exception) {
                    $proxied = true;
                }
            }

            $instructions = $managed
                ? ['Domain ini sudah aktif dan dilindungi HTTPS melalui Cloudflare Tunnel.']
                : ($proxied
                    ? [
                        'Ingress tunnel sudah aktif. CNAME ' . $domain->domain . ' → ' . $this->cnameTarget() .
                        ' sudah terproksi melalui Cloudflare.',
                    ]
                    : [
                        'CNAME ' . $domain->domain . ' → ' . $this->cnameTarget() . ' sudah ada, tetapi masih ' .
                        'DNS-only (abu-abu). Buka Cloudflare → DNS → aktifkan proxy (awan oranye) agar HTTPS ' .
                        'dan tunnel bekerja.',
                    ]);
        } else {
            $instructions = [
                'Buat record TXT dengan nama ' . $this->txtName($domain->domain) . ' dan nilai token di bawah ini.',
                'Setelah TXT terdeteksi, klik verifikasi. Kami akan memasang aturan tunnel; CNAME dibuat otomatis ' .
                'jika zone ada di akun kami, jika tidak kamu perlu membuatnya manual dengan proxy aktif.',
            ];
        }

        return [
            'domain' => $domain->domain,
            'status' => $domain->status,
            'fqdn' => $domain->domain,
            'url' => 'https://' . $domain->domain,
            'verification_token' => $this->verificationToken($domain->server, $domain->domain),
            'cname_target' => $this->cnameTarget(),
            'instructions' => $instructions,
        ];
    }

    /**
     * Simpan permintaan domain baru untuk sebuah server.
     */
    public function request(Server $server, string $domain): ServerDomain
    {
        $normalized = $this->normalize($domain);
        $base = strtolower((string) config('subdomains.domain'));

        if ($base !== '' && ($normalized === $base || str_ends_with($normalized, '.' . $base))) {
            throw new RuntimeException('Gunakan fitur Subdomain Otomatis untuk domain ' . $base . '.');
        }

        $taken = ServerDomain::query()
            ->where('domain', $normalized)
            ->where('server_id', '!=', $server->id)
            ->exists();

        if ($taken) {
            throw new RuntimeException('Domain ' . $normalized . ' sudah digunakan oleh server lain.');
        }

        $existing = $this->forServer($server);
        if ($existing instanceof ServerDomain) {
            if ($existing->domain === $normalized) {
                return $existing;
            }

            // Server hanya boleh memiliki satu domain kustom: bersihkan yang lama.
            $this->delete($server);
        }

        return ServerDomain::create([
            'server_id' => (int) $server->id,
            'domain' => $normalized,
            'status' => 'pending',
        ]);
    }

    /**
     * Periksa TXT record, lalu pasang CNAME dan ingress rule tunnel.
     */
    public function verify(Server $server): ServerDomain
    {
        $domain = $this->forServer($server);
        if (!$domain instanceof ServerDomain) {
            throw new RuntimeException('Domain belum ditambahkan. Tambahkan domain terlebih dahulu.');
        }

        $this->assertConfigured();

        $port = (int) ($server->allocation->port ?? 0);
        if ($port <= 0) {
            throw new RuntimeException('Server belum memiliki port allocation.');
        }

        $txtName = $this->txtName($domain->domain);
        $token = $this->verificationToken($server, $domain->domain);

        // Cek TXT lewat DNS publik agar domain di akun Cloudflare mana pun bisa diverifikasi.
        $this->assertTxtRecord($txtName, $token);

        // CNAME hanya bisa dibuat otomatis jika zone terjangkau oleh token kami.
        $zone = $this->findZoneId($domain->domain);
        if ($zone !== null) {
            $this->ensureCname($zone, $domain->domain);
        }

        $this->syncIngress($domain->domain, $port);

        $domain->update(['status' => 'active']);

        return $domain->refresh();
    }

    /**
     * Hapus domain kustom beserta DNS record dan ingress rule-nya.
     */
    public function delete(Server $server): void
    {
        $this->assertConfigured();

        $domain = $this->forServer($server);
        if (!$domain instanceof ServerDomain) {
            return;
        }

        $hostname = $domain->domain;
        $zone = $this->findZoneId($hostname);

        if ($zone !== null) {
            $this->deleteDnsRecords($zone, $this->txtName($hostname), 'TXT');
            $this->deleteDnsRecords($zone, $hostname, 'CNAME');
        }

        // Ingress selalu dibersihkan, walau DNS dikelola di akun Cloudflare lain.
        $this->removeIngress($hostname);

        $domain->delete();
    }

    /**
     * Normalisasi input menjadi hostname lowercase tanpa scheme, path, userinfo, atau port.
     */
    private function normalize(string $domain): string
    {
        $value = strtolower(trim($domain));
        $value = preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $value) ?? $value;
        $value = explode('/', $value, 2)[0];
        $value = explode('?', $value, 2)[0];
        $value = explode('#', $value, 2)[0];

        $parts = explode('@', $value);
        $value = (string) end($parts);
        $value = preg_replace('/:\d+$/', '', $value) ?? $value;
        $value = rtrim(trim($value), '.');

        if ($value === '' || !str_contains($value, '.')) {
            throw new RuntimeException('Format domain tidak valid.');
        }

        // Satu server = satu hostname. Wildcard tidak didukung oleh checker maupun tunnel.
        if (str_starts_with($value, '*.') || str_contains($value, '*')) {
            throw new RuntimeException('Domain wildcard tidak didukung. Gunakan satu hostname penuh.');
        }

        if (filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            throw new RuntimeException('Format domain tidak valid.');
        }

        return $value;
    }

    private function txtName(string $domain): string
    {
        return '_fazzlab.' . $domain;
    }

    private function cnameTarget(): string
    {
        return (string) config('subdomains.cloudflare.tunnel_id') . '.cfargotunnel.com';
    }

    /**
     * Token turunan server + domain; tidak bergantung pada rahasia Cloudflare.
     */
    private function verificationToken(Server $server, string $domain): string
    {
        return 'fazzlab-verify-' . substr(hash('sha256', $server->uuid . '.' . $domain), 0, 16);
    }

    /**
     * Cari zone yang bisa dikelola token kita. Null artinya DNS berada di akun
     * Cloudflare lain (atau provider lain), jadi CNAME harus dibuat manual.
     */
    private function findZoneId(string $domain): ?string
    {
        $configured = (string) config('subdomains.cloudflare.zone_id');
        if ($configured !== '') {
            try {
                $result = $this->api('GET', "/zones/{$configured}");
                $name = strtolower((string) ($result['result']['name'] ?? ''));
                if ($name !== '' && ($domain === $name || str_ends_with($domain, '.' . $name))) {
                    return $configured;
                }
            } catch (\Throwable $exception) {
                // Lanjutkan pencarian berdasarkan nama zone.
            }
        }

        $labels = explode('.', $domain);
        while (count($labels) >= 2) {
            $candidate = implode('.', $labels);
            $result = $this->api('GET', '/zones', ['name' => $candidate]);
            $zone = collect($result['result'] ?? [])->first();

            if (is_array($zone) && !empty($zone['id'])) {
                return (string) $zone['id'];
            }

            array_shift($labels);
        }

        return null;
    }

    /**
     * Verifikasi kepemilikan lewat DNS publik (DoH), sehingga domain yang
     * dikelola di akun Cloudflare mana pun tetap bisa diverifikasi.
     */
    private function assertTxtRecord(string $name, string $token): void
    {
        $resolvers = [
            ['url' => 'https://cloudflare-dns.com/dns-query', 'accept' => 'application/dns-json'],
            ['url' => 'https://dns.google/resolve', 'accept' => 'application/json'],
        ];

        foreach ($resolvers as $resolver) {
            try {
                $response = Http::withHeaders(['Accept' => $resolver['accept']])
                    ->timeout(15)
                    ->get($resolver['url'], ['name' => $name, 'type' => 'TXT']);

                foreach ($response->json('Answer', []) as $answer) {
                    $content = trim((string) ($answer['data'] ?? ''), " \t\n\r\0\x0B\"'");
                    if (hash_equals($token, $content)) {
                        return;
                    }
                }
            } catch (\Throwable $exception) {
                // Coba resolver berikutnya.
            }
        }

        throw new RuntimeException(
            'Record TXT ' . $name . ' belum terdeteksi atau nilainya belum sesuai. ' .
            'Pastikan nilai TXT persis ' . $token . ', lalu tunggu propagasi DNS.'
        );
    }

    private function ensureCname(string $zone, string $hostname): void
    {
        $body = [
            'type' => 'CNAME',
            'name' => $hostname,
            'content' => $this->cnameTarget(),
            'proxied' => true,
            'ttl' => 1,
        ];

        $result = $this->api('GET', "/zones/{$zone}/dns_records", [
            'name' => $hostname,
            'type' => 'CNAME',
        ]);

        $existing = collect($result['result'] ?? [])->firstWhere('name', $hostname);

        if (is_array($existing)) {
            $this->api('PATCH', "/zones/{$zone}/dns_records/{$existing['id']}", $body);

            return;
        }

        $this->api('POST', "/zones/{$zone}/dns_records", $body);
    }

    private function deleteDnsRecords(string $zone, string $name, string $type): void
    {
        $result = $this->api('GET', "/zones/{$zone}/dns_records", [
            'name' => $name,
            'type' => $type,
        ]);

        foreach ($result['result'] ?? [] as $record) {
            if (!is_array($record) || strtolower((string) ($record['name'] ?? '')) !== $name) {
                continue;
            }

            $this->api('DELETE', "/zones/{$zone}/dns_records/{$record['id']}");
        }
    }

    /**
     * Tambahkan/replace ingress rule domain ini. Semua rule lain, termasuk
     * hostname panel, dipertahankan apa adanya dan catch-all tetap terakhir.
     */
    private function syncIngress(string $hostname, int $port): void
    {
        $path = $this->tunnelConfigPath();
        $config = $this->readTunnelConfig($path);

        $ingress = [];
        foreach ($config['ingress'] ?? [] as $rule) {
            if (!is_array($rule)) {
                continue;
            }

            $ruleHostname = strtolower((string) ($rule['hostname'] ?? ''));
            if ($ruleHostname === '' || in_array($ruleHostname, self::PROTECTED_HOSTNAMES, true)) {
                $ingress[] = $rule;
                continue;
            }

            if ($ruleHostname === strtolower($hostname)) {
                continue;
            }

            $ingress[] = $rule;
        }

        // Hanya satu catch-all, dan harus selalu berada di urutan terakhir.
        $ingress = array_values(array_filter(
            $ingress,
            fn (array $rule): bool => ($rule['service'] ?? null) !== 'http_status:404'
        ));
        $ingress[] = ['hostname' => strtolower($hostname), 'service' => 'http://localhost:' . $port];
        $ingress[] = ['service' => 'http_status:404'];

        $config['ingress'] = $ingress;
        unset($config['src']);

        $this->api('PUT', $path, ['config' => $config]);
    }

    /**
     * Hapus ingress rule domain ini tanpa menyentuh rule hostname lain.
     */
    private function removeIngress(string $hostname): void
    {
        $path = $this->tunnelConfigPath();
        $config = $this->readTunnelConfig($path);

        $ingress = [];
        foreach ($config['ingress'] ?? [] as $rule) {
            if (!is_array($rule)) {
                continue;
            }

            $ruleHostname = strtolower((string) ($rule['hostname'] ?? ''));
            if ($ruleHostname === strtolower($hostname)) {
                continue;
            }

            if ($ruleHostname === '' && ($rule['service'] ?? null) === 'http_status:404') {
                continue;
            }

            $ingress[] = $rule;
        }

        $ingress[] = ['service' => 'http_status:404'];

        $config['ingress'] = $ingress;
        unset($config['src']);

        $this->api('PUT', $path, ['config' => $config]);
    }

    private function tunnelConfigPath(): string
    {
        $account = (string) config('subdomains.cloudflare.account_id');
        $tunnel = (string) config('subdomains.cloudflare.tunnel_id');

        return "/accounts/{$account}/cfd_tunnel/{$tunnel}/configurations";
    }

    private function readTunnelConfig(string $path): array
    {
        $result = $this->api('GET', $path);
        $config = $result['result']['config'] ?? $result['result'] ?? [];

        return is_array($config) ? $config : [];
    }

    private function assertConfigured(): void
    {
        $required = [
            'CLOUDFLARE_API_TOKEN' => config('subdomains.cloudflare.api_token'),
            'CLOUDFLARE_TUNNEL_ACCOUNT_ID' => config('subdomains.cloudflare.account_id'),
            'CLOUDFLARE_TUNNEL_ID' => config('subdomains.cloudflare.tunnel_id'),
            'PTERODACTYL_SUBDOMAIN_DOMAIN' => config('subdomains.domain'),
        ];

        foreach ($required as $name => $value) {
            if (empty($value)) {
                throw new RuntimeException("Konfigurasi {$name} belum diisi di .env.");
            }
        }
    }

    /**
     * Wrapper kecil untuk Cloudflare API dengan detail error yang jelas.
     */
    private function api(string $method, string $path, ?array $payload = null): array
    {
        $token = (string) config('subdomains.cloudflare.api_token');
        if ($token === '') {
            throw new RuntimeException('CLOUDFLARE_API_TOKEN belum diisi di file .env.');
        }

        $request = Http::withToken($token)->acceptJson()->timeout(25);
        $url = self::API_BASE . $path;

        $response = match (strtoupper($method)) {
            'GET' => $request->get($url, $payload ?? []),
            'POST' => $request->post($url, $payload ?? []),
            'PUT' => $request->put($url, $payload ?? []),
            'PATCH' => $request->patch($url, $payload ?? []),
            'DELETE' => $request->delete($url, $payload ?? []),
            default => throw new RuntimeException("Method HTTP tidak dikenal: {$method}"),
        };

        $body = $response->json() ?? [];

        if ($response->failed() || !($body['success'] ?? false)) {
            $messages = collect($body['errors'] ?? [])
                ->map(fn ($error) => is_array($error) ? ($error['message'] ?? '') : (string) $error)
                ->filter()
                ->implode('; ');

            throw new RuntimeException(
                'Cloudflare API ' . $response->status() . ': ' . ($messages !== '' ? $messages : $response->body())
            );
        }

        return $body;
    }
}
