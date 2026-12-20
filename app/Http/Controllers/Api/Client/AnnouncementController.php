<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\Builder;
use Pterodactyl\Models\Announcement;
use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;

class AnnouncementController extends ClientApiController
{
    /**
     * Returns announcements that are active right now, newest first.
     */
    public function index(ClientApiRequest $request): JsonResponse
    {
        $now = Carbon::now();

        $announcements = Announcement::query()
            ->where('active', true)
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->orderByDesc('created_at')
            ->get(['id', 'title', 'body', 'type', 'starts_at', 'ends_at', 'created_at']);

        return new JsonResponse([
            'data' => $announcements->map(function (Announcement $announcement): array {
                return [
                    'id' => $announcement->id,
                    'title' => $announcement->title,
                    'body' => $announcement->body,
                    'type' => $announcement->type,
                    'starts_at' => $announcement->starts_at?->toJSON(),
                    'ends_at' => $announcement->ends_at?->toJSON(),
                    'created_at' => $announcement->created_at->toJSON(),
                ];
            })->all(),
        ]);
    }
}
