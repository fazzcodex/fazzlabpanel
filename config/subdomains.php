<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Auto Subdomains
    |--------------------------------------------------------------------------
    |
    | Setiap server mendapat satu subdomain yang diarahkan ke port allocation
    | utama server melalui Cloudflare Tunnel yang sudah terhubung ke panel.
    | Kredensial Cloudflare hanya dipakai di server, tidak dikirim ke browser.
    |
    */

    'enabled' => env('PTERODACTYL_SUBDOMAINS_ENABLED', true),

    'domain' => env('PTERODACTYL_SUBDOMAIN_DOMAIN', 'fazzlab.cloud'),

    'cloudflare' => [
        'api_token' => env('CLOUDFLARE_API_TOKEN'),
        'account_id' => env('CLOUDFLARE_TUNNEL_ACCOUNT_ID', 'd50e6eb9881376d6a5666c515eea49cf'),
        'tunnel_id' => env('CLOUDFLARE_TUNNEL_ID', 'f23a02b1-369a-443d-ae38-4b3c891ff181'),
        'zone_id' => env('CLOUDFLARE_ZONE_ID'),
    ],
];
