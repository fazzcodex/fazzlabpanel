<?php

namespace Pterodactyl\Models;

/**
 * Jadwal backup otomatis untuk satu server.
 */
class BackupSchedule extends Model
{
    protected $table = 'backup_schedules';

    public const FREQUENCIES = ['daily', 'weekly', 'monthly', 'every_15_days'];

    protected $fillable = [
        'server_id',
        'user_id',
        'frequency',
        'retention_days',
        'keep_daily',
        'keep_weekly',
        'keep_monthly',
        'enabled',
        'next_run_at',
        'last_run_at',
    ];

    protected $casts = [
        'retention_days' => 'integer',
        'keep_daily' => 'integer',
        'keep_weekly' => 'integer',
        'keep_monthly' => 'integer',
        'enabled' => 'boolean',
        'next_run_at' => 'datetime',
        'last_run_at' => 'datetime',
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

    public function scopeDue($query)
    {
        return $query->where('enabled', 1)
            ->where(function ($q) {
                $q->whereNull('next_run_at')->orWhere('next_run_at', '<=', now());
            });
    }
}
