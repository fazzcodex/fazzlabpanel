<?php

namespace Pterodactyl\Models;

/**
 * Server yang ikut disuspendsaat mode ujian aktif.
 *
 * @property int $id
 * @property int $exam_mode_id
 * @property int $server_id
 * @property int $user_id
 * @property bool $resumed
 */
class ExamModeSuspension extends Model
{
    protected $table = 'exam_mode_suspensions';

    protected $fillable = ['exam_mode_id', 'server_id', 'user_id', 'resumed'];

    protected $casts = ['resumed' => 'boolean'];

    public function examMode()
    {
        return $this->belongsTo(ExamMode::class);
    }

    public function server()
    {
        return $this->belongsTo(Server::class);
    }
}
