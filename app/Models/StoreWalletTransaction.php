<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transaksi mutasi pada dompet toko.
 *
 * @property int $id
 * @property int $wallet_id
 * @property int|null $order_id
 * @property string $type
 * @property float $amount
 * @property string $description
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class StoreWalletTransaction extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'store_wallet_transactions';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'wallet_id',
        'order_id',
        'type',
        'amount',
        'description',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'wallet_id' => 'integer',
        'order_id' => 'integer',
        'type' => 'string',
        'amount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Dompet tempat transaksi ini dicatat.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\StoreWallet, $this>
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(StoreWallet::class, 'wallet_id');
    }

    /**
     * Pesanan yang terkait dengan transaksi ini.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\StoreOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'order_id');
    }
}
