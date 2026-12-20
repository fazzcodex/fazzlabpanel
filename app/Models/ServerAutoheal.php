<?php

namespace Pterodactyl\Models;

/**
 * Pengaturan autoheal untuk satu server.
 */
class ServerAutoheal extends Model
{
    protected $table = 'server_autoheals';

    protected $fillable = [
        'server_id',
        'egg_id',
        'user_id',
        'enabled',
        'cooldown_minutes',
        'max_restarts',
        'failure_threshold',
        'failure_count',
        'notify_telegram',
        'use_egg_rule',
        'auto_snapshot',
        'restarts_count',
        'last_restarted_at',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'auto_snapshot' => 'boolean',
        'notify_telegram' => 'boolean',
        'use_egg_rule' => 'boolean',
        'cooldown_minutes' => 'integer',
        'max_restarts' => 'integer',
        'failure_threshold' => 'integer',
        'failure_count' => 'integer',
        'egg_id' => 'integer',
        'restarts_count' => 'integer',
        'last_restarted_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function server()
    {
        return $this->belongsTo(Server::class);
    }
}
