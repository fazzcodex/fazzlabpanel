<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Response;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Servers\ServerSshService;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;
use Pterodactyl\Http\Requests\Api\Client\Servers\GetServerRequest;

class ServerSshController extends ClientApiController
{
    public function __construct(private ServerSshService $sshService)
    {
        parent::__construct();
    }

    /**
     * Informasi koneksi SSH server VPS.
     */
    public function index(GetServerRequest $request, Server $server): array
    {
        return [
            'data' => $this->sshService->details($server, $request->user()->id, (bool) $request->user()->root_admin),
        ];
    }

    /**
     * Unduh private key. Hanya pemilik server atau admin yang boleh.
     */
    public function key(GetServerRequest $request, Server $server): Response
    {
        $this->ensureOwner($request, $server);

        $key = $this->sshService->privateKey($server);
        abort_if($key === null, 404, 'Server ini tidak memiliki akses SSH.');

        return response($key, 200, [
            'Content-Type' => 'application/x-pem-file',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
            'Content-Disposition' => sprintf(
                'attachment; filename="fazzlab-%s.key"',
                substr((string) $server->uuid, 0, 8)
            ),
        ]);
    }

    /**
     * Buat ulang kunci SSH server.
     */
    public function rotate(GetServerRequest $request, Server $server): array
    {
        $this->ensureOwner($request, $server);

        $access = $this->sshService->rotate($server);
        abort_if($access === null, 404, 'Server ini tidak memiliki akses SSH.');

        return [
            'data' => $this->sshService->details($server, $request->user()->id, (bool) $request->user()->root_admin),
            'message' => 'Kunci SSH baru dibuat. Unduh kunci baru sekarang.',
        ];
    }

    /**
     * Sinkronkan kunci SSH akun pemilik ke authorized_keys server.
     */
    public function sync(GetServerRequest $request, Server $server): array
    {
        $this->ensureOwner($request, $server);

        $this->sshService->sync($server);

        return [
            'data' => $this->sshService->details($server, $request->user()->id, (bool) $request->user()->root_admin),
            'message' => 'Kunci SSH akun berhasil disinkronkan.',
        ];
    }

    private function ensureOwner(GetServerRequest $request, Server $server): void
    {
        abort_unless(
            $request->user()->root_admin || $request->user()->id === $server->owner_id,
            403,
            'Hanya pemilik server yang bisa mengelola kunci SSH.'
        );
    }
}
