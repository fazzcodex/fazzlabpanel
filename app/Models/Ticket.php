<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $subject
 * @property string|null $category
 * @property string $status
 * @property string $priority
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property User $user
 * @property \Illuminate\Database\Eloquent\Collection|TicketMessage[] $messages
 */
class Ticket extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_PENDING = 'pending';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_PENDING,
        self::STATUS_CLOSED,
    ];

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_HIGH = 'high';

    public const PRIORITIES = [
        self::PRIORITY_LOW,
        self::PRIORITY_NORMAL,
        self::PRIORITY_HIGH,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'tickets';

    /**
     * Fields that are not mass assignable.
     */
    protected $guarded = ['id', self::CREATED_AT, self::UPDATED_AT];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'user_id' => 'integer',
        self::CREATED_AT => 'datetime',
        self::UPDATED_AT => 'datetime',
    ];

    public static array $validationRules = [
        'user_id' => 'required|integer|exists:users,id',
        'subject' => 'required|string|max:191',
        'category' => 'sometimes|nullable|string|max:64',
        'status' => 'sometimes|string|in:' . self::STATUS_OPEN . ',' . self::STATUS_PENDING . ',' . self::STATUS_CLOSED,
        'priority' => 'sometimes|string|in:' . self::PRIORITY_LOW . ',' . self::PRIORITY_NORMAL . ',' . self::PRIORITY_HIGH,
    ];

    /**
     * Tiket memakai ID numerik, bukan UUID seperti model lain.
     */
    public function getRouteKeyName(): string
    {
        return 'id';
    }

    /**
     * Pengguna yang membuka tiket.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Percakapan pada tiket ini.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class);
    }
}
