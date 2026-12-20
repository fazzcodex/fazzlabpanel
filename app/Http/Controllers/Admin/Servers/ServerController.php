<?php

namespace Pterodactyl\Http\Controllers\Admin\Servers;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\Filters\AdminServerFilter;
use Pterodactyl\Services\Fazz\ServerPoolService;

class ServerController extends Controller
{
    /**
     * ServerController constructor.
     */
    public function __construct(private AlertsMessageBag $alert)
    {
    }

    /**
     * Returns all the servers that exist on the system using a paginated result set. If
     * a query is passed along in the request it is also passed to the repository function.
     */
    public function index(Request $request): View
    {
        $servers = QueryBuilder::for(Server::query()->with('node', 'user', 'allocation'))
            ->allowedFilters([
                AllowedFilter::exact('owner_id'),
                AllowedFilter::custom('*', new AdminServerFilter()),
            ])
            ->paginate(config()->get('pterodactyl.paginate.admin.servers'));

        return view('admin.servers.index', ['servers' => $servers]);
    }

    /**
     * Aktifkan atau nonaktifkan mode maintenance pada satu server.
     */
    public function toggleMaintenance(Request $request, Server $server): RedirectResponse
    {
        $validated = $request->validate([
            'maintenance_mode' => 'required|boolean',
            'maintenance_reason' => 'nullable|string|max:500',
        ]);

        $enabled = (bool) $validated['maintenance_mode'];
        $reason = $enabled ? ($validated['maintenance_reason'] ?? null) : null;

        $server->forceFill([
            'maintenance_mode' => $enabled,
            'maintenance_reason' => $reason,
        ])->save();

        Log::info('admin.servers.maintenance', [
            'admin_id' => $request->user()->id,
            'server_id' => $server->id,
            'maintenance_mode' => $enabled,
            'reason_provided' => !empty($reason),
        ]);

        $this->alert->success($enabled
            ? 'Mode maintenance server diaktikan.'
            : 'Mode maintenance server dinonaktifkan.')->flash();

        return redirect()->back();
    }

    /**
     * Pindahkan kepemilikan server, dan optionally referensi node-nya.
     *
     * Perpindahan node di sini hanya memperbarui node_id di database. Penyetelan
     * ulang alokasi dan transfer data ke daemon masih ditangani terpisah.
     */
    public function transfer(Request $request, Server $server): RedirectResponse
    {
        $validated = $request->validate([
            'owner_id' => 'required|integer|exists:users,id',
            'node_id' => 'nullable|integer|exists:nodes,id',
        ]);

        $owner = User::query()->findOrFail((int) $validated['owner_id']);
        $nodeId = !empty($validated['node_id']) ? (int) $validated['node_id'] : null;
        if ($nodeId !== null) {
            Node::query()->findOrFail($nodeId);
        }

        $oldOwnerId = (int) $server->owner_id;
        $oldNodeId = (int) $server->node_id;
        $nodeChanged = $nodeId !== null && $nodeId !== $oldNodeId;

        // Transfer kepemilikan juga tidak boleh melewati kuota per akun/kelas.
        if ($owner->id !== $oldOwnerId) {
            app(ServerPoolService::class)->assertServerCount($owner, []);
        }

        $values = ['owner_id' => $owner->id];
        if ($nodeChanged) {
            $values['node_id'] = $nodeId;
        }

        $server->forceFill($values)->save();

        Log::info('admin.servers.transfer', [
            'admin_id' => $request->user()->id,
            'server_id' => $server->id,
            'old_owner_id' => $oldOwnerId,
            'new_owner_id' => (int) $owner->id,
            'old_node_id' => $oldNodeId,
            'new_node_id' => $nodeId,
            'allocations_reassigned' => false,
        ]);

        $message = sprintf('Server berhasil dipindahkan ke %s.', $owner->username);
        if ($nodeChanged) {
            $message .= ' Node berubah, tetapi alokasi belum dipindahkan atau ditetapkan ulang secara otomatis. Periksa alokasi server sebelum menyalakan kembali.';
        }

        $this->alert->success($message)->flash();

        return redirect()->back();
    }
}
