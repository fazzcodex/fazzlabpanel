<?php

namespace Pterodactyl\Http\Requests\Api\Client\Servers\Subdomain;

use Pterodactyl\Models\Permission;
use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;

class ManageCustomDomainRequest extends ClientApiRequest
{
    /**
     * Mengubah domain dianggap sama sensitifnya dengan mengubah nama server.
     */
    public function permission(): string
    {
        return Permission::ACTION_SETTINGS_RENAME;
    }

    /**
     * Hanya endpoint pembuatan domain yang mengirim field domain.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        if ($this->isMethod('DELETE') || str_ends_with($this->path(), '/verify')) {
            return [];
        }

        return [
            'domain' => 'required|string|max:255',
        ];
    }
}
