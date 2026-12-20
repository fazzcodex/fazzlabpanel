<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Services\Store\TelegramNotificationService;

class FazzTelegramWebhook extends Command
{
    protected $signature = 'fazz:telegram:webhook {url? : URL webhook; kosongkan untuk memakai APP_URL}';

    protected $description = 'Daftarkan webhook perintah bot Telegram ke FazzLab';

    public function handle(TelegramNotificationService $telegram): int
    {
        $url = (string) ($this->argument('url') ?: rtrim((string) config('app.url'), '/') . '/webhooks/telegram');

        if (!$telegram->setWebhook($url)) {
            $this->error('Gagal mendaftarkan webhook. Periksa token bot dan koneksi ke Telegram.');

            return self::FAILURE;
        }

        $this->info('Webhook Telegram berhasil didaftarkan.');

        return self::SUCCESS;
    }
}
