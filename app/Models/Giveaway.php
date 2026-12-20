<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Program giveaway dengan metode undian (raffle).
 *
 * Peserta mendaftar sekali, pendaftaran ditutup pada closes_at, lalu pemenang
 * dipilih acak dan otomatis mendapatkan server dari paket yang dipilih admin.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $description
 * @property int $plan_id
 * @property int $winner_count
 * @property int|null $created_by
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $opens_at
 * @property \Illuminate\Support\Carbon|null $closes_at
 * @property \Illuminate\Support\Carbon|null $drawn_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class Giveaway extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_OPEN = 'open';
    public const STATUS_DRAWN = 'drawn';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * The table associated with the model.
     */
    protected $table = 'giveaways';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'title',
        'slug',
        'description',
        'plan_id',
        'winner_count',
        'created_by',
        'status',
        'opens_at',
        'closes_at',
        'drawn_at',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'plan_id' => 'integer',
        'winner_count' => 'integer',
        'created_by' => 'integer',
        'opens_at' => 'datetime',
        'closes_at' => 'datetime',
        'drawn_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Giveaway dikenali lewat slug yang ramah URL.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Paket server yang menjadi hadiah.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\StorePlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(StorePlan::class, 'plan_id');
    }

    /**
     * Semua peserta giveaway.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\Pterodactyl\Models\GiveawayEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(GiveawayEntry::class, 'giveaway_id');
    }

    /**
     * Pemenang giveaway.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\Pterodactyl\Models\GiveawayWinner, $this>
     */
    public function winners(): HasMany
    {
        return $this->hasMany(GiveawayWinner::class, 'giveaway_id');
    }

    /**
     * Admin yang membuat giveaway.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Pendaftaran sedang dibuka dan belum melewati waktu tutup.
     */
    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN
            && ($this->opens_at === null || $this->opens_at->lte(now()))
            && $this->closes_at !== null
            && $this->closes_at->gt(now());
    }

    /**
     * Pendaftaran sudah dijadwalkan tetapi belum dibuka.
     */
    public function isUpcoming(): bool
    {
        return $this->status === self::STATUS_OPEN
            && $this->opens_at !== null
            && $this->opens_at->isFuture()
            && ($this->closes_at === null || $this->closes_at->isFuture());
    }

    /**
     * Pendaftaran sudah ditutup, baik karena diundi maupun karena waktu habis.
     */
    public function hasEnded(): bool
    {
        return in_array($this->status, [self::STATUS_DRAWN, self::STATUS_CANCELLED], true)
            || ($this->closes_at !== null && $this->closes_at->lte(now()));
    }

    /**
     * Pemenang sudah diundi.
     */
    public function isDrawn(): bool
    {
        return $this->status === self::STATUS_DRAWN;
    }

    /**
     * Durasi hadiah mengikuti paket yang dipilih.
     */
    public function prizeDays(): int
    {
        return max(1, (int) ($this->plan?->duration_days ?: 30));
    }

    /**
     * Label status untuk tampilan admin/pengguna.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Draf',
            self::STATUS_OPEN => $this->hasEnded()
                ? 'Menunggu undian'
                : ($this->isUpcoming() ? 'Segera dibuka' : 'Pendaftaran dibuka'),
            self::STATUS_DRAWN => 'Sudah diundi',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => $this->status,
        };
    }

    /**
     * Hanya giveaway yang boleh tampil ke pengguna.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_OPEN, self::STATUS_DRAWN]);
    }
}
