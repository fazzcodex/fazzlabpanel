<?php

namespace Pterodactyl\Models;

/**
 * Insiden status page FazzLab.
 */
class StatusIncident extends Model
{
    public const STATUSES = ['investigating', 'identified', 'monitoring', 'resolved'];
    public const SEVERITIES = ['minor', 'major', 'critical'];

    protected $table = 'status_incidents';

    protected $fillable = [
        'title',
        'status',
        'severity',
        'description',
        'affected',
        'started_at',
        'resolved_at',
        'check_id',
        'auto_resolved',
        'created_by',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'resolved_at' => 'datetime',
        'check_id' => 'integer',
        'auto_resolved' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function isResolved(): bool
    {
        return $this->status === 'resolved';
    }

    public function updates()
    {
        return $this->hasMany(StatusIncidentUpdate::class, 'incident_id')->orderBy('id');
    }

    public function check()
    {
        return $this->belongsTo(StatusCheck::class, 'check_id');
    }
}
