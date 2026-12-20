<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;
use Pterodactyl\Http\Requests\Api\Client\Servers\GetServerRequest;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Fazz\DomainCheckerService;

class DomainHealthController extends ClientApiController
{
    public function __construct(private DomainCheckerService $checker)
    {
        parent::__construct();
    }

    public function __invoke(GetServerRequest $request, Server $server): array
    {
        return ['data' => $this->checker->payload($server)];
    }

    /**
     * Ulangi pemeriksaan tanpa cache dan simpan hasil terbaru.
     */
    public function retry(GetServerRequest $request, Server $server): array
    {
        return ['data' => $this->checker->payload($server, true)];
    }
}
