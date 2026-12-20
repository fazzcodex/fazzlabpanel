<?php

namespace Pterodactyl\Models;

/**
 * @property int $id
 * @property string $key
 * @property string $subject
 * @property string $body
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class EmailTemplate extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'email_templates';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'key',
        'subject',
        'body',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static array $validationRules = [
        'key' => 'required|string|max:100|unique:email_templates,key',
        'subject' => 'required|string|max:191',
        'body' => 'required|string',
    ];

    /**
     * Templates are addressed by their key rather than a UUID.
     */
    public function getRouteKeyName(): string
    {
        return 'key';
    }
}
