<?php

namespace Pterodactyl\Services\Fazz;

use Illuminate\Validation\ValidationException;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerSecret;
use Pterodactyl\Models\User;

/**
 * Secrets Vault per server: nilai terenkripsi, histori versi, dan rollback.
 */
class SecretsVaultService
{
    public function __construct(private FazzActivityService $activity)
    {
    }

    /**
     * Daftar variabel egg yang bisa dipakai sebagai kunci rahasia.
     */
    public function availableKeys(Server $server): array
    {
        return $server->egg->variables()
            ->orderBy('name')
            ->get(['id', 'name', 'env_variable', 'description'])
            ->map(function ($variable) use ($server) {
                return [
                    'key' => $variable->env_variable,
                    'name' => $variable->name,
                    'description' => $variable->description,
                    'has_secret' => ServerSecret::query()
                        ->where('server_id', $server->id)
                        ->where('key', $variable->env_variable)
                        ->where('is_active', 1)
                        ->exists(),
                ];
            })
            ->all();
    }

    public function secrets(Server $server): array
    {
        return ServerSecret::query()
            ->where('server_id', $server->id)
            ->orderByDesc('is_active')
            ->orderBy('key')
            ->get()
            ->map(function (ServerSecret $secret) {
                return [
                    'id' => $secret->id,
                    'key' => $secret->key,
                    'masked' => $secret->maskedValue(),
                    'version' => $secret->version,
                    'is_active' => $secret->is_active,
                    'note' => $secret->note,
                    'updated_at' => $secret->updated_at?->toIso8601String(),
                ];
            })
            ->all();
    }

    /**
     * Simpan versi baru. Nilai lama tetap tersimpan untuk rollback.
     */
    public function put(Server $server, User $user, string $key, string $value, ?string $note = null): ServerSecret
    {
        $this->assertKey($server, $key);

        if (mb_strlen($value) < 1 || mb_strlen($value) > 4096) {
            throw ValidationException::withMessages(['value' => 'Nilai rahasia harus antara 1 dan 4096 karakter.']);
        }

        $previous = ServerSecret::query()
            ->where('server_id', $server->id)
            ->where('key', $key)
            ->where('is_active', 1)
            ->first();

        $secret = ServerSecret::query()->create([
            'server_id' => $server->id,
            'user_id' => $user->id,
            'key' => $key,
            'value' => $value,
            'version' => $previous ? $previous->version + 1 : 1,
            'is_active' => 1,
            'note' => $note,
        ]);

        if ($previous) {
            $previous->forceFill(['is_active' => 0])->save();
        }

        ServerSecretSync::sync($server, $key, $value);

        $this->activity->log(
            $user,
            'secret.updated',
            'Rahasia server diperbarui',
            sprintf('%s versi %d', $key, $secret->version),
            ['server_id' => $server->id, 'key' => $key, 'version' => $secret->version],
            Server::class,
            $server->id
        );

        return $secret;
    }

    /**
     * Kembalikan versi lama sebagai versi baru (nilai tidak pernah ditampilkan).
     */
    public function rollback(ServerSecret $target, User $user): ServerSecret
    {
        $server = $target->server;
        if (!$server) {
            throw new \RuntimeException('Server tidak ditemukan.');
        }

        $current = ServerSecret::query()
            ->where('server_id', $server->id)
            ->where('key', $target->key)
            ->where('is_active', 1)
            ->first();

        if ($current && $current->id === $target->id) {
            throw ValidationException::withMessages(['secret' => 'Versi ini sudah aktif.']);
        }

        $restored = ServerSecret::query()->create([
            'server_id' => $server->id,
            'user_id' => $user->id,
            'key' => $target->key,
            'value' => (string) $target->value,
            'version' => $current ? $current->version + 1 : $target->version + 1,
            'is_active' => 1,
            'note' => sprintf('Rollback dari versi %d', $target->version),
        ]);

        if ($current) {
            $current->forceFill(['is_active' => 0])->save();
        }

        ServerSecretSync::sync($server, $target->key, (string) $target->value);

        $this->activity->log(
            $user,
            'secret.rollback',
            'Rahasia server dikembalikan',
            sprintf('%s ke versi %d', $target->key, $target->version),
            ['server_id' => $server->id, 'key' => $target->key, 'version' => $restored->version],
            Server::class,
            $server->id
        );

        return $restored;
    }

    public function history(Server $server, string $key): array
    {
        return ServerSecret::query()
            ->where('server_id', $server->id)
            ->where('key', $key)
            ->orderByDesc('version')
            ->get()
            ->map(function (ServerSecret $secret) {
                return [
                    'id' => $secret->id,
                    'version' => $secret->version,
                    'masked' => $secret->maskedValue(),
                    'note' => $secret->note,
                    'is_active' => (bool) $secret->is_active,
                    'created_at' => $secret->created_at?->toIso8601String(),
                ];
            })
            ->all();
    }

    private function assertKey(Server $server, string $key): void
    {
        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
            throw ValidationException::withMessages(['key' => 'Kunci harus huruf kapital, angka, atau underscore.']);
        }

        $exists = $server->egg->variables()
            ->where('env_variable', $key)
            ->exists();

        if (!$exists) {
            throw ValidationException::withMessages(['key' => 'Kunci tidak terdaftar pada egg server ini.']);
        }
    }
}
