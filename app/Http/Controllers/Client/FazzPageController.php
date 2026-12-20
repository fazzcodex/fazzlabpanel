<?php

namespace Pterodactyl\Http\Controllers\Client;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerBlueprint;
use Pterodactyl\Models\ServerDomain;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\StoreWallet;
use Pterodactyl\Models\StoreWalletTransaction;
use Pterodactyl\Models\UserActivity;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Fazz\ServerBlueprintService;

/**
 * Halaman Blade untuk fitur khas FazzLab.
 */
class FazzPageController extends Controller
{
    public function __construct(private ServerBlueprintService $blueprints)
    {
    }

    public function blueprints(): View
    {
        $userId = (int) Auth::id();

        return view('store.blueprints', [
            'blueprints' => ServerBlueprint::query()
                ->with('egg')
                ->where(function ($query) use ($userId) {
                    $query->whereNull('user_id')->orWhere('user_id', $userId)->orWhere('is_public', 1);
                })
                ->orderByDesc('is_official')
                ->orderBy('sort_order')
                ->get(),
            'servers' => Server::query()->where('owner_id', $userId)->whereNull('status')->orderBy('name')->get(),
            'canDeploy' => $this->canDeploy(),
        ]);
    }

    public function captureBlueprint(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'server_id' => 'required|integer',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
        ]);

        $server = Server::query()->where('id', (int) $data['server_id'])->where('owner_id', Auth::id())->firstOrFail();
        $this->blueprints->capture($server, Auth::user(), $data['name'], $data['description'] ?? null);

        return redirect()->route('fazz.blueprints')->with('success', 'Blueprint berhasil disimpan.');
    }

    public function deployBlueprint(ServerBlueprint $blueprint): RedirectResponse
    {
        abort_unless($this->canDeploy(), 403, 'Beli paket terlebih dahulu sebelum membuat server dari blueprint.');

        try {
            $server = $this->blueprints->deploy($blueprint, Auth::user());
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('fazz.blueprints')->with('error', 'Blueprint gagal digunakan: ' . $exception->getMessage());
        }

        return redirect('/server/' . $server->uuidShort)->with('success', 'Server dari blueprint berhasil dibuat.');
    }

    public function destroyBlueprint(ServerBlueprint $blueprint): RedirectResponse
    {
        if ((int) $blueprint->user_id !== (int) Auth::id() || $blueprint->is_official) {
            abort(403);
        }

        $blueprint->delete();

        return redirect()->route('fazz.blueprints')->with('success', 'Blueprint dihapus.');
    }

    public function timeline(): View
    {
        $userId = (int) Auth::id();
        $items = [];

        foreach (UserActivity::query()->where('user_id', $userId)->limit(100)->get() as $activity) {
            $items[] = [
                'type' => $activity->type,
                'title' => $activity->title,
                'description' => $activity->description,
                'icon' => $activity->icon ?: 'fa-check',
                'date' => $activity->created_at,
            ];
        }

        foreach (StoreOrder::query()->where('user_id', $userId)->limit(100)->get() as $order) {
            $items[] = [
                'type' => 'order.' . $order->status,
                'title' => 'Pesanan ' . strtoupper($order->status),
                'description' => sprintf('Pesanan #%d dengan referensi %s', $order->id, $order->reference ?? '-'),
                'icon' => 'fa-wallet',
                'date' => $order->created_at,
            ];
        }

        foreach (StoreWalletTransaction::query()
            ->join('store_wallets', 'store_wallets.id', '=', 'store_wallet_transactions.wallet_id')
            ->where('store_wallets.user_id', $userId)
            ->orderByDesc('store_wallet_transactions.id')
            ->limit(100)
            ->get(['store_wallet_transactions.*']) as $transaction) {
            $items[] = [
                'type' => 'wallet.' . $transaction->type,
                'title' => $transaction->type === 'credit' ? 'Saldo bertambah' : 'Saldo terpakai',
                'description' => $transaction->description,
                'icon' => 'fa-credit-card',
                'date' => $transaction->created_at,
            ];
        }

        foreach (ServerDomain::query()
            ->whereIn('server_id', function ($query) use ($userId) {
                $query->select('id')->from('servers')->where('owner_id', $userId);
            })
            ->limit(100)
            ->get() as $domain) {
            $items[] = [
                'type' => 'domain.' . $domain->status,
                'title' => $domain->status === 'active' ? 'Domain aktif' : 'Domain menunggu verifikasi',
                'description' => $domain->domain,
                'icon' => 'fa-globe',
                'date' => $domain->created_at,
            ];
        }

        usort($items, fn ($a, $b) => ($b['date']?->timestamp ?? 0) <=> ($a['date']?->timestamp ?? 0));

        return view('store.timeline', ['items' => array_slice($items, 0, 150)]);
    }

    public function billing(): View
    {
        $userId = (int) Auth::id();
        $user = Auth::user();

        $forecast = (float) StoreOrder::query()
            ->where('user_id', $userId)
            ->whereIn('status', [StoreOrder::STATUS_PAID, StoreOrder::STATUS_PROCESSING, StoreOrder::STATUS_PROVISIONED])
            ->where('expires_at', '>=', now())
            ->join('store_plans', 'store_plans.id', '=', 'store_orders.plan_id')
            ->sum('store_plans.price');

        $used = (float) StoreOrder::query()
            ->where('user_id', $userId)
            ->whereIn('status', [StoreOrder::STATUS_PAID, StoreOrder::STATUS_PROCESSING, StoreOrder::STATUS_PROVISIONED])
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('total');

        return view('store.billing', [
            'forecast' => $forecast,
            'used' => $used,
            'spendCap' => $user->spend_cap !== null ? (float) $user->spend_cap : null,
            'balance' => (float) (StoreWallet::query()->where('user_id', $userId)->value('balance') ?? 0),
            'quota' => [
                'max' => $user->max_servers !== null ? (int) $user->max_servers : null,
                'used' => Server::query()->where('owner_id', $userId)->count(),
            ],
            'orders' => StoreOrder::query()->where('user_id', $userId)->latest()->limit(10)->get(),
        ]);
    }

    public function updateBilling(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'spend_cap' => 'nullable|numeric|min:0|max:100000000',
        ]);

        Auth::user()->forceFill([
            'spend_cap' => $data['spend_cap'] === null ? null : round((float) $data['spend_cap'], 2),
        ])->save();

        return redirect()->route('fazz.billing')->with('success', 'Batas belanja berhasil diperbarui.');
    }

    /**
     * Simpan nomor WhatsApp pelanggan untuk notifikasi tagihan/server.
     */
    public function updateContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+()\s-]*$/'],
        ], [
            'regex' => 'Nomor WhatsApp hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
        ]);

        $phone = preg_replace('/[^0-9+]/', '', (string) ($data['phone'] ?? '')) ?? '';
        Auth::user()->forceFill([
            'phone' => $phone !== '' ? $phone : null,
        ])->save();

        return redirect()->route('fazz.billing')->with('success', 'Nomor WhatsApp berhasil disimpan.');
    }

    public function updateTelegram(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'telegram_chat_id' => 'nullable|string|max:255',
        ]);

        $chat = trim((string) ($data['telegram_chat_id'] ?? ''));
        Auth::user()->forceFill([
            'telegram_chat_id' => $chat !== '' ? $chat : null,
        ])->save();

        return redirect()->route('fazz.billing')->with('success', 'Chat ID Telegram berhasil disimpan.');
    }

    private function canDeploy(): bool
    {
        $user = Auth::user();
        if ($user->root_admin) {
            return true;
        }

        return StoreOrder::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [StoreOrder::STATUS_PAID, StoreOrder::STATUS_PROCESSING, StoreOrder::STATUS_PROVISIONED])
            ->exists();
    }
}
