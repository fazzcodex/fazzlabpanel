<?php

namespace Pterodactyl\Models;

/**
 * Aktivitas user yang ditampilkan sebagai timeline gabungan.
 */
class UserActivity extends Model
{
    protected $table = 'user_activities';

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'description',
        'meta',
        'icon',
        'subject_type',
        'subject_id',
    ];

    protected $casts = [
        'meta' => 'array',
        'subject_id' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}
