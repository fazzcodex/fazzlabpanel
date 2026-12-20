<?php

namespace Pterodactyl\Services\Fazz;

use Pterodactyl\Models\User;
use Pterodactyl\Models\UserActivity;

/**
 * Catat aktivitas FazzLab yang ditampilkan pada timeline pengguna.
 */
class FazzActivityService
{
    /**
     * Simpan satu entri timeline. Tidak pernah menyimpan secret atau token.
     */
    public function log(
        User $user,
        string $type,
        string $title,
        ?string $description = null,
        array $meta = [],
        ?string $subjectType = null,
        ?int $subjectId = null
    ): UserActivity {
        return UserActivity::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'description' => $description,
            'meta' => $this->sanitize($meta),
            'icon' => $this->iconFor($type),
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
        ]);
    }

    /**
     * Hapus field sensitif sebelum ditulis ke database.
     */
    private function sanitize(array $meta): array
    {
        $blocked = ['token', 'secret', 'password', 'api_key', 'authorization', 'value'];

        return collect($meta)->filter(function ($value, $key) use ($blocked) {
            return !in_array(strtolower((string) $key), $blocked, true);
        })->map(function ($value) {
            return is_scalar($value) ? (string) $value : null;
        })->filter()->all();
    }

    private function iconFor(string $type): string
    {
        if (str_contains($type, 'payment') || str_contains($type, 'invoice') || str_contains($type, 'order')) {
            return 'fa fa-wallet';
        }
        if (str_contains($type, 'domain') || str_contains($type, 'ssl')) {
            return 'fa fa-globe';
        }
        if (str_contains($type, 'server') || str_contains($type, 'staging') || str_contains($type, 'backup') || str_contains($type, 'autoheal')) {
            return 'fa fa-server';
        }
        if (str_contains($type, 'security') || str_contains($type, 'session') || str_contains($type, 'secret')) {
            return 'fa fa-shield';
        }

        return 'fa fa-check';
    }
}
