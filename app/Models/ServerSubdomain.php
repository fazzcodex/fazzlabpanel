<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $server_id
 * @property string $subdomain
 * @property string $fqdn
 * @property int $port
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property Server $server
 */
class ServerSubdomain extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'server_subdomains';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = ['server_id', 'subdomain', 'fqdn', 'port'];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'server_id' => 'integer',
        'port' => 'integer',
    ];

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
