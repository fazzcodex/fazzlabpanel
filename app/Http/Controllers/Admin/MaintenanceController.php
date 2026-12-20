<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Carbon\Carbon;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\Node;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;

class MaintenanceController extends Controller
{
    private const FILE_NAME = 'maintenance.json';

    /**
     * MaintenanceController constructor.
     */
    public function __construct(private AlertsMessageBag $alert)
    {
    }

    /**
     * Displays the current maintenance schedule and the scheduling form.
     */
    public function index(): View
    {
        $schedule = self::read();

        return view('admin.maintenance', [
            'nodes' => Node::query()->orderBy('name')->get(['id', 'name']),
            'schedule' => $schedule,
            'active' => $schedule !== null && $schedule['active'] && self::inWindow($schedule),
        ]);
    }

    /**
     * Saves, deactivates, or clears the maintenance schedule.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->input('action') === 'clear') {
            self::clear();
            Log::info('Jadwal maintenance dihapus.');
            $this->alert->success('Jadwal maintenance dihapus.')->flash();

            return redirect()->back();
        }

        $validated = $request->validate([
            'node_id' => 'nullable|integer|exists:nodes,id',
            'starts_at' => 'required|date_format:Y-m-d\TH:i',
            'ends_at' => 'required|date_format:Y-m-d\TH:i',
            'reason' => 'required|string|max:1000',
            'active' => 'sometimes|boolean',
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'date_format' => ':attribute harus berupa tanggal dan waktu yang valid.',
            'exists' => 'Node yang dipilih tidak valid.',
        ], [
            'node_id' => 'Node',
            'starts_at' => 'Waktu mulai',
            'ends_at' => 'Waktu selesai',
            'reason' => 'Alasan',
            'active' => 'Aktifkan jadwal',
        ]);

        $start = Carbon::createFromFormat('Y-m-d\TH:i', $validated['starts_at']);
        $end = Carbon::createFromFormat('Y-m-d\TH:i', $validated['ends_at']);
        if ($end->lessThanOrEqualTo($start)) {
            return redirect()->back()->withInput()->withErrors([
                'ends_at' => 'Waktu selesai harus setelah waktu mulai.',
            ]);
        }

        $active = $request->boolean('active');
        $schedule = [
            'node_id' => empty($validated['node_id']) ? null : (int) $validated['node_id'],
            'starts_at' => $start->toIso8601String(),
            'ends_at' => $end->toIso8601String(),
            'reason' => $validated['reason'],
            'active' => $active,
            'updated_at' => Carbon::now()->toIso8601String(),
        ];

        self::save($schedule);

        Log::info('Jadwal maintenance disimpan.', [
            'node_id' => $schedule['node_id'],
            'starts_at' => $schedule['starts_at'],
            'ends_at' => $schedule['ends_at'],
            'active' => $active,
        ]);

        $this->alert->success($active ? 'Jadwal maintenance diaktifkan.' : 'Jadwal maintenance dinonaktifkan.')->flash();

        return redirect()->back();
    }

    /**
     * Checks whether maintenance is currently active for a node.
     *
     * A null node ID asks for the global banner state: any active schedule in
     * its time window will return true. A concrete node ID is also covered by
     * schedules targeting all nodes.
     */
    public static function isActive(?int $nodeId = null): bool
    {
        $schedule = self::read();
        if (is_null($schedule) || !$schedule['active'] || !self::inWindow($schedule)) {
            return false;
        }

        if (is_null($nodeId)) {
            return true;
        }

        return is_null($schedule['node_id']) || $schedule['node_id'] === $nodeId;
    }

    /**
     * Reads the current schedule from storage.
     */
    public static function read(): ?array
    {
        $path = self::path();
        if (!File::exists($path)) {
            return null;
        }

        $data = json_decode(File::get($path), true);
        if (!is_array($data)) {
            return null;
        }

        return [
            'node_id' => empty($data['node_id']) ? null : (int) $data['node_id'],
            'starts_at' => (string) ($data['starts_at'] ?? ''),
            'ends_at' => (string) ($data['ends_at'] ?? ''),
            'reason' => (string) ($data['reason'] ?? ''),
            'active' => (bool) ($data['active'] ?? false),
            'updated_at' => (string) ($data['updated_at'] ?? ''),
        ];
    }

    /**
     * Persists the maintenance schedule.
     */
    public static function save(array $schedule): void
    {
        File::ensureDirectoryExists(dirname(self::path()));
        File::put(
            self::path(),
            json_encode($schedule, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        );
    }

    /**
     * Removes the stored maintenance schedule.
     */
    public static function clear(): bool
    {
        $path = self::path();
        if (!File::exists($path)) {
            return false;
        }

        return File::delete($path);
    }

    /**
     * Checks whether the current time falls within the stored window.
     */
    private static function inWindow(array $schedule): bool
    {
        try {
            $start = Carbon::parse($schedule['starts_at']);
            $end = Carbon::parse($schedule['ends_at']);
        } catch (\Throwable) {
            return false;
        }

        return Carbon::now()->between($start, $end, true);
    }

    private static function path(): string
    {
        return storage_path('app/' . self::FILE_NAME);
    }
}
