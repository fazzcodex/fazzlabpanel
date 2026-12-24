<?php

namespace Pterodactyl\Http\Controllers\Client;

use DateTimeInterface;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerMigration;
use Pterodactyl\Jobs\ProvisionStoreOrder;
use Pterodactyl\Models\StoreCoupon;
use Pterodactyl\Models\StoreInvoice;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\StorePaymentMethod;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Fazz\ServerMigrationService;
use Pterodactyl\Services\Store\PaymentGatewayService;
use Pterodactyl\Services\Store\StoreAddonService;
use Pterodactyl\Services\Store\StoreRewardService;
use Pterodactyl\Services\Store\StoreTrialService;
use Pterodactyl\Services\Store\StoreWalletService;
use Pterodactyl\Services\Store\StoreReferralService;
use Pterodactyl\Services\Store\StoreSubscriptionService;
use Illuminate\Validation\ValidationException;

class StoreController extends Controller
{
    /**
     * Layanan toko baru diambil secara malas agar halaman lama tetap bekerja.
     */
    public function __construct()
    {
    }

    /**
     * Halaman harga toko (publik).
     */
    public function pricing()
    {
        $plans = StorePlan::query()
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // Statistik social proof untuk halaman harga (publik, tanpa data sensitif).
        $stats = [
            'users' => (int) DB::table('users')->count(),
            'servers' => (int) DB::table('servers')->whereNull('status')->count(),
            'orders' => (int) DB::table('store_orders')->count(),
        ];

        // Kategori paket untuk halaman harga: GAME & APPLICATION SERVER (egg
        // non-VPS) dan DEBIAN CONTAINER (egg VPS/nest FazzLab VPS). Paket custom
        // toko (slug custom-*) tidak ditampilkan di halaman harga publik.
        $vpsNestIds = array_map('intval', explode(',', (string) env('SERVER_PRICE_VPS_NEST_IDS', '8')));
        $vpsNestKeywords = config('server_pricing.vps_nest_keywords', []);
        $vpsEggKeywords = config('server_pricing.vps_egg_keywords', []);

        $isVpsEgg = static function (?StorePlan $plan) use ($vpsNestIds, $vpsNestKeywords, $vpsEggKeywords): bool {
            if ($plan === null) {
                return false;
            }
            if (str_starts_with((string) $plan->slug, 'custom-')) {
                return true;
            }
            if ($plan->egg_id === null) {
                return false;
            }
            $egg = Egg::query()->select(['id', 'name', 'nest_id'])->find($plan->egg_id);
            if ($egg === null) {
                return false;
            }
            if (in_array((int) $egg->nest_id, $vpsNestIds, true)) {
                return true;
            }
            $name = mb_strtolower((string) $egg->name);
            foreach (array_merge($vpsNestKeywords, $vpsEggKeywords) as $keyword) {
                if ($keyword !== '' && str_contains($name, mb_strtolower((string) $keyword))) {
                    return true;
                }
            }

            return false;
        };

        $isCustomPlan = static fn (?StorePlan $plan): bool => $plan !== null && str_starts_with((string) $plan->slug, 'custom-');

        $catalog = [
            [
                'key' => 'game',
                'title' => 'GAME & APPLICATION SERVER',
                'subtitle' => 'Hosting server berkinerja stabil dengan kontrol penuh melalui Pterodactyl Panel. Kelola aplikasi, bot, maupun game server dengan mudah melalui dashboard modern.',
                'note' => 'Affordable Hosting for Everyone.',
                'featured_slug' => 'game-standard',
                'plan_ids' => null,
            ],
            [
                'key' => 'debian',
                'title' => 'DEBIAN CONTAINER',
                'subtitle' => 'Linux container berbasis Debian untuk menjalankan berbagai aplikasi dan kebutuhan development dengan harga terjangkau.',
                'note' => 'Catatan: Bukan VPS KVM dan tidak menyediakan akses root penuh.',
                'featured_slug' => 'debian-pro',
                'plan_ids' => null,
            ],
        ];

        // Copy "apa yang bisa dibuat" per tier agar user mudah memilih.
        $useCases = [
            'game-starter' => 'Bot Discord/WhatsApp sederhana, webhook, script ringan, tugas sekolah.',
            'game-basic' => 'Bot multi-fitur, REST API kecil, situs statis, proyek kelas.',
            'game-standard' => 'Bot besar, REST API production, web app, server game kecil.',
            'game-advanced' => 'Aplikasi production, game server ramai, database kecil.',
            'game-premium' => 'Beban kerja tinggi, multi-service, proyek komunitas.',
            'game-ultimate' => 'Server game besar, API traffic tinggi, produksi serius.',
            'game-enterprise' => 'Infrastruktur penuh, multi-tenant, beban produksi maksimal.',
            'debian-micro' => 'Bot WhatsApp/Discord ringan, script cron, uji coba.',
            'debian-starter' => 'Bot multi-fitur, REST API kecil, development pribadi.',
            'debian-basic' => 'Web app Node.js/Python, API production kecil.',
            'debian-standard' => 'Development serius, database, beberapa layanan sekaligus.',
            'debian-pro' => 'Aplikasi production, beban menengah, workflow tim.',
        ];

        $grouped = ['game' => [], 'debian' => []];
        foreach ($plans as $plan) {
            if ($isCustomPlan($plan)) {
                continue;
            }
            $features = is_array($plan->features) ? $plan->features : [];
            if (!isset($features['use_case']) && isset($useCases[$plan->slug])) {
                $features['use_case'] = $useCases[$plan->slug];
                $plan->features = $features;
            }
            $grouped[$isVpsEgg($plan) ? 'debian' : 'game'][] = $plan;
        }
        foreach ($catalog as $i => $section) {
            $catalog[$i]['plans'] = $grouped[$section['key']];
        }

        $recommendation = null;
        if (Auth::check()) {
            try {
                $recommendation = app(\Pterodactyl\Services\Fazz\PlanRecommenderService::class)->recommend(Auth::user());
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return view('store.pricing', [
            'plans' => $plans,
            'catalog' => $catalog,
            'settings' => $this->storeSettings(),
            'trialEnabled' => $this->trialEnabled(),
            'trialAvailable' => $this->trialAvailable(),
            'recommendation' => $recommendation,
            'stats' => $stats,
        ]);
    }

    /**
     * Ringkasan pesanan untuk satu paket.
     */
    public function checkout(StorePlan $plan)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        abort_unless((bool) $plan->active, 404, 'Paket ini tidak tersedia.');

        $settings = $this->storeSettings();
        $subtotal = (float) $plan->price;
        $tax = $this->taxFor($subtotal, $settings);

        $existingOrder = StoreOrder::query()
            ->where('user_id', Auth::id())
            ->where('plan_id', $plan->id)
            ->whereIn('status', $this->paidStatuses())
            ->latest()
            ->first();

        $eggName = $plan->egg_id !== null
            ? Egg::query()->where('id', $plan->egg_id)->value('name')
            : null;

        return view('store.checkout', [
            'plan' => $plan,
            'settings' => $settings,
            'eggName' => $eggName,
            'existingOrder' => $existingOrder,
            'subtotal' => $subtotal,
            'discount' => 0,
            'tax' => $tax,
            'total' => round($subtotal + $tax, 2),
            'addons' => $this->activeAddons(),
            'walletBalance' => $this->walletBalance(),
            'qrisConfigured' => app(PaymentGatewayService::class)->qrisConfigured(),
        ]);
    }

    /**
     * Buat pesanan baru setelah kupon, diskon, dan pajak dihitung.
     */
    public function processCheckout(Request $request, StorePlan $plan)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        abort_unless((bool) $plan->active, 404, 'Paket ini tidak tersedia.');

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string|max:500',
            'coupon' => 'nullable|string|max:64',
            'use_wallet' => 'sometimes|boolean',
            'addon_ids' => 'sometimes|array',
            'addon_ids.*' => 'integer',
        ], [], [
            'name' => 'Nama server',
            'description' => 'Deskripsi',
            'coupon' => 'Kode kupon',
        ]);

        $settings = $this->storeSettings();
        $subtotal = (float) $plan->price;
        $addonItems = [];
        $addonService = $this->service(StoreAddonService::class);

        if ($addonService !== null && $addonService->isEnabled()) {
            foreach ((array) $request->input('addon_ids', []) as $addonId) {
                $addon = $addonService->find((int) $addonId);
                if ($addon !== null && (bool) $addon->active) {
                    $addonItems[$addon->id] = 1;
                    $subtotal += (float) $addon->price;
                }
            }
        }

        $discount = 0;
        $couponCode = null;
        $coupon = null;

        if (!empty($validated['coupon'])) {
            $code = strtoupper(trim((string) $validated['coupon']));
            $candidate = StoreCoupon::query()
                ->where('code', $code)
                ->where('active', true)
                ->first();

            if ($candidate !== null && $this->couponUsable($candidate)) {
                $coupon = $candidate;
                $couponCode = $code;
                $discount = $this->couponDiscount($coupon, $subtotal);
            }
        }

        $discounted = max(0, round($subtotal - $discount, 2));
        $tax = $this->taxFor($discounted, $settings);
        $total = round($discounted + $tax, 2);
        $this->enforceSpendCap($total);
        $notes = $this->serverNotes($validated);

        $order = DB::transaction(function () use (
            $plan,
            $settings,
            $validated,
            $coupon,
            $couponCode,
            $subtotal,
            $discount,
            $tax,
            $total,
            $notes,
            $addonItems,
            $addonService
        ) {
            if ($coupon !== null) {
                $coupon->increment('used_count');
            }

            $attributes = [
                'user_id' => Auth::id(),
                'plan_id' => $plan->id,
                'egg_id' => $plan->egg_id,
                'status' => $this->status('pending'),
                'gateway' => $settings['gateway'],
                'reference' => $this->newReference(),
                'amount' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total' => $total,
                'currency' => $settings['currency'],
                'duration_days' => $plan->duration_days,
                'coupon_code' => $couponCode,
                'notes' => $notes,
            ];

            // Dukung kolom nama server bila tersedia, tanpa mengubah skema di sini.
            if (Schema::hasColumn('store_orders', 'name')) {
                $attributes['name'] = $validated['name'];
            }
            if (Schema::hasColumn('store_orders', 'description')) {
                $attributes['description'] = $validated['description'] ?? null;
            }

            $created = StoreOrder::query()->create($attributes);

            if ($addonItems !== [] && $addonService !== null) {
                $addonService->attach($created, $addonItems);
            }

            return $created;
        });

        if ($request->boolean('use_wallet')) {
            $wallet = $this->walletService();

            if ($wallet !== null) {
                try {
                    $userId = (int) Auth::id();
                    $canPay = $wallet->canCover($userId, (float) $total);
                    $debited = $canPay && $wallet->debit(
                        $userId,
                        (float) $total,
                        'Pembayaran pesanan ' . $order->reference,
                        $order
                    );

                    if ($debited) {
                        $order->forceFill([
                            'status' => $this->status('paid'),
                            'paid_at' => now(),
                            'wallet_amount' => $total,
                        ])->save();

                        dispatch(new ProvisionStoreOrder($order->id))->onQueue('standard');

                        return redirect()->route('store.order', $order)
                            ->with('success', 'Dibayar memakai saldo.');
                    }
                } catch (Throwable $exception) {
                    // Saldo bermasalah tidak boleh menggagalkan checkout normal.
                    report($exception);
                }
            }
        }

        if (($settings['gateway'] ?? '') === 'qris') {
            $qris = app(PaymentGatewayService::class)->createQrisForOrder($order);

            if (!$qris['ok']) {
                return redirect()->route('store.order', $order)
                    ->with('error', 'Pesanan dibuat, tetapi QRIS gagal dibuat: ' . $qris['message'] . ' Silakan coba dari halaman pesanan.');
            }
        }

        return redirect()->route('store.order', $order)
            ->with('success', 'Pesanan dibuat. Silakan lanjutkan pembayaran.');
    }

    /**
     * Daftar pesanan milik pengguna yang sedang masuk.
     */
    public function orders()
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $query = StoreOrder::query()->where('user_id', Auth::id());

        if (method_exists(StoreOrder::class, 'plan')) {
            $query->with('plan');
        }

        return view('store.orders.index', [
            'orders' => $query->latest()->paginate(15)->withQueryString(),
            'statusLabels' => $this->statusLabels(),
        ]);
    }

    /**
     * Detail satu pesanan milik pengguna yang sedang masuk.
     */
    public function order(StoreOrder $order)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $this->authorizeOrder($order);

        $method = null;
        if (!empty($order->payment_method_id)) {
            $method = StorePaymentMethod::query()
                ->where('user_id', Auth::id())
                ->where('id', $order->payment_method_id)
                ->first();
        }

        $canUpgrade = $this->isPaidOrder($order)
            && !empty($order->server_id)
            && StorePlan::query()
                ->where('active', true)
                ->where('id', '!=', $order->plan_id)
                ->exists();

        $canDownloadPdf = in_array((string) $order->status, $this->paidStatuses(), true);

        $addons = [];
        $addonService = $this->service(StoreAddonService::class);
        if ($addonService !== null) {
            try {
                $addons = $addonService->summary($order);
            } catch (Throwable $exception) {
                $addons = [];
            }
        }

        return view('store.orders.view', [
            'order' => $order,
            'payments' => $this->paymentsFor($order),
            'invoice' => $this->storedInvoice($order) ?? $this->invoiceFor($order),
            'settings' => $this->storeSettings(),
            'statusLabels' => $this->statusLabels(),
            'timeline' => $this->timeline(),
            'method' => $method,
            'canUpgrade' => $canUpgrade,
            'canDownloadPdf' => $canDownloadPdf,
            'addons' => $addons,
            'qrisPayment' => app(PaymentGatewayService::class)->qrisPaymentFor($order),
            'qrisConfigured' => app(PaymentGatewayService::class)->qrisConfigured(),
            'walletEnabled' => $this->walletService() !== null,
            'walletBalance' => $this->walletBalance(),
        ]);
    }

    /**
     * Faktur pesanan milik pengguna yang sedang masuk.
     */
    public function invoice(StoreOrder $order)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $this->authorizeOrder($order);

        return view('store.orders.invoice', [
            'user' => Auth::user(),
            'order' => $order,
            'invoice' => $this->invoiceFor($order),
            'settings' => $this->storeSettings(),
            'statusLabels' => $this->statusLabels(),
        ]);
    }

    /**
     * Tandakan pesanan manual sebagai menunggu verifikasi admin.
     */
    public function markPaid(Request $request, StoreOrder $order)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $this->authorizeOrder($order);

        abort_unless($order->gateway === 'manual', 403, 'Metode pembayaran ini tidak menggunakan verifikasi manual.');
        abort_unless($order->status === $this->status('pending'), 403, 'Pesanan ini tidak menunggu pembayaran.');

        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
        ], [], [
            'notes' => 'Catatan pembayaran',
        ]);

        $notes = trim((string) $order->notes);
        if (!empty($validated['notes'])) {
            $notes = $notes === ''
                ? (string) $validated['notes']
                : $notes . "\nCatatan pembayaran: " . $validated['notes'];
        }

        $order->forceFill([
            'status' => $this->status('awaiting_verification'),
            'notes' => $notes,
        ])->save();

        return redirect()->back()
            ->with('success', 'Bukti pembayaran diterima. Admin akan memverifikasi pesanan ini.');
    }

    /**
     * Bayar pesanan pending memakai saldo dompet.
     */
    public function payWithWallet(StoreOrder $order)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $this->authorizeOrder($order);

        abort_unless(
            in_array((string) $order->status, [$this->status('pending'), $this->status('awaiting_verification')], true),
            403,
            'Pesanan ini tidak menunggu pembayaran.'
        );

        $wallet = $this->walletService();
        abort_if($wallet === null, 404, 'Fitur saldo belum tersedia.');

        $userId = (int) Auth::id();
        $total = (float) $order->total;

        if (!$wallet->canCover($userId, $total)) {
            return redirect()->route('store.order', $order)
                ->with('error', 'Saldo tidak mencukupi. Top up saldo terlebih dahulu.');
        }

        $debited = $wallet->debit(
            $userId,
            $total,
            'Pembayaran pesanan ' . $order->reference,
            $order
        );

        if (!$debited) {
            return redirect()->route('store.order', $order)
                ->with('error', 'Pembayaran saldo gagal. Coba lagi.');
        }

        $order->forceFill([
            'status' => $this->status('paid'),
            'paid_at' => now(),
            'wallet_amount' => $total,
        ])->save();

        dispatch(new ProvisionStoreOrder($order->id))->onQueue('standard');

        return redirect()->route('store.order', $order)
            ->with('success', 'Pembayaran saldo berhasil. Pesanan sedang diproses.');
    }

    /**
     * Buat/regen QRIS dinamis untuk pesanan yang memakai gateway qris.
     */
    public function createQris(StoreOrder $order)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $this->authorizeOrder($order);

        abort_unless($order->gateway === 'qris', 403, 'Pesanan ini tidak memakai gateway QRIS.');
        abort_unless($order->status === $this->status('pending'), 403, 'Pesanan ini tidak menunggu pembayaran.');

        $result = app(PaymentGatewayService::class)->createQrisForOrder($order);

        return redirect()->back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Cek status QRIS; dipakai tombol manual dan auto-poll di halaman pesanan.
     */
    public function checkQris(StoreOrder $order)
    {
        if ($response = $this->ensureVerified()) {
            return response()->json([
                'ok' => false,
                'status' => 'IGNORED',
                'paid' => false,
                'message' => 'Verifikasi email diperlukan sebelum pembayaran.',
            ], 403);
        }

        $this->authorizeOrder($order);

        abort_unless($order->gateway === 'qris', 403, 'Pesanan ini tidak memakai gateway QRIS.');

        $result = app(PaymentGatewayService::class)->checkQrisForOrder($order);

        return response()->json($result);
    }

    /**
     * Buat pesanan perpanjangan baru dari paket yang sedang berlaku.
     */
    public function renew(StoreOrder $order)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $this->authorizeOrder($order);
        abort_unless($this->isRenewableOrder($order), 403, 'Pesanan ini tidak bisa diperpanjang.');

        $subscription = app(StoreSubscriptionService::class);
        $quote = $subscription->quoteRenewal($order);
        $this->enforceSpendCap((float) $quote['total']);

        // Wajib lewat createRenewal agar pesanan bertipe renewal dan terhubung ke
        // server lama. Sebelumnya pesanan dibuat sebagai "new" tanpa server_id,
        // sehingga pembayaran malah membuat server baru dan server lama kedaluwarsa.
        $renewal = DB::transaction(fn () => $subscription->createRenewal($order, false));

        return redirect()->route('store.order', $renewal)
            ->with('success', 'Pesanan perpanjangan dibuat. Silakan lanjutkan pembayaran.');
    }

    /**
     * Daftar pesanan yang bisa dipindahkan ke VPS baru.
     */
    public function migrationIndex()
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        abort_unless($this->settingBoolean('migration_enabled', true), 404, 'Fitur Pindah VPS sedang tidak tersedia.');

        $orders = StoreOrder::query()
            ->where('user_id', Auth::id())
            ->whereIn('status', [
                $this->status('paid'),
                $this->status('processing'),
                $this->status('provisioned'),
                $this->status('expired'),
            ])
            ->latest()
            ->limit(50)
            ->get();

        return view('store.migration.index', [
            'orders' => $orders,
            'statusLabels' => $this->statusLabels(),
        ]);
    }

    /**
     * Wizard Pindah VPS: cek kondisi server lama lalu pilih paket baru.
     */
    public function migrate(StoreOrder $order)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $this->authorizeOrder($order);
        abort_unless($this->settingBoolean('migration_enabled', true), 404, 'Fitur Pindah VPS sedang tidak tersedia.');

        $check = app(ServerMigrationService::class)->check($order);
        $settings = $this->storeSettings();
        $plans = StorePlan::query()->where('active', true)->orderBy('sort_order')->orderBy('id')->get();

        $totals = [];
        foreach ($plans as $plan) {
            $subtotal = round((float) $plan->price, 2);
            $totals[$plan->id] = round($subtotal + $this->taxFor($subtotal, $settings), 2);
        }

        return view('store.migration.wizard', [
            'order' => $order,
            'check' => $check,
            'plans' => $plans,
            'totals' => $totals,
            'settings' => $settings,
            'gateways' => $this->gatewayOptions(),
        ]);
    }

    /**
     * Buat pesanan migrasi; provisioning akan membuat VPS baru dan memindahkan data.
     */
    public function processMigration(Request $request, StoreOrder $order)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $this->authorizeOrder($order);
        abort_unless($this->settingBoolean('migration_enabled', true), 404, 'Fitur Pindah VPS sedang tidak tersedia.');

        $data = $request->validate([
            'plan_id' => 'required|integer|exists:store_plans,id',
            'gateway' => 'nullable|string|max:32',
        ]);

        $plan = StorePlan::query()->findOrFail((int) $data['plan_id']);
        abort_unless((bool) $plan->active, 403, 'Paket pilihan tidak aktif.');

        $check = app(ServerMigrationService::class)->check($order);
        $settings = $this->storeSettings();
        $subtotal = round((float) $plan->price, 2);
        $tax = $this->taxFor($subtotal, $settings);
        $total = round($subtotal + $tax, 2);
        $this->enforceSpendCap($total);

        $oldServerName = $check['server'] ? (string) $check['server']->name : (string) $order->reference;
        $notes = $this->serverNotes([
            'name' => $oldServerName,
            'description' => sprintf('Pindah VPS dari pesanan %s', $order->reference),
        ]);
        $notes .= "\nMode: " . ($check['mode'] === ServerMigration::MODE_RESTORE ? 'restore backup' : 'fresh install');

        $gateway = trim((string) ($data['gateway'] ?? ''));
        if ($gateway === '' || !array_key_exists($gateway, $this->gatewayOptions())) {
            $gateway = (string) $settings['gateway'];
        }

        [$newOrder, $migration] = DB::transaction(function () use (
            $order, $plan, $check, $settings, $subtotal, $tax, $total, $notes, $gateway
        ) {
            $attributes = [
                'user_id' => Auth::id(),
                'plan_id' => $plan->id,
                'egg_id' => $plan->egg_id,
                'server_id' => $check['server']?->id,
                'type' => StoreOrder::TYPE_MIGRATION,
                'base_order_id' => $order->id,
                'status' => $this->status('pending'),
                'gateway' => $gateway,
                'reference' => $this->newPrefixedReference('FAZ-M'),
                'amount' => $subtotal,
                'discount' => 0,
                'tax' => $tax,
                'total' => $total,
                'currency' => $settings['currency'],
                'duration_days' => $plan->duration_days,
                'coupon_code' => null,
                'notes' => $notes,
            ];

            if (Schema::hasColumn('store_orders', 'name')) {
                $attributes['name'] = $oldServerName;
            }
            if (Schema::hasColumn('store_orders', 'description')) {
                $attributes['description'] = 'Pindah VPS dari pesanan ' . $order->reference;
            }

            $created = StoreOrder::query()->create($attributes);
            $migration = app(ServerMigrationService::class)->createMigration($order, $created, $check, $notes);

            return [$created, $migration];
        });

        return redirect()->route('store.order', $newOrder)
            ->with('success', sprintf(
                'Pesanan pindah VPS %s dibuat (%s). Selesaikan pembayaran untuk memproses.',
                $newOrder->reference,
                $migration->mode === ServerMigration::MODE_RESTORE ? 'restore backup' : 'server baru bersih'
            ));
    }

    /**
     * Daftar metode pembayaran tersimpan milik pengguna yang sedang masuk.
     */
    public function paymentMethods()
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $methods = StorePaymentMethod::query()
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('store.payment-methods', [
            'methods' => $methods,
            'gatewayOptions' => $this->gatewayOptions(),
        ]);
    }

    /**
     * Simpan token metode pembayaran yang diterima dari gateway.
     */
    public function storePaymentMethod(Request $request)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $gatewayOptions = $this->gatewayOptions();

        $validated = $request->validate([
            'gateway' => 'required|string|in:' . implode(',', array_keys($gatewayOptions)),
            'token' => 'required|string|max:255',
            'brand' => 'nullable|string|max:64',
            'last4' => 'nullable|digits:4',
            'expiry_month' => 'nullable|integer|between:1,12',
            'expiry_year' => 'nullable|integer|min:2024|max:2100',
            'is_default' => 'sometimes|boolean',
        ], [], [
            'gateway' => 'Gateway',
            'token' => 'Token pembayaran dari gateway',
            'brand' => 'Merek kartu',
            'last4' => 'Empat digit terakhir',
            'expiry_month' => 'Bulan kedaluwarsa',
            'expiry_year' => 'Tahun kedaluwarsa',
        ]);

        $token = trim((string) $validated['token']);
        $cardLike = preg_match('/(?<!\d)\d{13,19}(?!\d)/', $token) === 1;
        $forbidden = preg_match('/(password|cvv|kartu|card\s*number)/i', $token) === 1;

        if ($cardLike || $forbidden) {
            throw ValidationException::withMessages([
                'token' => 'Gunakan token dari gateway, jangan nomor kartu/CVV.',
            ]);
        }

        $hasDefault = StorePaymentMethod::query()
            ->where('user_id', Auth::id())
            ->where('is_default', true)
            ->exists();

        $makeDefault = !$hasDefault || $request->boolean('is_default');

        DB::transaction(function () use ($validated, $token, $makeDefault) {
            if ($makeDefault) {
                StorePaymentMethod::query()
                    ->where('user_id', Auth::id())
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            StorePaymentMethod::query()->create([
                'user_id' => Auth::id(),
                'gateway' => $validated['gateway'],
                'token' => $token,
                'brand' => $validated['brand'] ?? null,
                'last4' => $validated['last4'] ?? null,
                'expiry_month' => $validated['expiry_month'] ?? null,
                'expiry_year' => $validated['expiry_year'] ?? null,
                'is_default' => $makeDefault,
            ]);
        });

        return redirect()->route('store.payment-methods')
            ->with('success', 'Metode pembayaran tersimpan.');
    }

    /**
     * Hapus metode pembayaran tersimpan milik pengguna.
     */
    public function destroyPaymentMethod(StorePaymentMethod $method)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        abort_if((int) $method->user_id !== (int) Auth::id(), 403, 'Anda tidak memiliki akses ke metode ini.');

        $method->delete();

        return redirect()->route('store.payment-methods')
            ->with('success', 'Metode pembayaran dihapus.');
    }

    /**
     * Aktifkan atau matikan perpanjangan otomatis untuk satu pesanan.
     */
    public function toggleAutoRenew(Request $request, StoreOrder $order)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $this->authorizeOrder($order);
        abort_unless($this->isPaidOrder($order) && !empty($order->server_id), 403, 'Perpanjangan otomatis hanya tersedia untuk pesanan dengan server aktif.');

        // Simpan status di pesanan utama server, bukan di pesanan riwayat.
        $primary = $order;
        $primaryId = Server::query()
            ->whereKey($order->server_id)
            ->value('store_order_id');
        if (!empty($primaryId)) {
            $candidate = StoreOrder::query()->find($primaryId);
            if ($candidate instanceof StoreOrder && (int) $candidate->user_id === (int) Auth::id()) {
                $primary = $candidate;
            }
        }

        $validated = $request->validate([
            'payment_method_id' => 'nullable|integer',
        ], [], [
            'payment_method_id' => 'Metode pembayaran',
        ]);

        $attributes = ['auto_renew' => !(bool) $primary->auto_renew];

        if ($request->exists('payment_method_id')) {
            $methodId = $validated['payment_method_id'] ?? null;
            if ($methodId !== null) {
                $belongsToUser = StorePaymentMethod::query()
                    ->where('user_id', Auth::id())
                    ->where('id', $methodId)
                    ->exists();
                abort_unless($belongsToUser, 403, 'Metode pembayaran tidak ditemukan.');
            }

            $attributes['payment_method_id'] = $methodId;
        }

        $primary->forceFill($attributes)->save();

        $message = $primary->auto_renew
            ? 'Perpanjangan otomatis diaktifkan.'
            : 'Perpanjangan otomatis dinonaktifkan.';

        if ($primary->auto_renew && (string) $primary->gateway === 'manual') {
            $message .= ' Untuk gateway manual, pesanan perpanjangan tetap memerlukan pembayaran.';
        }

        return redirect()->back()->with('info', $message);
    }

    /**
     * Halaman pilihan paket untuk upgrade atau downgrade.
     */
    public function upgrade(StoreOrder $order)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $this->authorizeOrder($order);
        abort_unless($this->isPaidOrder($order) && !empty($order->server_id), 403, 'Hanya pesanan lunas dengan server aktif yang bisa di-upgrade.');

        $current = method_exists($order, 'plan') ? $order->plan : null;
        if ($current === null) {
            $current = StorePlan::query()->find($order->plan_id);
        }
        abort_if($current === null, 404, 'Paket saat ini tidak ditemukan.');

        $plans = StorePlan::query()
            ->where('active', true)
            ->where('id', '!=', $current->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $subscription = app(StoreSubscriptionService::class);

        $quotes = [];
        foreach ($plans as $plan) {
            $quotes[$plan->id] = $subscription->quoteUpgrade($order, $plan);
        }

        return view('store.orders.upgrade', [
            'order' => $order,
            'current' => $current,
            'plans' => $plans,
            'quotes' => $quotes,
        ]);
    }

    /**
     * Buat pesanan selisih biaya untuk pergantian paket.
     */
    public function processUpgrade(Request $request, StoreOrder $order)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $this->authorizeOrder($order);

        $validated = $request->validate([
            'plan_id' => 'required|integer|exists:store_plans,id',
        ], [], [
            'plan_id' => 'Paket tujuan',
        ]);

        $plan = StorePlan::query()->findOrFail((int) $validated['plan_id']);
        abort_unless((bool) $plan->active, 403, 'Paket tujuan tidak tersedia.');
        abort_if((int) $plan->id === (int) $order->plan_id, 403, 'Pilih paket yang berbeda dari paket saat ini.');

        $subscription = app(StoreSubscriptionService::class);
        $quote = $subscription->quoteUpgrade($order, $plan);
        $this->enforceSpendCap((float) $quote['due']);
        $newOrder = $subscription->createUpgrade($order, $plan);

        return redirect()->route('store.order', $newOrder)
            ->with('success', 'Permintaan upgrade dibuat. Selesaikan pembayaran selisihnya.');
    }

    /**
     * Halaman saldo, referral, dan riwayat transaksi wallet.
     */
    public function wallet()
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $walletService = $this->service(StoreWalletService::class);
        abort_if($walletService === null || !$walletService->isEnabled(), 404, 'Fitur saldo belum tersedia.');

        $userId = (int) Auth::id();
        $referral = null;
        $referralService = $this->service(StoreReferralService::class);

        if ($referralService !== null && $referralService->isEnabled()) {
            try {
                $referral = [
                    'code' => $referralService->code($userId),
                    'stats' => $referralService->stats($userId),
                ];
            } catch (Throwable $exception) {
                report($exception);
                $referral = null;
            }
        }

        // Poin reward dan achievement pengguna (tidak wajib, aman bila gagal).
        $rewards = null;
        try {
            $rewardService = $this->service(StoreRewardService::class);
            $user = Auth::user();
            if ($rewardService !== null && $user !== null) {
                $rewards = $rewardService->stats($user);
            }
        } catch (Throwable $exception) {
            $rewards = null;
        }

        return view('store.wallet', [
            'balance' => (float) $walletService->balance($userId),
            'transactions' => $walletService->transactions($userId),
            'referral' => $referral,
            'rewards' => $rewards,
            'walletEnabled' => true,
            'referralEnabled' => $referral !== null,
            'settings' => $this->storeSettings(),
        ]);
    }

    /**
     * Buat pesanan top up saldo dengan pembayaran manual.
     */
    public function topup(Request $request)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1000|max:10000000',
        ], [], [
            'amount' => 'Jumlah top up',
        ]);

        $amount = round((float) $validated['amount'], 2);
        $this->enforceSpendCap($amount);
        $settings = $this->storeSettings();

        // Pesanan top up tetap memakai paket sebagai penaut skema yang sudah ada.
        $planId = StorePlan::query()
            ->where('active', true)
            ->orderBy('sort_order')
            ->value('id') ?? StorePlan::query()->orderBy('id')->value('id');
        abort_if($planId === null, 404, 'Top up saldo belum tersedia karena belum ada paket.');

        $order = StoreOrder::query()->create([
            'user_id' => Auth::id(),
            'plan_id' => (int) $planId,
            'egg_id' => null,
            'type' => 'topup',
            'status' => $this->status('pending'),
            'gateway' => 'manual',
            'reference' => $this->newPrefixedReference('FAZ-W'),
            'amount' => $amount,
            'discount' => 0,
            'tax' => 0,
            'total' => $amount,
            'currency' => $settings['currency'],
            'duration_days' => 0,
            'notes' => 'Top up saldo',
        ]);

        return redirect()->route('store.order', $order)
            ->with('success', 'Pesanan top up dibuat. Selesaikan pembayaran untuk menambah saldo.');
    }

    /**
     * Pakai kode referral milik pengguna lain.
     */
    public function applyReferral(Request $request)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $validated = $request->validate([
            'code' => 'required|string|max:32',
        ], [], [
            'code' => 'Kode referral',
        ]);

        $service = $this->service(StoreReferralService::class);
        if ($service === null || !$service->isEnabled()) {
            return redirect()->route('store.wallet')
                ->with('warning', 'Program referral sedang tidak tersedia.');
        }

        try {
            $result = $service->apply((int) Auth::id(), (string) $validated['code']);
        } catch (Throwable $exception) {
            report($exception);
            $result = ['ok' => false, 'message' => 'Kode referral gagal diproses. Coba lagi nanti.'];
        }

        return redirect()->route('store.wallet')
            ->with($result['ok'] ? 'success' : 'warning', $result['message']);
    }

    /**
     * Mulai trial 24 jam sekali per akun.
     */
    public function startTrial(StorePlan $plan)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        abort_unless((bool) $plan->active, 404, 'Paket ini tidak tersedia.');

        $service = $this->service(StoreTrialService::class);
        abort_if($service === null || !$service->isEnabled(), 404, 'Trial sedang tidak tersedia.');
        abort_unless($service->available((int) Auth::id()), 403, 'Trial 24 jam hanya bisa dipakai sekali per akun.');

        try {
            $order = $service->start((int) Auth::id(), $plan);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('store.pricing')
                ->with('warning', 'Trial tidak dapat dimulai. Silakan coba lagi nanti.');
        }

        return redirect()->route('store.order', $order)
            ->with('success', 'Trial 24 jam aktif.');
    }

    /**
     * Pesan add-on sekali bayar untuk server aktif milik pengguna.
     */
    public function buyAddon(Request $request)
    {
        if ($response = $this->ensureVerified()) {
            return $response;
        }

        $validated = $request->validate([
            'addon_id' => 'required|integer|exists:store_addons,id',
        ], [], [
            'addon_id' => 'Add-on',
        ]);

        $service = $this->service(StoreAddonService::class);
        abort_if($service === null || !$service->isEnabled(), 404, 'Add-on sedang tidak tersedia.');

        $addon = $service->find((int) $validated['addon_id']);
        abort_if($addon === null, 404, 'Add-on tidak ditemukan.');

        $baseOrder = StoreOrder::query()
            ->where('user_id', Auth::id())
            ->whereNotNull('server_id')
            ->where('status', $this->status('provisioned'))
            ->latest()
            ->first();
        abort_if($baseOrder === null, 404, 'Tidak ada server aktif untuk memasang add-on.');

        $settings = $this->storeSettings();
        $price = round((float) $addon->price, 2);
        $this->enforceSpendCap($price);

        $order = DB::transaction(function () use ($addon, $baseOrder, $settings, $price, $service) {
            $order = StoreOrder::query()->create([
                'user_id' => Auth::id(),
                'plan_id' => $baseOrder->plan_id,
                'egg_id' => $baseOrder->egg_id,
                'server_id' => $baseOrder->server_id,
                'type' => 'addon',
                'status' => $this->status('pending'),
                'gateway' => $settings['gateway'],
                'reference' => $this->newPrefixedReference('FAZ-A'),
                'amount' => $price,
                'discount' => 0,
                'tax' => 0,
                'total' => $price,
                'currency' => $settings['currency'],
                'duration_days' => 0,
                'notes' => 'Add-on ' . $addon->name,
            ]);

            $service->attach($order, [$addon->id => 1]);

            return $order;
        });

        return redirect()->route('store.order', $order)
            ->with('success', 'Add-on dipesan. Selesaikan pembayaran untuk memasangnya ke server.');
    }

    /**
     * Opsi gateway yang didukung untuk metode pembayaran tersimpan.
     */
    private function gatewayOptions(): array
    {
        return [
            'stripe' => 'Stripe',
            'xendit' => 'Xendit',
            'midtrans' => 'Midtrans',
            'manual' => 'Manual',
        ];
    }

    /**
     * Alihkan pengguna yang emailnya belum diverifikasi jika verifikasi wajib.
     */
    private function ensureVerified()
    {
        if (!$this->settingBoolean('require_email_verification', true)) {
            return null;
        }

        $user = Auth::user();

        if ($user !== null && $user->email_verified_at === null) {
            return redirect()->route('register.notice')
                ->with('warning', 'Verifikasi email diperlukan sebelum menggunakan toko.');
        }

        return null;
    }

    /**
     * Pengguna hanya boleh melihat pesanannya sendiri.
     */
    private function authorizeOrder(StoreOrder $order): void
    {
        abort_if((int) $order->user_id !== (int) Auth::id(), 403, 'Anda tidak memiliki akses ke pesanan ini.');
    }

    /**
     * Riwayat pembayaran pesanan, bila relasinya tersedia.
     */
    private function paymentsFor(StoreOrder $order)
    {
        if (!method_exists($order, 'payments')) {
            return collect();
        }

        try {
            return $order->payments()->latest()->get();
        } catch (Throwable $exception) {
            return collect();
        }
    }

    /**
     * Faktur tersimpan, atau faktur sementara bila belum dibuat job provisioning.
     */
    private function invoiceFor(StoreOrder $order)
    {
        if (method_exists($order, 'invoice')) {
            try {
                $invoice = $order->invoice;
                if ($invoice !== null) {
                    return $invoice;
                }
            } catch (Throwable $exception) {
                // Pakai data pesanan sebagai dasar faktur sementara.
            }
        }

        return (object) [
            'number' => 'INV-' . strtoupper((string) $order->reference),
            'subtotal' => (float) $order->amount,
            'tax' => (float) $order->tax,
            'discount' => (float) $order->discount,
            'total' => (float) $order->total,
            'currency' => (string) $order->currency,
            'issued_at' => $order->created_at,
            'paid_at' => $order->paid_at,
        ];
    }

    /**
     * Batasi total belanja bulanan bila pengguna mengaktifkan spend cap.
     */
    private function enforceSpendCap(float $amount): void
    {
        if (!$this->settingBoolean('spend_cap_enabled', true)) {
            return;
        }

        $user = Auth::user();
        if (!$user || $user->root_admin || $user->spend_cap === null) {
            return;
        }

        $used = (float) StoreOrder::query()
            ->where('user_id', $user->id)
            ->whereIn('status', array_merge($this->paidStatuses(), [
                $this->status('pending'),
                $this->status('awaiting_verification'),
            ]))
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('total');

        if ($used + $amount > (float) $user->spend_cap) {
            throw ValidationException::withMessages([
                'amount' => 'Batas belanja bulanan tercapai. Ubah Batas Belanja di halaman Tagihan.',
            ]);
        }
    }

    /**
     * Kumpulan nilai pengaturan toko yang dipakai tampilan.
     */
    private function storeSettings(): array
    {
        return [
            'currency' => (string) (StoreSetting::value('currency', 'IDR') ?: 'IDR'),
            'gateway' => (string) (StoreSetting::value('gateway', 'manual') ?: 'manual'),
            'tax_percent' => (float) (StoreSetting::value('tax_percent', 0) ?: 0),
            'manual_instructions' => (string) (StoreSetting::value('manual_instructions', '') ?: ''),
            'manual_account' => (string) (StoreSetting::value('manual_account', '') ?: ''),
            'qris_text' => (string) (StoreSetting::value('qris_text', '') ?: ''),
            'contact' => (string) (StoreSetting::value('contact', '') ?: ''),
            'announcement' => (string) (StoreSetting::value('announcement', '') ?: ''),
        ];
    }

    /**
     * Baca pengaturan boolean dari toko dengan nilai bawaan yang aman.
     */
    private function settingBoolean(string $key, bool $default): bool
    {
        $value = StoreSetting::value($key, $default);

        return filter_var($value === null ? $default : $value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Hitung pajak dari subtotal setelah diskon.
     */
    private function taxFor(float $amount, array $settings): float
    {
        return round($amount * (float) $settings['tax_percent'] / 100, 2);
    }

    /**
     * Cek masa berlaku dan kuota kupon.
     */
    private function couponUsable(StoreCoupon $coupon): bool
    {
        if ($coupon->expires_at !== null) {
            $expiresAt = $coupon->expires_at;
            $expired = $expiresAt instanceof DateTimeInterface
                ? $expiresAt->getTimestamp() < time()
                : strtotime((string) $expiresAt) < time();

            if ($expired) {
                return false;
            }
        }

        if ($coupon->max_uses !== null && (int) $coupon->used_count >= (int) $coupon->max_uses) {
            return false;
        }

        return true;
    }

    /**
     * Hitung diskon kupon dan batasi nilainya tidak melebihi subtotal.
     */
    private function couponDiscount(StoreCoupon $coupon, float $subtotal): float
    {
        $value = max(0, (float) $coupon->value);

        if (strtolower((string) $coupon->type) === 'percent') {
            $discount = $subtotal * $value / 100;
        } else {
            $discount = $value;
        }

        return round(max(0, min($subtotal, $discount)), 2);
    }

    /**
     * Referensi pesanan unik dengan awalan FAZ-.
     */
    private function newReference(): string
    {
        do {
            $reference = 'FAZ-' . Str::upper(Str::random(10));
        } while (StoreOrder::query()->where('reference', $reference)->exists());

        return $reference;
    }

    /**
     * Simpan nama dan deskripsi server pesanan.
     */
    private function serverNotes(array $validated): string
    {
        $notes = 'Nama server: ' . $validated['name'];

        if (!empty($validated['description'])) {
            $notes .= "\nDeskripsi: " . $validated['description'];
        }

        return $notes;
    }

    /**
     * Status lunas mencakup pesanan yang sudah diprovision.
     */
    private function isPaidOrder(StoreOrder $order): bool
    {
        if (method_exists($order, 'isPaid')) {
            return (bool) $order->isPaid();
        }

        return in_array((string) $order->status, $this->paidStatuses(), true);
    }

    /**
     * Pesanan yang masih bisa diperpanjang, termasuk yang sudah kedaluwarsa
     * agar pelanggan dapat mengaktifkan kembali server yang disuspend.
     */
    private function isRenewableOrder(StoreOrder $order): bool
    {
        return !empty($order->server_id)
            && in_array((string) $order->status, array_merge(
                $this->paidStatuses(),
                [$this->status('expired')]
            ), true);
    }

    /**
     * Daftar status yang dianggap lunas.
     */
    private function paidStatuses(): array
    {
        return [$this->status('paid'), $this->status('provisioned')];
    }

    /**
     * Urutan tahapan yang ditampilkan pada detail pesanan.
     */
    private function timeline(): array
    {
        return [
            $this->status('pending'),
            $this->status('awaiting_verification'),
            $this->status('paid'),
            $this->status('provisioned'),
        ];
    }

    /**
     * Label status pesanan dalam bahasa Indonesia.
     */
    private function statusLabels(): array
    {
        return [
            $this->status('pending') => 'Menunggu Pembayaran',
            $this->status('awaiting_verification') => 'Menunggu Verifikasi',
            $this->status('paid') => 'Lunas',
            $this->status('processing') => 'Memproses',
            $this->status('provisioned') => 'Server Aktif',
            $this->status('failed') => 'Gagal',
            $this->status('expired') => 'Kedaluwarsa',
            $this->status('cancelled') => 'Dibatalkan',
        ];
    }

    /**
     * Ambil layanan toko bila tersedia, tanpa membuat halaman lama gagal.
     */
    private function service(string $class): ?object
    {
        if (!class_exists($class)) {
            return null;
        }

        try {
            return app($class);
        } catch (Throwable $exception) {
            return null;
        }
    }

    /**
     * Layanan wallet yang sedang aktif, atau null bila tidak tersedia.
     */
    private function walletService(): ?object
    {
        $service = $this->service(StoreWalletService::class);

        try {
            return $service !== null && $service->isEnabled() ? $service : null;
        } catch (Throwable $exception) {
            return null;
        }
    }

    /**
     * Flag trial untuk halaman harga.
     */
    private function trialEnabled(): bool
    {
        $service = $this->service(StoreTrialService::class);

        try {
            return $service !== null && $service->isEnabled();
        } catch (Throwable $exception) {
            return false;
        }
    }

    /**
     * Trial masih bisa dipakai oleh pengguna yang sedang masuk.
     */
    private function trialAvailable(): bool
    {
        if (!Auth::check() || !$this->trialEnabled()) {
            return false;
        }

        $service = $this->service(StoreTrialService::class);

        try {
            return $service !== null && $service->available((int) Auth::id());
        } catch (Throwable $exception) {
            return false;
        }
    }

    /**
     * Add-on aktif yang bisa ditampilkan pada checkout.
     */
    private function activeAddons()
    {
        $service = $this->service(StoreAddonService::class);
        if ($service === null) {
            return collect();
        }

        try {
            return $service->isEnabled() ? collect($service->active()) : collect();
        } catch (Throwable $exception) {
            return collect();
        }
    }

    /**
     * Saldo wallet pengguna untuk ditampilkan pada checkout.
     */
    private function walletBalance(): float
    {
        $service = $this->walletService();
        if ($service === null) {
            return 0.0;
        }

        try {
            return (float) $service->balance((int) Auth::id());
        } catch (Throwable $exception) {
            return 0.0;
        }
    }

    /**
     * Faktur tersimpan berdasarkan pesanan, bila tersedia.
     */
    private function storedInvoice(StoreOrder $order): ?StoreInvoice
    {
        try {
            return StoreInvoice::query()->where('order_id', $order->id)->first();
        } catch (Throwable $exception) {
            return null;
        }
    }

    /**
     * Referensi unik dengan awalan tertentu untuk pesanan wallet/add-on.
     */
    private function newPrefixedReference(string $prefix): string
    {
        do {
            $reference = $prefix . Str::upper(Str::random(10));
        } while (StoreOrder::query()->where('reference', $reference)->exists());

        return $reference;
    }

    /**
     * Ambil konstanta status dari model, dengan fallback bila belum tersedia.
     */
    private function status(string $key): string
    {
        $candidates = [
            'pending' => ['PENDING'],
            'awaiting_verification' => ['AWAITING', 'AWAITING_VERIFICATION', 'AWAITING_PAYMENT', 'WAITING_VERIFICATION', 'PENDING_VERIFICATION'],
            'paid' => ['PAID'],
            'processing' => ['PROCESSING'],
            'provisioned' => ['PROVISIONED', 'ACTIVE'],
            'failed' => ['FAILED'],
            'expired' => ['EXPIRED'],
            'cancelled' => ['CANCELLED', 'CANCELED'],
        ];

        foreach ($candidates[$key] as $suffix) {
            $constant = StoreOrder::class . '::STATUS_' . $suffix;
            if (defined($constant)) {
                return (string) constant($constant);
            }
        }

        $fallbacks = [
            'pending' => 'pending',
            'awaiting_verification' => 'awaiting_verification',
            'paid' => 'paid',
            'processing' => 'processing',
            'provisioned' => 'provisioned',
            'failed' => 'failed',
            'expired' => 'expired',
            'cancelled' => 'cancelled',
        ];

        return $fallbacks[$key];
    }
}
