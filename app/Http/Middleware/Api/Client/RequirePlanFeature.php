<?php

namespace Pterodactyl\Http\Middleware\Api\Client;

use Closure;
use Illuminate\Http\Request;
use Pterodactyl\Services\Store\PlanFeatureService;

/**
 * Memblokir endpoint saat fitur dinonaktifkan pada paket aktif atau toggle global.
 */
class RequirePlanFeature
{
    public function handle(Request $request, Closure $next, string $flag)
    {
        app(PlanFeatureService::class)->abortUnless($request->user(), $flag);

        return $next($request);
    }
}
