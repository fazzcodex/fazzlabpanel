<?php

namespace Pterodactyl\Http\Controllers\Webhook;

use Throwable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Fazz\TelegramBotService;
use Pterodactyl\Services\Store\TelegramNotificationService;

/**
 * Menerima Update dari Telegram Bot API. Token bot tidak pernah dicatat.
 */
class TelegramWebhookController extends Controller
{
    public function __construct(
        private TelegramNotificationService $telegram,
        private TelegramBotService $bot
    ) {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $secret = $this->telegram->webhookSecret();
        if ($secret !== null) {
            $provided = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');
            if (!hash_equals($secret, $provided)) {
                return response()->json(['ok' => false], 403);
            }
        }

        $payload = $request->json()->all();
        if (!is_array($payload) || $payload === []) {
            $payload = $request->all();
        }

        $updateId = $payload['update_id'] ?? null;
        if ($updateId !== null) {
            $key = 'telegram:update:' . (string) $updateId;
            if (!Cache::add($key, true, now()->addMinutes(10))) {
                return response()->json(['ok' => true, 'duplicate' => true]);
            }
        }

        $message = $payload['message'] ?? $payload['edited_message'] ?? null;
        if (is_array($message) && !empty($message['from']['is_bot'])) {
            return response()->json(['ok' => true]);
        }

        try {
            $this->bot->handle($payload);
        } catch (Throwable) {
            // Telegram harus tetap menerima 200 agar tidak mengirim ulang Update.
        }

        return response()->json(['ok' => true]);
    }
}
