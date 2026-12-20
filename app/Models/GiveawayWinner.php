<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pemenang giveaway dan hadiah server yang diberikan.
 *
 * @property int $id
 * @property int $giveaway_id
 * @property int $user_id
 * @property int|null $entry_id
 * @property int|null $order_id
 * @property int|null $server_id
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class GiveawayWinner extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'giveaway_winners';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'giveaway_id',
        'user_id',
        'entry_id',
        'order_id',
        'server_id',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'giveaway_id' => 'integer',
        'user_id' => 'integer',
        'entry_id' => 'integer',
        'order_id' => 'integer',
        'server_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Giveaway yang dimenangkan.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\Giveaway, $this>
     */
    public function giveaway(): BelongsTo
    {
        return $this->belongsTo(Giveaway::class, 'giveaway_id');
    }

    /**
     * Pengguna pemenang.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pesanan hadiah yang dibuat untuk pemenang.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\StoreOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'order_id');
    }

    /**
     * Server hasil provisioning hadiah.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class, 'server_id');
    }
}
