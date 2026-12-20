<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pterodactyl\Models\ServerRequest.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string|null $description
 * @property int $nest_id
 * @property int $egg_id
 * @property int $cpu
 * @property int $memory
 * @property int $disk
 * @property string $status
 * @property string|null $admin_notes
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property User $user
 */
class ServerRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'server_requests';

    /**
     * Fields that are not mass assignable.
     */
    protected $guarded = ['id', self::CREATED_AT, self::UPDATED_AT];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'user_id' => 'integer',
        'nest_id' => 'integer',
        'egg_id' => 'integer',
        'cpu' => 'integer',
        'memory' => 'integer',
        'disk' => 'integer',
        self::CREATED_AT => 'datetime',
        self::UPDATED_AT => 'datetime',
    ];

    public static array $validationRules = [
        'user_id' => 'required|integer|exists:users,id',
        'name' => 'required|string|max:191',
        'description' => 'nullable|string',
        'nest_id' => 'required|integer|exists:nests,id',
        'egg_id' => 'required|integer|exists:eggs,id',
        'cpu' => 'required|integer|min:0',
        'memory' => 'required|integer|min:0',
        'disk' => 'required|integer|min:0',
        'status' => 'required|string|in:pending,approved,rejected',
        'admin_notes' => 'nullable|string',
    ];

    /**
     * Server requests use a numeric identifier rather than a UUID.
     */
    public function getRouteKeyName(): string
    {
        return 'id';
    }

    /**
     * Gets the user who submitted this request.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Gets the nest selected in this request.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\Nest, $this>
     */
    public function nest(): BelongsTo
    {
        return $this->belongsTo(Nest::class);
    }

    /**
     * Gets the egg selected in this request.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\Egg, $this>
     */
    public function egg(): BelongsTo
    {
        return $this->belongsTo(Egg::class);
    }
}
