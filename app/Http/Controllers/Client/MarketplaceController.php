<?php

namespace Pterodactyl\Http\Controllers\Client;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Nest;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Services\Store\CustomServerOrderService;
use Pterodactyl\Services\Store\PaymentGatewayService;
use Pterodactyl\Services\Store\ServerCapacityService;
use Pterodactyl\Services\Store\ServerPricingService;
use Pterodactyl\Services\Store\StoreWalletService;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Exceptions\Model\DataValidationException;
use Pterodactyl\Exceptions\Http\Connection\DaemonConnectionException;
use Pterodactyl\Exceptions\Service\Deployment\NoViableNodeException;
use Pterodactyl\Exceptions\Service\Deployment\NoViableAllocationException;

class MarketplaceController extends Controller
{
    /**
     * MarketplaceController constructor.
     */
    public function __construct(
        private ServerPricingService $pricing,
        private CustomServerOrderService $customOrders,
        private ServerCapacityService $capacity
    ) {
    }

    /**
     * Daftar egg yang bisa dipasang langsung, dikelompokkan per nest.
     */
    public function index(Request $request): View
    {
        $nestFilter = $request->input('nest_id');

        $nests = Nest::query()->orderBy('name')->get();

        $eggs = Egg::query()
            ->with('nest')
            ->orderBy('name')
            ->get()
            ->filter(function (Egg $egg) use ($nestFilter) {
                if (!$this->isAvailable($egg)) {
                    return false;
                }

                return empty($nestFilter) || (int) $egg->nest_id === (int) $nestFilter;
            })
            ->groupBy(fn (Egg $egg) => $egg->nest_id);

        $defaultSpec = $this->defaultSpec();
        $quotes = [];
        foreach ($eggs->flatten() as $egg) {
            $quotes[(int) $egg->id] = $this->pricing->quote($egg, $defaultSpec);
        }

        return view('marketplace.index', [
            'eggs' => $eggs,
            'nests' => $nests,
            'nestFilter' => $nestFilter,
            'quotes' => $quotes,
            'defaultSpec' => $defaultSpec,
        ]);
    }

    /**
     * Form pemasangan untuk satu egg.
     */
    public function create(Request $request, Egg $egg): View
    {
        abort_unless($this->isAvailable($egg), 404);

        $variables = $egg->variables
            ->where('user_viewable', true)
            ->sortBy('name')
            ->values();

        $defaultSpec = $this->defaultSpec();

        // Template deploy cepat: prefill spesifikasi dari query string
        // (mis. /marketplace/15/create?template=discord-bot&cpu=100&memory=1024&disk=4096).
        $template = (string) $request->query('template', '');
        if ($template !== '' && $request->hasAny(['cpu', 'memory', 'disk'])) {
            $limits = (array) config('server_pricing.limits', []);
            $clamp = static function (string $key, int $fallback): int {
                $value = (int) request()->query($key, $fallback);
                $range = (array) ($limits[$key] ?? []);

                return max((int) ($range['min'] ?? 0), min((int) ($range['max'] ?? $value), $value));
            };

            $defaultSpec = [
                'cpu' => $clamp('cpu', $defaultSpec['cpu']),
                'memory' => $clamp('memory', $defaultSpec['memory']),
                'disk' => $clamp('disk', $defaultSpec['disk']),
                'swap' => 0,
                'io' => 500,
            ];
        }

        return view('marketplace.create', [
            'egg' => $egg,
            'variables' => $variables,
            'image' => $this->resolveImage($egg),
            'quote' => $this->pricing->quote($egg, $defaultSpec),
            'defaultSpec' => $defaultSpec,
            'template' => $template,
            'pricingConfig' => $this->pricing->clientConfig([$egg]),
            'walletBalance' => $this->walletBalance(),
            'walletEnabled' => $this->walletEnabled(),
        ]);
    }

    /**
     * Buat server baru dari Marketplace menggunakan deployment otomatis.
     */
    public function store(Request $request, Egg $egg): RedirectResponse
    {
        abort_unless($this->isAvailable($egg), 404);

        $user = Auth::user();
        abort_if($user === null, 401);

        if ($this->requiresVerification() && $user->email_verified_at === null) {
            return redirect()->route('register.notice')
                ->with('warning', 'Verifikasi email diperlukan sebelum membuat server.');
        }

        $limits = (array) config('server_pricing.limits', []);
        $cpuRange = (array) ($limits['cpu'] ?? ['min' => 50, 'max' => 1600]);
        $memoryRange = (array) ($limits['memory'] ?? ['min' => 512, 'max' => 16384]);
        $diskRange = (array) ($limits['disk'] ?? ['min' => 1024, 'max' => 102400]);
        $swapRange = (array) ($limits['swap'] ?? ['min' => -1, 'max' => 16384]);
        $ioRange = (array) ($limits['io'] ?? ['min' => 10, 'max' => 1000]);

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string|max:500',
            'cpu' => sprintf('required|integer|min:%d|max:%d', (int) $cpuRange['min'], (int) $cpuRange['max']),
            'memory' => sprintf('required|integer|min:%d|max:%d', (int) $memoryRange['min'], (int) $memoryRange['max']),
            'disk' => sprintf('required|integer|min:%d|max:%d', (int) $diskRange['min'], (int) $diskRange['max']),
            'swap' => sprintf('required|integer|min:%d|max:%d', (int) $swapRange['min'], (int) $swapRange['max']),
            'io' => sprintf('required|integer|min:%d|max:%d', (int) $ioRange['min'], (int) $ioRange['max']),
        ], $this->validationMessages(), [
            'name' => 'Nama server',
            'description' => 'Deskripsi',
            'cpu' => 'CPU',
            'memory' => 'Memori',
            'disk' => 'Disk',
            'swap' => 'Swap',
            'io' => 'I/O',
        ]);

        $environment = $this->buildEnvironment($egg, $request);
        $variableErrors = $this->validateEnvironment($egg, $environment);
        if ($variableErrors !== null) {
            return redirect()->back()
                ->withInput()
                ->withErrors($variableErrors)
                ->with('error', 'Periksa kembali variabel egg yang diisi.');
        }

        $image = $this->resolveImage($egg);
        if ($image === null || trim((string) $egg->startup) === '') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Egg ini belum memiliki image Docker atau perintah startup yang valid.');
        }

        $quote = $this->pricing->quote($egg, $validated);

        if (!$this->capacity->canFit((int) $validated['memory'], (int) $validated['disk'])) {
            $free = $this->capacity->freeTotals();

            return redirect()->back()
                ->withInput()
                ->with('error', sprintf(
                    'Kapasitas node tidak mencukupi. Sisa kapasitas: RAM %s MB, disk %s MB, alokasi %d. Kurangi spesifikasi atau hubungi admin.',
                    number_format($free['memory'], 0, ',', '.'),
                    number_format($free['disk'], 0, ',', '.'),
                    $free['allocations']
                ));
        }

        try {
            $order = $this->customOrders->create(
                $user,
                $egg,
                $validated,
                [
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? null,
                ],
                $quote,
                $this->storeSettings(),
                $this->environmentOverrides($egg, $request)
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            Log::warning('Gagal membuat pesanan server kustom.', [
                'egg_id' => $egg->id,
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', $this->readableError($exception));
        }

        if ($request->boolean('use_wallet') && $this->customOrders->payWithWallet($order)) {
            return redirect()->route('store.order', $order)
                ->with('success', 'Pembayaran saldo berhasil. Server sedang dipasang.');
        }

        if ((string) ($this->storeSettings()['gateway'] ?? '') === 'qris') {
            $qris = app(PaymentGatewayService::class)->createQrisForOrder($order);
            if (!$qris['ok']) {
                return redirect()->route('store.order', $order)
                    ->with('error', 'Pesanan dibuat, tetapi QRIS gagal dibuat: ' . $qris['message']);
            }
        }

        return redirect()->route('store.order', $order)
            ->with('success', 'Pesanan server dibuat. Selesaikan pembayaran untuk mulai provisioning.');
    }

    /**
     * Nilai default semua variabel ditambah nilai yang boleh diubah pengguna.
     */
    private function buildEnvironment(Egg $egg, Request $request): array
    {
        $environment = [];

        foreach ($egg->variables as $variable) {
            $environment[$variable->env_variable] = $variable->default_value ?? '';
        }

        foreach ($egg->variables as $variable) {
            if (!$variable->user_viewable || !$variable->user_editable) {
                continue;
            }

            $key = $variable->env_variable;
            if ($request->has('environment.' . $key)) {
                $environment[$key] = $request->input('environment.' . $key);
            }
        }

        return $environment;
    }

    /**
     * Kembalikan pesan error variabel yang gagal, atau null bila semua valid.
     */
    private function validateEnvironment(Egg $egg, array $environment): ?\Illuminate\Support\MessageBag
    {
        $rules = [];
        $attributes = [];

        foreach ($egg->variables as $variable) {
            if (!$variable->user_viewable || !$variable->user_editable) {
                continue;
            }

            $key = 'environment.' . $variable->env_variable;
            $rules[$key] = $variable->rules;
            $attributes[$key] = $variable->name;
        }

        if (empty($rules)) {
            return null;
        }

        $validator = Validator::make(['environment' => $environment], $rules, $this->validationMessages(), $attributes);
        if (!$validator->fails()) {
            return null;
        }

        return $validator->errors();
    }

    /**
     * Egg dianggap aktif bila memiliki startup dan image, serta (opsional)
     * masuk daftar yang diizinkan lewat config('marketplace.egg_ids').
     */
    private function isAvailable(Egg $egg): bool
    {
        $allowed = config('marketplace.egg_ids');
        if (is_array($allowed) && !empty($allowed) && !in_array((int) $egg->id, array_map('intval', $allowed), true)) {
            return false;
        }

        return $this->resolveImage($egg) !== null && trim((string) $egg->startup) !== '';
    }

    /**
     * Ambil image Docker pertama dari egg (fallback ke kolom lama).
     */
    private function resolveImage(Egg $egg): ?string
    {
        $images = $egg->docker_images;
        if (is_array($images)) {
            foreach ($images as $image) {
                if (is_string($image) && trim($image) !== '') {
                    return trim($image);
                }
            }
        }

        $legacy = $egg->getAttribute('docker_image');

        return is_string($legacy) && trim($legacy) !== '' ? trim($legacy) : null;
    }

    /**
     * Spesifikasi awal yang ditampilkan di halaman marketplace.
     *
     * @return array{cpu: int, memory: int, disk: int, swap: int, io: int}
     */
    private function defaultSpec(): array
    {
        $limits = (array) config('server_pricing.limits', []);
        $cpuMin = (int) ($limits['cpu']['min'] ?? 50);
        $memoryMin = (int) ($limits['memory']['min'] ?? 512);
        $diskMin = (int) ($limits['disk']['min'] ?? 1024);

        return [
            'cpu' => max(100, $cpuMin),
            'memory' => max(1024, $memoryMin),
            'disk' => max(5120, $diskMin),
            'swap' => 0,
            'io' => 500,
        ];
    }

    /**
     * Ambil hanya variabel yang boleh diubah pengguna, untuk disimpan ke pesanan.
     *
     * @return array<string, string>
     */
    private function environmentOverrides(Egg $egg, Request $request): array
    {
        $overrides = [];

        foreach ($egg->variables as $variable) {
            if (!$variable->user_viewable || !$variable->user_editable) {
                continue;
            }

            $key = $variable->env_variable;
            if ($request->has('environment.' . $key)) {
                $overrides[$key] = (string) $request->input('environment.' . $key);
            }
        }

        return $overrides;
    }

    /**
     * Pengaturan toko yang dibutuhkan saat membuat pesanan.
     *
     * @return array<string, mixed>
     */
    private function storeSettings(): array
    {
        return [
            'currency' => (string) (StoreSetting::value('currency', 'IDR') ?: 'IDR'),
            'gateway' => (string) (StoreSetting::value('gateway', 'manual') ?: 'manual'),
            'tax_percent' => (float) (StoreSetting::value('tax_percent', 0) ?: 0),
        ];
    }

    private function requiresVerification(): bool
    {
        return filter_var(StoreSetting::value('require_email_verification', true), FILTER_VALIDATE_BOOLEAN);
    }

    private function walletEnabled(): bool
    {
        return filter_var(StoreSetting::value('wallet_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    private function walletBalance(): float
    {
        if (!Auth::check() || !$this->walletEnabled()) {
            return 0;
        }

        try {
            return app(StoreWalletService::class)->balance((int) Auth::id());
        } catch (\Throwable $exception) {
            report($exception);

            return 0;
        }
    }

    /**
     * Pesan validasi berbahasa Indonesia.
     */
    private function validationMessages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'string' => 'Kolom :attribute harus berupa teks.',
            'integer' => 'Kolom :attribute harus berupa bilangan bulat.',
            'numeric' => 'Kolom :attribute harus berupa angka.',
            'between' => 'Kolom :attribute harus antara :min dan :max.',
            'min' => 'Kolom :attribute tidak boleh kurang dari :min.',
            'max' => 'Kolom :attribute tidak boleh lebih dari :max.',
            'in' => 'Nilai :attribute tidak valid.',
            'regex' => 'Format :attribute tidak valid.',
        ];
    }

    /**
     * Pesan kegagalan yang aman untuk ditampilkan (tanpa detail sensitif).
     */
    private function readableError(\Throwable $exception): string
    {
        if ($exception instanceof ValidationException || $exception instanceof DataValidationException) {
            return 'Data server atau variabel egg tidak valid. Periksa kembali isian Anda.';
        }

        if ($exception instanceof NoViableNodeException) {
            return 'Tidak ada node yang memenuhi spesifikasi. Kurangi CPU, memori, atau disk lalu coba lagi.';
        }

        if ($exception instanceof NoViableAllocationException) {
            return 'Tidak ada alokasi port kosong yang tersedia. Silakan coba lagi nanti.';
        }

        if ($exception instanceof DaemonConnectionException) {
            return 'Server tersimpan, tetapi gagal terhubung ke Wings. Silakan hubungi admin.';
        }

        if ($exception instanceof DisplayException) {
            return 'Pemasangan server ditolak oleh sistem. Periksa spesifikasi lalu coba lagi.';
        }

        return 'Server gagal dibuat. Silakan coba lagi atau hubungi admin.';
    }
}
