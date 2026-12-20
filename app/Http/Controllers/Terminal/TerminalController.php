<?php

namespace Pterodactyl\Http\Controllers\Terminal;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Models\ServerTerminalAccess;
use Pterodactyl\Models\Permission;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Servers\ServerTerminalService;
use Pterodactyl\Services\Servers\WebsocketTokenService;

/**
 * Halaman terminal web per server.
 *
 * Route ini hanya terdaftar pada hostname server-<uuid>.<domain terminal>.
 * Autentikasi memakai password server yang tersimpan sebagai hash. Sesi
 * disimpan pada cookie session Laravel yang bersifat host-only sehingga tidak
 * bisa dipakai di panel atau terminal server lain.
 */
class TerminalController extends Controller
{
    public function __construct(
        private ServerTerminalService $terminalService,
        private WebsocketTokenService $tokenService
    ) {
    }

    public function show(Request $request): Response
    {
        $access = $this->resolve($request);
        $server = $access->server;

        if (!$this->isAuthenticated($request, $access)) {
            return response()
                ->view('terminal.login', [
                    'host' => $access->fqdn(),
                    'serverName' => $server->name,
                ])
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }

        return response()
            ->view('terminal.index', [
                'host' => $access->fqdn(),
                'serverName' => $server->name,
                'serverUuid' => $server->uuid,
                'serverAvailable' => $server->isInstalled() && !$server->isSuspended(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    public function login(Request $request): RedirectResponse
    {
        $access = $this->resolve($request);

        $data = $request->validate([
            'password' => 'required|string|max:100',
        ], [
            'password.required' => 'Password terminal wajib diisi.',
        ]);

        if (!$this->terminalService->authenticate($access, (string) $data['password'])) {
            throw ValidationException::withMessages([
                'password' => 'Password terminal salah. Periksa kembali password dari panel.',
            ]);
        }

        $request->session()->regenerate();
        $this->storeAuth($request, $access);
        $this->terminalService->markUsed($access);

        return redirect()->to('/');
    }

    public function logout(Request $request): RedirectResponse
    {
        $access = $this->resolve($request);
        $request->session()->forget($this->sessionKey($access));
        $request->session()->regenerateToken();

        return redirect()->to('/');
    }

    /**
     * Terbitkan token WebSocket Wings setelah sesi terminal tervalidasi.
     */
    public function token(Request $request): JsonResponse
    {
        $access = $this->resolve($request);
        $this->ensureAuthenticated($request, $access);

        $server = $access->server;

        if (!$server->isInstalled() || $server->isSuspended()) {
            return new JsonResponse([
                'error' => 'Server sedang tidak tersedia. Coba lagi setelah server selesai dipasang atau diaktifkan.',
            ], 423);
        }

        $owner = $server->user;
        if (is_null($owner)) {
            return new JsonResponse(['error' => 'Pemilik server tidak ditemukan.'], 409);
        }

        $this->terminalService->markUsed($access);

        // Terminal hanya boleh membuka konsol dan mengirim perintah. Izin
        // power, file, backup, dan admin tidak ikut diberikan meskipun pemilik
        // server memilikinya di panel.
        return new JsonResponse($this->tokenService->handle($server, $owner, [
            Permission::ACTION_WEBSOCKET_CONNECT,
            Permission::ACTION_CONTROL_CONSOLE,
        ]));
    }

    private function resolve(Request $request): ServerTerminalAccess
    {
        abort_unless((bool) config('fazzlab.terminal_enabled'), 404);

        $slug = (string) $request->route('terminalSlug');

        $access = ServerTerminalAccess::query()
            ->where('slug', $slug)
            ->whereNotNull('password_hash')
            ->with('server')
            ->first();

        abort_if(is_null($access) || is_null($access->server), 404);

        return $access;
    }

    private function sessionKey(ServerTerminalAccess $access): string
    {
        return 'terminal.authenticated.' . $access->id;
    }

    private function storeAuth(Request $request, ServerTerminalAccess $access): void
    {
        $minutes = max(5, (int) config('fazzlab.terminal_session_minutes', 720));

        $request->session()->put($this->sessionKey($access), [
            'expires' => now()->addMinutes($minutes)->getTimestamp(),
            'stamp' => $this->passwordStamp($access),
        ]);
    }

    private function isAuthenticated(Request $request, ServerTerminalAccess $access): bool
    {
        $state = $request->session()->get($this->sessionKey($access));

        if (!is_array($state) || !isset($state['expires'], $state['stamp'])) {
            return false;
        }

        if (!is_int($state['expires']) || $state['expires'] <= now()->getTimestamp()) {
            return false;
        }

        // Ganti password atau cabut akses langsung membatalkan sesi terminal lama.
        return hash_equals($this->passwordStamp($access), (string) $state['stamp']);
    }

    private function passwordStamp(ServerTerminalAccess $access): string
    {
        return hash('sha256', (string) $access->password_hash);
    }

    private function ensureAuthenticated(Request $request, ServerTerminalAccess $access): void
    {
        abort_unless(
            $this->isAuthenticated($request, $access),
            401,
            'Silakan masuk ke terminal terlebih dahulu.'
        );
    }
}
