<?php

namespace Pterodactyl\Services\Servers;

use RuntimeException;
use Throwable;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerSubdomain;
use Pterodactyl\Models\ServerTerminalAccess;
use Pterodactyl\Services\Subdomains\CloudflareTunnelService;
use Illuminate\Support\Facades\Hash;

/**
 * Mengelola web terminal per server.
 *
 * Terminal berjalan di atas WebSocket Konsol Wings, bukan SSH. Setiap server
 * memiliki password sendiri dan hostname sendiri. Password disimpan sebagai
 * hash dan tidak pernah dikembalikan ke browser.
 */
class ServerTerminalService
{
    public function __construct(private CloudflareTunnelService $tunnel)
    {
    }

    public function forServer(Server $server): ?ServerTerminalAccess
    {
        return ServerTerminalAccess::query()->where('server_id', $server->id)->first();
    }

    public function ensure(Server $server): ServerTerminalAccess
    {
        $access = $this->forServer($server);
        if ($access instanceof ServerTerminalAccess) {
            return $access;
        }

        $access = ServerTerminalAccess::query()->create([
            'server_id' => $server->id,
            'slug' => $this->generateSlug($server),
        ]);

        return $access;
    }

    public function setPassword(Server $server, string $password): ServerTerminalAccess
    {
        $access = $this->ensure($server);
        $previous = $access->password_hash;

        $access->forceFill(['password_hash' => Hash::make($password)])->save();

        try {
            $this->tunnel->ensureTerminal($access);
        } catch (Throwable $exception) {
            // Jangan biarkan password aktif bila hostname belum siap: pelanggan
            // akan melihat terminal yang tidak bisa dibuka.
            $access->forceFill(['password_hash' => $previous])->save();
            report($exception);

            throw new RuntimeException('Password gagal diaktifkan karena subdomain terminal belum siap. Coba lagi.');
        }

        return $access->refresh();
    }

    public function disable(Server $server): void
    {
        $access = $this->forServer($server);
        if (!$access instanceof ServerTerminalAccess) {
            return;
        }

        $access->forceFill(['password_hash' => null])->save();

        try {
            $this->tunnel->deleteTerminal($access);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function authenticate(ServerTerminalAccess $access, string $password): bool
    {
        if (empty($access->password_hash)) {
            return false;
        }

        return Hash::check($password, $access->password_hash);
    }

    public function markUsed(ServerTerminalAccess $access): void
    {
        $access->forceFill(['last_used_at' => now()])->save();
    }

    /**
     * @return array{enabled: bool, host: string|null, url: string|null, slug: string|null, has_password: bool, last_used_at: string|null}
     */
    public function payload(?ServerTerminalAccess $access): array
    {
        if (!$access instanceof ServerTerminalAccess) {
            return [
                'enabled' => false,
                'host' => null,
                'url' => null,
                'slug' => null,
                'has_password' => false,
                'last_used_at' => null,
            ];
        }

        $enabled = $access->isEnabled();
        $host = $access->fqdn();

        return [
            'enabled' => $enabled,
            'host' => $host,
            'url' => $enabled ? 'https://' . $host . '/' : null,
            'slug' => $access->slug,
            'has_password' => $enabled,
            'last_used_at' => $access->last_used_at?->toIso8601String(),
        ];
    }

    private function generateSlug(Server $server): string
    {
        $base = 'server-' . strtolower($server->uuidShort ?: substr($server->uuid, 0, 8));
        $slug = $base;
        $counter = 2;

        while (
            ServerTerminalAccess::query()->where('slug', $slug)->exists()
            || ServerSubdomain::query()->where('subdomain', $slug)->exists()
        ) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }
}
