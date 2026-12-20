<?php

namespace Pterodactyl\Services\Store;

use Throwable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Pterodactyl\Models\StoreNotificationLog;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\User;

/**
 * Notifikasi pelanggan lewat email dan WhatsApp.
 *
 * Token WhatsApp dibaca dari services.fonnte.token / FONNTE_TOKEN dan tidak
 * pernah dicatat. Bila kanal belum diaktifkan atau kredensial kosong, pesan
 * dilewati tanpa mengganggu alur pembayaran/provisioning.
 */
class CustomerNotificationService
{
    /**
     * Kirim notifikasi terkait pesanan ke pemiliknya.
     */
    public function notify(StoreOrder $order, string $event, string $subject, string $message): void
    {
        $user = $order->user;

        if (!$user instanceof User) {
            $this->record($event, 'email', 'skipped', null, (int) $order->id);
            $this->record($event, 'whatsapp', 'skipped', null, (int) $order->id);

            return;
        }

        $this->deliver($user, $event, $subject, $message, (int) $order->id);
    }

    /**
     * Kirim notifikasi umum ke pengguna, misalnya peringatan server.
     */
    public function notifyUser(User $user, string $event, string $subject, string $message, ?int $orderId = null): void
    {
        $this->deliver($user, $event, $subject, $message, $orderId);
    }

    private function deliver(User $user, string $event, string $subject, string $message, ?int $orderId): void
    {
        $this->sendEmail($user, $event, $subject, $message, $orderId);
        $this->sendWhatsApp($user, $event, $subject, $message, $orderId);
    }

    private function sendEmail(
        User $user,
        string $event,
        string $subject,
        string $message,
        ?int $orderId
    ): void {
        if (trim((string) $user->email) === '' || !$this->enabled('email_notifications_enabled', true)) {
            $this->record($event, 'email', 'skipped', (int) $user->id, $orderId);

            return;
        }

        try {
            Mail::raw($message, function ($mail) use ($user, $subject) {
                $mail->to($user->email)->subject($subject);
            });

            $this->record($event, 'email', 'sent', (int) $user->id, $orderId);
        } catch (Throwable) {
            $this->record($event, 'email', 'failed', (int) $user->id, $orderId);
            Log::warning('Notifikasi email pelanggan gagal.', [
                'event' => $event,
                'status' => 'failed',
            ]);
        }
    }

    private function sendWhatsApp(
        User $user,
        string $event,
        string $subject,
        string $message,
        ?int $orderId
    ): void {
        $token = trim((string) config('services.fonnte.token'));
        $target = $this->normalizePhone((string) $user->phone);

        if (
            $token === ''
            || $target === null
            || !$this->enabled('whatsapp_notifications_enabled', false)
        ) {
            $this->record($event, 'whatsapp', 'skipped', (int) $user->id, $orderId);

            return;
        }

        try {
            $response = Http::timeout(20)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post('https://api.fonnte.com/send', [
                    'target' => $target,
                    'message' => $subject . "\n\n" . $message,
                ]);

            $this->record(
                $event,
                'whatsapp',
                $response->successful() ? 'sent' : 'failed',
                (int) $user->id,
                $orderId
            );
        } catch (Throwable) {
            $this->record($event, 'whatsapp', 'failed', (int) $user->id, $orderId);
            Log::warning('Notifikasi WhatsApp pelanggan gagal.', [
                'event' => $event,
                'status' => 'failed',
            ]);
        }
    }

    /**
     * Fonnte memakai format 62xxxxxxxxxx.
     */
    private function normalizePhone(string $phone): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return strlen($digits) >= 9 ? $digits : null;
    }

    private function enabled(string $key, bool $default): bool
    {
        try {
            return (bool) StoreSetting::value($key, $default);
        } catch (Throwable) {
            return $default;
        }
    }

    private function record(string $event, string $channel, string $status, ?int $userId, ?int $orderId): void
    {
        try {
            StoreNotificationLog::query()->create([
                'event' => $event,
                'channel' => $channel,
                'user_id' => $userId,
                'order_id' => $orderId,
                'status' => $status,
            ]);
        } catch (Throwable) {
            // Tabel log tidak boleh mengganggu pengiriman utama.
        }
    }
}
