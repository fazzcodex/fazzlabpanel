<?php

namespace Pterodactyl\Models;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Metode pembayaran tersimpan untuk auto-debet langganan.
 *
 * @property int $id
 * @property int $user_id
 * @property string $gateway
 * @property string $token
 * @property string|null $brand
 * @property string|null $last4
 * @property int|null $expiry_month
 * @property int|null $expiry_year
 * @property bool $is_default
 * @property bool $active
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class StorePaymentMethod extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'store_payment_methods';

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = ['token'];

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'gateway',
        'token',
        'brand',
        'last4',
        'expiry_month',
        'expiry_year',
        'is_default',
        'active',
        'created_at',
        'updated_at',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'user_id' => 'integer',
        'token' => 'encrypted',
        'expiry_month' => 'integer',
        'expiry_year' => 'integer',
        'is_default' => 'boolean',
        'active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Metode pembayaran dikenali lewat id numeriknya.
     */
    public function getRouteKeyName(): string
    {
        return 'id';
    }

    /**
     * Pemilik metode pembayaran.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pesanan yang memakai metode pembayaran ini.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\Pterodactyl\Models\StoreOrder, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(StoreOrder::class, 'payment_method_id');
    }

    /**
     * Label aman untuk ditampilkan; tidak pernah menyertakan token.
     */
    public function maskedLabel(): string
    {
        $brand = trim((string) $this->brand);
        $gateway = trim((string) $this->gateway);
        $label = $brand !== '' ? $brand : Str::ucfirst($gateway);

        if ($label === '') {
            $label = 'Metode pembayaran';
        }

        $last4 = preg_replace('/\D/', '', (string) $this->last4) ?? '';
        if ($last4 !== '') {
            return sprintf('%s •••• %s', $label, Str::substr($last4, -4));
        }

        if ($brand !== '' && $gateway !== '' && !Str::contains(strtolower($brand), strtolower($gateway))) {
            return sprintf('%s (%s)', $label, Str::ucfirst($gateway));
        }

        return $label;
    }
}
