<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Akses SSH VPS (Arsip)
    |--------------------------------------------------------------------------
    |
    | Fitur SSH VPS diarsipkan. Akses server dilakukan lewat Konsol web panel.
    | Biarkan false. Jika suatu saat diaktifkan lagi, route, UI, variabel egg,
    | dan sshd di image VPS juga harus dipulihkan.
    |
    */

    'ssh_enabled' => (bool) env('FAZZLAB_SSH_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Web Terminal per Server
    |--------------------------------------------------------------------------
    |
    | Terminal browser berbasis Konsol Wings. Setiap server punya password
    | sendiri dan hostname sendiri, mis. server-490c2230.fazzlab.cloud.
    | Tidak memakai SSH dan tidak membutuhkan port inbound.
    |
    */

    'terminal_enabled' => (bool) env('FAZZLAB_TERMINAL_ENABLED', true),

    // Domain induk hostname terminal. Hostname menjadi
    // server-<uuid-pendek>.<terminal_domain>, mis. server-490c2230.fazzlab.cloud.
    'terminal_domain' => env('FAZZLAB_TERMINAL_DOMAIN', env('PTERODACTYL_SUBDOMAIN_DOMAIN', 'fazzlab.cloud')),

    'terminal_session_minutes' => (int) env('FAZZLAB_TERMINAL_SESSION_MINUTES', 720),

    /*
    |--------------------------------------------------------------------------
    | Alamat Host SSH
    |--------------------------------------------------------------------------
    |
    | Alamat yang ditampilkan ke pelanggan untuk koneksi SSH ke server VPS.
    | Pada instalasi yang memakai Cloudflare Tunnel tanpa inbound langsung,
    | isi dengan IP publik node atau hostname khusus SSH (DNS-only).
    | Kosongkan untuk memakai FQDN node.
    |
    */

    'ssh_host' => env('FAZZLAB_SSH_HOST'),

    /*
    |--------------------------------------------------------------------------
    | Alamat Host SSH untuk Admin
    |--------------------------------------------------------------------------
    |
    | Alamat alternatif yang hanya ditampilkan ke administrator panel. Berguna
    | saat node tidak memiliki inbound publik tetapi bisa dijangkau lewat
    | Tailscale/VPN. Pemilik server biasa tetap melihat `ssh_host`.
    |
    */

    'ssh_admin_host' => env('FAZZLAB_SSH_ADMIN_HOST'),

    /*
    |--------------------------------------------------------------------------
    | Host SSH Jaringan Privat
    |--------------------------------------------------------------------------
    |
    | Tandai true bila host SSH mengarah ke alamat privat (mis. Tailscale/VPN).
    | UI akan menampilkan peringatan bahwa koneksi hanya berlaku dari jaringan
    | tersebut.
    |
    */

    'ssh_private' => (bool) env('FAZZLAB_SSH_PRIVATE', false),

    /*
    |--------------------------------------------------------------------------
    | User SSH Container
    |--------------------------------------------------------------------------
    |
    | User di dalam image VPS FazzLab. Samakan dengan user yang dibuat oleh
    | scripts/build-fazzlab-vps-images.sh.
    |
    */

    'ssh_user' => env('FAZZLAB_SSH_USER', 'container'),
];
