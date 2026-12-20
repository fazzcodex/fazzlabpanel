<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dompet saldo pengguna untuk pembelian di toko.
 *
 * @property int $id
 * @property int $user_id
 * @property float $balance
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class StoreWallet extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'store_wallets';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'balance',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'user_id' => 'integer',
        'balance' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Pemilik dompet.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Riwayat transaksi dompet.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\Pterodactyl\Models\StoreWalletTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(StoreWalletTransaction::class, 'wallet_id');
    }
}
