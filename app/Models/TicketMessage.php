<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $ticket_id
 * @property int|null $user_id
 * @property string $body
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property Ticket $ticket
 * @property User|null $user
 */
class TicketMessage extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'ticket_messages';

    /**
     * Fields that are not mass assignable.
     */
    protected $guarded = ['id', self::CREATED_AT, self::UPDATED_AT];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'ticket_id' => 'integer',
        'user_id' => 'integer',
        self::CREATED_AT => 'datetime',
        self::UPDATED_AT => 'datetime',
    ];

    public static array $validationRules = [
        'ticket_id' => 'required|integer|exists:tickets,id',
        'user_id' => 'sometimes|nullable|integer|exists:users,id',
        'body' => 'required|string|max:5000',
    ];

    /**
     * Pesan memakai ID numerik, bukan UUID seperti model lain.
     */
    public function getRouteKeyName(): string
    {
        return 'id';
    }

    /**
     * Tiket induk dari pesan ini.
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * Pengirim pesan; null berarti pesan admin/sistem.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Apakah pesan ini berasal dari admin/sistem.
     */
    public function isFromStaff(): bool
    {
        return $this->user_id === null;
    }
}
