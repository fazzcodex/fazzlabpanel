<?php

namespace Pterodactyl\Jobs;

use Throwable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\EggVariable;
use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerVariable;
use Pterodactyl\Models\ServerMigration;
use Pterodactyl\Models\StoreInvoice;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\StoreTrial;
use Pterodactyl\Mail\StoreInvoiceMail;
use Illuminate\Bus\Queueable;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Pterodactyl\Models\Objects\DeploymentObject;
use Pterodactyl\Services\Servers\ServerCreationService;
use Pterodactyl\Services\Servers\SuspensionService;
use Pterodactyl\Services\Store\StoreAddonService;
use Pterodactyl\Services\Store\StoreRewardService;
use Pterodactyl\Services\Store\StoreWalletService;
use Pterodactyl\Services\Store\TelegramNotificationService;
use Pterodactyl\Services\Fazz\FazzConsoleService;
use Pterodactyl\Exceptions\Model\DataValidationException;
use Pterodactyl\Exceptions\Http\Connection\DaemonConnectionException;
use Pterodactyl\Exceptions\Service\Deployment\NoViableNodeException;
use Pterodactyl\Exceptions\Service\Deployment\NoViableAllocationException;

class ProvisionStoreOrder implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Provisioning hanya boleh dijalankan sekali; admin yang mengulang lewat status paid.
     */
    public int $tries = 1;

    public function __construct(public int $orderId)
    {
    }

    public function handle(ServerCreationService $creationService, FazzConsoleService $console): void
    {
        Log::info($console->compact(false) . ' · provisioning order #' . $this->orderId);

        $order = StoreOrder::query()->find($this->orderId);

        if (!$order instanceof StoreOrder) {
            Log::warning('Pesanan tidak ditemukan saat provisioning.', [
                'order_id' => $this->orderId,
                'status' => 'failed',
            ]);

            return;
        }

        if ($order->status === StoreOrder::STATUS_PROVISIONED) {
            return;
        }

        if (!$order->isPaid() && $order->status !== StoreOrder::STATUS_PROCESSING) {
            return;
        }

        $order->status = StoreOrder::STATUS_PROCESSING;
        $order->failure_reason = null;
        $order->save();

        try {
            $plan = $order->plan;
            if (!$plan instanceof StorePlan) {
                $plan = StorePlan::query()->find($order->plan_id);
            }

            if (!$plan instanceof StorePlan) {
                throw new \RuntimeException('Paket pada pesanan tidak ditemukan.');
            }

            $type = (string) ($order->type ?: StoreOrder::TYPE_NEW);

            if ($type === StoreOrder::TYPE_RENEWAL) {
                $server = $this->provisionRenewal($order, $plan);
                $this->notify('serverActive', $order, $server ?? null);

                return;
            }

            if ($type === StoreOrder::TYPE_UPGRADE) {
                $server = $this->provisionUpgrade($order, $plan);
                $this->notify('serverActive', $order, $server ?? null);

                return;
            }

            if ($type === 'topup') {
                if (class_exists(StoreWalletService::class)) {
                    app(StoreWalletService::class)->credit(
                        (int) $order->user_id,
                        (float) $order->total,
                        'Top up saldo dari pesanan ' . $order->reference,
                        $order,
                        'topup'
                    );
                }

                $order->status = StoreOrder::STATUS_PROVISIONED;
                $order->provisioned_at = now();
                $order->save();

                Log::info('Top up saldo pesanan berhasil diproses.', [
                    'order_id' => $order->id,
                    'status' => 'provisioned',
                ]);

                return;
            }

            if ($type === 'addon') {
                $server = !empty($order->server_id) ? Server::query()->find($order->server_id) : null;
                if (!$server instanceof Server) {
                    throw new \RuntimeException('Server untuk add-on tidak ditemukan.');
                }

                if (class_exists(StoreAddonService::class)) {
                    app(StoreAddonService::class)->applyToServer($order, $server);
                }

                $order->status = StoreOrder::STATUS_PROVISIONED;
                $order->provisioned_at = now();
                $order->save();

                $this->ensureInvoice($order);

                Log::info('Add-on pesanan berhasil dipasang.', [
                    'order_id' => $order->id,
                    'status' => 'provisioned',
                ]);

                return;
            }

            $eggId = !empty($plan->egg_id) ? $plan->egg_id : $order->egg_id;
            $egg = Egg::query()->find($eggId);

            if (!$egg instanceof Egg) {
                throw new \RuntimeException('Egg pada paket tidak ditemukan.');
            }

            $image = $this->resolveImage($egg);
            if ($image === null || trim((string) $egg->startup) === '') {
                throw new \RuntimeException('Egg ini belum memiliki image Docker atau perintah startup yang valid.');
            }

            $ownerId = $order->user_id ?? $order->owner_id ?? null;
            if ($ownerId === null) {
                $user = $order->user;
                $ownerId = $user instanceof User ? $user->id : null;
            }

            $migration = $type === StoreOrder::TYPE_MIGRATION
                ? ServerMigration::query()->where('order_id', $order->id)->first()
                : null;
            $sourceServer = $migration && $migration->source_server_id
                ? Server::query()->find($migration->source_server_id)
                : null;

            $data = [
                'owner_id' => $ownerId,
                'name' => $sourceServer
                    ? sprintf('%s (pindah)', $sourceServer->name)
                    : ($this->serverNameFromNotes($order)
                        ?? sprintf('%s - %s', $plan->name, strtoupper(substr((string) $order->reference, -6)))),
                'description' => $this->serverDescriptionFromNotes($order)
                    ?? sprintf('Dibuat otomatis dari pesanan %s', $order->reference),
                'nest_id' => $egg->nest_id,
                'egg_id' => $egg->id,
                'cpu' => $plan->cpu,
                'memory' => $plan->memory,
                'disk' => $plan->disk,
                'swap' => $plan->swap,
                'io' => $plan->io,
                'threads' => null,
                'startup' => $egg->startup,
                'image' => $image,
                'environment' => $sourceServer
                    ? $this->environmentFrom($sourceServer, $egg, $plan->console_banner ?? null)
                    : $this->buildEnvironment($egg, $plan->console_banner ?? null, (array) ($order->environment ?? [])),
                'skip_scripts' => false,
                'oom_disabled' => true,
                'start_on_completion' => false,
                'allocation_limit' => $plan->allocations,
                'database_limit' => $plan->databases,
                'backup_limit' => $plan->backups,
                '_store_provision' => true,
                '_replaces_server_id' => $sourceServer?->id,
            ];

            $deployment = (new DeploymentObject())
                ->setDedicated(false)
                ->setLocations([])
                ->setPorts([]);

            $duration = (int) ($plan->duration_days ?? $order->duration_days ?? 30);
            $trial = StoreTrial::query()->where('order_id', $order->id)->first();
            $isTrial = $type === 'trial' || $trial instanceof StoreTrial;

            $server = $creationService->handle($data, $deployment);
            $expiresAt = now()->addDays($duration);

            if ($isTrial) {
                // Trial mengikuti masa aktif yang dicatat saat aktivasi (24 jam),
                // bukan durasi paket berbayar.
                $expiresAt = $trial?->expires_at ?? now()->addDay();
                $order->duration_days = 1;
            }

            $server->expires_at = $expiresAt;
            $server->store_order_id = $order->id;
            $server->save();

            // Add-on yang dibeli saat checkout langsung menaikkan limit server baru.
            if (class_exists(StoreAddonService::class)) {
                try {
                    app(StoreAddonService::class)->applyToServer($order, $server);
                } catch (Throwable $exception) {
                    Log::warning('Gagal memasang add-on pada server baru.', ['order_id' => $order->id]);
                }
            }

            $order->server_id = $server->id;
            $order->expires_at = $expiresAt;
            $order->provisioned_at = now();
            $order->status = StoreOrder::STATUS_PROVISIONED;
            $order->save();

            // Hubungkan server hadiah giveaway dengan data pemenang.
            if (class_exists(\Pterodactyl\Models\GiveawayWinner::class)) {
                \Pterodactyl\Models\GiveawayWinner::query()
                    ->where('order_id', $order->id)
                    ->update(['server_id' => $server->id]);
            }

            $this->ensureInvoice($order);

            Log::info('Server pesanan berhasil dibuat.', [
                'order_id' => $order->id,
                'status' => 'provisioned',
            ]);

            if ($isTrial) {
                $this->notify('trialStarted', $order);
            } else {
                $this->notify('serverActive', $order, $server ?? null);
            }

            // Poin reward dan achievement dibuka setelah server berhasil dibuat.
            $this->awardRewards($order);

            // Pindah VPS: server baru sudah ada, sekarang pindahkan data lama.
            if ($migration instanceof ServerMigration) {
                $migration->forceFill([
                    'target_server_id' => $server->id,
                    'status' => ServerMigration::STATUS_PROVISIONING,
                ])->save();

                dispatch(new ProcessServerMigrationJob($migration->id))->onQueue('standard');
            }
        } catch (Throwable $exception) {
            report($exception);

            $order->status = StoreOrder::STATUS_FAILED;
            $order->failure_reason = $this->readableError($exception);
            $order->save();

            Log::warning('Provisioning pesanan gagal.', [
                'order_id' => $order->id,
                'status' => 'failed',
            ]);
        }
    }

    /**
     * Perpanjangan hanya memperpanjang masa aktif server yang sudah ada.
     */
    private function provisionRenewal(StoreOrder $order, StorePlan $plan): Server
    {
        $server = !empty($order->server_id) ? Server::query()->find($order->server_id) : null;
        if (!$server instanceof Server) {
            throw new \RuntimeException('Server untuk perpanjangan tidak ditemukan.');
        }

        $duration = (int) ($plan->duration_days ?: $order->duration_days ?: 30);
        // Aktifkan kembali hanya bila server memang disuspend karena kedaluwarsa,
        // bukan karena suspend manual admin atau mode ujian.
        $wasExpired = $server->expires_at !== null && $server->expires_at->isPast();
        $base = $server->expires_at ? max(now(), $server->expires_at) : now();
        $expiresAt = (clone $base)->addDays($duration);

        $server->expires_at = $expiresAt;
        $server->save();

        $this->reactivate($server, $wasExpired);
        $this->completeOrder($order, $server, $expiresAt, 'Masa aktif server diperpanjang.');

        return $server;
    }

    /**
     * Upgrade memperbarui spesifikasi server dan memulai periode tagihan baru.
     */
    private function provisionUpgrade(StoreOrder $order, StorePlan $plan): Server
    {
        $server = !empty($order->server_id) ? Server::query()->find($order->server_id) : null;
        if (!$server instanceof Server) {
            throw new \RuntimeException('Server untuk upgrade tidak ditemukan.');
        }

        $server->cpu = $plan->cpu;
        $server->memory = $plan->memory;
        $server->disk = $plan->disk;
        $server->swap = $plan->swap;
        $server->io = $plan->io;
        $server->allocation_limit = $plan->allocations;
        $server->database_limit = $plan->databases;
        $server->backup_limit = $plan->backups;

        // Kredit proporsional sudah dikurangi saat checkout; periode baru mulai sekarang.
        $wasExpired = $server->expires_at !== null && $server->expires_at->isPast();
        $expiresAt = now()->addDays((int) ($plan->duration_days ?: $order->duration_days ?: 30));
        $server->expires_at = $expiresAt;
        $server->save();

        $this->reactivate($server, $wasExpired);
        $this->completeOrder($order, $server, $expiresAt, 'Spesifikasi server berhasil di-upgrade.');

        return $server;
    }

    /**
     * Aktifkan kembali server yang ditangguhkan karena langganan habis.
     *
     * Server yang disuspend manual oleh admin atau mode ujian tidak ikut
     * dinyalakan hanya karena pelanggan memperpanjang pesanan.
     */
    private function reactivate(Server $server, bool $wasExpired = false): void
    {
        if ($server->status !== Server::STATUS_SUSPENDED || !$wasExpired) {
            return;
        }

        try {
            app(SuspensionService::class)
                ->toggle($server, SuspensionService::ACTION_UNSUSPEND);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Simpan hasil provisioning pada pesanan dan pastikan faktur tersedia.
     */
    private function completeOrder(StoreOrder $order, Server $server, $expiresAt, string $message): void
    {
        $order->server_id = $server->id;
        $order->expires_at = $expiresAt;
        $order->provisioned_at = now();
        $order->status = StoreOrder::STATUS_PROVISIONED;
        $order->save();

        // Geser jendela tagih pesanan induk agar auto-renew tidak membuat pesanan ganda.
        if (!empty($order->base_order_id)) {
            StoreOrder::query()
                ->where('id', $order->base_order_id)
                ->update(['expires_at' => $expiresAt]);
        }

        $this->ensureInvoice($order);

        Log::info($message, [
            'order_id' => $order->id,
            'status' => 'provisioned',
        ]);
    }

    /**
     * Kirim notifikasi owner bila layanan tersedia; kegagalan diabaikan.
     */
    private function notify(string $method, StoreOrder $order, ?Server $server = null): void
    {
        if (!class_exists(TelegramNotificationService::class)) {
            return;
        }

        try {
            $service = app(TelegramNotificationService::class);
            if (!method_exists($service, $method)) {
                return;
            }

            if ($server instanceof Server) {
                $service->{$method}($order, $server);
            } else {
                $service->{$method}($order);
            }
        } catch (Throwable) {
            // Notifikasi tidak boleh menggagalkan provisioning.
        }
    }

    /**
     * Berikan poin reward dan periksa achievement untuk pesanan ini.
     *
     * Kegagalan tidak boleh menggagalkan provisioning.
     */
    private function awardRewards(StoreOrder $order): void
    {
        if (!class_exists(StoreRewardService::class)) {
            return;
        }

        try {
            $rewards = app(StoreRewardService::class);
            $points = $rewards->awardForOrder($order);

            if ($points > 0) {
                Log::info('Poin reward diberikan.', [
                    'order_id' => $order->id,
                    'points' => $points,
                ]);
            }

            $user = User::query()->find($order->user_id);
            if ($user instanceof User) {
                $rewards->checkAchievements($user);
            }
        } catch (Throwable) {
            // Reward tidak boleh menggagalkan provisioning.
        }
    }

    /**
     * Semua variabel egg memakai nilai default dari paket; tidak ada input per-user.
     */
    /**
     * Nama server yang diisi pengguna saat checkout disimpan di catatan pesanan.
     */
    private function serverNameFromNotes(StoreOrder $order): ?string
    {
        if (preg_match('/^Nama server:\s*(.+)$/mi', (string) $order->notes, $matches)) {
            $name = trim((string) ($matches[1] ?? ''));

            return $name !== '' ? mb_substr($name, 0, 191) : null;
        }

        return null;
    }

    /**
     * Deskripsi server dari catatan pesanan, bila ada.
     */
    private function serverDescriptionFromNotes(StoreOrder $order): ?string
    {
        if (preg_match('/^Deskripsi:\s*(.+)$/mi', (string) $order->notes, $matches)) {
            $description = trim((string) ($matches[1] ?? ''));

            return $description !== '' ? mb_substr($description, 0, 500) : null;
        }

        return null;
    }

    private function buildEnvironment(Egg $egg, ?string $banner = null, array $overrides = []): array
    {
        $environment = [];

        foreach ($egg->variables as $variable) {
            $environment[$variable->env_variable] = $variable->default_value ?? '';
        }

        // Nilai dari pesanan kustom hanya boleh menimpa variabel yang memang
        // dapat diubah pengguna. Variabel internal tetap memakai default egg.
        foreach ($overrides as $key => $value) {
            if (!array_key_exists($key, $environment)) {
                continue;
            }

            $variable = $egg->variables->firstWhere('env_variable', $key);
            if (!$variable instanceof EggVariable || !$variable->user_viewable || !$variable->user_editable) {
                continue;
            }

            $environment[$key] = (string) $value;
        }

        $banner = trim((string) $banner);
        if ($banner !== '') {
            foreach (['FAZZLAB_BANNER', 'SERVER_BANNER'] as $name) {
                if (array_key_exists($name, $environment)) {
                    $environment[$name] = $banner;
                }
            }
        }

        return $environment;
    }

    /**
     * Environment server lama dipakai ulang saat pindah VPS.
     */
    private function environmentFrom(Server $source, Egg $egg, ?string $banner = null): array
    {
        $environment = $this->buildEnvironment($egg, $banner);
        $allowed = $egg->variables->pluck('env_variable')->all();

        foreach (ServerVariable::query()->where('server_id', $source->id)->get() as $variable) {
            $name = $variable->variable?->env_variable;
            if ($name !== null && in_array($name, $allowed, true)) {
                $environment[$name] = (string) $variable->variable_value;
            }
        }

        foreach ($source->secrets()->where('is_active', 1)->get() as $secret) {
            if (in_array($secret->key, $allowed, true)) {
                $environment[$secret->key] = (string) $secret->value;
            }
        }

        return $environment;
    }

    /**
     * Image Docker pertama dari egg (fallback ke kolom lama).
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
     * Pastikan setiap pesanan lunas memiliki faktur.
     */
    private function ensureInvoice(StoreOrder $order): void
    {
        if (StoreInvoice::query()->where('order_id', $order->id)->exists()) {
            return;
        }

        StoreInvoice::query()->create([
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'number' => 'INV-' . date('Ymd') . '-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
            'subtotal' => $order->amount,
            'discount' => $order->discount,
            'tax' => $order->tax,
            'total' => $order->total,
            'currency' => $this->currency(),
            'issued_at' => now(),
            'due_at' => $order->expires_at,
            'paid_at' => $order->paid_at,
        ]);

        try {
            $user = $order->user;
            if ($user !== null) {
                Mail::to($user)->send(new StoreInvoiceMail($order));
            }
        } catch (Throwable $exception) {
            // Email struk gagal tidak boleh membatalkan provisioning.
            Log::warning('Gagal mengirim email invoice.', [
                'order_id' => $order->id,
                'status' => 'failed',
            ]);
        }
    }

    /**
     * Ambil mata uang dari pengaturan toko bila tersedia.
     */
    private function currency(): string
    {
        try {
            $currency = StoreSetting::value('currency', 'IDR');
            if (is_string($currency) && trim($currency) !== '') {
                return trim($currency);
            }
        } catch (Throwable) {
            // Pengaturan belum tersedia; gunakan nilai bawaan.
        }

        return 'IDR';
    }

    /**
     * Pesan kegagalan yang aman bagi admin (tanpa secret atau path sensitif).
     */
    private function readableError(Throwable $exception): string
    {
        if ($exception instanceof ValidationException || $exception instanceof DataValidationException) {
            return 'Data server atau variabel egg tidak valid. Periksa kembali paket yang dipilih.';
        }

        if ($exception instanceof NoViableNodeException) {
            return 'Tidak ada node yang memenuhi spesifikasi paket. Silakan coba lagi nanti.';
        }

        if ($exception instanceof NoViableAllocationException) {
            return 'Tidak ada alokasi port kosong yang tersedia. Silakan coba lagi nanti.';
        }

        if ($exception instanceof DaemonConnectionException) {
            return 'Gagal terhubung ke Wings saat membuat server. Silakan hubungi administrator.';
        }

        $message = $exception->getMessage();
        $message = preg_replace('/[A-Za-z0-9+\/=]{32,}/', '[redacted]', $message) ?? $message;
        $message = preg_replace('~(?:[A-Za-z]:)?/[^\s"\']+~', '[path]', $message) ?? $message;
        $message = trim(preg_replace('/\s+/', ' ', $message) ?? $message);

        if ($message === '') {
            return 'Pemasangan server gagal. Silakan hubungi administrator.';
        }

        return mb_substr($message, 0, 500);
    }
}
