<?php

namespace Pterodactyl\Models;

/**
 * Aturan autoheal bawaan per egg. Server mewarisi aturan ini bila belum
 * memiliki pengaturan sendiri.
 */
class EggAutohealRule extends Model
{
    protected $table = 'egg_autoheal_rules';

    protected $fillable = [
        'egg_id',
        'name',
        'enabled',
        'failure_threshold',
        'cooldown_minutes',
        'restart_limit',
        'notify_telegram',
        'auto_snapshot',
    ];

    protected $casts = [
        'egg_id' => 'integer',
        'enabled' => 'boolean',
        'failure_threshold' => 'integer',
        'cooldown_minutes' => 'integer',
        'restart_limit' => 'integer',
        'notify_telegram' => 'boolean',
        'auto_snapshot' => 'boolean',
    ];

    public function egg()
    {
        return $this->belongsTo(Egg::class);
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function scopeEnabled($query)
    {
        return $query->where('enabled', 1);
    }
}
