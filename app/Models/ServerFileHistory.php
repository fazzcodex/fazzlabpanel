<?php

namespace Pterodactyl\Models;

/**
 * Catatan pemulihan file per-server. Tidak menyimpan isi file atau rahasia.
 *
 * @property int $id
 * @property int $server_id
 * @property int|null $user_id
 * @property int|null $backup_id
 * @property string $path
 * @property string $action
 * @property array|null $details
 */
class ServerFileHistory extends Model
{
    protected $table = 'server_file_histories';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    public static array $validationRules = [
        'server_id' => 'required|integer|exists:servers,id',
        'user_id' => 'nullable|integer|exists:users,id',
        'backup_id' => 'nullable|integer',
        'path' => 'required|string|max:191',
        'action' => 'required|string|max:32',
        'details' => 'nullable|array',
    ];

    protected $casts = [
        'server_id' => 'integer',
        'user_id' => 'integer',
        'backup_id' => 'integer',
        'details' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
