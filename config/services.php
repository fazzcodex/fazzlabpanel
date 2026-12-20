<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | FazzLab Payment
    |--------------------------------------------------------------------------
    |
    | Gateway QRIS diakses lewat worker Vercel. Kredensial dibaca lewat config
    | agar tetap tersedia saat `config:cache` aktif.
    |
    */
    'fazz_payment' => [
        'base_url' => env('PAYMENT_BASE_URL'),
        'api_key' => env('PAYMENT_API_KEY'),
    ],

    'fazz_gateways' => [
        'midtrans_server_key' => env('MIDTRANS_SERVER_KEY'),
        'xendit_callback_token' => env('XENDIT_CALLBACK_TOKEN'),
        'xendit_secret_key' => env('XENDIT_SECRET_KEY'),
        'stripe_secret_key' => env('STRIPE_SECRET_KEY'),
        'stripe_webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cloudflare Turnstile
    |--------------------------------------------------------------------------
    |
    | Dipakai pada formulir publik (daftar, kirim ulang verifikasi, langganan
    | status, dan tiket). Jika secret kosong, middleware dilewati agar panel
    | tetap bisa dipakai sebelum kunci diisi.
    |
    */
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WhatsApp (Fonnte)
    |--------------------------------------------------------------------------
    |
    | Token hanya dipakai server-side. Notifikasi WhatsApp baru aktif bila
    | token tersedia dan pelanggan menyimpan nomor di halaman Tagihan.
    |
    */
    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
    ],
];
