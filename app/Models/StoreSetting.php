<?php

namespace Pterodactyl\Models;

/**
 * Pengaturan toko (satu baris dengan id = 1).
 *
 * @property int $id
 * @property bool $registration_open
 * @property bool $require_email_verification
 * @property string $gateway
 * @property string $currency
 * @property float $tax_percent
 * @property int $grace_days
 * @property bool $auto_renew_enabled
 * @property int $renewal_reminder_days
 * @property bool $wallet_enabled
 * @property bool $referral_enabled
 * @property float $referral_credit
 * @property bool $trial_enabled
 * @property bool $addons_enabled
 * @property int $renewal_retry_limit
 * @property bool $blueprints_enabled
 * @property bool $staging_enabled
 * @property bool $secrets_enabled
 * @property bool $autoheal_enabled
 * @property bool $backup_vault_enabled
 * @property bool $status_page_enabled
 * @property bool $spend_cap_enabled
 * @property bool $migration_enabled
 * @property bool $power_schedule_enabled
 * @property bool $health_score_enabled
 * @property bool $bandwidth_enabled
 * @property bool $file_history_enabled
 * @property bool $pooling_enabled
 * @property float $bandwidth_price_per_gb
 * @property bool $telegram_backup_enabled
 * @property bool $email_notifications_enabled
 * @property bool $whatsapp_notifications_enabled
 * @property string|null $telegram_bot_token
 * @property string|null $telegram_owner_chat_ids
 * @property string|null $telegram_webhook_secret
 * @property string|null $manual_instructions
 * @property string|null $manual_account
 * @property string|null $qris_text
 * @property string|null $contact
 * @property string|null $announcement
 */
class StoreSetting extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'store_settings';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'registration_open',
        'require_email_verification',
        'gateway',
        'currency',
        'tax_percent',
        'grace_days',
        'auto_renew_enabled',
        'renewal_reminder_days',
        'wallet_enabled',
        'referral_enabled',
        'referral_credit',
        'trial_enabled',
        'addons_enabled',
        'renewal_retry_limit',
        'blueprints_enabled',
        'staging_enabled',
        'secrets_enabled',
        'autoheal_enabled',
        'backup_vault_enabled',
        'status_page_enabled',
        'spend_cap_enabled',
        'migration_enabled',
        'power_schedule_enabled',
        'health_score_enabled',
        'bandwidth_enabled',
        'file_history_enabled',
        'pooling_enabled',
        'bandwidth_price_per_gb',
        'server_price_cpu',
        'server_price_memory',
        'server_price_disk',
        'server_price_minimum',
        'server_price_round',
        'server_price_general_multiplier',
        'server_price_vps_multiplier',
        'telegram_backup_enabled',
        'email_notifications_enabled',
        'whatsapp_notifications_enabled',
        'telegram_bot_token',
        'telegram_owner_chat_ids',
        'telegram_webhook_secret',
        'manual_instructions',
        'manual_account',
        'qris_text',
        'contact',
        'announcement',
        'created_at',
        'updated_at',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'registration_open' => 'boolean',
        'require_email_verification' => 'boolean',
        'gateway' => 'string',
        'currency' => 'string',
        'tax_percent' => 'float',
        'grace_days' => 'integer',
        'auto_renew_enabled' => 'boolean',
        'renewal_reminder_days' => 'integer',
        'wallet_enabled' => 'boolean',
        'referral_enabled' => 'boolean',
        'referral_credit' => 'float',
        'trial_enabled' => 'boolean',
        'addons_enabled' => 'boolean',
        'renewal_retry_limit' => 'integer',
        'blueprints_enabled' => 'boolean',
        'staging_enabled' => 'boolean',
        'secrets_enabled' => 'boolean',
        'autoheal_enabled' => 'boolean',
        'backup_vault_enabled' => 'boolean',
        'status_page_enabled' => 'boolean',
        'spend_cap_enabled' => 'boolean',
        'migration_enabled' => 'boolean',
        'power_schedule_enabled' => 'boolean',
        'health_score_enabled' => 'boolean',
        'bandwidth_enabled' => 'boolean',
        'file_history_enabled' => 'boolean',
        'pooling_enabled' => 'boolean',
        'bandwidth_price_per_gb' => 'float',
        'server_price_cpu' => 'float',
        'server_price_memory' => 'float',
        'server_price_disk' => 'float',
        'server_price_minimum' => 'float',
        'server_price_round' => 'float',
        'server_price_general_multiplier' => 'float',
        'server_price_vps_multiplier' => 'float',
        'telegram_backup_enabled' => 'boolean',
        'email_notifications_enabled' => 'boolean',
        'whatsapp_notifications_enabled' => 'boolean',
        // Token hanya bisa ditulis; nilai terenkripsi tidak pernah dikirim ke UI.
        'telegram_bot_token' => 'encrypted',
        'telegram_webhook_secret' => 'encrypted',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Nilai bawaan toko yang ramah untuk pelajar.
     */
    public static function defaults(): array
    {
        return [
            'registration_open' => true,
            'require_email_verification' => true,
            'gateway' => 'manual',
            'currency' => 'IDR',
            'tax_percent' => 0,
            'grace_days' => 3,
            'auto_renew_enabled' => true,
            'renewal_reminder_days' => 3,
            'wallet_enabled' => true,
            'referral_enabled' => true,
            'referral_credit' => 2000,
            'trial_enabled' => true,
            'addons_enabled' => true,
            'renewal_retry_limit' => 3,
            'blueprints_enabled' => true,
            'staging_enabled' => true,
            'secrets_enabled' => true,
            'autoheal_enabled' => true,
            'backup_vault_enabled' => true,
            'status_page_enabled' => true,
            'spend_cap_enabled' => true,
            'migration_enabled' => true,
            'power_schedule_enabled' => true,
            'health_score_enabled' => true,
            'bandwidth_enabled' => true,
            'file_history_enabled' => true,
            'pooling_enabled' => true,
            'bandwidth_price_per_gb' => 1000,
            'telegram_backup_enabled' => true,
            'email_notifications_enabled' => true,
            'whatsapp_notifications_enabled' => false,
            'manual_instructions' => 'Transfer/QRIS ke FazzLab. Cantumkan kode order sebagai keterangan, lalu klik "Saya sudah bayar".',
            'manual_account' => 'FazzLab',
            'qris_text' => 'QRIS FazzLab',
            'contact' => 'admin@fazzlab.cloud',
        ];
    }

    /**
     * Ambil satu nilai pengaturan dengan fallback ke nilai bawaan.
     */
    public static function value(string $key, mixed $default = null): mixed
    {
        $defaults = self::defaults();
        $setting = self::query()->find(1);

        if ($setting !== null && array_key_exists($key, $setting->getAttributes())) {
            $value = $setting->getAttribute($key);
            if ($value !== null) {
                return $value;
            }
        }

        return $defaults[$key] ?? $default;
    }

    /**
     * Pengaturan toko memakai id numerik tetap.
     */
    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
