<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use RuntimeException;
use Pterodactyl\Models\Server;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Services\Servers\ServerTerminalService;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;
use Pterodactyl\Http\Requests\Api\Client\Servers\GetServerRequest;
use Pterodactyl\Http\Requests\Api\Client\Servers\Terminal\ManageTerminalRequest;

class TerminalController extends ClientApiController
{
    public function __construct(private ServerTerminalService $terminalService)
    {
        parent::__construct();
    }

    /**
     * Informasi terminal web server. Password tidak pernah ikut dikembalikan.
     */
    public function index(GetServerRequest $request, Server $server): array
    {
        return [
            'data' => $this->terminalService->payload($this->terminalService->forServer($server)),
        ];
    }

    /**
     * Aktifkan atau ganti password terminal server.
     */
    public function store(ManageTerminalRequest $request, Server $server): array
    {
        try {
            $access = $this->terminalService->setPassword($server, (string) $request->input('password'));
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['password' => $exception->getMessage()]);
        }

        return [
            'data' => $this->terminalService->payload($access),
            'message' => 'Password terminal aktif. Buka alamat terminal untuk mulai.',
        ];
    }

    /**
     * Cabut password dan hostname terminal server.
     */
    public function destroy(ManageTerminalRequest $request, Server $server): array
    {
        $this->terminalService->disable($server);

        return [
            'data' => $this->terminalService->payload($this->terminalService->forServer($server)),
            'message' => 'Terminal web dinonaktifkan.',
        ];
    }
}
