<?php

namespace Pterodactyl\Models;

/**
 * Satu entri timeline pada insiden status page.
 */
class StatusIncidentUpdate extends Model
{
    public const STATUSES = ['investigating', 'identified', 'monitoring', 'resolved'];

    protected $table = 'status_incident_updates';

    protected $fillable = [
        'incident_id',
        'status',
        'body',
        'notified',
        'created_by',
    ];

    protected $casts = [
        'incident_id' => 'integer',
        'notified' => 'boolean',
    ];

    public function incident()
    {
        return $this->belongsTo(StatusIncident::class, 'incident_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
