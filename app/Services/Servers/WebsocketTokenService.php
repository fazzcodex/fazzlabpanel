<?php

namespace Pterodactyl\Services\Servers;

use Carbon\CarbonImmutable;
use Pterodactyl\Enum\JwtScope;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use Pterodactyl\Exceptions\Http\HttpForbiddenException;
use Pterodactyl\Services\Nodes\NodeJWTService;

/**
 * Membuat token WebSocket Wings untuk satu user dan satu server.
 *
 * Dipakai oleh API panel dan oleh web terminal per server. Logika transfer
 * tetap sama: bila server sedang dipindahkan, koneksi diarahkan ke node baru.
 */
class WebsocketTokenService
{
    public function __construct(
        private NodeJWTService $jwtService,
        private GetUserPermissionsService $permissionsService
    ) {
    }

    /**
     * @param array<int, string>|null $permissions Batasi izin untuk token terminal.
     * @return array{token: string, socket: string}
     */
    public function handle(Server $server, User $user, ?array $permissions = null): array
    {
        $permissions = $permissions ?? $this->permissionsService->handle($server, $user);

        $node = $server->node;
        if (!is_null($server->transfer)) {
            if (!in_array('admin.websocket.transfer', $permissions)) {
                throw new HttpForbiddenException('You do not have permission to view server transfer logs.');
            }

            if ($server->transfer->archived) {
                $node = $server->transfer->newNode;
            }
        }

        $token = $this->jwtService
            ->setExpiresAt(CarbonImmutable::now()->addMinutes(10))
            ->setUser($user)
            ->setClaims([
                'server_uuid' => $server->uuid,
                'permissions' => $permissions,
            ])
            ->setScopes(JwtScope::Websocket)
            ->handle($node, $user->id . $server->uuid);

        $socket = str_replace(
            ['https://', 'http://'],
            ['wss://', 'ws://'],
            $node->getConnectionAddress()
        );

        return [
            'token' => $token->toString(),
            'socket' => $socket . sprintf('/api/servers/%s/ws', $server->uuid),
        ];
    }
}
