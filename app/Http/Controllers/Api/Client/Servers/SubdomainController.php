<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use RuntimeException;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerSubdomain;
use Pterodactyl\Http\Requests\Api\Client\Servers\GetServerRequest;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;
use Pterodactyl\Http\Requests\Api\Client\Servers\Subdomain\ManageSubdomainRequest;
use Pterodactyl\Services\Subdomains\CloudflareTunnelService;

class SubdomainController extends ClientApiController
{
    public function __construct(private CloudflareTunnelService $subdomainService)
    {
        parent::__construct();
    }

    /**
     * Ambil subdomain yang sedang dipakai server (bisa null).
     */
    public function index(GetServerRequest $request, Server $server): array
    {
        $subdomain = $this->subdomainService->forServer($server);

        return ['data' => $subdomain instanceof ServerSubdomain ? $this->subdomainService->payload($subdomain) : null];
    }

    /**
     * Buat subdomain baru, atau perbarui yang sudah ada.
     */
    public function store(ManageSubdomainRequest $request, Server $server): array
    {
        try {
            $subdomain = $this->subdomainService->ensure($server);
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['subdomain' => $exception->getMessage()]);
        }

        return ['data' => $this->subdomainService->payload($subdomain)];
    }

    /**
     * Hapus subdomain server.
     */
    public function destroy(ManageSubdomainRequest $request, Server $server): Response
    {
        try {
            $this->subdomainService->delete($server);
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['subdomain' => $exception->getMessage()]);
        }

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
