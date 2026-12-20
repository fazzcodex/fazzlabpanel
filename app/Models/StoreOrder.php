<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pesanan paket server di toko.
 *
 * @property int $id
 * @property int $user_id
 * @property int $plan_id
 * @property int|null $server_id
 * @property int|null $egg_id
 * @property array|null $environment
 * @property string $type
 * @property int|null $base_order_id
 * @property int|null $payment_method_id
 * @property bool $auto_renew
 * @property string $status
 * @property string $gateway
 * @property string $reference
 * @property float $amount
 * @property float $discount
 * @property float $tax
 * @property float $total
 * @property string $currency
 * @property int $duration_days
 * @property string|null $coupon_code
 * @property \Illuminate\Support\Carbon|null $paid_at
 * @property \Illuminate\Support\Carbon|null $provisioned_at
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property string|null $failure_reason
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class StoreOrder extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_AWAITING = 'awaiting_verification';
    public const STATUS_PAID = 'paid';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_PROVISIONED = 'provisioned';
    public const STATUS_FAILED = 'failed';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';

    public const TYPE_NEW = 'new';
    public const TYPE_RENEWAL = 'renewal';
    public const TYPE_UPGRADE = 'upgrade';
    public const TYPE_MIGRATION = 'migration';

    public const TYPES = [
        self::TYPE_NEW,
        self::TYPE_RENEWAL,
        self::TYPE_UPGRADE,
        self::TYPE_MIGRATION,
    ];

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_AWAITING,
        self::STATUS_PAID,
        self::STATUS_PROCESSING,
        self::STATUS_PROVISIONED,
        self::STATUS_FAILED,
        self::STATUS_EXPIRED,
        self::STATUS_CANCELLED,
        self::STATUS_REFUNDED,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'store_orders';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'plan_id',
        'server_id',
        'egg_id',
        'environment',
        'type',
        'base_order_id',
        'payment_method_id',
        'auto_renew',
        'status',
        'gateway',
        'reference',
        'amount',
        'discount',
        'tax',
        'total',
        'currency',
        'duration_days',
        'coupon_code',
        'wallet_amount',
        'charge_attempts',
        'paid_at',
        'provisioned_at',
        'expires_at',
        'last_charge_attempt_at',
        'failure_reason',
        'notes',
        'created_at',
        'updated_at',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'user_id' => 'integer',
        'plan_id' => 'integer',
        'server_id' => 'integer',
        'egg_id' => 'integer',
        'environment' => 'array',
        'base_order_id' => 'integer',
        'payment_method_id' => 'integer',
        'type' => 'string',
        'auto_renew' => 'boolean',
        'status' => 'string',
        'gateway' => 'string',
        'currency' => 'string',
        'amount' => 'float',
        'discount' => 'float',
        'tax' => 'float',
        'total' => 'float',
        'wallet_amount' => 'decimal:2',
        'charge_attempts' => 'integer',
        'duration_days' => 'integer',
        'paid_at' => 'datetime',
        'provisioned_at' => 'datetime',
        'expires_at' => 'datetime',
        'last_charge_attempt_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Pesanan dikenali lewat id numeriknya.
     */
    public function getRouteKeyName(): string
    {
        return 'id';
    }

    /**
     * Apakah pembayaran untuk pesanan ini sudah diterima.
     */
    public function isPaid(): bool
    {
        return in_array($this->status, [
            self::STATUS_PAID,
            self::STATUS_PROCESSING,
            self::STATUS_PROVISIONED,
        ], true);
    }

    /**
     * Apakah pesanan ini merupakan perpanjangan langganan.
     */
    public function isRenewal(): bool
    {
        return $this->type === self::TYPE_RENEWAL;
    }

    /**
     * Apakah pesanan ini merupakan upgrade paket.
     */
    public function isUpgrade(): bool
    {
        return $this->type === self::TYPE_UPGRADE;
    }

    /**
     * Apakah pesanan ini merupakan pindah VPS / recovery.
     */
    public function isMigration(): bool
    {
        return $this->type === self::TYPE_MIGRATION;
    }

    /**
     * Pemesan paket.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Paket yang dibeli.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\StorePlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(StorePlan::class, 'plan_id');
    }

    /**
     * Server hasil provisioning pesanan ini.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /**
     * Riwayat pembayaran pesanan.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\Pterodactyl\Models\StorePayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(StorePayment::class, 'order_id');
    }

    /**
     * Faktur pesanan.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne<\Pterodactyl\Models\StoreInvoice, $this>
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(StoreInvoice::class, 'order_id');
    }

    /**
     * Pesanan awal yang diperpanjang atau di-upgrade.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\StoreOrder, $this>
     */
    public function baseOrder(): BelongsTo
    {
        return $this->belongsTo(self::class, 'base_order_id');
    }

    /**
     * Metode pembayaran tersimpan yang dipakai untuk auto-debet.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\StorePaymentMethod, $this>
     */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(StorePaymentMethod::class, 'payment_method_id');
    }

    /**
     * Pesanan perpanjangan atau upgrade yang dibuat dari pesanan ini.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\Pterodactyl\Models\StoreOrder, $this>
     */
    public function childOrders(): HasMany
    {
        return $this->hasMany(self::class, 'base_order_id');
    }

    /**
     * Transaksi wallet yang terkait dengan pesanan ini.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\Pterodactyl\Models\StoreWalletTransaction, $this>
     */
    public function walletTransactions(): HasMany
    {
        return $this->hasMany(StoreWalletTransaction::class, 'order_id');
    }
}
