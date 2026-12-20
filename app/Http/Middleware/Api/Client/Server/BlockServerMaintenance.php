<?php

namespace Pterodactyl\Http\Middleware\Api\Client\Server;

use Closure;
use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Blocks mutating client API actions while a server is in maintenance mode.
 * Administrators and read-only requests are intentionally allowed through so
 * the console and status remain visible.
 */
class BlockServerMaintenance
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        /** @var Server|null $server */
        $server = $request->route()?->parameter('server');

        if (
            $server instanceof Server
            && $server->maintenance_mode
            && !$request->user()?->root_admin
        ) {
            throw new AccessDeniedHttpException(
                'Server sedang dalam mode maintenance. Coba lagi setelah maintenance selesai.'
            );
        }

        return $next($request);
    }
}
