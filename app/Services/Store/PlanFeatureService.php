<?php

namespace Pterodactyl\Services\Store;

use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\User;

/**
 * Feature flag per paket dengan fallback ke toggle global StoreSetting.
 * root_admin selalu mendapatkan semua fitur.
 */
class PlanFeatureService
{
    /** Flag yang tersedia untuk matriks paket. */
    public const FLAGS = [
        'blueprints', 'staging', 'secrets', 'autoheal', 'backup_vault',
        'status_page', 'spend_cap', 'migration', 'wallet', 'referral',
        'trial', 'addons', 'auto_renew', 'power_schedule', 'health_score',
        'bandwidth', 'file_history', 'pooling',
    ];

    private const SETTING_KEYS = [
        'health_score' => 'health_score_enabled',
        'power_schedule' => 'power_schedule_enabled',
        'bandwidth' => 'bandwidth_enabled',
        'file_history' => 'file_history_enabled',
        'pooling' => 'pooling_enabled',
    ];

    public function settingKey(string $flag): string
    {
        return self::SETTING_KEYS[$flag] ?? ($flag . '_enabled');
    }

    public function globalEnabled(string $flag): bool
    {
        return $this->boolean(StoreSetting::value($this->settingKey($flag), true));
    }

    public function enabled(?User $user, string $flag): bool
    {
        if ($user !== null && $user->root_admin) {
            return true;
        }

        if (!$this->globalEnabled($flag)) {
            return false;
        }

        $plan = $this->activePlan($user);
        if (!$plan instanceof StorePlan || !is_array($plan->features)) {
            return true;
        }

        if (!array_key_exists($flag, $plan->features)) {
            return true;
        }

        return $this->boolean($plan->features[$flag]);
    }

    public function abortUnless(?User $user, string $flag): void
    {
        abort_unless(
            $this->enabled($user, $flag),
            403,
            'Fitur ini tidak tersedia pada paket kamu.'
        );
    }

    /**
     * @return array<string, bool>
     */
    public function forUser(?User $user): array
    {
        $result = [];
        foreach (self::FLAGS as $flag) {
            $result[$flag] = $this->enabled($user, $flag);
        }

        return $result;
    }

    public function activePlan(?User $user): ?StorePlan
    {
        if ($user === null) {
            return null;
        }

        return StorePlan::query()
            ->join('store_orders', 'store_orders.plan_id', '=', 'store_plans.id')
            ->where('store_orders.user_id', $user->id)
            ->whereIn('store_orders.status', [
                StoreOrder::STATUS_PAID,
                StoreOrder::STATUS_PROCESSING,
                StoreOrder::STATUS_PROVISIONED,
            ])
            ->where(static function ($query) {
                $query->whereNull('store_orders.expires_at')
                    ->orWhere('store_orders.expires_at', '>=', now());
            })
            ->select('store_plans.*')
            ->orderByDesc('store_orders.expires_at')
            ->orderByDesc('store_orders.id')
            ->first();
    }

    private function boolean(mixed $value): bool
    {
        return $value !== null && filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
