<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Pterodactyl\Models\Server;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;
use Pterodactyl\Http\Requests\Api\Client\Servers\GetServerRequest;

class MaintenanceStateController extends ClientApiController
{
    /**
     * Kembalikan status maintenance server tanpa data sensitif apa pun.
     */
    public function index(GetServerRequest $request, Server $server): JsonResponse
    {
        return new JsonResponse([
            'maintenance_mode' => (bool) $server->maintenance_mode,
            'reason' => $server->maintenance_reason,
        ]);
    }
}
