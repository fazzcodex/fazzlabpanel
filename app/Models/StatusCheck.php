<?php

namespace Pterodactyl\Models;

/**
 * Komponen yang ditampilkan pada status page.
 */
class StatusCheck extends Model
{
    protected $table = 'status_checks';

    protected $fillable = [
        'name',
        'category',
        'target',
        'status',
        'response_ms',
        'last_checked_at',
    ];

    protected $casts = [
        'response_ms' => 'integer',
        'last_checked_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function scopeOperational($query)
    {
        return $query->where('status', 'operational');
    }
}
