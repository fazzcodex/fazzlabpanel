<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pembayaran yang dikirimkan untuk sebuah pesanan.
 *
 * @property int $id
 * @property int $order_id
 * @property string $gateway
 * @property string|null $reference
 * @property float $amount
 * @property string $status
 * @property array|null $payload
 * @property int|null $verified_by
 * @property \Illuminate\Support\Carbon|null $verified_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class StorePayment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    /**
     * The table associated with the model.
     */
    protected $table = 'store_payments';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'order_id',
        'gateway',
        'reference',
        'amount',
        'status',
        'payload',
        'verified_by',
        'verified_at',
        'created_at',
        'updated_at',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'order_id' => 'integer',
        'gateway' => 'string',
        'status' => 'string',
        'amount' => 'float',
        'payload' => 'array',
        'verified_by' => 'integer',
        'verified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Pembayaran dikenali lewat id numeriknya.
     */
    public function getRouteKeyName(): string
    {
        return 'id';
    }

    /**
     * Pesanan yang dibayar.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\StoreOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'order_id');
    }

    /**
     * Admin yang memverifikasi pembayaran.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
