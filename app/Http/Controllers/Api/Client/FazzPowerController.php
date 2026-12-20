<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Pterodactyl\Models\ExamMode;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerPowerSchedule;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Fazz\ExamModeService;
use Pterodactyl\Services\Fazz\PowerScheduleService;

/**
 * Jadwal ON/OFF server dan Mode Ujian untuk akun klien.
 */
class FazzPowerController extends Controller
{
    public function __construct(
        private PowerScheduleService $schedules,
        private ExamModeService $exam
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = ServerPowerSchedule::query()
            ->where('user_id', $user->id)
            ->with('server:id,name,uuid')
            ->orderBy('start_time')
            ->get()
            ->map(static function (ServerPowerSchedule $schedule) {
                return [
                    'id' => $schedule->id,
                    'server_id' => $schedule->server_id,
                    'server_name' => $schedule->server?->name ?? '-',
                    'name' => $schedule->name,
                    'days' => $schedule->daysArray(),
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'action' => $schedule->action,
                    'enabled' => (bool) $schedule->enabled,
                    'state' => $schedule->state,
                    'last_action_at' => $schedule->last_action_at?->toIso8601String(),
                    'last_error' => $schedule->last_error,
                ];
            });

        return response()->json([
            'data' => $items,
            'exam' => $this->exam->status($user),
            'servers' => Server::query()->where('owner_id', $user->id)->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'server_id' => 'required|integer',
            'name' => 'required|string|max:120',
            'days' => 'nullable|array',
            'days.*' => 'integer|min:0|max:6',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'action' => 'required|in:power,suspend',
            'enabled' => 'sometimes|boolean',
        ]);

        $server = Server::query()->where('id', $data['server_id'])->where('owner_id', $user->id)->firstOrFail();
        $schedule = $this->schedules->save($server, $data);

        return response()->json(['id' => $schedule->id, 'success' => true], 201);
    }

    public function update(Request $request, ServerPowerSchedule $schedule): JsonResponse
    {
        abort_unless((int) $schedule->user_id === (int) $request->user()->id, 404);
        $server = Server::query()->findOrFail($schedule->server_id);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'days' => 'nullable|array',
            'days.*' => 'integer|min:0|max:6',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'action' => 'required|in:power,suspend',
            'enabled' => 'sometimes|boolean',
        ]);

        $this->schedules->save($server, $data, $schedule->id);

        return response()->json(['success' => true]);
    }

    public function destroy(Request $request, ServerPowerSchedule $schedule): JsonResponse
    {
        abort_unless((int) $schedule->user_id === (int) $request->user()->id, 404);
        $server = Server::query()->findOrFail($schedule->server_id);
        $this->schedules->remove($server, $schedule->id);

        return response()->json(['success' => true]);
    }

    public function examStatus(Request $request): JsonResponse
    {
        return response()->json($this->exam->status($request->user()));
    }

    public function activateExam(Request $request): JsonResponse
    {
        $data = $request->validate([
            'hours' => 'required|integer|min:1|max:24',
            'reason' => 'nullable|string|max:255',
        ]);

        $mode = $this->exam->activate($request->user(), (int) $data['hours'], $data['reason'] ?? null);

        return response()->json([
            'success' => true,
            'ends_at' => $mode->ends_at?->toIso8601String(),
            'servers' => $mode->suspensions()->count(),
        ]);
    }

    public function deactivateExam(Request $request): JsonResponse
    {
        $this->exam->deactivate($request->user());

        return response()->json(['success' => true]);
    }
}
