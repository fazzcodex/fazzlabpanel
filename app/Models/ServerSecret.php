<?php

namespace Pterodactyl\Models;

/**
 * Versi rahasia server. Nilai selalu tersimpan terenkripsi.
 */
class ServerSecret extends Model
{
    protected $table = 'server_secrets';

    protected $hidden = ['value'];

    protected $fillable = [
        'server_id',
        'user_id',
        'key',
        'value',
        'version',
        'is_active',
        'note',
    ];

    protected $casts = [
        'value' => 'encrypted',
        'version' => 'integer',
        'is_active' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function server()
    {
        return $this->belongsTo(Server::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Tampilkan nilai dalam bentuk topeng tanpa membocorkan rahasia.
     */
    public function maskedValue(): string
    {
        $value = (string) $this->value;
        $length = strlen($value);

        if ($length === 0) {
            return '—';
        }

        return str_repeat('•', min(8, $length));
    }
}
