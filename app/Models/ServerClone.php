<?php

namespace Pterodactyl\Models;

/**
 * Server staging yang dibuat dari server produksi.
 */
class ServerClone extends Model
{
    protected $table = 'server_clones';

    protected $fillable = [
        'user_id',
        'source_server_id',
        'staging_server_id',
        'status',
        'domain',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function source()
    {
        return $this->belongsTo(Server::class, 'source_server_id');
    }

    public function staging()
    {
        return $this->belongsTo(Server::class, 'staging_server_id');
    }
}
