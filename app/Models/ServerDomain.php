<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $server_id
 * @property string $domain
 * @property string $status
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property Server $server
 */
class ServerDomain extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'server_domains';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = ['server_id', 'domain', 'status'];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'server_id' => 'integer',
        'status' => 'string',
    ];

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
