<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Pterodactyl\Models\Backup;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerAutoheal;
use Pterodactyl\Models\ServerDomain;
use Pterodactyl\Models\ServerSubdomain;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;

/**
 * Health Score 0-100 per server: Wings, backup terakhir, domain/SSL, autoheal, dan status global.
 */
class ServerHealthService
{
    public function __construct(
        private DaemonServerRepository $daemon,
        private StatusService $status
    ) {
    }

    /**
     * @return array{score:int, checked_at:string|null, details:array<string,mixed>}
     */
    public function score(Server $server, bool $refresh = false): array
    {
        $checkedAt = $server->health_checked_at;
        if (!$refresh && $checkedAt instanceof CarbonInterface && $checkedAt->greaterThan(now()->subMinutes(15))) {
            return [
                'score' => (int) ($server->health_score ?? 0),
                'checked_at' => $checkedAt->toIso8601String(),
                'details' => is_array($server->health_details) ? $server->health_details : [],
            ];
        }

        return $this->refreshServer($server);
    }

    /**
     * @return array{score:int, checked_at:string|null, details:array<string,mixed>}
     */
    public function refreshServer(Server $server): array
    {
        $wings = $this->wings($server);
        $backup = $this->backup($server);
        $domain = $this->domain($server);
        $autoheal = $this->autoheal($server);
        $global = $this->globalStatus();

        $details = [
            'wings' => $wings,
            'backup' => $backup,
            'domain' => $domain,
            'autoheal' => $autoheal,
            'status' => $global,
        ];

        $score = max(0, min(100, array_sum(array_column($details, 'score'))));
        $now = CarbonImmutable::now();

        $server->forceFill([
            'health_score' => $score,
            'health_checked_at' => $now,
            'health_details' => $details,
        ])->save();

        return [
            'score' => $score,
            'checked_at' => $now->toIso8601String(),
            'details' => $details,
        ];
    }

    public function refreshAll(): int
    {
        $count = 0;
        Server::query()
            ->where(static function ($query) {
                $query->whereNull('status')
                    ->orWhereNotIn('status', [Server::STATUS_INSTALLING, Server::STATUS_INSTALL_FAILED]);
            })
            ->chunkById(100, function ($servers) use (&$count) {
                foreach ($servers as $server) {
                    try {
                        $this->refreshServer($server);
                        $count++;
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            });

        return $count;
    }

    private function wings(Server $server): array
    {
        try {
            $data = $this->daemon->setServer($server)->getDetails();
            $state = (string) ($data['state'] ?? 'unknown');
            $points = 20 + ($state === 'running' ? 15 : ($state === 'stopped' ? 7 : 0));

            return ['score' => $points, 'reachable' => true, 'state' => $state];
        } catch (Throwable) {
            return ['score' => 0, 'reachable' => false, 'state' => null];
        }
    }

    private function backup(Server $server): array
    {
        $latest = Backup::query()
            ->where('server_id', $server->id)
            ->where('is_successful', 1)
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->first();

        if (!$latest || !$latest->completed_at instanceof CarbonInterface) {
            return ['score' => 0, 'days' => null, 'at' => null];
        }

        $days = (int) $latest->completed_at->diffInDays(now());
        $points = $days <= 7 ? 25 : ($days <= 30 ? 15 : 5);

        return ['score' => $points, 'days' => $days, 'at' => $latest->completed_at->toIso8601String()];
    }

    private function domain(Server $server): array
    {
        $hosts = ServerDomain::query()
            ->where('server_id', $server->id)
            ->where('status', 'active')
            ->pluck('domain')
            ->merge(ServerSubdomain::query()->where('server_id', $server->id)->pluck('fqdn'))
            ->map(static fn ($host) => strtolower(trim((string) $host)))
            ->filter(static fn (string $host): bool => $host !== '')
            ->unique()
            ->values()
            ->all();

        if ($hosts === []) {
            return ['score' => 20, 'hosts' => [], 'note' => 'Tidak ada domain yang perlu dipantau.'];
        }

        $points = 0;
        $results = [];
        foreach ($hosts as $host) {
            $dns = checkdnsrr($host, 'A') || checkdnsrr($host, 'CNAME');
            $tls = $this->tlsValid($host);
            $results[] = ['host' => $host, 'dns' => $dns, 'tls' => $tls];
            $points += ($dns ? 5 : 0) + ($tls ? 5 : 0);
        }

        // Maksimal 20 poin untuk domain, berapapun jumlah host yang dipantau.
        $ratio = $points / (10 * count($results));

        return [
            'score' => (int) round(20 * $ratio),
            'hosts' => $results,
        ];
    }

    private function tlsValid(string $host): bool
    {
        try {
            $context = stream_context_create(['ssl' => [
                'capture_peer_cert' => true,
                'SNI_enabled' => true,
                'peer_name' => $host,
            ]]);
            $client = @stream_socket_client('ssl://' . $host . ':443', $errno, $errstr, 3, STREAM_CLIENT_CONNECT, $context);
            if ($client === false) {
                return false;
            }
            $params = stream_context_get_params($client);
            fclose($client);
            $cert = $params['options']['ssl']['peer_certificate'] ?? null;
            if (!$cert) {
                return false;
            }
            $parsed = openssl_x509_parse($cert);
            $validTo = $parsed['validTo_time_t'] ?? null;

            return $validTo !== null && (int) $validTo > time();
        } catch (Throwable) {
            return false;
        }
    }

    private function autoheal(Server $server): array
    {
        $setting = ServerAutoheal::query()->where('server_id', $server->id)->first();
        $enabled = $setting !== null && (bool) $setting->enabled;

        return ['score' => $enabled ? 10 : 5, 'enabled' => $enabled];
    }

    private function globalStatus(): array
    {
        $overall = $this->status->overall();

        return [
            'score' => $overall === 'operational' ? 10 : ($overall === 'degraded' || $overall === 'maintenance' ? 5 : 0),
            'overall' => $overall,
        ];
    }
}
