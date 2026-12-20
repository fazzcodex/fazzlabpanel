<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Nest;

class UpdateCenterController extends Controller
{
    /**
     * Number of days without an update before an item is flagged.
     */
    private const STALE_AFTER_DAYS = 90;

    /**
     * Render the nest and egg update overview. All information comes from
     * local models; no external update service is contacted.
     */
    public function index(Request $request): View
    {
        $nests = Nest::query()->orderBy('name')->get();
        $selectedNest = $request->integer('nest');
        $cutoff = Carbon::now()->subDays(self::STALE_AFTER_DAYS);

        $eggs = Egg::query()
            ->with('nest')
            ->when($selectedNest > 0, fn ($query) => $query->where('nest_id', $selectedNest))
            ->orderBy('name')
            ->get();

        return view('admin.updates', [
            'nests' => $nests,
            'eggs' => $eggs,
            'selectedNest' => $selectedNest,
            'cutoff' => $cutoff,
            'staleAfterDays' => self::STALE_AFTER_DAYS,
        ]);
    }
}
