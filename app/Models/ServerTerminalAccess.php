<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kredensial web terminal per server.
 *
 * Password disimpan sebagai hash dan tidak pernah dikirim kembali ke browser.
 * Slug menjadi subdomain, mis. server-490c2230.fazzlab.cloud.
 *
 * @property int $id
 * @property int $server_id
 * @property string $slug
 * @property string|null $password_hash
 * @property \Illuminate\Support\Carbon|null $last_used_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property Server $server
 */
class ServerTerminalAccess extends Model
{
    protected $table = 'server_terminal_accesses';

    protected $fillable = ['server_id', 'slug', 'password_hash', 'last_used_at'];

    protected $hidden = ['password_hash'];

    protected $casts = [
        'server_id' => 'integer',
        'last_used_at' => 'datetime',
    ];

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /**
     * Hostname publik untuk terminal server ini.
     */
    public function fqdn(): string
    {
        $domain = strtolower(trim((string) config('fazzlab.terminal_domain'), '.'));

        return strtolower($this->slug . '.' . $domain);
    }

    public function isEnabled(): bool
    {
        return !empty($this->password_hash);
    }
}
