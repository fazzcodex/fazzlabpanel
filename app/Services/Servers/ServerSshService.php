<?php

namespace Pterodactyl\Services\Servers;

use Throwable;
use RuntimeException;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerSshAccess;
use Pterodactyl\Models\ServerVariable;
use Pterodactyl\Services\Store\ServerPricingService;
use Symfony\Component\Process\Process;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;

/**
 * Menyiapkan akses SSH untuk server yang memakai egg VPS.
 *
 * Panel membuat satu pasangan kunci Ed25519 per server. Kunci publik masuk
 * ke variabel egg SSH_PUBLIC_KEY (dipakai entrypoint image VPS), sedangkan
 * kunci privat disimpan terenkripsi dan hanya bisa diunduh pemilik server.
 */
class ServerSshService
{
    public function __construct(
        private ServerPricingService $pricing,
        private DaemonFileRepository $files
    ) {
    }

    /**
     * Egg VPS FazzLab dikenali dari nest/nama yang sama dengan kalkulator harga.
     */
    public function isSupported(Server $server): bool
    {
        if (!config('fazzlab.ssh_enabled', false)) {
            return false;
        }

        $egg = $server->egg;

        if (!$egg instanceof Egg || !$this->pricing->isVpsEgg($egg)) {
            return false;
        }

        return $this->sshVariable($egg) !== null;
    }

    /**
     * Buat kunci baru untuk server. Aman dipanggil berulang; kunci lama
     * diganti hanya lewat rotate().
     */
    public function provision(Server $server): ?ServerSshAccess
    {
        if (!$this->isSupported($server)) {
            return null;
        }

        $existing = ServerSshAccess::query()->where('server_id', $server->id)->first();
        if ($existing instanceof ServerSshAccess) {
            $this->apply($server, $existing);

            return $existing;
        }

        [$privateKey, $publicKey] = $this->generateKeyPair($server);

        $access = ServerSshAccess::query()->create([
            'server_id' => $server->id,
            'username' => (string) config('fazzlab.ssh_user', 'container'),
            'public_key' => $publicKey,
            'private_key' => $privateKey,
        ]);

        $this->apply($server, $access);

        return $access;
    }

    /**
     * Buat ulang kunci server. Kunci lama langsung tidak berlaku.
     */
    public function rotate(Server $server): ?ServerSshAccess
    {
        if (!$this->isSupported($server)) {
            return null;
        }

        [$privateKey, $publicKey] = $this->generateKeyPair($server);

        $access = ServerSshAccess::query()->updateOrCreate(
            ['server_id' => $server->id],
            [
                'username' => (string) config('fazzlab.ssh_user', 'container'),
                'public_key' => $publicKey,
                'private_key' => $privateKey,
            ]
        );

        $this->apply($server, $access);

        return $access;
    }

    /**
     * Tulis ulang authorized_keys dari kunci server + kunci SSH akun pemilik.
     */
    public function sync(Server $server): void
    {
        if (!$this->isSupported($server)) {
            return;
        }

        $access = ServerSshAccess::query()->where('server_id', $server->id)->first();

        if (!$access instanceof ServerSshAccess) {
            $access = $this->provision($server);

            if (!$access instanceof ServerSshAccess) {
                return;
            }
        }

        $this->apply($server, $access);
    }

    /**
     * Informasi koneksi yang aman dikirim ke frontend (tanpa private key).
     *
     * @return array<string, mixed>
     */
    public function details(Server $server, ?int $viewerId = null, bool $viewerIsAdmin = false): array
    {
        $access = $server->sshAccess;
        $enabled = $this->isSupported($server) && $access instanceof ServerSshAccess;

        $host = '';

        // Administrator bisa memakai alamat khusus (mis. Tailscale) saat node
        // tidak punya inbound publik. Pelanggan tetap memakai host publik.
        if ($viewerIsAdmin) {
            $host = trim((string) config('fazzlab.ssh_admin_host', ''));
        }

        if ($host === '') {
            $host = trim((string) config('fazzlab.ssh_host', ''));
        }

        if ($host === '') {
            $host = (string) ($server->node?->fqdn ?? '');
        }

        return [
            'enabled' => $enabled,
            'host' => $host,
            'port' => (int) ($server->allocation?->port ?? 0),
            'username' => $access?->username ?: (string) config('fazzlab.ssh_user', 'container'),
            'manageable' => $enabled && ($viewerIsAdmin || ($viewerId !== null && $viewerId === $server->owner_id)),
            'has_private_key' => $enabled,
            'private' => $enabled && ((bool) config('fazzlab.ssh_private', false) || $this->isPrivateHost($host)),
        ];
    }

    /**
     * Kunci privat untuk diunduh pemilik server.
     */
    public function privateKey(Server $server): ?string
    {
        $access = $server->sshAccess;

        if (!$access instanceof ServerSshAccess || !$this->isSupported($server)) {
            return null;
        }

        return $access->private_key;
    }

    /**
     * Kumpulan kunci publik yang ditulis ke authorized_keys container.
     */
    public function authorizedKeys(Server $server, ServerSshAccess $access): string
    {
        $keys = [$access->public_key];

        $owner = $server->user;
        if ($owner !== null) {
            $owner->sshKeys()
                ->where('public_key', '!=', '')
                ->pluck('public_key')
                ->each(function (string $key) use (&$keys) {
                    $keys[] = trim($key);
                });
        }

        $unique = [];
        foreach ($keys as $key) {
            $key = trim((string) $key);
            if ($key !== '' && !in_array($key, $unique, true)) {
                $unique[] = $key;
            }
        }

        return implode("\n", $unique) . "\n";
    }

    /**
     * Terapkan kunci ke variabel egg dan file authorized_keys di volume server.
     */
    private function apply(Server $server, ServerSshAccess $access): void
    {
        $keys = $this->authorizedKeys($server, $access);
        $egg = $server->egg;

        if ($egg instanceof Egg) {
            $variable = $this->sshVariable($egg);

            if ($variable !== null) {
                ServerVariable::query()->updateOrCreate(
                    ['server_id' => $server->id, 'variable_id' => $variable->id],
                    ['variable_value' => $keys]
                );
            }
        }

        // Variabel di atas cukup untuk start berikutnya. Menulis file langsung
        // membuat kunci hasil rotate/sync langsung berlaku tanpa restart.
        try {
            $repository = $this->files->setServer($server);

            try {
                $repository->createDirectory('.ssh', '/');
            } catch (Throwable) {
                // Direktori biasanya sudah ada.
            }

            $repository->putContent('.ssh/authorized_keys', $keys);
        } catch (Throwable) {
            // Server mungkin belum punya volume/container (mis. saat provisioning
            // awal). Entrypoint akan menulis file dari SSH_PUBLIC_KEY saat start.
        }
    }

    /**
     * @return array{0: string, 1: string} [private, public]
     */
    private function generateKeyPair(Server $server): array
    {
        $directory = storage_path('app/ssh-keys');
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Tidak bisa membuat direktori kunci SSH.');
        }

        $base = $directory . '/' . bin2hex(random_bytes(16));
        $process = new Process([
            'ssh-keygen',
            '-q',
            '-t',
            'ed25519',
            '-N',
            '',
            '-C',
            'fazzlab-' . $server->uuidShort,
            '-f',
            $base,
        ]);
        $process->setTimeout(15);
        $process->run();

        try {
            if (!$process->isSuccessful()) {
                throw new RuntimeException('Gagal membuat kunci SSH server.');
            }

            $privateKey = @file_get_contents($base);
            $publicKey = @file_get_contents($base . '.pub');

            if (!is_string($privateKey) || !is_string($publicKey) || trim($publicKey) === '') {
                throw new RuntimeException('Kunci SSH server tidak valid.');
            }

            return [trim($privateKey) . "\n", trim($publicKey)];
        } finally {
            @unlink($base);
            @unlink($base . '.pub');
        }
    }

    private function isPrivateHost(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        return filter_var(
            $host,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;
    }

    private function sshVariable(Egg $egg)
    {
        return $egg->variables()
            ->where('env_variable', 'SSH_PUBLIC_KEY')
            ->first();
    }
}
