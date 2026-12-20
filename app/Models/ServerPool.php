<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Kuota server bersama untuk kelas atau tim.
 *
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string|null $description
 * @property int $owner_id
 * @property int|null $max_servers
 */
class ServerPool extends Model
{
    protected $table = 'server_pools';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    public static array $validationRules = [
        'uuid' => 'required|string|size:36|unique:server_pools,uuid',
        'name' => 'required|string|max:191',
        'description' => 'nullable|string',
        'owner_id' => 'required|integer|exists:users,id',
        'max_servers' => 'nullable|integer|min:0',
    ];

    protected $casts = [
        'owner_id' => 'integer',
        'max_servers' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'server_pool_members', 'pool_id', 'user_id')
            ->withPivot('role')
            ->withTimestamps();
    }
}
