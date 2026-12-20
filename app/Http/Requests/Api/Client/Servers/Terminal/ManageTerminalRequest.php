<?php

namespace Pterodactyl\Http\Requests\Api\Client\Servers\Terminal;

use Pterodactyl\Models\Permission;
use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;

class ManageTerminalRequest extends ClientApiRequest
{
    /**
     * Password terminal berlaku untuk seluruh server, jadi hanya pengguna yang
     * boleh mengubah pengaturan server yang dapat membuat atau mencabutnya.
     */
    public function permission(): string
    {
        return Permission::ACTION_SETTINGS_RENAME;
    }

    public function rules(): array
    {
        if (!$this->isMethod('POST')) {
            return [];
        }

        return [
            'password' => 'required|string|min:10|max:100|confirmed',
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'Password terminal wajib diisi.',
            'password.min' => 'Password terminal minimal 10 karakter.',
            'password.max' => 'Password terminal maksimal 100 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ];
    }
}
