<?php

namespace Pterodactyl\Models;

/**
 * Blueprint server milik user atau template resmi FazzLab.
 */
class ServerBlueprint extends Model
{
    protected $table = 'server_blueprints';

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'egg_id',
        'nest_id',
        'startup',
        'environment',
        'ports',
        'domain',
        'limits',
        'is_official',
        'is_public',
        'icon',
        'sort_order',
    ];

    protected $casts = [
        'environment' => 'array',
        'ports' => 'array',
        'domain' => 'array',
        'limits' => 'array',
        'is_official' => 'boolean',
        'is_public' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function egg()
    {
        return $this->belongsTo(Egg::class);
    }
}
