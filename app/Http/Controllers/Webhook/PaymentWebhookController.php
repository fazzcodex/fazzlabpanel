<?php

namespace Pterodactyl\Http\Controllers\Webhook;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Store\PaymentGatewayService;

class PaymentWebhookController extends Controller
{
    /**
     * PaymentWebhookController constructor.
     */
    public function __construct(private PaymentGatewayService $gatewayService)
    {
    }

    /**
     * Terima notifikasi pembayaran dari gateway (CSRF dinonaktifkan pada rute).
     */
    public function __invoke(string $gateway, Request $request): JsonResponse
    {
        $result = $this->gatewayService->verifyAndProcess($gateway, $request);

        if (!$result['ok']) {
            // Jangan pernah mencatat secret atau isi webhook mentah.
            Log::warning('Webhook pembayaran gagal diverifikasi.', [
                'gateway' => $gateway,
                'status' => $result['status'],
                'order_id' => $result['order_id'],
            ]);
        }

        return response()->json([
            'ok' => $result['ok'],
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['ok'] ? 200 : 401);
    }
}
