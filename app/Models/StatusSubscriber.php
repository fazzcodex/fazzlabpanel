<?php

namespace Pterodactyl\Models;

/**
 * Langganan notifikasi status page.
 */
class StatusSubscriber extends Model
{
    protected $table = 'status_subscribers';

    protected $fillable = [
        'user_id',
        'email',
        'telegram_chat_id',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
