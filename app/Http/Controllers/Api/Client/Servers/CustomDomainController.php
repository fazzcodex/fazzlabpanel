<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use RuntimeException;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerDomain;
use Pterodactyl\Http\Requests\Api\Client\Servers\GetServerRequest;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;
use Pterodactyl\Services\Subdomains\CustomDomainService;
use Pterodactyl\Http\Requests\Api\Client\Servers\Subdomain\ManageCustomDomainRequest;

class CustomDomainController extends ClientApiController
{
    public function __construct(private CustomDomainService $domainService)
    {
        parent::__construct();
    }

    /**
     * Ambil domain kustom yang sedang dipakai server (bisa null).
     */
    public function index(GetServerRequest $request, Server $server): array
    {
        $domain = $this->domainService->forServer($server);

        return ['data' => $domain instanceof ServerDomain ? $this->domainService->payload($domain) : null];
    }

    /**
     * Ajukan domain kustom baru; status awalnya pending verifikasi TXT.
     */
    public function store(ManageCustomDomainRequest $request, Server $server): array
    {
        try {
            $domain = $this->domainService->request($server, (string) $request->validated('domain'));
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['domain' => $exception->getMessage()]);
        }

        return ['data' => $this->domainService->payload($domain)];
    }

    /**
     * Verifikasi TXT record dan aktifkan CNAME + SSL otomatis.
     */
    public function verify(ManageCustomDomainRequest $request, Server $server): array
    {
        try {
            $domain = $this->domainService->verify($server);
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['domain' => $exception->getMessage()]);
        }

        return ['data' => $this->domainService->payload($domain)];
    }

    /**
     * Hapus domain kustom server.
     */
    public function destroy(ManageCustomDomainRequest $request, Server $server): Response
    {
        try {
            $this->domainService->delete($server);
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['domain' => $exception->getMessage()]);
        }

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
