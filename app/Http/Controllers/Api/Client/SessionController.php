<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;

class SessionController extends ClientApiController
{
    /**
     * Returns the sessions belonging to the authenticated user.
     */
    public function index(ClientApiRequest $request): JsonResponse
    {
        if (!$this->usesDatabaseSessions()) {
            return new JsonResponse(['data' => []]);
        }

        $userId = $this->userId($request);
        $currentId = $this->currentSessionId($request);

        $sessions = DB::table($this->table())
            ->where('user_id', $userId)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity']);

        return new JsonResponse([
            'data' => $sessions->map(function (object $session) use ($currentId): array {
                return [
                    'id' => (string) $session->id,
                    'ip_address' => $session->ip_address,
                    'user_agent' => $session->user_agent,
                    'last_activity' => (int) $session->last_activity,
                    'device_label' => $this->deviceLabel((string) ($session->user_agent ?? '')),
                    'is_current' => (string) $session->id === (string) $currentId,
                ];
            })->all(),
        ]);
    }

    /**
     * Revokes a single session. The session currently in use can never be revoked here.
     */
    public function destroy(ClientApiRequest $request, string $id): Response
    {
        if (!$this->usesDatabaseSessions()) {
            return $this->returnNoContent();
        }

        if ($id === $this->currentSessionId($request)) {
            throw ValidationException::withMessages([
                'id' => 'Tidak dapat mencabut sesi yang sedang digunakan.',
            ]);
        }

        $userId = $this->userId($request);
        $exists = DB::table($this->table())
            ->where('id', $id)
            ->where('user_id', $userId)
            ->exists();

        if (!$exists) {
            throw ValidationException::withMessages([
                'id' => 'Sesi tidak ditemukan atau bukan milik kamu.',
            ]);
        }

        DB::table($this->table())
            ->where('id', $id)
            ->where('user_id', $userId)
            ->delete();

        return $this->returnNoContent();
    }

    /**
     * Revokes every session for this user except the current one.
     */
    public function destroyAll(ClientApiRequest $request): JsonResponse
    {
        if (!$this->usesDatabaseSessions()) {
            return new JsonResponse(['data' => ['deleted' => 0]]);
        }

        $userId = $this->userId($request);
        $currentId = $this->currentSessionId($request);

        // Permintaan melalui API key mungkin tidak membawa sesi web; pertahankan
        // sesi terakhir yang digunakan agar pengguna tidak terkunci dari panel.
        if ($currentId === '') {
            $currentId = (string) (DB::table($this->table())
                ->where('user_id', $userId)
                ->orderByDesc('last_activity')
                ->value('id') ?? '');
        }

        $deleted = DB::table($this->table())
            ->where('user_id', $userId)
            ->where('id', '!=', $currentId)
            ->delete();

        return new JsonResponse(['data' => ['deleted' => $deleted]]);
    }

    /**
     * Retrieves a human readable device description from a user agent string.
     */
    private function deviceLabel(string $userAgent): string
    {
        if (trim($userAgent) === '') {
            return 'Perangkat tidak dikenal';
        }

        $lower = strtolower($userAgent);

        $browser = match (true) {
            str_contains($lower, 'edg/') || str_contains($lower, 'edgios/') => 'Edge',
            str_contains($lower, 'opr/') || str_contains($lower, 'opera') => 'Opera',
            str_contains($lower, 'firefox/') => 'Firefox',
            str_contains($lower, 'chrome/') || str_contains($lower, 'crios/') => 'Chrome',
            str_contains($lower, 'safari/') => 'Safari',
            default => null,
        };

        $platform = match (true) {
            str_contains($lower, 'windows') => 'Windows',
            str_contains($lower, 'android') => 'Android',
            str_contains($lower, 'iphone') || str_contains($lower, 'ipad') => 'iOS',
            str_contains($lower, 'mac os x') || str_contains($lower, 'macintosh') => 'macOS',
            str_contains($lower, 'linux') => 'Linux',
            default => null,
        };

        $parts = array_filter([$browser, $platform]);
        if (count($parts) === 0) {
            return Str::limit($userAgent, 60);
        }

        return implode(' di ', $parts);
    }

    private function usesDatabaseSessions(): bool
    {
        return config('session.driver') === 'database';
    }

    private function table(): string
    {
        return (string) config('session.table', 'sessions');
    }

    private function userId(ClientApiRequest $request): int
    {
        return (int) (Auth::id() ?? $request->user()?->id);
    }

    private function currentSessionId(ClientApiRequest $request): string
    {
        try {
            return (string) $request->session()->getId();
        } catch (\Throwable $exception) {
            return '';
        }
    }
}
