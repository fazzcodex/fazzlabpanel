<?php

namespace Pterodactyl\Models;

/**
 * Jadwal mati/hidup otomatis untuk satu server.
 *
 * @property int $id
 * @property int $server_id
 * @property int $user_id
 * @property string $name
 * @property string|null $days
 * @property string $start_time
 * @property string $end_time
 * @property string $action
 * @property bool $enabled
 * @property string $state
 */
class ServerPowerSchedule extends Model
{
    protected $table = 'server_power_schedules';

    protected $fillable = [
        'server_id', 'user_id', 'name', 'days', 'start_time', 'end_time',
        'action', 'enabled', 'state', 'last_action_at', 'last_error',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'last_action_at' => 'datetime',
    ];

    public function server()
    {
        return $this->belongsTo(Server::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function daysArray(): array
    {
        if ($this->days === null || trim($this->days) === '') {
            return [];
        }

        return array_values(array_filter(array_map('intval', explode(',', $this->days))));
    }
}
