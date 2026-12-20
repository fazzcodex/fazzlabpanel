<?php

namespace Pterodactyl\Http\Requests\Api\Client\Servers\Subdomain;

use Pterodactyl\Models\Permission;
use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;

class ManageSubdomainRequest extends ClientApiRequest
{
    /**
     * Mengubah subdomain dianggap sama sensitifnya dengan mengubah nama server.
     */
    public function permission(): string
    {
        return Permission::ACTION_SETTINGS_RENAME;
    }
}
