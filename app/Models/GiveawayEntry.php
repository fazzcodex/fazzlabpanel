<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pendaftaran seorang pengguna pada giveaway.
 *
 * @property int $id
 * @property int $giveaway_id
 * @property int $user_id
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class GiveawayEntry extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'giveaway_entries';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'giveaway_id',
        'user_id',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'giveaway_id' => 'integer',
        'user_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Giveaway yang diikuti.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\Giveaway, $this>
     */
    public function giveaway(): BelongsTo
    {
        return $this->belongsTo(Giveaway::class, 'giveaway_id');
    }

    /**
     * Pengguna yang mendaftar.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
