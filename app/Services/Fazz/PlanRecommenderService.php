<?php

namespace Pterodactyl\Services\Fazz;

use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerDomain;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\User;

/**
 * Rekomendasi paket berdasarkan pemakaian nyata pengguna.
 */
class PlanRecommenderService
{
    public function recommend(User $user): array
    {
        $servers = Server::query()->where('owner_id', $user->id)->whereNull('status')->count();
        $domains = ServerDomain::query()
            ->whereIn('server_id', function ($query) use ($user) {
                $query->select('id')->from('servers')->where('owner_id', $user->id);
            })
            ->where('status', 'active')
            ->count();

        $spend = (float) StoreOrder::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [StoreOrder::STATUS_PAID, StoreOrder::STATUS_PROCESSING, StoreOrder::STATUS_PROVISIONED])
            ->where('created_at', '>=', now()->subDays(30))
            ->sum('total');

        // Tier rekomendasi mengikuti paket GAME & APPLICATION SERVER terbaru.
        $slug = 'game-starter';
        $label = 'Starter';
        if ($servers >= 2 || $domains >= 2 || $spend >= 20000) {
            $slug = 'game-enterprise';
            $label = 'Enterprise';
        } elseif ($servers >= 1 || $domains >= 1 || $spend >= 10000) {
            $slug = 'game-standard';
            $label = 'Standard';
        }

        $plan = StorePlan::query()->where('slug', $slug)->where('active', 1)->first()
            ?? StorePlan::query()->where('active', 1)->orderBy('price')->first();

        return [
            'plan' => $plan,
            'slug' => $plan?->slug ?? $slug,
            'reason' => $this->reason($servers, $domains, $label),
            'stats' => [
                'servers' => $servers,
                'domains' => $domains,
                'spend_30_days' => $spend,
            ],
        ];
    }

    private function reason(int $servers, int $domains, string $label): string
    {

        return sprintf(
            'Untuk %d server dan %d domain aktif, paket %s paling cocok.',
            $servers,
            $domains,
            $label
        );
    }
}
