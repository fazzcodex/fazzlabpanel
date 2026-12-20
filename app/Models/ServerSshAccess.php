<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kunci SSH per server VPS.
 *
 * Private key disimpan terenkripsi oleh cast Laravel dan hanya dikirim ke
 * pemilik server lewat endpoint khusus. Kunci publik dipakai entrypoint VPS
 * untuk menulis authorized_keys.
 *
 * @property int $id
 * @property int $server_id
 * @property string $username
 * @property string $public_key
 * @property string $private_key
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property Server $server
 */
class ServerSshAccess extends Model
{
    protected $table = 'server_ssh_access';

    protected $fillable = [
        'server_id',
        'username',
        'public_key',
        'private_key',
    ];

    protected $casts = [
        'server_id' => 'integer',
        'private_key' => 'encrypted',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
