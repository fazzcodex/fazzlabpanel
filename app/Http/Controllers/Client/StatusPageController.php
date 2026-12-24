<?php

namespace Pterodactyl\Http\Controllers\Client;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Fazz\StatusService;

/**
 * Status page publik FazzLab.
 */
class StatusPageController extends Controller
{
    public function __construct(private StatusService $status)
    {
    }

    public function index(): View
    {
        $incidents = $this->status->incidents(20);

        return view('status.index', [
            'checks' => $this->status->checks(),
            'incidents' => $incidents,
            'timelines' => $incidents->mapWithKeys(
                fn ($incident) => [$incident->id => $this->status->updates($incident)]
            ),
            'overall' => $this->status->overall(),
            'uptimeHistory' => $this->status->uptimeHistory(30),
        ]);
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => 'required|email|max:191',
            'telegram_chat_id' => 'nullable|string|max:64',
        ]);

        $this->status->subscribe($data['email'], $data['telegram_chat_id'] ?? null);

        return redirect()->route('status.index')->with('success', 'Langganan notifikasi status berhasil disimpan.');
    }
}
