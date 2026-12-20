<?php

namespace Pterodactyl\Models;

/**
 * Pengiriman berkas backup otomatis ke Telegram untuk satu server.
 */
class BackupTelegramDelivery extends Model
{
    protected $table = 'backup_telegram_deliveries';

    protected $fillable = [
        'server_id',
        'user_id',
        'enabled',
        'chat_id',
        'interval_days',
        'next_send_at',
        'last_sent_at',
        'last_backup_id',
        'last_error',
    ];

    protected $casts = [
        'server_id' => 'integer',
        'user_id' => 'integer',
        'enabled' => 'boolean',
        'interval_days' => 'integer',
        'next_send_at' => 'datetime',
        'last_sent_at' => 'datetime',
        'last_backup_id' => 'integer',
    ];

    public function server()
    {
        return $this->belongsTo(Server::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeDue($query)
    {
        return $query->where('enabled', 1)
            ->where(function ($query) {
                $query->whereNull('next_send_at')->orWhere('next_send_at', '<=', now());
            });
    }
}
