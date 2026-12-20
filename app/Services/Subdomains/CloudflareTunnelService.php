<?php

namespace Pterodactyl\Services\Subdomains;

use RuntimeException;
use Illuminate\Support\Str;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerTerminalAccess;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Models\ServerSubdomain;

/**
 * Menjaga pemetaan subdomain -> port allocation server di Cloudflare Tunnel.
 *
 * Karena VPS tidak memiliki IP public, subdomain tidak dibuat sebagai A record
 * ke VPS, melainkan CNAME ke <tunnel-id>.cfargotunnel.com + ingress rule pada
 * konfigurasi tunnel: hostname -> http://localhost:<port>.
 */
class CloudflareTunnelService
{
    private const API_BASE = 'https://api.cloudflare.com/client/v4';

    public function forServer(Server $server): ?ServerSubdomain
    {
        return ServerSubdomain::query()->where('server_id', $server->id)->first();
    }

    /**
     * Format data yang dikirim ke UI console.
     */
    public function payload(?ServerSubdomain $subdomain): array
    {
        if (is_null($subdomain)) {
            return [
                'subdomain' => null,
                'fqdn' => null,
                'url' => null,
                'port' => null,
                'created_at' => null,
            ];
        }

        return [
            'subdomain' => $subdomain->subdomain,
            'fqdn' => $subdomain->fqdn,
            'url' => 'https://' . $subdomain->fqdn,
            'port' => (int) $subdomain->port,
            'created_at' => $subdomain->created_at?->toIso8601String(),
        ];
    }

    /**
     * Buat (atau perbarui) subdomain untuk sebuah server.
     */
    public function ensure(Server $server): ServerSubdomain
    {
        if (!config('subdomains.enabled')) {
            throw new RuntimeException('Fitur auto subdomain sedang dimatikan.');
        }

        $this->assertConfigured();

        $port = (int) ($server->allocation->port ?? 0);
        if ($port <= 0) {
            throw new RuntimeException('Server belum memiliki port allocation.');
        }

        $subdomain = $this->forServer($server);

        if (is_null($subdomain)) {
            $slug = $this->generateSubdomain($server);

            $subdomain = ServerSubdomain::create([
                'server_id' => $server->id,
                'subdomain' => $slug,
                'fqdn' => $slug . '.' . config('subdomains.domain'),
                'port' => $port,
            ]);
        } elseif ((int) $subdomain->port !== $port) {
            $subdomain->update(['port' => $port]);
        }

        $this->ensureDnsRecord($subdomain);
        $this->syncTunnelConfig();

        return $subdomain->refresh();
    }

    /**
     * Hapus subdomain server beserta DNS record dan ingress rule-nya.
     */
    public function delete(Server $server): void
    {
        $this->assertConfigured();

        $subdomain = $this->forServer($server);
        if (is_null($subdomain)) {
            return;
        }

        $fqdn = $subdomain->fqdn;
        $subdomain->delete();

        try {
            $this->deleteDnsRecord($fqdn);
        } catch (\Throwable $exception) {
            // DNS record yang tertinggal tidak berbahaya: ingress rule sudah
            // dihapus sehingga tunnel akan mengembalikan 404.
            Log::warning('Gagal menghapus DNS record subdomain: ' . $exception->getMessage());
        }

        $this->syncTunnelConfig();
    }

    /**
     * Aktifkan hostname web terminal (server-<uuid>.fazzlab.cloud).
     *
     * Hostname terminal diarahkan ke panel (port 80), bukan ke port server,
     * karena halaman terminal dilayani oleh Laravel.
     */
    public function ensureTerminal(ServerTerminalAccess $access): void
    {
        $this->assertConfigured();

        $this->ensureDnsRecordFor($access->fqdn());
        $this->syncTunnelConfig();
    }

    /**
     * Cabut hostname web terminal saat password dinonaktifkan.
     */
    public function deleteTerminal(ServerTerminalAccess $access): void
    {
        $this->assertConfigured();

        try {
            $this->deleteDnsRecord($access->fqdn());
        } catch (\Throwable $exception) {
            Log::warning('Gagal menghapus DNS record terminal: ' . $exception->getMessage());
        }

        $this->syncTunnelConfig();
    }

    /**
     * Bangun ulang ingress rule tunnel dari isi tabel server_subdomains.
     * Rule milik hostname lain (termasuk panel) tidak disentuh.
     */
    public function syncTunnelConfig(): void
    {
        $account = (string) config('subdomains.cloudflare.account_id');
        $tunnel = (string) config('subdomains.cloudflare.tunnel_id');
        $path = "/accounts/{$account}/cfd_tunnel/{$tunnel}/configurations";

        $result = $this->api('GET', $path);
        $config = $result['result']['config'] ?? $result['result'] ?? [];
        if (!is_array($config)) {
            $config = [];
        }

        $managed = ServerSubdomain::query()->get(['fqdn', 'port'])->map(fn (ServerSubdomain $subdomain) => [
            'fqdn' => $subdomain->fqdn,
            'port' => (int) $subdomain->port,
        ]);

        // Terminal server memakai hostname sendiri dan selalu diarahkan ke panel.
        foreach (ServerTerminalAccess::query()->whereNotNull('password_hash')->get() as $terminal) {
            $managed->push([
                'fqdn' => $terminal->fqdn(),
                'port' => 80,
            ]);
        }

        $managedFqdns = $managed->pluck('fqdn')->all();

        $ingress = [];
        foreach ($config['ingress'] ?? [] as $rule) {
            if (!is_array($rule)) {
                continue;
            }

            $hostname = (string) ($rule['hostname'] ?? '');
            if ($hostname === '') {
                continue;
            }

            if (in_array($hostname, $managedFqdns, true) || $this->isManagedHostname($hostname)) {
                continue;
            }

            $ingress[] = $rule;
        }

        foreach ($managed as $row) {
            $ingress[] = [
                'hostname' => $row['fqdn'],
                'service' => 'http://localhost:' . (int) $row['port'],
            ];
        }

        // Catch-all harus selalu terakhir.
        $ingress[] = ['service' => 'http_status:404'];

        $config['ingress'] = $ingress;
        unset($config['src']);

        $this->api('PUT', $path, ['config' => $config]);
    }

    private function generateSubdomain(Server $server): string
    {
        $slug = Str::slug($server->name) ?: 'server';
        $slug = rtrim(substr($slug, 0, 40), '-');
        $suffix = strtolower($server->uuidShort ?: substr($server->uuid, 0, 8));

        $subdomain = $slug . '-' . $suffix;
        $fqdn = $subdomain . '.' . config('subdomains.domain');
        $counter = 2;

        while (
            ServerSubdomain::query()->where('fqdn', $fqdn)->exists()
            || ServerTerminalAccess::query()->where('slug', $subdomain)->exists()
        ) {
            $subdomain = $slug . '-' . $suffix . '-' . $counter++;
            $fqdn = $subdomain . '.' . config('subdomains.domain');
        }

        return strtolower($subdomain);
    }

    private function ensureDnsRecord(ServerSubdomain $subdomain): void
    {
        $this->ensureDnsRecordFor($subdomain->fqdn);
    }

    private function ensureDnsRecordFor(string $fqdn): void
    {
        $zone = $this->zoneId();
        $target = config('subdomains.cloudflare.tunnel_id') . '.cfargotunnel.com';

        $body = [
            'type' => 'CNAME',
            'name' => $fqdn,
            'content' => $target,
            'proxied' => true,
            'ttl' => 1,
        ];

        $result = $this->api('GET', "/zones/{$zone}/dns_records", [
            'name' => $fqdn,
            'type' => 'CNAME',
        ]);

        $existing = collect($result['result'] ?? [])->firstWhere('name', $fqdn);

        if (is_array($existing)) {
            $this->api('PATCH', "/zones/{$zone}/dns_records/{$existing['id']}", $body);

            return;
        }

        $this->api('POST', "/zones/{$zone}/dns_records", $body);
    }

    private function deleteDnsRecord(string $fqdn): void
    {
        $zone = $this->zoneId();

        $result = $this->api('GET', "/zones/{$zone}/dns_records", [
            'name' => $fqdn,
            'type' => 'CNAME',
        ]);

        foreach ($result['result'] ?? [] as $record) {
            if (is_array($record) && ($record['name'] ?? '') === $fqdn) {
                $this->api('DELETE', "/zones/{$zone}/dns_records/{$record['id']}");
            }
        }
    }

    private function zoneId(): string
    {
        $configured = config('subdomains.cloudflare.zone_id');
        if (!empty($configured)) {
            return (string) $configured;
        }

        return Cache::remember('pterodactyl:subdomains:zone_id', now()->addDay(), function (): string {
            $domain = (string) config('subdomains.domain');
            $result = $this->api('GET', '/zones', ['name' => $domain]);
            $zone = collect($result['result'] ?? [])->firstWhere('name', $domain);

            if (!is_array($zone)) {
                throw new RuntimeException("Zone {$domain} tidak ditemukan. Cek CLOUDFLARE_API_TOKEN.");
            }

            return (string) $zone['id'];
        });
    }

    private function isManagedHostname(string $hostname): bool
    {
        $domains = array_unique(array_filter([
            (string) config('subdomains.domain'),
            (string) config('fazzlab.terminal_domain'),
        ]));

        foreach ($domains as $domain) {
            $pattern = preg_quote($domain, '/');

            // Slug subdomain server: <nama>-<uuid pendek>[-n]. Slug terminal:
            // server-<uuid pendek>[-n]. Keduanya dikelola oleh layanan ini.
            if (preg_match('/^[a-z0-9-]+-[a-z0-9]{8}(-[0-9]+)?\.' . $pattern . '$/i', $hostname)) {
                return true;
            }
        }

        return false;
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
