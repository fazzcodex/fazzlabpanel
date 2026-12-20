<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\StoreCoupon;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePayment;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Jobs\ProvisionStoreOrder;
use Pterodactyl\Services\Store\PlanFeatureService;
use Pterodactyl\Services\Store\ServerPricingService;

class StoreController extends Controller
{
    public function dashboard(): View
    {
        $counts = StoreOrder::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $revenue = (int) StoreOrder::query()
            ->whereIn('status', ['paid', 'provisioned'])
            ->sum('total');

        $recentOrders = StoreOrder::query()
            ->with(['user', 'plan'])
            ->latest('id')
            ->limit(10)
            ->get();

        return view('admin.store.dashboard', [
            'counts' => $counts,
            'revenue' => $revenue,
            'recentOrders' => $recentOrders,
        ]);
    }

    public function plans(): View
    {
        $plans = StorePlan::query()
            ->with('egg')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $pricing = app(ServerPricingService::class);
        $quotes = [];
        foreach ($plans as $plan) {
            if ($plan->egg !== null) {
                $quotes[$plan->id] = $pricing->quoteForPlan($plan);
            }
        }

        return view('admin.store.plans.index', [
            'plans' => $plans,
            'quotes' => $quotes,
        ]);
    }

    public function createPlan(): View
    {
        return view('admin.store.plans.form', [
            'plan' => new StorePlan([
                'price' => 5000,
                'memory' => 1024,
                'disk' => 10240,
                'cpu' => 100,
                'swap' => 0,
                'io' => 500,
                'databases' => 0,
                'backups' => 0,
                'allocations' => 1,
                'duration_days' => 30,
                'sort_order' => 0,
                'active' => true,
            ]),
            'eggs' => Egg::query()->orderBy('name')->get(),
        ]);
    }

    public function storePlan(Request $request): RedirectResponse
    {
        $data = $this->validatePlan($request);
        StorePlan::query()->create($data);

        return redirect()->route('admin.store.plans')->with('success', 'Paket berhasil dibuat.');
    }

    public function editPlan(StorePlan $plan): View
    {
        return view('admin.store.plans.form', [
            'plan' => $plan,
            'eggs' => Egg::query()->orderBy('name')->get(),
        ]);
    }

    public function updatePlan(Request $request, StorePlan $plan): RedirectResponse
    {
        $data = $this->validatePlan($request, $plan);
        $plan->fill($data)->save();

        return redirect()->route('admin.store.plans')->with('success', 'Paket berhasil diperbarui.');
    }

    public function destroyPlan(StorePlan $plan): RedirectResponse
    {
        $plan->delete();

        return redirect()->route('admin.store.plans')->with('success', 'Paket berhasil dihapus.');
    }

    public function settings(): View
    {
        $settings = StoreSetting::query()->firstOrNew(['id' => 1]);

        return view('admin.store.settings', [
            'settings' => $settings,
            'secretStatus' => [
                'midtrans' => !empty(config('services.fazz_gateways.midtrans_server_key')),
                'xendit' => !empty(config('services.fazz_gateways.xendit_callback_token')),
                'stripe' => !empty(config('services.fazz_gateways.stripe_webhook_secret')),
                'stripe_charge' => !empty(config('services.fazz_gateways.stripe_secret_key')),
                'xendit_charge' => !empty(config('services.fazz_gateways.xendit_secret_key')),
                'qris' => app(\Pterodactyl\Services\Store\PaymentGatewayService::class)->qrisConfigured(),
            ],
            'telegramStatus' => [
                'token' => !empty($settings->telegram_bot_token) || !empty(env('TELEGRAM_BOT_TOKEN')),
                'owners' => (string) ($settings->telegram_owner_chat_ids ?? '') !== '' || !empty(env('TELEGRAM_CHAT_ID')),
                'webhook_secret' => !empty($settings->telegram_webhook_secret) || !empty(env('TELEGRAM_WEBHOOK_SECRET')),
                'source' => !empty($settings->telegram_bot_token)
                    ? 'Pengaturan admin'
                    : (!empty(env('TELEGRAM_BOT_TOKEN')) ? '.env' : '-'),
            ],
            'whatsappStatus' => [
                'token' => !empty(config('services.fonnte.token')),
            ],
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'registration_open' => 'sometimes|boolean',
            'require_email_verification' => 'sometimes|boolean',
            'gateway' => ['required', 'string', Rule::in(['manual', 'qris', 'midtrans', 'xendit', 'stripe'])],
            'currency' => 'required|string|max:10',
            'tax_percent' => 'required|numeric|min:0|max:100',
            'grace_days' => 'required|integer|min:0|max:365',
            'manual_instructions' => 'nullable|string',
            'manual_account' => 'nullable|string|max:191',
            'qris_text' => 'nullable|string',
            'contact' => 'nullable|string|max:191',
            'announcement' => 'nullable|string',
            'auto_renew_enabled' => 'sometimes|boolean',
            'renewal_reminder_days' => 'sometimes|integer|min:0|max:90',
            'wallet_enabled' => 'sometimes|boolean',
            'referral_enabled' => 'sometimes|boolean',
            'referral_credit' => 'sometimes|numeric|min:0',
            'trial_enabled' => 'sometimes|boolean',
            'addons_enabled' => 'sometimes|boolean',
            'spend_cap_enabled' => 'sometimes|boolean',
            'renewal_retry_limit' => 'sometimes|integer|min:1|max:10',
            'migration_enabled' => 'sometimes|boolean',
            'power_schedule_enabled' => 'sometimes|boolean',
            'health_score_enabled' => 'sometimes|boolean',
            'bandwidth_enabled' => 'sometimes|boolean',
            'file_history_enabled' => 'sometimes|boolean',
            'pooling_enabled' => 'sometimes|boolean',
            'bandwidth_price_per_gb' => 'sometimes|numeric|min:0',
            'server_price_cpu' => 'sometimes|nullable|numeric|min:0|max:1000000',
            'server_price_memory' => 'sometimes|nullable|numeric|min:0|max:1000000',
            'server_price_disk' => 'sometimes|nullable|numeric|min:0|max:1000000',
            'server_price_minimum' => 'sometimes|nullable|numeric|min:0|max:1000000000',
            'server_price_round' => 'sometimes|nullable|numeric|min:1|max:1000000',
            'server_price_general_multiplier' => 'sometimes|nullable|numeric|min:0.1|max:100',
            'server_price_vps_multiplier' => 'sometimes|nullable|numeric|min:0.1|max:100',
            'telegram_backup_enabled' => 'sometimes|boolean',
            'email_notifications_enabled' => 'sometimes|boolean',
            'whatsapp_notifications_enabled' => 'sometimes|boolean',
            'telegram_bot_token' => 'nullable|string|max:512',
            'telegram_owner_chat_ids' => 'nullable|string|max:500',
            'telegram_webhook_secret' => 'nullable|string|max:512',
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'in' => ':attribute tidak valid.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
        ], [
            'gateway' => 'Gateway',
            'currency' => 'Mata uang',
            'tax_percent' => 'Pajak',
            'grace_days' => 'Masa tenggang',
            'renewal_reminder_days' => 'Hari pengingat',
            'referral_credit' => 'Bonus referral',
            'renewal_retry_limit' => 'Batas percobaan',
            'server_price_cpu' => 'Harga CPU',
            'server_price_memory' => 'Harga RAM',
            'server_price_disk' => 'Harga disk',
            'server_price_minimum' => 'Harga minimum',
            'server_price_round' => 'Pembulatan harga',
            'server_price_general_multiplier' => 'Pengali umum',
            'server_price_vps_multiplier' => 'Pengali VPS',
        ]);

        $data['registration_open'] = $request->boolean('registration_open');
        $data['require_email_verification'] = $request->boolean('require_email_verification');
        $data['auto_renew_enabled'] = $request->boolean('auto_renew_enabled');
        $data['wallet_enabled'] = $request->boolean('wallet_enabled');
        $data['referral_enabled'] = $request->boolean('referral_enabled');
        $data['trial_enabled'] = $request->boolean('trial_enabled');
        $data['addons_enabled'] = $request->boolean('addons_enabled');
        $data['spend_cap_enabled'] = $request->boolean('spend_cap_enabled');
        $data['migration_enabled'] = $request->boolean('migration_enabled');
        $data['power_schedule_enabled'] = $request->boolean('power_schedule_enabled');
        $data['health_score_enabled'] = $request->boolean('health_score_enabled');
        $data['bandwidth_enabled'] = $request->boolean('bandwidth_enabled');
        $data['file_history_enabled'] = $request->boolean('file_history_enabled');
        $data['pooling_enabled'] = $request->boolean('pooling_enabled');
        $data['telegram_backup_enabled'] = $request->boolean('telegram_backup_enabled');
        $data['email_notifications_enabled'] = $request->boolean('email_notifications_enabled');
        $data['whatsapp_notifications_enabled'] = $request->boolean('whatsapp_notifications_enabled');

        // Token bersifat write-only: kolom kosong tidak menimpa token yang tersimpan.
        $token = trim((string) ($data['telegram_bot_token'] ?? ''));
        if ($token === '') {
            unset($data['telegram_bot_token']);
        } else {
            $data['telegram_bot_token'] = $token;
        }

        $owners = trim((string) ($data['telegram_owner_chat_ids'] ?? ''));
        $data['telegram_owner_chat_ids'] = $owners !== '' ? $owners : null;

        // Rahasia webhook juga write-only, sama seperti token bot.
        $webhookSecret = trim((string) ($data['telegram_webhook_secret'] ?? ''));
        if ($webhookSecret === '') {
            unset($data['telegram_webhook_secret']);
        } else {
            $data['telegram_webhook_secret'] = $webhookSecret;
        }

        StoreSetting::query()->updateOrCreate(['id' => 1], $data);

        return redirect()->route('admin.store.settings')->with('success', 'Pengaturan toko berhasil diperbarui.');
    }

    public function orders(Request $request): View
    {
        $status = (string) $request->input('status', '');
        $search = trim((string) $request->input('q', ''));

        $query = StoreOrder::query()->with(['user', 'plan'])->orderByDesc('id');
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('email', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    });
            });
        }

        return view('admin.store.orders.index', [
            'orders' => $query->paginate(25)->withQueryString(),
            'filters' => ['status' => $status, 'q' => $search],
        ]);
    }

    public function viewOrder(StoreOrder $order): View
    {
        $order->load(['user', 'plan', 'payments', 'server']);

        return view('admin.store.orders.view', ['order' => $order]);
    }

    public function verifyOrder(StoreOrder $order): RedirectResponse
    {
        if (in_array($order->status, ['paid', 'provisioned'], true)) {
            return redirect()->route('admin.store.orders.view', $order)
                ->with('info', 'Pesanan ini sudah lunas atau sudah diproses.');
        }

        if ($order->gateway !== 'manual' || !in_array($order->status, ['awaiting_verification', 'pending'], true)) {
            return redirect()->route('admin.store.orders.view', $order)
                ->with('danger', 'Pesanan ini tidak dapat diverifikasi manual.');
        }

        $order->forceFill([
            'status' => 'paid',
            'paid_at' => now(),
        ])->save();

        StorePayment::query()->create([
            'order_id' => $order->id,
            'gateway' => 'manual',
            'status' => 'paid',
            'amount' => $order->total,
            'reference' => $order->reference,
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        dispatch(new ProvisionStoreOrder($order->id))->onQueue('standard');

        return redirect()->route('admin.store.orders.view', $order)
            ->with('success', 'Pembayaran berhasil diverifikasi dan provisioning dijadwalkan.');
    }

    public function refundOrder(StoreOrder $order): RedirectResponse
    {
        $order->forceFill(['status' => 'refunded'])->save();

        $server = $order->server()->first();
        if ($server) {
            $server->forceFill(['expires_at' => now()])->save();

            try {
                app(\Pterodactyl\Services\Servers\SuspensionService::class)
                    ->toggle($server, \Pterodactyl\Services\Servers\SuspensionService::ACTION_SUSPEND);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->route('admin.store.orders.view', $order)
            ->with('success', 'Pesanan ditandai refund dan server terkait disuspensi.');
    }

    public function cancelOrder(StoreOrder $order): RedirectResponse
    {
        if (in_array($order->status, ['paid', 'provisioned'], true)) {
            return redirect()->route('admin.store.orders.view', $order)
                ->with('danger', 'Pesanan yang sudah lunas/diproses tidak dapat dibatalkan.');
        }

        $order->forceFill(['status' => 'cancelled'])->save();

        return redirect()->route('admin.store.orders.view', $order)
            ->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function coupons(): View
    {
        $coupons = StoreCoupon::query()->orderByDesc('id')->get();

        return view('admin.store.coupons.index', ['coupons' => $coupons]);
    }

    public function storeCoupon(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:64|unique:store_coupons,code',
            'type' => ['required', 'string', Rule::in(['percent', 'fixed'])],
            'value' => 'required|numeric|min:0',
            'max_uses' => 'nullable|integer|min:1',
            'active' => 'sometimes|boolean',
            'expires_at' => 'nullable|date',
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'unique' => 'Kode kupon sudah digunakan.',
            'in' => ':attribute tidak valid.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'date' => ':attribute harus berupa tanggal yang valid.',
        ], [
            'code' => 'Kode',
            'type' => 'Tipe',
            'value' => 'Nilai',
            'max_uses' => 'Maks. pakai',
            'expires_at' => 'Kedaluwarsa',
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['active'] = $request->boolean('active');
        $data['max_uses'] = $data['max_uses'] ?? null;
        $data['expires_at'] = $data['expires_at'] ?? null;

        StoreCoupon::query()->create($data);

        return redirect()->route('admin.store.coupons')->with('success', 'Kupon berhasil dibuat.');
    }

    public function destroyCoupon(StoreCoupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return redirect()->route('admin.store.coupons')->with('success', 'Kupon berhasil dihapus.');
    }

    private function validatePlan(Request $request, ?StorePlan $plan = null): array
    {
        $planId = $plan?->id;

        $data = $request->validate([
            'name' => 'required|string|max:191',
            'slug' => ['required', 'string', 'max:191', Rule::unique('store_plans', 'slug')->ignore($planId)],
            'description' => 'nullable|string',
            'console_banner' => 'nullable|string|max:500',
            'features' => 'nullable',
            'features.*' => 'nullable|boolean',
            'egg_id' => 'nullable|integer|exists:eggs,id',
            'cpu' => 'required|integer|min:0',
            'memory' => 'required|integer|min:0',
            'disk' => 'required|integer|min:0',
            'swap' => 'required|integer|min:-1',
            'io' => 'required|integer|min:0',
            'databases' => 'required|integer|min:0',
            'backups' => 'required|integer|min:0',
            'allocations' => 'required|integer|min:0',
            'price' => 'required|numeric|min:0',
            'duration_days' => 'required|integer|min:1',
            'sort_order' => 'required|integer|min:0',
            'active' => 'sometimes|boolean',
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'unique' => ':attribute sudah digunakan.',
            'exists' => ':attribute tidak valid.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
        ], [
            'name' => 'Nama',
            'slug' => 'Slug',
            'egg_id' => 'Egg',
            'price' => 'Harga',
            'duration_days' => 'Durasi',
        ]);

        $data['active'] = $request->boolean('active');
        $data['egg_id'] = $data['egg_id'] ?? null;

        // Matriks flag disimpan sebagai array asosiatif; string JSON lama tetap diterima.
        $features = $request->input('features', []);
        if (is_string($features)) {
            $decoded = json_decode($features, true);
            $features = is_array($decoded) ? $decoded : [];
        }
        $normalized = [];
        foreach (PlanFeatureService::FLAGS as $flag) {
            if (array_key_exists($flag, $features)) {
                $normalized[$flag] = filter_var($features[$flag], FILTER_VALIDATE_BOOLEAN);
            }
        }
        $data['features'] = $normalized;

        return $data;
    }
}
