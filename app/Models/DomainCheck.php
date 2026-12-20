<?php

namespace Pterodactyl\Models;

/**
 * Hasil pemeriksaan DNS/TLS domain kustom dan subdomain otomatis.
 */
class DomainCheck extends Model
{
    protected $table = 'domain_checks';

    protected $fillable = [
        'server_id',
        'hostname',
        'kind',
        'status',
        'dns_ok',
        'dns_target',
        'tunnel',
        'ssl_status',
        'days_remaining',
        'detail',
        'issues',
        'checked_at',
    ];

    protected $casts = [
        'server_id' => 'integer',
        'dns_ok' => 'boolean',
        'tunnel' => 'boolean',
        'days_remaining' => 'integer',
        'issues' => 'array',
        'checked_at' => 'datetime',
    ];

    public function server()
    {
        return $this->belongsTo(Server::class);
    }
}
