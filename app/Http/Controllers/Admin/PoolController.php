<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\ServerPool;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Fazz\ServerPoolService;

class PoolController extends Controller
{
    public function __construct(private ServerPoolService $pools)
    {
    }

    public function index(): View
    {
        return view('admin.fazz.pools', [
            'pools' => ServerPool::query()->with(['owner', 'members'])->withCount('members')->latest()->get(),
            'users' => User::query()->orderBy('username')->get(['id', 'username', 'email']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'owner_id' => 'required|integer|exists:users,id',
            'max_servers' => 'nullable|integer|min:0',
        ]);

        $this->pools->create($data);

        return redirect()->route('admin.fazz.pools')->with('success', 'Kelas/tim berhasil dibuat.');
    }

    public function update(Request $request, ServerPool $pool): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'max_servers' => 'nullable|integer|min:0',
        ]);

        $this->pools->update($pool, $data);

        return redirect()->route('admin.fazz.pools')->with('success', 'Kelas/tim diperbarui.');
    }

    public function destroy(ServerPool $pool): RedirectResponse
    {
        $this->pools->destroy($pool);

        return redirect()->route('admin.fazz.pools')->with('success', 'Kelas/tim dihapus.');
    }

    public function addMember(Request $request, ServerPool $pool): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $user = User::query()->findOrFail($data['user_id']);
        $this->pools->addMember($pool, $user);

        return redirect()->route('admin.fazz.pools')->with('success', 'Anggota ditambahkan.');
    }

    public function removeMember(ServerPool $pool, User $user): RedirectResponse
    {
        $this->pools->removeMember($pool, $user);

        return redirect()->route('admin.fazz.pools')->with('success', 'Anggota dikeluarkan.');
    }
}
