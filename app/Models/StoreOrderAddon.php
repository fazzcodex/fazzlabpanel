<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Add-on yang dibeli pada satu pesanan toko.
 *
 * @property int $id
 * @property int $order_id
 * @property int $addon_id
 * @property int $quantity
 * @property float $price
 */
class StoreOrderAddon extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'store_order_addons';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'order_id',
        'addon_id',
        'quantity',
        'price',
        'created_at',
        'updated_at',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'order_id' => 'integer',
        'addon_id' => 'integer',
        'quantity' => 'integer',
        'price' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Pesanan pemilik add-on.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\StoreOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'order_id');
    }

    /**
     * Detail add-on yang dibeli.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\StoreAddon, $this>
     */
    public function addon(): BelongsTo
    {
        return $this->belongsTo(StoreAddon::class, 'addon_id');
    }
}
