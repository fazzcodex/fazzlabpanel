<?php

namespace Pterodactyl\Models;

/**
 * Mode ujian: semua server milik user dimatikan sampai waktu tertentu.
 *
 * @property int $id
 * @property int $user_id
 * @property \Carbon\CarbonImmutable $starts_at
 * @property \Carbon\CarbonImmutable $ends_at
 * @property string|null $reason
 * @property bool $active
 */
class ExamMode extends Model
{
    protected $table = 'exam_modes';

    protected $fillable = ['user_id', 'starts_at', 'ends_at', 'reason', 'active'];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function suspensions()
    {
        return $this->hasMany(ExamModeSuspension::class);
    }
}
