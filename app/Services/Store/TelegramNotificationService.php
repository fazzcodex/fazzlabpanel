<?php

namespace Pterodactyl\Services\Store;

use Throwable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\StoreNotificationLog;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\User;

/**
 * Notifikasi owner lewat Telegram. Token dan chat ID tidak pernah dicatat.
 */
class TelegramNotificationService
{
    /**
     * Kirim pesan dan catat hasilnya. Kegagalan tidak melempar exception.
     */
    public function send(string $event, string $message, ?int $userId = null, ?int $orderId = null): bool
    {
        $chatIds = $this->ownerChatIds();

        if ($chatIds === []) {
            $this->record($event, 'skipped', $userId, $orderId, null);

            return false;
        }

        $sent = false;
        foreach ($chatIds as $chatId) {
            if ($this->sendToChat($chatId, $event, $message, $userId, $orderId)) {
                $sent = true;
            }
        }

        return $sent;
    }

    /**
     * Semua Chat ID owner panel, dipisah koma. Fallback ke .env bila belum diatur admin.
     */
    public function ownerChatIds(): array
    {
        $configured = $this->setting('telegram_owner_chat_ids');
        $raw = is_string($configured) && trim($configured) !== ''
            ? $configured
            : (string) env('TELEGRAM_CHAT_ID', '');

        $ids = array_filter(array_map('trim', preg_split('/[\s,;]+/', $raw) ?: []), static function ($value) {
            return $value !== '';
        });

        return array_values(array_unique($ids));
    }

    /**
     * Balas perintah bot ke chat yang bersangkutan. Teks dienkripsi URL aman oleh helper e().
     */
    public function reply(string $chatId, string $message, ?int $userId = null): bool
    {
        return $this->sendToChat($chatId, 'telegram.command', $message, $userId);
    }

    /**
     * Rahasia webhook untuk memverifikasi Update dari Telegram. Bisa diisi admin atau .env.
     */
    public function webhookSecret(): ?string
    {
        $configured = $this->setting('telegram_webhook_secret');
        $secret = is_string($configured) && trim($configured) !== ''
            ? $configured
            : env('TELEGRAM_WEBHOOK_SECRET');

        return is_string($secret) && trim($secret) !== '' ? trim($secret) : null;
    }

    /**
     * Daftarkan URL webhook ke Telegram. Token tidak pernah dicatat atau dikembalikan.
     */
    public function setWebhook(string $url, ?string $secret = null): bool
    {
        $token = $this->token();
        if ($token === null || trim($url) === '') {
            return false;
        }

        $payload = ['url' => trim($url)];
        $secret ??= $this->webhookSecret();
        if ($secret !== null && $secret !== '') {
            $payload['secret_token'] = $secret;
        }

        try {
            $response = Http::timeout(20)->post('https://api.telegram.org/bot' . $token . '/setWebhook', $payload);

            return $response->successful();
        } catch (Throwable) {
            Log::warning('Pendaftaran webhook Telegram gagal.', ['status' => 'failed']);

            return false;
        }
    }

    /**
     * Kirim pesan ke chat tertentu. Dipakai untuk notifikasi per pelanggan.
     */
    public function sendToChat(
        string $chatId,
        string $event,
        string $message,
        ?int $userId = null,
        ?int $orderId = null
    ): bool {
        $token = $this->token();
        $chatId = trim($chatId);

        if ($token === null || $chatId === '') {
            $this->record($event, 'skipped', $userId, $orderId, null);

            return false;
        }

        try {
            $response = Http::timeout(15)->post('https://api.telegram.org/bot' . $token . '/sendMessage', [
                'chat_id' => $chatId,
                'text' => e($message),
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ]);

            return $this->result($response, $event, $userId, $orderId);
        } catch (Throwable) {
            $this->record($event, 'failed', $userId, $orderId, null);
            Log::warning('Notifikasi Telegram gagal.', ['event' => $event, 'status' => 'failed']);

            return false;
        }
    }

    /**
     * Kirim berkas backup ke chat Telegram. Token tidak pernah dicatat atau ditampilkan.
     */
    public function sendDocument(
        string $chatId,
        string $event,
        string $path,
        string $filename,
        string $caption,
        ?int $userId = null,
        ?int $orderId = null
    ): bool {
        $token = $this->token();
        $chatId = trim($chatId);

        if ($token === null || $chatId === '' || !is_file($path)) {
            $this->record($event, 'skipped', $userId, $orderId, null);

            return false;
        }

        try {
            $response = Http::timeout(120)
                ->attach('document', fopen($path, 'rb'), $filename)
                ->post('https://api.telegram.org/bot' . $token . '/sendDocument', [
                    'chat_id' => $chatId,
                    'caption' => mb_substr(e($caption), 0, 900),
                    'parse_mode' => 'HTML',
                ]);

            return $this->result($response, $event, $userId, $orderId);
        } catch (Throwable) {
            $this->record($event, 'failed', $userId, $orderId, null);
            Log::warning('Pengiriman berkas Telegram gagal.', ['event' => $event, 'status' => 'failed']);

            return false;
        }
    }

    /**
     * Chat ID pelanggan bila sudah diatur, jika tidak pakai chat owner.
     */
    public function resolveChatId(?int $userId): ?string
    {
        if ($userId !== null) {
            $user = User::query()->find($userId);
            $chat = $user?->telegram_chat_id;
            if (is_string($chat) && trim($chat) !== '') {
                return trim($chat);
            }
        }

        $owners = $this->ownerChatIds();

        return $owners[0] ?? null;
    }

    /**
     * Token dari pengaturan admin; .env dipakai bila belum diatur.
     */
    private function token(): ?string
    {
        $configured = $this->setting('telegram_bot_token');
        $token = is_string($configured) && trim($configured) !== ''
            ? $configured
            : env('TELEGRAM_BOT_TOKEN');

        return is_string($token) && trim($token) !== '' ? trim($token) : null;
    }

    /**
     * Ambil nilai pengaturan toko tanpa mengganggu alur bila tabel belum tersedia.
     */
    private function setting(string $key): mixed
    {
        try {
            return StoreSetting::value($key);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Catat hasil tanpa pernah menyimpan isi dokumen maupun token.
     */
    private function result($response, string $event, ?int $userId, ?int $orderId): bool
    {
        if ($response->successful()) {
            $this->record($event, 'sent', $userId, $orderId, null);

            return true;
        }

        $statusCode = (string) $response->status();
        $this->record($event, 'failed', $userId, $orderId, $statusCode);
        Log::warning('Notifikasi Telegram gagal.', [
            'event' => $event,
            'status' => 'failed',
            'http_status' => $statusCode,
        ]);

        return false;
    }

    /**
     * Pesanan lunas melalui gateway pembayaran.
     */
    public function orderPaid(StoreOrder $order): void
    {
        $this->send(
            'order_paid',
            sprintf(
                'Pesanan %s lunas — %s %s. Gateway: %s.',
                $order->reference,
                (string) $order->total,
                (string) $order->currency,
                (string) $order->gateway
            ),
            $this->userId($order),
            (int) $order->id
        );

        $this->notifyCustomer(
            $order,
            'order_paid',
            'Pembayaran FazzLab diterima',
            sprintf(
                "Halo,\n\nPembayaran pesanan %s sebesar %s %s sudah kami terima.\nServer akan segera disiapkan.\n\nTerima kasih,\nFazzLab",
                $order->reference,
                (string) $order->total,
                (string) $order->currency
            )
        );
    }

    /**
     * Server hasil provisioning sudah aktif.
     */
    public function serverActive(StoreOrder $order, ?Server $server = null): void
    {
        $name = $server instanceof Server ? (string) $server->name : (string) $order->reference;

        $this->send(
            'server_active',
            sprintf('Server "%s" aktif. Subdomain dibuat otomatis. Pesanan %s.', $name, $order->reference),
            $this->userId($order),
            (int) $order->id
        );

        $this->notifyCustomer(
            $order,
            'server_active',
            'Server FazzLab sudah aktif',
            sprintf(
                "Halo,\n\nServer \"%s\" sudah aktif dan siap dipakai.\nBuka panel: https://pnl.fazzlab.cloud\n\nPesanan: %s\n\nTerima kasih,\nFazzLab",
                $name,
                $order->reference
            )
        );
    }

    /**
     * Trial 24 jam untuk pelanggan dimulai.
     */
    public function trialStarted(StoreOrder $order): void
    {
        $user = $order->user;
        $username = $user && isset($user->username) ? (string) $user->username : 'pelanggan';

        $this->send(
            'trial_started',
            sprintf('Trial 24 jam dimulai untuk %s. Pesanan %s.', $username, $order->reference),
            $this->userId($order),
            (int) $order->id
        );

        $this->notifyCustomer(
            $order,
            'trial_started',
            'Trial FazzLab 24 jam dimulai',
            sprintf(
                "Halo %s,\n\nTrial 24 jam kamu sudah dimulai.\nBuka panel: https://pnl.fazzlab.cloud\nPesanan: %s\n\nTerima kasih,\nFazzLab",
                $username,
                $order->reference
            )
        );
    }

    /**
     * Auto-renew gagal; dipanggil oleh layanan langganan.
     */
    public function renewalFailed(StoreOrder $order, string $reason): void
    {
        $reason = trim(preg_replace('/\s+/', ' ', $reason) ?? $reason);
        if (mb_strlen($reason) > 200) {
            $reason = mb_substr($reason, 0, 200);
        }

        $this->send(
            'renewal_failed',
            sprintf('Auto-renew gagal untuk %s: %s.', $order->reference, $reason),
            $this->userId($order),
            (int) $order->id
        );

        $this->notifyCustomer(
            $order,
            'renewal_failed',
            'Perpanjangan otomatis FazzLab gagal',
            sprintf(
                "Halo,\n\nPerpanjangan otomatis pesanan %s gagal: %s.\nSilakan perpanjang manual di https://pnl.fazzlab.cloud/orders agar server tetap aktif.\n\nFazzLab",
                $order->reference,
                $reason
            )
        );
    }

    /**
     * Pengingat masa aktif sebelum server habis.
     */
    public function renewalReminder(StoreOrder $order, ?StoreOrder $renewal = null): void
    {
        $date = $order->expires_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-';
        $reference = $renewal instanceof StoreOrder ? (string) $renewal->reference : (string) $order->reference;

        $this->send(
            'renewal_reminder',
            sprintf('Pesanan %s akan habis pada %s. Pesanan perpanjangan: %s.', $order->reference, $date, $reference),
            $this->userId($order),
            (int) $order->id
        );

        $this->notifyCustomer(
            $order,
            'renewal_reminder',
            'Masa aktif server FazzLab segera habis',
            sprintf(
                "Halo,\n\nMasa aktif server untuk pesanan %s berakhir pada %s.\nPesanan perpanjangan %s sudah kami siapkan.\nBayar atau aktifkan perpanjangan di https://pnl.fazzlab.cloud/orders agar server tidak ditangguhkan.\n\nFazzLab",
                $order->reference,
                $date,
                $reference
            )
        );
    }

    /**
     * Masa aktif server habis; dipanggil oleh layanan langganan.
     */
    public function serverExpired(StoreOrder $order): void
    {
        $this->send(
            'server_expired',
            sprintf('Masa aktif server pesanan %s habis.', $order->reference),
            $this->userId($order),
            (int) $order->id
        );

        $this->notifyCustomer(
            $order,
            'server_expired',
            'Masa aktif server FazzLab habis',
            sprintf(
                "Halo,\n\nMasa aktif server untuk pesanan %s sudah habis dan server ditangguhkan sementara.\nPerpanjang di https://pnl.fazzlab.cloud/orders untuk mengaktifkan kembali.\n\nFazzLab",
                $order->reference
            )
        );
    }

    /**
     * Kirim salinan notifikasi ke email/WhatsApp pelanggan.
     */
    private function notifyCustomer(StoreOrder $order, string $event, string $subject, string $message): void
    {
        try {
            app(CustomerNotificationService::class)->notify($order, $event, $subject, $message);
        } catch (Throwable) {
            // Kanal pelanggan tidak boleh menggagalkan notifikasi owner.
        }
    }

    /**
     * Id pemilik pesanan bila tersedia.
     */
    private function userId(StoreOrder $order): ?int
    {
        return $order->user_id !== null ? (int) $order->user_id : null;
    }

    /**
     * Simpan catatan pengiriman tanpa secret maupun isi pesan sensitif.
     */
    private function record(string $event, string $status, ?int $userId, ?int $orderId, ?string $message): void
    {
        try {
            StoreNotificationLog::query()->create([
                'event' => $event,
                'user_id' => $userId,
                'order_id' => $orderId,
                'status' => $status,
                'message' => $message,
            ]);
        } catch (Throwable) {
            // Tabel belum tersedia; pengiriman notifikasi tidak boleh mengganggu alur utama.
        }
    }
}
