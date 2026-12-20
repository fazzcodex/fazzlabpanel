<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Harga dasar resource server
    |--------------------------------------------------------------------------
    |
    | Harga dihitung dari CPU (per 1%), RAM (per 1 MB), dan disk (per 1 MB).
    | Nilai akhir dibulatkan ke atas ke kelipatan "round_to" dan tidak boleh
    | lebih rendah dari "minimum_price". Semua nilai memakai mata uang toko.
    |
    */
    'rates' => [
        'cpu_per_percent' => (float) env('SERVER_PRICE_CPU', 20),
        'memory_per_mb' => (float) env('SERVER_PRICE_MEMORY', 2),
        'disk_per_mb' => (float) env('SERVER_PRICE_DISK', 0.1),
    ],

    'minimum_price' => (float) env('SERVER_PRICE_MINIMUM', 5000),
    'round_to' => (float) env('SERVER_PRICE_ROUND', 500),
    'duration_days' => (int) env('SERVER_PRICE_DURATION', 30),

    /*
    |--------------------------------------------------------------------------
    | Batas spesifikasi
    |--------------------------------------------------------------------------
    |
    | Batas ini mencegah pesanan dengan resource tidak masuk akal, misalnya
    | CPU 0% atau RAM 1 MB yang tetap mendapat harga minimum.
    |
    */
    'limits' => [
        'cpu' => ['min' => 50, 'max' => 1600],
        'memory' => ['min' => 512, 'max' => 16384],
        'disk' => ['min' => 1024, 'max' => 102400],
        'swap' => ['min' => -1, 'max' => 16384],
        'io' => ['min' => 10, 'max' => 1000],
    ],

    /*
    |--------------------------------------------------------------------------
    | Kelas harga egg
    |--------------------------------------------------------------------------
    |
    | Egg VPS sengaja lebih mahal karena memberi akses lingkungan sistem yang
    | lebih bebas (VPS Debian, KVM, dan sejenisnya). Deteksi dilakukan
    | lewat nest, id nest, atau kata kunci pada nama egg.
    |
    */
    'tiers' => [
        'general' => [
            'label' => 'Umum',
            'multiplier' => (float) env('SERVER_PRICE_GENERAL_MULTIPLIER', 1.0),
        ],
        'vps' => [
            'label' => 'VPS',
            'multiplier' => (float) env('SERVER_PRICE_VPS_MULTIPLIER', 1.75),
        ],
    ],

    'vps_nest_ids' => array_values(array_filter(array_map(
        'intval',
        explode(',', (string) env('SERVER_PRICE_VPS_NEST_IDS', '8'))
    ))),

    'vps_nest_keywords' => ['vps', 'virtual private', 'kvm', 'lxc'],

    'vps_egg_keywords' => ['vps', 'kvm', 'lxc', 'docker'],
];
