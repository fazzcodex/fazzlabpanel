<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Allocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Allocations\AssignmentService;

class AllocationBulkController extends Controller
{
    public const MAX_PORTS_PER_BATCH = 500;

    /**
     * AllocationBulkController constructor.
     */
    public function __construct(
        private AlertsMessageBag $alert,
        private AssignmentService $assignmentService,
    ) {
    }

    /**
     * Displays the bulk allocation manager for a node.
     */
    public function index(Node $node): View
    {
        $allocations = Allocation::query()
            ->where('node_id', $node->id)
            ->with('server:id,name')
            ->orderBy('ip')
            ->orderBy('port')
            ->paginate(50);

        return view('admin.nodes.allocations', ['node' => $node, 'allocations' => $allocations]);
    }

    /**
     * Adds a port range or deletes selected unassigned allocations.
     */
    public function bulk(Request $request, Node $node): RedirectResponse
    {
        if ($request->input('action') === 'delete') {
            return $this->deleteSelected($request, $node);
        }

        return $this->addRange($request, $node);
    }

    /**
     * Creates allocations for an inclusive port range using the standard assignment service.
     */
    private function addRange(Request $request, Node $node): RedirectResponse
    {
        $validated = $request->validate([
            'ip' => 'required|ip',
            'start_port' => 'required|integer|between:1024,65535',
            'end_port' => 'required|integer|between:1024,65535|gte:start_port',
            'ip_alias' => 'nullable|string|max:191',
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'ip' => 'Alamat IP tidak valid.',
            'integer' => ':attribute harus berupa angka.',
            'between' => ':attribute harus antara :min dan :max.',
            'gte' => 'Port akhir tidak boleh lebih kecil dari port awal.',
        ], [
            'ip' => 'Alamat IP',
            'start_port' => 'Port awal',
            'end_port' => 'Port akhir',
            'ip_alias' => 'Alias IP',
        ]);

        $total = (int) $validated['end_port'] - (int) $validated['start_port'] + 1;
        if ($total > self::MAX_PORTS_PER_BATCH) {
            return redirect()->back()->withInput()->withErrors([
                'end_port' => 'Rentang maksimal ' . self::MAX_PORTS_PER_BATCH . ' port per batch.',
            ]);
        }

        $before = Allocation::query()->where('node_id', $node->id)->count();

        try {
            $this->assignmentService->handle($node, [
                'allocation_ip' => $validated['ip'],
                'allocation_alias' => $validated['ip_alias'] ?? null,
                'allocation_ports' => [$validated['start_port'] . '-' . $validated['end_port']],
            ]);
        } catch (\Throwable $exception) {
            report($exception);
            Log::warning('Gagal menambahkan rentang alokasi.', [
                'node_id' => $node->id,
                'error' => $exception->getMessage(),
            ]);
            $this->alert->danger('Rentang port gagal ditambahkan. Periksa kembali IP dan port yang diberikan.')->flash();

            return redirect()->back()->withInput();
        }

        $created = Allocation::query()->where('node_id', $node->id)->count() - $before;
        $this->alert->success($created . ' alokasi berhasil ditambahkan.')->flash();

        Log::info('Rentang alokasi ditambahkan.', [
            'node_id' => $node->id,
            'ip' => $validated['ip'],
            'start_port' => $validated['start_port'],
            'end_port' => $validated['end_port'],
            'created' => $created,
        ]);

        return redirect()->back();
    }

    /**
     * Deletes only allocations that are not currently assigned to a server.
     */
    private function deleteSelected(Request $request, Node $node): RedirectResponse
    {
        $validated = $request->validate([
            'allocations' => 'required|array|min:1',
            'allocations.*' => 'required|integer',
        ], [
            'required' => 'Pilih minimal satu alokasi.',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['allocations'])));

        $skipped = Allocation::query()
            ->where('node_id', $node->id)
            ->whereIn('id', $ids)
            ->whereNotNull('server_id')
            ->count();

        $deleted = Allocation::query()
            ->where('node_id', $node->id)
            ->whereIn('id', $ids)
            ->whereNull('server_id')
            ->delete();

        if ($skipped > 0) {
            $this->alert->warning($skipped . ' alokasi tidak dihapus karena sedang digunakan server.')->flash();
        }

        $this->alert->success($deleted . ' alokasi berhasil dihapus.')->flash();

        Log::info('Alokasi dihapus melalui pengelola massal.', [
            'node_id' => $node->id,
            'deleted' => $deleted,
            'skipped' => $skipped,
        ]);

        return redirect()->back();
    }
}
