<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Faktur untuk pesanan yang sudah dibayar.
 *
 * @property int $id
 * @property int $order_id
 * @property int $user_id
 * @property string $number
 * @property float $subtotal
 * @property float $tax
 * @property float $discount
 * @property float $total
 * @property string $currency
 * @property \Illuminate\Support\Carbon $issued_at
 * @property \Illuminate\Support\Carbon|null $due_at
 * @property \Illuminate\Support\Carbon|null $paid_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class StoreInvoice extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'store_invoices';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'order_id',
        'user_id',
        'number',
        'subtotal',
        'tax',
        'discount',
        'total',
        'currency',
        'issued_at',
        'due_at',
        'paid_at',
        'created_at',
        'updated_at',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'order_id' => 'integer',
        'user_id' => 'integer',
        'subtotal' => 'float',
        'tax' => 'float',
        'discount' => 'float',
        'total' => 'float',
        'currency' => 'string',
        'issued_at' => 'datetime',
        'due_at' => 'datetime',
        'paid_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Faktur dikenali lewat id numeriknya.
     */
    public function getRouteKeyName(): string
    {
        return 'id';
    }

    /**
     * Pesanan yang ditagihkan.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\StoreOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'order_id');
    }

    /**
     * Pelanggan penerima faktur.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
