<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Support\Arr;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Nest;
use Pterodactyl\Models\EggVariable;
use Pterodactyl\Models\Allocation;
use Pterodactyl\Models\ServerRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\Objects\DeploymentObject;
use Pterodactyl\Services\Servers\ServerCreationService;

class ServerRequestController extends Controller
{
    /**
     * ServerRequestController constructor.
     */
    public function __construct(
        private AlertsMessageBag $alert,
        private ServerCreationService $creationService,
    ) {
    }

    /**
     * Displays the user-facing server request form.
     */
    public function create(): View
    {
        $nests = Nest::query()->with('eggs')->orderBy('name')->get();
        $eggs = Egg::query()->orderBy('name')->get();

        return view('request.create', ['nests' => $nests, 'eggs' => $eggs]);
    }

    /**
     * Stores a server request submitted by an authenticated user.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'nest_id' => 'required|integer|exists:nests,id',
            'egg_id' => 'required|integer|exists:eggs,id',
            'cpu' => 'required|integer|min:0|max:100000',
            'memory' => 'required|integer|min:0|max:10000000',
            'disk' => 'required|integer|min:0|max:10000000',
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'exists' => ':attribute yang dipilih tidak valid.',
            'integer' => ':attribute harus berupa angka.',
            'min' => ':attribute tidak boleh kurang dari :min.',
        ], [
            'name' => 'Nama server',
            'description' => 'Deskripsi',
            'nest_id' => 'Nest',
            'egg_id' => 'Egg',
            'cpu' => 'CPU',
            'memory' => 'Memori',
            'disk' => 'Disk',
        ]);

        $egg = Egg::query()->findOrFail($validated['egg_id']);
        if ((int) $egg->nest_id !== (int) $validated['nest_id']) {
            return redirect()->back()->withInput()->withErrors([
                'egg_id' => 'Egg tidak cocok dengan nest yang dipilih.',
            ]);
        }

        $validated['user_id'] = $request->user()->id;
        $validated['status'] = ServerRequest::STATUS_PENDING;

        ServerRequest::query()->create($validated);

        Log::info('Permintaan server dibuat.', [
            'user_id' => $validated['user_id'],
            'nest_id' => $validated['nest_id'],
            'egg_id' => $validated['egg_id'],
        ]);

        return redirect()->route('server-request.create')->with('success', 'Permintaan server terkirim.');
    }

    /**
     * Displays the admin approval queue with optional filters.
     */
    public function index(Request $request): View
    {
        $status = (string) $request->input('status', '');
        $search = trim((string) $request->input('q', ''));
        $nestId = $request->input('nest_id');

        $query = ServerRequest::query()->with(['user', 'nest', 'egg'])->orderByDesc('server_requests.id');
        if (in_array($status, ServerRequest::STATUSES, true)) {
            $query->where('server_requests.status', $status);
        }

        if (is_numeric($nestId)) {
            $query->where('server_requests.nest_id', (int) $nestId);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('server_requests.name', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        return view('admin.requests.index', [
            'requests' => $query->paginate(25)->withQueryString(),
            'statuses' => ServerRequest::STATUSES,
            'nests' => Nest::query()->orderBy('name')->pluck('name', 'id'),
            'nodes' => Node::query()->orderBy('name')->get(['id', 'name']),
            'allocations' => Allocation::query()->whereNull('server_id')->orderBy('ip')->orderBy('port')->get(['id', 'node_id', 'ip', 'port']),
            'filters' => ['status' => $status, 'q' => $search, 'nest_id' => $nestId],
        ]);
    }

    /**
     * Approves a request and creates the server using the existing creation service.
     */
    public function approve(Request $request, ServerRequest $serverRequest): RedirectResponse
    {
        if ($serverRequest->status !== ServerRequest::STATUS_PENDING) {
            $this->alert->danger('Permintaan ini sudah diproses.')->flash();

            return redirect()->route('admin.requests');
        }

        $selection = $request->validate([
            'node_id' => 'nullable|integer|exists:nodes,id',
            'allocation_id' => 'nullable|integer|exists:allocations,id',
        ]);

        $egg = Egg::query()->findOrFail($serverRequest->egg_id);
        $images = $egg->docker_images ?: [];
        $image = (string) (Arr::first($images) ?: $egg->getAttribute('docker_image'));
        if (empty($egg->startup) || empty($image)) {
            $this->alert->danger('Egg yang dipilih belum memiliki startup atau image Docker yang valid.')->flash();

            return redirect()->back();
        }

        $data = $this->buildServerData($serverRequest, $egg, $image);
        $deployment = null;

        try {
            if (!empty($selection['allocation_id'])) {
                $allocation = Allocation::query()->findOrFail($selection['allocation_id']);
                if (!is_null($allocation->server_id)) {
                    throw new DisplayException('Alokasi yang dipilih sedang digunakan server lain.');
                }

                if (!empty($selection['node_id']) && (int) $selection['node_id'] !== (int) $allocation->node_id) {
                    throw new DisplayException('Alokasi yang dipilih tidak berada pada node yang dipilih.');
                }

                $data['allocation_id'] = $allocation->id;
                $data['node_id'] = $allocation->node_id;
            } elseif (!empty($selection['node_id'])) {
                $allocation = Allocation::query()
                    ->where('node_id', $selection['node_id'])
                    ->whereNull('server_id')
                    ->orderBy('port')
                    ->first();

                if (is_null($allocation)) {
                    throw new DisplayException('Tidak ada alokasi kosong pada node yang dipilih.');
                }

                $data['allocation_id'] = $allocation->id;
                $data['node_id'] = $allocation->node_id;
            } else {
                $deployment = (new DeploymentObject())->setDedicated(false)->setLocations([])->setPorts([]);
            }

            $server = $this->creationService->handle($data, $deployment);
        } catch (\Throwable $exception) {
            report($exception);
            Log::warning('Gagal membuat server dari permintaan.', [
                'request_id' => $serverRequest->id,
                'error' => $exception->getMessage(),
            ]);
            $this->alert->danger('Server gagal dibuat. Permintaan tetap menunggu persetujuan.')->flash();

            return redirect()->back();
        }

        $notes = trim($serverRequest->admin_notes . "\n" . 'Disetujui — server #' . $server->id . ' dibuat otomatis.');
        $serverRequest->update([
            'status' => ServerRequest::STATUS_APPROVED,
            'admin_notes' => $notes,
        ]);

        Log::info('Permintaan server disetujui.', [
            'request_id' => $serverRequest->id,
            'server_id' => $server->id,
            'user_id' => $serverRequest->user_id,
        ]);

        $this->alert->success('Permintaan disetujui dan server berhasil dibuat.')->flash();

        return redirect()->route('admin.requests');
    }

    /**
     * Rejects a request and stores the admin notes.
     */
    public function reject(Request $request, ServerRequest $serverRequest): RedirectResponse
    {
        if ($serverRequest->status !== ServerRequest::STATUS_PENDING) {
            $this->alert->danger('Permintaan ini sudah diproses.')->flash();

            return redirect()->route('admin.requests');
        }

        $validated = $request->validate([
            'admin_notes' => 'required|string|max:1000',
        ], [
            'required' => 'Catatan admin wajib diisi.',
        ]);

        $serverRequest->update([
            'status' => ServerRequest::STATUS_REJECTED,
            'admin_notes' => $validated['admin_notes'],
        ]);

        Log::info('Permintaan server ditolak.', ['request_id' => $serverRequest->id]);

        $this->alert->success('Permintaan ditolak.')->flash();

        return redirect()->route('admin.requests');
    }

    /**
     * Builds the payload expected by ServerCreationService.
     */
    private function buildServerData(ServerRequest $serverRequest, Egg $egg, string $image): array
    {
        $environment = EggVariable::query()
            ->where('egg_id', $egg->id)
            ->pluck('default_value', 'env_variable')
            ->all();

        return [
            'owner_id' => $serverRequest->user_id,
            'name' => $serverRequest->name,
            'description' => $serverRequest->description ?? '',
            'nest_id' => $serverRequest->nest_id,
            'egg_id' => $serverRequest->egg_id,
            'cpu' => $serverRequest->cpu,
            'memory' => $serverRequest->memory,
            'disk' => $serverRequest->disk,
            'swap' => 0,
            'io' => 500,
            'threads' => null,
            'startup' => $egg->startup,
            'image' => $image,
            'environment' => $environment,
            'skip_scripts' => false,
            'oom_disabled' => true,
            'allocation_limit' => 0,
            'database_limit' => 0,
            'backup_limit' => 0,
            'start_on_completion' => false,
        ];
    }
}
