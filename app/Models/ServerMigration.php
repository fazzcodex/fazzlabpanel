<?php

namespace Pterodactyl\Models;

/**
 * Proses pindah VPS / recovery dari pesanan lama ke pesanan baru.
 */
class ServerMigration extends Model
{
    public const MODE_RESTORE = 'restore';

    public const MODE_FRESH = 'fresh';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROVISIONING = 'provisioning';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected $table = 'server_migrations';

    protected $fillable = [
        'user_id',
        'base_order_id',
        'order_id',
        'source_server_id',
        'target_server_id',
        'plan_id',
        'backup_id',
        'mode',
        'status',
        'domains_count',
        'secrets_count',
        'message',
        'error',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'base_order_id' => 'integer',
        'order_id' => 'integer',
        'source_server_id' => 'integer',
        'target_server_id' => 'integer',
        'plan_id' => 'integer',
        'backup_id' => 'integer',
        'domains_count' => 'integer',
        'secrets_count' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function baseOrder()
    {
        return $this->belongsTo(StoreOrder::class, 'base_order_id');
    }

    public function order()
    {
        return $this->belongsTo(StoreOrder::class, 'order_id');
    }

    public function sourceServer()
    {
        return $this->belongsTo(Server::class, 'source_server_id');
    }

    public function targetServer()
    {
        return $this->belongsTo(Server::class, 'target_server_id');
    }

    public function backup()
    {
        return $this->belongsTo(Backup::class, 'backup_id');
    }
}
