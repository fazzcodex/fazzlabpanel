<?php

namespace Pterodactyl\Services\Fazz;

use Ramsey\Uuid\Uuid;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerPool;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Store\PlanFeatureService;

/**
 * Kuota pooling Kelas/Tim. Anggota berbagi satu batas jumlah server.
 * 0/null berarti tidak dibatasi dan root_admin selalu dibebaskan.
 */
class ServerPoolService
{
    public function __construct(private PlanFeatureService $features)
    {
    }

    public function poolFor(User $user): ?ServerPool
    {
        return $user->pools()->first();
    }

    public function serverCount(ServerPool $pool): int
    {
        $ids = $pool->members()->pluck('users.id')->all();
        if ($ids === []) {
            return 0;
        }

        return Server::query()->whereIn('owner_id', $ids)->count();
    }

    public function limitFor(User $user): ?int
    {
        if ($user->root_admin) {
            return null;
        }

        $pool = $this->activePool($user);
        $raw = $pool?->max_servers ?? $user->max_servers;
        $limit = $raw === null ? 0 : (int) $raw;

        return $limit > 0 ? $limit : null;
    }

    /**
     * Dipanggil oleh ServerCreationService sebelum server dibuat.
     *
     * @param array<string,mixed> $data
     */
    public function assertServerCount(User $user, array $data): void
    {
        if ($user->root_admin) {
            return;
        }

        $limit = $this->limitFor($user);
        if ($limit === null) {
            return;
        }

        $pool = $this->activePool($user);
        $count = $pool !== null
            ? $this->serverCount($pool)
            : Server::query()->where('owner_id', $user->id)->count();

        // Pindah VPS: server lama diarsipkan dan tidak boleh dihitung dua kali.
        $replacedServerId = (int) Arr::get($data, '_replaces_server_id', 0);
        if ($replacedServerId > 0) {
            $isOwned = Server::query()
                ->where('id', $replacedServerId)
                ->where('owner_id', $user->id)
                ->exists();
            if ($isOwned) {
                $count--;
            }
        }

        if ($count >= $limit) {
            throw ValidationException::withMessages([
                'owner_id' => sprintf(
                    'Kuota %s sudah penuh (maksimal %d server).',
                    $pool !== null ? 'kelas/tim' : 'server',
                    $limit
                ),
            ]);
        }
    }

    /**
     * @return array<string,mixed>
     */
    public function report(User $user): array
    {
        $enabled = $this->features->enabled($user, 'pooling');
        $pool = $enabled ? $this->poolFor($user) : null;
        $members = [];

        if ($pool !== null) {
            $members = $pool->members()
                ->get(['users.id', 'users.username', 'users.email'])
                ->map(static fn (User $member) => [
                    'id' => $member->id,
                    'username' => $member->username,
                    'role' => $member->pivot->role ?? 'member',
                    'servers' => Server::query()->where('owner_id', $member->id)->count(),
                ])
                ->all();
        }

        return [
            'enabled' => $enabled,
            'pool' => $pool !== null ? [
                'id' => $pool->id,
                'uuid' => $pool->uuid,
                'name' => $pool->name,
                'description' => $pool->description,
                'max_servers' => $pool->max_servers !== null ? (int) $pool->max_servers : null,
            ] : null,
            'limit' => $this->limitFor($user),
            'used' => $pool !== null
                ? $this->serverCount($pool)
                : Server::query()->where('owner_id', $user->id)->count(),
            'members' => $members,
        ];
    }

    /**
     * @param array<string,mixed> $data
     */
    public function create(array $data): ServerPool
    {
        return DB::transaction(function () use ($data) {
            $pool = ServerPool::query()->create([
                'uuid' => Uuid::uuid4()->toString(),
                'name' => trim((string) $data['name']),
                'description' => !empty($data['description']) ? trim((string) $data['description']) : null,
                'owner_id' => (int) $data['owner_id'],
                'max_servers' => !empty($data['max_servers']) ? (int) $data['max_servers'] : null,
            ]);

            $owner = User::query()->findOrFail($pool->owner_id);
            $this->addMember($pool, $owner, 'owner');

            return $pool;
        });
    }

    /**
     * @param array<string,mixed> $data
     */
    public function update(ServerPool $pool, array $data): ServerPool
    {
        $pool->forceFill([
            'name' => trim((string) ($data['name'] ?? $pool->name)),
            'description' => array_key_exists('description', $data)
                ? ($data['description'] !== null && trim((string) $data['description']) !== '' ? trim((string) $data['description']) : null)
                : $pool->description,
            'max_servers' => array_key_exists('max_servers', $data)
                ? (!empty($data['max_servers']) ? (int) $data['max_servers'] : null)
                : $pool->max_servers,
        ])->save();

        return $pool;
    }

    public function addMember(ServerPool $pool, User $user, string $role = 'member'): void
    {
        $existing = $this->poolFor($user);
        if ($existing !== null && $existing->id !== $pool->id) {
            throw ValidationException::withMessages([
                'user_id' => 'Pengguna sudah menjadi anggota kelas/tim lain.',
            ]);
        }

        if (!$pool->members()->where('users.id', $user->id)->exists()) {
            $pool->members()->attach($user->id, ['role' => $role]);
        }
    }

    public function removeMember(ServerPool $pool, User $user): void
    {
        if ($user->id === $pool->owner_id) {
            throw ValidationException::withMessages([
                'user_id' => 'Pemilik kelas/tim tidak bisa dikeluarkan.',
            ]);
        }

        $pool->members()->detach($user->id);
    }

    public function destroy(ServerPool $pool): void
    {
        $pool->members()->detach();
        $pool->delete();
    }

    private function activePool(User $user): ?ServerPool
    {
        return $this->features->enabled($user, 'pooling') ? $this->poolFor($user) : null;
    }
}
