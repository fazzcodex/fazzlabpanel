<?php

namespace Pterodactyl\Services\Store;

use Throwable;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Jobs\ProvisionStoreOrder;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePayment;
use Pterodactyl\Models\StorePaymentMethod;

class PaymentGatewayService
{
    /**
     * Verifikasi webhook gateway dan tandai pesanan sebagai lunas bila valid.
     *
     * @return array{ok: bool, status: 'paid'|'ignored'|'failed', order_id: int|null, message: string}
     */
    public function verifyAndProcess(string $gateway, Request $request): array
    {
        $gateway = strtolower(trim($gateway));

        if ($gateway === 'manual') {
            $result = $this->result(false, 'ignored', null, 'Metode manual diverifikasi administrator.');
        } else {
            $verification = match ($gateway) {
                'midtrans' => $this->verifyMidtrans($request),
                'xendit' => $this->verifyXendit($request),
                'stripe' => $this->verifyStripe($request),
                default => $this->verification(false, 'ignored', null, 'Gateway pembayaran tidak dikenal.', null, []),
            };

            $result = $this->result(
                $verification['ok'],
                $verification['status'],
                $verification['order_id'],
                $verification['message']
            );

            if ($verification['ok'] && $verification['status'] === 'paid' && $verification['order_id'] !== null) {
                $order = StoreOrder::query()->find($verification['order_id']);

                if ($order instanceof StoreOrder) {
                    $this->markPaid($order, $gateway, $verification['reference'], $verification['payload']);
                } else {
                    $result = $this->result(false, 'ignored', $verification['order_id'], 'Pesanan tidak ditemukan.');
                }
            }
        }

        // Jangan pernah memasukkan secret, payload, atau tanda tangan ke dalam log.
        Log::info('Webhook pembayaran diproses.', [
            'gateway' => $gateway,
            'status' => $result['status'],
            'order_id' => $result['order_id'],
        ]);

        return $result;
    }

    /**
     * Tandai pesanan lunas, simpan bukti pembayaran, dan antrekan provisioning.
     */
    public function markPaid(StoreOrder $order, string $gateway, ?string $reference, array $payload): void
    {
        if (in_array($order->status, $this->paidStatuses(), true)) {
            return;
        }

        $order->status = StoreOrder::STATUS_PAID;
        $order->paid_at = now();
        $order->gateway = $gateway;
        $order->save();

        StorePayment::query()->create([
            'order_id' => $order->id,
            'gateway' => $gateway,
            'reference' => $reference ?: $order->reference,
            'amount' => $order->total,
            'status' => 'paid',
            'payload' => $payload,
            'verified_at' => now(),
        ]);

        dispatch(new ProvisionStoreOrder($order->id))->onQueue('standard');

        Log::info('Pembayaran pesanan diverifikasi.', [
            'gateway' => $gateway,
            'status' => 'paid',
            'order_id' => $order->id,
        ]);

        if (class_exists(TelegramNotificationService::class)) {
            try {
                app(TelegramNotificationService::class)->orderPaid($order);
            } catch (Throwable) {
                // Notifikasi tidak boleh menggagalkan alur pembayaran.
            }
        }
    }

    /**
     * Gateway QRIS milik FazzLab memakai worker Vercel:
     * POST /api/create-qris?api_key=... dan GET /api/qr-status/{qris_id}.
     *
     * @return array{ok: bool, message: string}
     */
    public function createQrisForOrder(StoreOrder $order): array
    {
        if ($order->gateway !== 'qris') {
            return $this->qrisResult(false, 'Pesanan ini tidak memakai gateway QRIS.');
        }

        if (in_array($order->status, $this->paidStatuses(), true)) {
            return $this->qrisResult(true, 'Pesanan ini sudah lunas.');
        }

        if (!$this->qrisConfigured()) {
            return $this->qrisResult(false, 'QRIS belum dikonfigurasi. Isi PAYMENT_BASE_URL dan PAYMENT_API_KEY di .env panel, lalu jalankan php artisan config:cache.');
        }

        $existing = $this->qrisPaymentFor($order);
        if ($existing instanceof StorePayment && !$this->qrisExpired($existing)) {
            return $this->qrisResult(true, 'QRIS masih berlaku.');
        }

        if ($existing instanceof StorePayment) {
            $existing->forceFill(['status' => 'expired'])->save();
        }

        $url = $this->qrisBaseUrl() . '/api/create-qris?api_key=' . rawurlencode($this->qrisApiKey());

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->asJson()
                ->post($url, ['amount' => round((float) $order->total, 2)]);

            $json = $response->json();
            if (!is_array($json) || empty($json['success'])) {
                $message = is_string($json['message'] ?? null)
                    ? mb_substr(trim($json['message']), 0, 160)
                    : 'Gateway QRIS menolak permintaan.';

                Log::warning('Gagal membuat QRIS.', [
                    'gateway' => 'qris',
                    'status' => $response->status(),
                    'order_id' => $order->id,
                ]);

                return $this->qrisResult(false, $message === '' ? 'Gateway QRIS menolak permintaan.' : $message);
            }

            $data = $json['data'] ?? null;
            if (!is_array($data)) {
                return $this->qrisResult(false, 'Respons QRIS tidak valid.');
            }

            $qrisId = trim((string) ($data['qris_id'] ?? ''));
            $trxId = trim((string) ($data['trx_id'] ?? ''));
            $qrImage = $this->safeQrImage((string) ($data['qr_data_url'] ?? ''));
            $amount = (float) ($data['amount'] ?? 0);

            if ($qrisId === '' || $qrImage === '' || abs($amount - (float) $order->total) > 1) {
                Log::warning('Data QRIS tidak lengkap atau jumlah tidak cocok.', [
                    'gateway' => 'qris',
                    'order_id' => $order->id,
                ]);

                return $this->qrisResult(false, 'Data QRIS tidak lengkap atau jumlah tidak sesuai pesanan.');
            }

            $payload = [
                'qris_id' => $qrisId,
                'trx_id' => $trxId,
                'qris_url' => $this->safeHttpUrl((string) ($data['qris_url'] ?? '')),
                'qr_image' => $qrImage,
                'amount' => $amount,
                'expires_at' => (string) ($data['expires_at'] ?? ''),
                'expires_in' => (int) ($data['expires_in'] ?? 0),
                'status' => 'PENDING',
            ];

            StorePayment::query()->create([
                'order_id' => $order->id,
                'gateway' => 'qris',
                'reference' => $trxId !== '' ? $trxId : $qrisId,
                'amount' => $order->total,
                'status' => 'pending',
                'payload' => $payload,
            ]);

            return $this->qrisResult(true, 'QRIS dibuat. Silakan pindai dan bayar.');
        } catch (Throwable $exception) {
            Log::warning('Permintaan pembuatan QRIS gagal.', [
                'gateway' => 'qris',
                'order_id' => $order->id,
                'error' => get_class($exception),
            ]);

            return $this->qrisResult(false, 'Gateway QRIS tidak dapat dihubungi. Silakan coba lagi.');
        }
    }

    /**
     * Cek status QRIS dan tandai pesanan lunas bila gateway melaporkan PAID.
     *
     * @return array{ok: bool, status: string, paid: bool, message: string}
     */
    public function checkQrisForOrder(StoreOrder $order): array
    {
        if ($order->gateway !== 'qris') {
            return $this->qrisStatusResult(false, 'IGNORED', false, 'Pesanan ini tidak memakai gateway QRIS.');
        }

        $payment = $this->qrisPaymentFor($order);
        if (!$payment instanceof StorePayment) {
            return $this->qrisStatusResult(false, 'NOT_FOUND', false, 'QRIS belum dibuat untuk pesanan ini.');
        }

        $payload = is_array($payment->payload) ? $payment->payload : [];
        $qrisId = trim((string) ($payload['qris_id'] ?? ''));

        if ($qrisId === '') {
            return $this->qrisStatusResult(false, 'NOT_FOUND', false, 'Data QRIS tidak ditemukan.');
        }

        if (!$this->qrisConfigured()) {
            return $this->qrisStatusResult(false, 'NOT_FOUND', false, 'QRIS belum dikonfigurasi di panel.');
        }

        if ($this->qrisExpired($payment)) {
            $payload['status'] = 'EXPIRED';
            $payment->forceFill(['payload' => $payload, 'status' => 'expired'])->save();

            return $this->qrisStatusResult(true, 'EXPIRED', false, 'QRIS sudah kedaluwarsa. Buat QRIS baru.');
        }

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->get($this->qrisBaseUrl() . '/api/qr-status/' . rawurlencode($qrisId));

            $json = $response->json();
            if (!is_array($json)) {
                return $this->qrisStatusResult(false, 'NOT_FOUND', false, 'Status QRIS tidak dapat dibaca.');
            }

            $status = strtoupper(trim((string) ($json['status'] ?? 'NOT_FOUND')));
            $paid = (bool) ($json['paid'] ?? false) || $status === 'PAID';
            $transaction = is_array($json['transaction'] ?? null) ? $json['transaction'] : null;

            $payload['status'] = $status;
            $payload['last_checked_at'] = now()->toIso8601String();
            if ($transaction !== null) {
                $payload['transaction'] = $transaction;
            }
            $payment->forceFill(['payload' => $payload])->save();

            if ($status === 'EXPIRED') {
                $payment->forceFill(['status' => 'expired'])->save();

                return $this->qrisStatusResult(true, 'EXPIRED', false, 'QRIS sudah kedaluwarsa. Buat QRIS baru.');
            }

            if ($paid) {
                $amount = (float) ($transaction['amount'] ?? ($payload['amount'] ?? 0));
                if (abs($amount - (float) $order->total) > 1) {
                    Log::warning('Pembayaran QRIS ditolak karena jumlah tidak cocok.', [
                        'gateway' => 'qris',
                        'order_id' => $order->id,
                    ]);

                    return $this->qrisStatusResult(false, 'IGNORED', false, 'Jumlah pembayaran tidak sesuai pesanan.');
                }

                $reference = trim((string) ($transaction['txId'] ?? ($payload['trx_id'] ?? $qrisId)));
                $this->markPaid($order, 'qris', $reference !== '' ? $reference : $qrisId, $payload);

                return $this->qrisStatusResult(true, 'PAID', true, 'Pembayaran berhasil diverifikasi.');
            }

            return $this->qrisStatusResult(true, $status === '' ? 'PENDING' : $status, false, 'Menunggu pembayaran.');
        } catch (Throwable $exception) {
            Log::warning('Pengecekan status QRIS gagal.', [
                'gateway' => 'qris',
                'order_id' => $order->id,
                'error' => get_class($exception),
            ]);

            return $this->qrisStatusResult(false, 'NOT_FOUND', false, 'Gagal mengecek status QRIS. Coba lagi.');
        }
    }

    /**
     * Ambil pembayaran QRIS aktif/terakhir untuk ditampilkan di halaman pesanan.
     */
    public function qrisPaymentFor(StoreOrder $order): ?StorePayment
    {
        return StorePayment::query()
            ->where('order_id', $order->id)
            ->where('gateway', 'qris')
            ->orderByDesc('id')
            ->get()
            ->first(fn (StorePayment $payment): bool => $payment->status === 'pending')
            ?? StorePayment::query()
                ->where('order_id', $order->id)
                ->where('gateway', 'qris')
                ->latest()
                ->first();
    }

    public function qrisConfigured(): bool
    {
        return $this->safeHttpUrl($this->qrisBaseUrl()) !== '' && $this->qrisApiKey() !== '';
    }

    private function qrisBaseUrl(): string
    {
        return rtrim(trim((string) (config('services.fazz_payment.base_url') ?? '')), '/');
    }

    private function qrisApiKey(): string
    {
        return trim((string) (config('services.fazz_payment.api_key') ?? ''));
    }

    private function safeHttpUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return '';
        }

        return in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true) ? $url : '';
    }

    private function safeQrImage(string $value): string
    {
        $value = trim($value);

        return preg_match('/^data:image\/(?:png|jpeg|jpg|webp);base64,/i', $value) === 1 ? $value : '';
    }

    private function qrisExpired(StorePayment $payment): bool
    {
        $payload = is_array($payment->payload) ? $payment->payload : [];
        $expiresAt = trim((string) ($payload['expires_at'] ?? ''));

        if ($expiresAt !== '') {
            $timestamp = strtotime($expiresAt);
            if ($timestamp !== false) {
                return $timestamp <= time();
            }
        }

        $expiresIn = (int) ($payload['expires_in'] ?? 0);
        if ($expiresIn > 0 && $payment->created_at !== null) {
            return $payment->created_at->timestamp + $expiresIn <= time();
        }

        return false;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function qrisResult(bool $ok, string $message): array
    {
        return ['ok' => $ok, 'message' => $message];
    }

    /**
     * @return array{ok: bool, status: string, paid: bool, message: string}
     */
    private function qrisStatusResult(bool $ok, string $status, bool $paid, string $message): array
    {
        return [
            'ok' => $ok,
            'status' => $status,
            'paid' => $paid,
            'message' => $message,
        ];
    }

    /**
     * Auto-debet perpanjangan memakai metode pembayaran tersimpan.
     *
     * @return array{ok: bool, message: string}
     */
    public function charge(StorePaymentMethod $method, StoreOrder $order): array
    {
        $gateway = strtolower(trim((string) ($method->gateway ?: $order->gateway)));
        $token = trim((string) $method->token);

        return match ($gateway) {
            'stripe' => $this->chargeStripe($token, $order),
            'xendit' => $this->chargeXendit($token, $order),
            'midtrans' => $this->chargeResult(false, 'Auto-debet Midtrans belum didukung; pesanan perpanjangan dibuat menunggu pembayaran.'),
            'qris' => $this->chargeResult(false, 'QRIS tidak dapat disimpan untuk auto-debet. Silakan bayar pesanan perpanjangan.'),
            default => $this->chargeResult(false, 'Perpanjangan manual menunggu pembayaran.'),
        };
    }

    /**
     * Stripe Payment Intents dengan konfirmasi langsung.
     */
    private function chargeStripe(string $token, StoreOrder $order): array
    {
        $secret = config('services.fazz_gateways.stripe_secret_key');

        if (!is_string($secret) || trim($secret) === '') {
            return $this->chargeResult(false, 'Pembayaran otomatis Stripe belum dikonfigurasi.');
        }

        if (!preg_match('/^(pm_|tok_)/', $token)) {
            return $this->chargeResult(false, 'Metode pembayaran Stripe tidak valid.');
        }

        try {
            $response = Http::withToken($secret)
                ->asForm()
                ->timeout(30)
                ->post('https://api.stripe.com/v1/payment_intents', [
                    'amount' => (int) round((float) $order->total * 100),
                    'currency' => strtolower((string) ($order->currency ?: 'IDR')),
                    'payment_method' => $token,
                    'confirm' => true,
                    'metadata[order_reference]' => $order->reference,
                    'description' => sprintf('Perpanjangan pesanan %s', $order->reference),
                ]);

            if (!$response->successful()) {
                // Hanya status HTTP yang dicatat; body dapat memuat data sensitif.
                Log::warning('Auto-debet Stripe ditolak.', [
                    'gateway' => 'stripe',
                    'status' => $response->status(),
                    'order_id' => $order->id,
                ]);

                return $this->chargeResult(false, 'Pembayaran otomatis Stripe ditolak. Silakan bayar manual.');
            }

            $data = $response->json();
            $status = strtolower((string) (is_array($data) ? ($data['status'] ?? '') : ''));

            if (!in_array($status, ['succeeded', 'requires_capture'], true)) {
                Log::warning('Auto-debet Stripe belum selesai.', [
                    'gateway' => 'stripe',
                    'status' => $status,
                    'order_id' => $order->id,
                ]);

                return $this->chargeResult(false, 'Pembayaran Stripe belum selesai dan masih menunggu.');
            }

            $reference = is_array($data) && isset($data['id']) ? (string) $data['id'] : $order->reference;
            $this->markPaid($order, 'stripe', $reference, ['auto' => true]);

            return $this->chargeResult(true, 'Pembayaran otomatis Stripe berhasil.');
        } catch (Throwable $exception) {
            Log::warning('Auto-debet Stripe gagal.', [
                'gateway' => 'stripe',
                'order_id' => $order->id,
                'error' => get_class($exception),
            ]);

            return $this->chargeResult(false, 'Pembayaran otomatis Stripe gagal. Silakan coba lagi nanti.');
        }
    }

    /**
     * Xendit charge dengan token kartu tersimpan.
     */
    private function chargeXendit(string $token, StoreOrder $order): array
    {
        $secret = config('services.fazz_gateways.xendit_secret_key');

        if (!is_string($secret) || trim($secret) === '') {
            return $this->chargeResult(false, 'Pembayaran otomatis Xendit belum dikonfigurasi.');
        }

        if ($token === '') {
            return $this->chargeResult(false, 'Metode pembayaran Xendit tidak valid.');
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Basic ' . base64_encode($secret . ':'),
            ])->asForm()
                ->timeout(30)
                ->post('https://api.xendit.co/charges', [
                    'external_id' => $order->reference,
                    'amount' => (int) (float) $order->total,
                    'currency' => 'IDR',
                    'payment_method_id' => $token,
                ]);

            if (!$response->successful()) {
                Log::warning('Auto-debet Xendit ditolak.', [
                    'gateway' => 'xendit',
                    'status' => $response->status(),
                    'order_id' => $order->id,
                ]);

                return $this->chargeResult(false, 'Pembayaran otomatis Xendit ditolak. Silakan bayar manual.');
            }

            $data = $response->json();
            $status = strtoupper((string) (is_array($data) ? ($data['status'] ?? '') : ''));

            if ($status !== 'PAID') {
                Log::info('Auto-debet Xendit masih menunggu.', [
                    'gateway' => 'xendit',
                    'status' => $status,
                    'order_id' => $order->id,
                ]);

                return $this->chargeResult(false, 'Pembayaran sedang diproses.');
            }

            $reference = is_array($data) && isset($data['id']) ? (string) $data['id'] : $order->reference;
            $this->markPaid($order, 'xendit', $reference, ['auto' => true]);

            return $this->chargeResult(true, 'Pembayaran otomatis Xendit berhasil.');
        } catch (Throwable $exception) {
            Log::warning('Auto-debet Xendit gagal.', [
                'gateway' => 'xendit',
                'order_id' => $order->id,
                'error' => get_class($exception),
            ]);

            return $this->chargeResult(false, 'Pembayaran otomatis Xendit gagal. Silakan coba lagi nanti.');
        }
    }

    /**
     * Hasil auto-debet tanpa data gateway yang sensitif.
     */
    private function chargeResult(bool $ok, string $message): array
    {
        return [
            'ok' => $ok,
            'message' => $message,
        ];
    }

    /**
     * Midtrans: signature_key = sha1(order_id + status_code + gross_amount + server key).
     */
    private function verifyMidtrans(Request $request): array
    {
        $payload = $this->payload($request);
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');
        $serverKey = config('services.fazz_gateways.midtrans_server_key');

        if (!is_string($serverKey) || $serverKey === '') {
            $this->logInvalid('midtrans', null);

            return $this->verification(false, 'ignored', null, 'Kunci Midtrans belum dikonfigurasi.', null, $payload);
        }

        $expected = sha1($orderId . $statusCode . $grossAmount . $serverKey);
        if (!hash_equals($expected, $signature)) {
            $this->logInvalid('midtrans', null);

            return $this->verification(false, 'ignored', null, 'Tanda tangan webhook Midtrans tidak valid.', null, $payload);
        }

        $order = $this->findOrder($orderId);
        if ($order === null) {
            return $this->verification(false, 'ignored', null, 'Pesanan tidak ditemukan.', $orderId, $payload);
        }

        $transactionStatus = strtolower((string) ($payload['transaction_status'] ?? ''));

        if (in_array($transactionStatus, ['settlement', 'capture'], true)) {
            return $this->verification(true, 'paid', $order->id, 'Pembayaran berhasil diverifikasi.', $orderId, $payload);
        }

        if (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
            return $this->verification(true, 'failed', $order->id, 'Pembayaran gagal atau dibatalkan.', $orderId, $payload);
        }

        return $this->verification(true, 'ignored', $order->id, 'Status pembayaran belum selesai, diabaikan.', $orderId, $payload);
    }

    /**
     * Xendit: token callback dikirim pada header x-callback-token.
     */
    private function verifyXendit(Request $request): array
    {
        $payload = $this->payload($request);
        $token = (string) ($request->header('x-callback-token') ?? '');
        $callbackToken = config('services.fazz_gateways.xendit_callback_token');

        if (!is_string($callbackToken) || $callbackToken === '') {
            $this->logInvalid('xendit', null);

            return $this->verification(false, 'ignored', null, 'Token callback Xendit belum dikonfigurasi.', null, $payload);
        }

        if (!hash_equals($callbackToken, $token)) {
            $this->logInvalid('xendit', null);

            return $this->verification(false, 'ignored', null, 'Token callback Xendit tidak valid.', null, $payload);
        }

        $reference = (string) ($payload['external_id'] ?? '');
        $order = $this->findOrder($reference);
        if ($order === null) {
            return $this->verification(false, 'ignored', null, 'Pesanan tidak ditemukan.', $reference, $payload);
        }

        $status = strtoupper((string) ($payload['status'] ?? ''));

        if ($status === 'PAID') {
            return $this->verification(true, 'paid', $order->id, 'Pembayaran berhasil diverifikasi.', $reference, $payload);
        }

        if (in_array($status, ['EXPIRED', 'FAILED'], true)) {
            return $this->verification(true, 'failed', $order->id, 'Pembayaran gagal atau kedaluwarsa.', $reference, $payload);
        }

        return $this->verification(true, 'ignored', $order->id, 'Status pembayaran belum selesai, diabaikan.', $reference, $payload);
    }

    /**
     * Stripe: tanda tangan HMAC SHA-256 atas "<timestamp>.<raw body>".
     */
    private function verifyStripe(Request $request): array
    {
        $payload = $this->payload($request);
        $header = (string) ($request->header('Stripe-Signature') ?? '');
        $parts = [];

        foreach (explode(',', $header) as $segment) {
            $pair = explode('=', trim($segment), 2);
            if (count($pair) === 2) {
                $parts[$pair[0]][] = $pair[1];
            }
        }

        $timestamp = $parts['t'][0] ?? '';
        $signature = $parts['v1'][0] ?? '';
        $webhookSecret = config('services.fazz_gateways.stripe_webhook_secret');

        if (!is_string($webhookSecret) || $webhookSecret === '') {
            $this->logInvalid('stripe', null);

            return $this->verification(false, 'ignored', null, 'Rahasia webhook Stripe belum dikonfigurasi.', null, $payload);
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $request->getContent(), $webhookSecret);
        if (!hash_equals($expected, (string) $signature)) {
            $this->logInvalid('stripe', null);

            return $this->verification(false, 'ignored', null, 'Tanda tangan webhook Stripe tidak valid.', null, $payload);
        }

        $type = (string) ($payload['type'] ?? '');
        $reference = Arr::get($payload, 'data.object.metadata.order_reference')
            ?? Arr::get($payload, 'data.object.client_reference_id')
            ?? Arr::get($payload, 'client_reference_id')
            ?? Arr::get($payload, 'metadata.order_reference');

        $order = $this->findOrder(is_string($reference) ? $reference : null);
        if ($order === null) {
            return $this->verification(false, 'ignored', null, 'Pesanan tidak ditemukan.', null, $payload);
        }

        if (in_array($type, ['checkout.session.completed', 'payment_intent.succeeded'], true)) {
            return $this->verification(true, 'paid', $order->id, 'Pembayaran berhasil diverifikasi.', (string) $reference, $payload);
        }

        return $this->verification(true, 'ignored', $order->id, 'Peristiwa Stripe tidak perlu diproses.', (string) $reference, $payload);
    }

    /**
     * Ambil isi webhook dari body JSON maupun form encoded.
     */
    private function payload(Request $request): array
    {
        return array_merge($request->all(), $request->json()->all());
    }

    /**
     * Cari pesanan berdasarkan referensi gateway.
     */
    private function findOrder(?string $reference): ?StoreOrder
    {
        if ($reference === null || trim($reference) === '') {
            return null;
        }

        return StoreOrder::query()->where('reference', $reference)->first();
    }

    /**
     * Log penolakan tanpa menyertakan secret atau isi webhook.
     */
    private function logInvalid(string $gateway, ?int $orderId): void
    {
        Log::warning('Webhook pembayaran ditolak.', [
            'gateway' => $gateway,
            'status' => 'ignored',
            'order_id' => $orderId,
        ]);
    }

    private function verification(bool $ok, string $status, ?int $orderId, string $message, ?string $reference, array $payload): array
    {
        return [
            'ok' => $ok,
            'status' => $status,
            'order_id' => $orderId,
            'message' => $message,
            'reference' => $reference,
            'payload' => $payload,
        ];
    }

    /**
     * @return array{ok: bool, status: 'paid'|'ignored'|'failed', order_id: int|null, message: string}
     */
    private function result(bool $ok, string $status, ?int $orderId, string $message): array
    {
        return [
            'ok' => $ok,
            'status' => $status,
            'order_id' => $orderId,
            'message' => $message,
        ];
    }

    /**
     * @return list<string>
     */
    private function paidStatuses(): array
    {
        return [
            StoreOrder::STATUS_PAID,
            StoreOrder::STATUS_PROCESSING,
            StoreOrder::STATUS_PROVISIONED,
        ];
    }
}
