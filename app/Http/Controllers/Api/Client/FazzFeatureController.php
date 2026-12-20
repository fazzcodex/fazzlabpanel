<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Pterodactyl\Models\ApiKey;
use Pterodactyl\Models\Backup;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerClone;
use Pterodactyl\Models\ServerDomain;
use Pterodactyl\Models\ServerSecret;
use Pterodactyl\Models\ServerBlueprint;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\StoreWallet;
use Pterodactyl\Models\StoreWalletTransaction;
use Pterodactyl\Models\UserActivity;
use Pterodactyl\Models\ServerAutoheal;
use Pterodactyl\Models\ServerMigration;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Fazz\AutohealService;
use Pterodactyl\Services\Fazz\BackupTelegramService;
use Pterodactyl\Services\Fazz\BackupVaultService;
use Pterodactyl\Services\Fazz\SecretsVaultService;
use Pterodactyl\Services\Fazz\ServerCloneService;
use Pterodactyl\Services\Fazz\ServerBlueprintService;
use Pterodactyl\Services\Fazz\ServerHealthService;
use Pterodactyl\Services\Fazz\BandwidthService;
use Pterodactyl\Services\Fazz\FileHistoryService;

/**
 * API untuk fitur khas FazzLab yang dipakai panel React.
 */
class FazzFeatureController extends Controller
{
    public function __construct(
        private SecretsVaultService $secrets,
        private AutohealService $autoheal,
        private BackupVaultService $backupVault,
        private BackupTelegramService $backupTelegram,
        private ServerCloneService $clones,
        private ServerBlueprintService $blueprints,
        private ServerHealthService $health,
        private BandwidthService $bandwidth,
        private FileHistoryService $files
    ) {
    }

    /* ------------------------------------------------------------------ */
    /* Akun                                                                */
    /* ------------------------------------------------------------------ */

    public function timeline(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = [];

        foreach (UserActivity::query()->where('user_id', $user->id)->limit(100)->get() as $activity) {
            $items[] = [
                'id' => 'ua-' . $activity->id,
                'type' => $activity->type,
                'title' => $activity->title,
                'description' => $activity->description,
                'icon' => $activity->icon,
                'created_at' => $activity->created_at?->toIso8601String(),
            ];
        }

        foreach (StoreOrder::query()->where('user_id', $user->id)->limit(100)->get() as $order) {
            $items[] = [
                'id' => 'order-' . $order->id,
                'type' => 'order.' . $order->status,
                'title' => 'Pesanan ' . strtoupper($order->status),
                'description' => sprintf('Pesanan #%d — %s', $order->id, $order->reference ?? ''),
                'icon' => 'fa-wallet',
                'created_at' => $order->created_at?->toIso8601String(),
            ];
        }

        foreach ($this->walletTransactions($user->id) as $transaction) {
            $items[] = [
                'id' => 'wallet-' . $transaction->id,
                'type' => 'wallet.' . $transaction->type,
                'title' => $transaction->type === 'credit' ? 'Saldo bertambah' : 'Saldo terpakai',
                'description' => $transaction->description,
                'icon' => 'fa-credit-card',
                'created_at' => $transaction->created_at?->toIso8601String(),
            ];
        }

        foreach (ServerDomain::query()
            ->whereIn('server_id', function ($query) use ($user) {
                $query->select('id')->from('servers')->where('owner_id', $user->id);
            })
            ->limit(100)
            ->get() as $domain) {
            $items[] = [
                'id' => 'domain-' . $domain->id,
                'type' => 'domain.' . $domain->status,
                'title' => $domain->status === 'active' ? 'Domain aktif' : 'Domain menunggu verifikasi',
                'description' => $domain->domain,
                'icon' => 'fa-globe',
                'created_at' => $domain->created_at?->toIso8601String(),
            ];
        }

        usort($items, fn ($a, $b) => strcmp((string) $b['created_at'], (string) $a['created_at']));

        return response()->json(['data' => array_slice($items, 0, 100)]);
    }

    public function billing(Request $request): JsonResponse
    {
        $user = $request->user()->refresh();
        // Hanya hitung pesanan utama yang benar-benar menaungi server, agar
        // pesanan perpanjangan lama tidak membuat perkiraan tagihan berlipat.
        $primaryOrderIds = \Pterodactyl\Models\Server::query()
            ->where('owner_id', $user->id)
            ->whereNotNull('store_order_id')
            ->pluck('store_order_id');

        $monthly = $primaryOrderIds->isEmpty()
            ? 0.0
            : (float) StoreOrder::query()
                ->whereIn('store_orders.id', $primaryOrderIds)
                ->whereIn('store_orders.status', [StoreOrder::STATUS_PAID, StoreOrder::STATUS_PROCESSING, StoreOrder::STATUS_PROVISIONED])
                ->where('expires_at', '>=', now())
                ->join('store_plans', 'store_plans.id', '=', 'store_orders.plan_id')
                ->sum('store_plans.price');

        $used = (float) StoreOrder::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [StoreOrder::STATUS_PAID, StoreOrder::STATUS_PROCESSING, StoreOrder::STATUS_PROVISIONED])
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('total');

        return response()->json([
            'forecast' => round($monthly, 2),
            'used_this_month' => round($used, 2),
            'spend_cap' => $user->spend_cap !== null ? (float) $user->spend_cap : null,
            'remaining' => $user->spend_cap !== null ? round(max(0, (float) $user->spend_cap - $used), 2) : null,
            'wallet' => (float) (StoreWallet::query()->where('user_id', $user->id)->value('balance') ?? 0),
        ]);
    }

    public function security(Request $request): JsonResponse
    {
        $user = $request->user()->refresh();

        $sessions = 0;
        if (config('session.driver') === 'database') {
            $sessions = (int) DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->count();
        }

        return response()->json([
            'two_factor' => (bool) $user->useTotp,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'api_keys' => ApiKey::query()->where('user_id', $user->id)->count(),
            'sessions' => $sessions,
            'quota' => [
                'max_servers' => $user->max_servers !== null ? (int) $user->max_servers : null,
                'servers' => Server::query()->where('owner_id', $user->id)->count(),
            ],
            'pool' => app(\Pterodactyl\Services\Fazz\ServerPoolService::class)->report($user),
        ]);
    }

    public function pools(Request $request): JsonResponse
    {
        return response()->json(
            app(\Pterodactyl\Services\Fazz\ServerPoolService::class)->report($request->user())
        );
    }

    public function updateBilling(Request $request): JsonResponse
    {
        $data = $request->validate([
            'spend_cap' => 'nullable|numeric|min:0|max:100000000',
        ]);

        $request->user()->forceFill([
            'spend_cap' => $data['spend_cap'] === null ? null : round((float) $data['spend_cap'], 2),
        ])->save();

        return response()->json(['success' => true]);
    }

    public function updateTelegram(Request $request): JsonResponse
    {
        $data = $request->validate([
            'telegram_chat_id' => 'nullable|string|max:255',
        ]);

        $chat = trim((string) ($data['telegram_chat_id'] ?? ''));
        $request->user()->forceFill([
            'telegram_chat_id' => $chat !== '' ? $chat : null,
        ])->save();

        return response()->json(['success' => true]);
    }

    public function migrations(Request $request): JsonResponse
    {
        return response()->json([
            'data' => ServerMigration::query()
                ->where('user_id', $request->user()->id)
                ->orderByDesc('id')
                ->limit(50)
                ->get()
                ->map(function (ServerMigration $migration) {
                    return [
                        'id' => $migration->id,
                        'mode' => $migration->mode,
                        'status' => $migration->status,
                        'source_server_id' => $migration->source_server_id,
                        'target_server_id' => $migration->target_server_id,
                        'message' => $migration->message,
                        'created_at' => $migration->created_at?->toIso8601String(),
                    ];
                }),
        ]);
    }

    public function blueprints(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => ServerBlueprint::query()
                ->with('egg')
                ->where(function ($query) use ($user) {
                    $query->whereNull('user_id')
                        ->orWhere('user_id', $user->id)
                        ->orWhere('is_public', 1);
                })
                ->orderByDesc('is_official')
                ->orderBy('sort_order')
                ->limit(100)
                ->get()
                ->map(function (ServerBlueprint $blueprint) use ($user) {
                    return [
                        'id' => $blueprint->id,
                        'name' => $blueprint->name,
                        'description' => $blueprint->description,
                        'egg' => $blueprint->egg?->name,
                        'is_official' => (bool) $blueprint->is_official,
                        'is_owner' => $blueprint->user_id === $user->id,
                    ];
                }),
            'eggs' => Egg::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function captureBlueprint(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
        ]);

        $blueprint = $this->blueprints->capture($server, $request->user(), $data['name'], $data['description'] ?? null);

        return response()->json(['id' => $blueprint->id], 201);
    }

    public function deployBlueprint(Request $request, ServerBlueprint $blueprint): JsonResponse
    {
        $this->assertPurchased($request->user());
        $server = $this->blueprints->deploy($blueprint, $request->user());

        return response()->json(['id' => $server->id, 'uuid' => $server->uuidShort], 201);
    }

    public function destroyBlueprint(Request $request, ServerBlueprint $blueprint): JsonResponse
    {
        if ($blueprint->user_id !== $request->user()->id || $blueprint->is_official) {
            abort(403);
        }

        $blueprint->delete();

        return response()->json(['success' => true]);
    }

    /* ------------------------------------------------------------------ */
    /* Server                                                              */
    /* ------------------------------------------------------------------ */

    public function secrets(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);

        return response()->json([
            'secrets' => $this->secrets->secrets($server),
            'keys' => $this->secrets->availableKeys($server),
        ]);
    }

    public function storeSecret(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $data = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'required|string|max:4096',
            'note' => 'nullable|string|max:255',
        ]);

        $this->secrets->put($server, $request->user(), $data['key'], $data['value'], $data['note'] ?? null);

        return response()->json(['success' => true], 201);
    }

    public function secretHistory(Request $request, Server $server, string $key): JsonResponse
    {
        $this->authorizeServer($request, $server);

        return response()->json(['data' => $this->secrets->history($server, $key)]);
    }

    public function rollbackSecret(Request $request, Server $server, ServerSecret $secret): JsonResponse
    {
        $this->authorizeServer($request, $server);
        if ($secret->server_id !== $server->id) {
            abort(404);
        }

        $this->secrets->rollback($secret, $request->user());

        return response()->json(['success' => true]);
    }

    public function destroySecret(Request $request, Server $server, ServerSecret $secret): JsonResponse
    {
        $this->authorizeServer($request, $server);
        if ($secret->server_id !== $server->id) {
            abort(404);
        }

        $secret->forceFill(['is_active' => 0])->save();

        return response()->json(['success' => true]);
    }

    public function health(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);

        return response()->json($this->health->score($server, $request->boolean('refresh')));
    }

    public function features(Request $request): JsonResponse
    {
        return response()->json([
            'data' => app(\Pterodactyl\Services\Store\PlanFeatureService::class)->forUser($request->user()),
            'plan' => app(\Pterodactyl\Services\Store\PlanFeatureService::class)->activePlan($request->user())?->name,
        ]);
    }

    public function healthOverview(Request $request): JsonResponse
    {
        $servers = Server::query()
            ->where('owner_id', $request->user()->id)
            ->get(['id', 'name', 'health_score', 'health_checked_at']);

        $scores = $servers->pluck('health_score')->filter(static fn ($value) => $value !== null);

        return response()->json([
            'average' => $scores->isEmpty() ? null : (int) round($scores->avg()),
            'servers' => $servers->map(static fn (Server $server) => [
                'id' => $server->id,
                'name' => $server->name,
                'score' => $server->health_score !== null ? (int) $server->health_score : null,
            ])->values(),
        ]);
    }

    public function bandwidth(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        if ($request->boolean('sync')) {
            $this->bandwidth->sync($server);
        }

        return response()->json($this->bandwidth->state($server->refresh()));
    }

    public function topupBandwidth(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $validated = $request->validate([
            'gb' => 'required|numeric|min:1|max:100',
        ]);

        return response()->json(
            $this->bandwidth->topUp($server, $request->user(), (float) $validated['gb'])
        );
    }

    public function fileHistory(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);

        return response()->json($this->files->history($server));
    }

    public function backupFiles(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $validated = $request->validate([
            'backup_id' => 'required|integer',
            'prefix' => 'sometimes|nullable|string|max:191',
        ]);

        $backup = Backup::query()
            ->where('id', $validated['backup_id'])
            ->where('server_id', $server->id)
            ->where('is_successful', 1)
            ->whereNotNull('completed_at')
            ->firstOrFail();

        return response()->json($this->files->files($backup, (string) ($validated['prefix'] ?? '')));
    }

    public function restoreFile(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $validated = $request->validate([
            'backup_id' => 'required|integer',
            'path' => 'required|string|max:191',
            'target' => 'sometimes|nullable|string|max:191',
        ]);

        return response()->json($this->files->restore($server, $request->user(), $validated));
    }

    public function decompressArchive(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $validated = $request->validate([
            'root' => 'sometimes|nullable|string|max:191',
            'file' => 'required|string|max:191',
        ]);

        return response()->json($this->files->decompress(
            $server,
            $request->user(),
            (string) ($validated['root'] ?? '/'),
            $validated['file']
        ));
    }

    public function autoheal(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);

        return response()->json($this->autoheal->state($server));
    }

    public function updateAutoheal(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $data = $request->validate([
            'enabled' => 'required|boolean',
            'cooldown_minutes' => 'integer|min:1|max:120',
            'max_restarts' => 'integer|min:1|max:50',
            'failure_threshold' => 'integer|min:1|max:20',
            'notify_telegram' => 'boolean',
            'auto_snapshot' => 'boolean',
        ]);

        $this->autoheal->configure($server, $data);

        return response()->json(['success' => true]);
    }

    public function backupSchedule(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);

        return response()->json($this->backupVault->state($server));
    }

    public function updateBackupSchedule(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $data = $request->validate([
            'enabled' => 'required|boolean',
            'frequency' => 'required|in:daily,weekly,monthly,every_15_days',
            'retention_days' => 'integer|min:1|max:365',
            'keep_daily' => 'integer|min:1|max:90',
            'keep_weekly' => 'integer|min:0|max:52',
            'keep_monthly' => 'integer|min:0|max:36',
        ]);

        $this->backupVault->configure($server, $data);

        return response()->json(['success' => true]);
    }

    public function backupPreview(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $data = $request->validate([
            'backup_id' => 'required|integer',
            'prefix' => 'sometimes|nullable|string|max:191',
        ]);

        return response()->json($this->backupVault->preview(
            $server,
            (int) $data['backup_id'],
            (string) ($data['prefix'] ?? '')
        ));
    }

    public function backupTelegram(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $delivery = $this->backupTelegram->forServer($server);

        return response()->json([
            'enabled' => (bool) $delivery->enabled,
            'chat_id' => $delivery->chat_id,
            'interval_days' => (int) $delivery->interval_days,
            'last_sent_at' => $delivery->last_sent_at?->toIso8601String(),
            'next_send_at' => $delivery->next_send_at?->toIso8601String(),
            'last_error' => $delivery->last_error,
        ]);
    }

    public function updateBackupTelegram(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $data = $request->validate([
            'enabled' => 'required|boolean',
            'chat_id' => 'nullable|string|max:255',
            'interval_days' => 'integer|min:1|max:90',
        ]);

        $this->backupTelegram->configure($server, $data);

        return response()->json(['success' => true]);
    }

    public function sendBackupTelegram(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $sent = $this->backupTelegram->sendNow($server);

        return response()->json([
            'success' => $sent,
            'message' => $sent
                ? 'Backup dikirim ke Telegram.'
                : 'Gagal mengirim. Pastikan Chat ID dan backup tersedia.',
        ], $sent ? 200 : 422);
    }

    public function clones(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);

        return response()->json([
            'data' => ServerClone::query()
                ->where('source_server_id', $server->id)
                ->where('user_id', $request->user()->id)
                ->orderByDesc('id')
                ->limit(20)
                ->get()
                ->map(function (ServerClone $clone) {
                    return [
                        'id' => $clone->id,
                        'status' => $clone->status,
                        'domain' => $clone->domain,
                        'staging_server_id' => $clone->staging_server_id,
                        'created_at' => $clone->created_at?->toIso8601String(),
                    ];
                }),
        ]);
    }

    public function createClone(Request $request, Server $server): JsonResponse
    {
        $this->authorizeServer($request, $server);
        $this->assertPurchased($request->user());

        $clone = $this->clones->createFrom($server, $request->user());

        return response()->json(['id' => $clone->id, 'domain' => $clone->domain], 201);
    }

    public function promoteClone(Request $request, Server $server, ServerClone $clone): JsonResponse
    {
        $this->authorizeServer($request, $server);
        if ($clone->source_server_id !== $server->id || $clone->user_id !== $request->user()->id) {
            abort(404);
        }

        $this->clones->ensureActive($clone);
        $this->clones->promote($clone);

        return response()->json(['success' => true]);
    }

    public function destroyClone(Request $request, Server $server, ServerClone $clone): JsonResponse
    {
        $this->authorizeServer($request, $server);
        if ($clone->source_server_id !== $server->id || $clone->user_id !== $request->user()->id) {
            abort(404);
        }

        $this->clones->destroy($clone);

        return response()->json(['success' => true]);
    }

    private function authorizeServer(Request $request, Server $server): void
    {
        $user = $request->user();
        if ($server->owner_id !== $user->id && !$user->root_admin) {
            abort(403);
        }
    }

    private function assertPurchased($user): void
    {
        if ($user->root_admin) {
            return;
        }

        $hasOrder = StoreOrder::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [StoreOrder::STATUS_PAID, StoreOrder::STATUS_PROCESSING, StoreOrder::STATUS_PROVISIONED])
            ->exists();

        if (!$hasOrder) {
            abort(403, 'Beli paket terlebih dahulu sebelum membuat server dari blueprint/staging.');
        }
    }

    private function walletTransactions(int $userId)
    {
        return StoreWalletTransaction::query()
            ->join('store_wallets', 'store_wallets.id', '=', 'store_wallet_transactions.wallet_id')
            ->where('store_wallets.user_id', $userId)
            ->orderByDesc('store_wallet_transactions.id')
            ->limit(100)
            ->get(['store_wallet_transactions.*']);
    }
}
