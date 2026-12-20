<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Add-on sumber daya yang bisa dibeli bersama paket server.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int $cpu
 * @property int $memory
 * @property int $disk
 * @property int $backups
 * @property int $databases
 * @property int $allocations
 * @property float $price
 * @property bool $active
 * @property int $sort_order
 */
class StoreAddon extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'store_addons';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'cpu',
        'memory',
        'disk',
        'backups',
        'databases',
        'allocations',
        'price',
        'active',
        'sort_order',
        'created_at',
        'updated_at',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'cpu' => 'integer',
        'memory' => 'integer',
        'disk' => 'integer',
        'backups' => 'integer',
        'databases' => 'integer',
        'allocations' => 'integer',
        'price' => 'decimal:2',
        'active' => 'boolean',
        'sort_order' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Baris penggunaan add-on pada pesanan.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\Pterodactyl\Models\StoreOrderAddon, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(StoreOrderAddon::class, 'addon_id');
    }
}
