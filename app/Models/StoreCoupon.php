<?php

namespace Pterodactyl\Models;

/**
 * Kupon diskon untuk pesanan toko.
 *
 * @property int $id
 * @property string $code
 * @property string $type
 * @property float $value
 * @property int|null $max_uses
 * @property int $used_count
 * @property bool $active
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class StoreCoupon extends Model
{
    public const TYPE_PERCENT = 'percent';
    public const TYPE_FIXED = 'fixed';

    /**
     * The table associated with the model.
     */
    protected $table = 'store_coupons';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'code',
        'type',
        'value',
        'max_uses',
        'used_count',
        'active',
        'expires_at',
        'created_at',
        'updated_at',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'type' => 'string',
        'value' => 'float',
        'max_uses' => 'integer',
        'used_count' => 'integer',
        'active' => 'boolean',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Kupon dikenali lewat kode yang diketik pelanggan.
     */
    public function getRouteKeyName(): string
    {
        return 'code';
    }
}
