<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pterodactyl\Models\Announcement.
 *
 * @property int $id
 * @property string $title
 * @property string $body
 * @property string $type
 * @property bool $active
 * @property \Illuminate\Support\Carbon|null $starts_at
 * @property \Illuminate\Support\Carbon|null $ends_at
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property User|null $creator
 */
class Announcement extends Model
{
    public const TYPE_INFO = 'info';
    public const TYPE_WARNING = 'warning';
    public const TYPE_SUCCESS = 'success';
    public const TYPE_DANGER = 'danger';

    public const TYPES = [
        self::TYPE_INFO,
        self::TYPE_WARNING,
        self::TYPE_SUCCESS,
        self::TYPE_DANGER,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'announcements';

    /**
     * Fields that are not mass assignable.
     */
    protected $guarded = ['id', self::CREATED_AT, self::UPDATED_AT];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'active' => 'boolean',
        'created_by' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        self::CREATED_AT => 'datetime',
        self::UPDATED_AT => 'datetime',
    ];

    public static array $validationRules = [
        'title' => 'required|string|max:191',
        'body' => 'required|string',
        'type' => 'required|string|in:info,warning,success,danger',
        'active' => 'boolean',
        'starts_at' => 'nullable|date',
        'ends_at' => 'nullable|date',
        'created_by' => 'nullable|integer|exists:users,id',
    ];

    /**
     * Announcements use a numeric identifier rather than a UUID.
     */
    public function getRouteKeyName(): string
    {
        return 'id';
    }

    /**
     * Gets the administrator who created this announcement.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
