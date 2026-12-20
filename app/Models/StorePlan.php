<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Paket server yang dijual di toko.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int|null $egg_id
 * @property int $cpu
 * @property int $memory
 * @property int $disk
 * @property int $swap
 * @property int $io
 * @property int $backups
 * @property int $databases
 * @property int $allocations
 * @property int $duration_days
 * @property float $price
 * @property int $sort_order
 * @property bool $active
 * @property array|null $features
 * @property string|null $console_banner
 */
class StorePlan extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'store_plans';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'egg_id',
        'cpu',
        'memory',
        'disk',
        'swap',
        'io',
        'backups',
        'databases',
        'allocations',
        'duration_days',
        'price',
        'sort_order',
        'active',
        'features',
        'console_banner',
        'created_at',
        'updated_at',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'egg_id' => 'integer',
        'cpu' => 'integer',
        'memory' => 'integer',
        'disk' => 'integer',
        'swap' => 'integer',
        'io' => 'integer',
        'backups' => 'integer',
        'databases' => 'integer',
        'allocations' => 'integer',
        'duration_days' => 'integer',
        'price' => 'float',
        'sort_order' => 'integer',
        'active' => 'boolean',
        'features' => 'array',
        'console_banner' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Paket dikenali lewat slug yang ramah URL.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Egg yang dipakai paket ini.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\Egg, $this>
     */
    public function egg(): BelongsTo
    {
        return $this->belongsTo(Egg::class, 'egg_id');
    }

    /**
     * Pesanan yang memakai paket ini.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\Pterodactyl\Models\StoreOrder, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(StoreOrder::class, 'plan_id');
    }

    /**
     * Status flag pada paket. Null berarti mengikuti toggle global.
     */
    public function featureState(string $flag): ?bool
    {
        $features = $this->features;
        if (!is_array($features) || !array_key_exists($flag, $features)) {
            return null;
        }

        return filter_var($features[$flag], FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return array<string, ?bool>
     */
    public function featureMatrix(array $flags): array
    {
        $result = [];
        foreach ($flags as $flag) {
            $result[$flag] = $this->featureState($flag);
        }

        return $result;
    }
}
