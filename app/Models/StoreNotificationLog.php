<?php

namespace Pterodactyl\Models;

/**
 * Riwayat notifikasi owner yang dikirim lewat Telegram.
 *
 * @property int $id
 * @property string $event
 * @property string $channel
 * @property int|null $user_id
 * @property int|null $order_id
 * @property string $status
 * @property string|null $message
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class StoreNotificationLog extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'store_notification_logs';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'event',
        'channel',
        'user_id',
        'order_id',
        'status',
        'message',
        'created_at',
        'updated_at',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'event' => 'string',
        'channel' => 'string',
        'user_id' => 'integer',
        'order_id' => 'integer',
        'status' => 'string',
        'message' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
