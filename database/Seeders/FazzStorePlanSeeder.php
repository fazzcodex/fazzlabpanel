<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pterodactyl\Models\StorePlan;

/**
 * Paket harga toko FazzLab per egg.
 *
 * Kategori:
 * - GAME & APPLICATION SERVER (egg Node.js by FazzLab, runtime umum).
 * - DEBIAN CONTAINER (egg VPS Debian, lingkungan Linux Debian terisolasi).
 *
 * Aman dijalankan berulang: paket dibuat/diperbarui lewat slug, data lain
 * (pesanan) tidak disentuh.
 */
class FazzStorePlanSeeder extends Seeder
{
    /**
     * Fitur pemasaran yang ditampilkan di kartu harga.
     */
    private const GAME_FEATURES = [
        'Pterodactyl Control Panel',
        'Instant Server Deployment',
        'Console Management',
        'File Manager',
        'SFTP Access',
        'Startup Configuration',
        'Resource Monitoring',
        'Multiple Egg Support',
    ];

    private const DEBIAN_FEATURES = [
        'Debian Linux Environment',
        'Docker Isolation',
        'Console Access',
        'SFTP Access',
        'Node.js & Python Support',
        'Custom Startup Command',
        'Resource Monitoring',
    ];

    public function run(): void
    {
        if (!Schema::hasTable('store_plans')) {
            return;
        }

        $gameEggId = $this->eggIdByName('Node.js by FazzLab') ?? $this->eggIdByName('Node.js 22');
        $vpsEggId = $this->eggIdByName('VPS Debian');

        $baseFeatures = [
            'blueprints' => 1,
            'staging' => 1,
            'secrets' => 1,
            'autoheal' => 1,
            'backup_vault' => 1,
            'status_page' => 1,
            'spend_cap' => 1,
            'migration' => 1,
            'wallet' => 1,
            'referral' => 1,
            'trial' => 1,
            'addons' => 1,
            'auto_renew' => 1,
            'power_schedule' => 1,
            'health_score' => 1,
            'bandwidth' => 1,
            'file_history' => 1,
            'pooling' => 1,
        ];

        $gameDescription = 'Hosting server berkinerja stabil dengan kontrol penuh melalui Pterodactyl Panel. '
            .'Kelola aplikasi, bot, maupun game server dengan mudah melalui dashboard modern. '
            .'Mendukung Node.js, Python, Discord Bot, WhatsApp Bot, Minecraft Server, dan custom Docker image.';
        $debianDescription = 'Linux container berbasis Debian untuk menjalankan berbagai aplikasi dan kebutuhan '
            .'development dengan harga terjangkau. Cocok untuk WhatsApp Bot, Discord Bot, REST API, Node.js, '
            .'Python, dan aplikasi lainnya. Bukan VPS KVM dan tidak menyediakan akses root penuh.';

        // [kategori, nama, slug, cpu %, RAM MB, disk MB, harga]
        $packages = [
            ['game', 'Starter', 'game-starter', 50, 512, 2048, 3000],
            ['game', 'Basic', 'game-basic', 75, 1024, 4096, 5000],
            ['game', 'Standard', 'game-standard', 100, 2048, 8192, 8000],
            ['game', 'Advanced', 'game-advanced', 150, 3072, 12288, 12000],
            ['game', 'Premium', 'game-premium', 200, 4096, 16384, 15000],
            ['game', 'Ultimate', 'game-ultimate', 250, 6144, 25600, 22000],
            ['game', 'Enterprise', 'game-enterprise', 300, 8192, 35840, 30000],
            ['debian', 'Micro', 'debian-micro', 50, 512, 3072, 5000],
            ['debian', 'Starter', 'debian-starter', 75, 1024, 5120, 8000],
            ['debian', 'Basic', 'debian-basic', 100, 2048, 8192, 12000],
            ['debian', 'Standard', 'debian-standard', 150, 3072, 12288, 18000],
            ['debian', 'Pro', 'debian-pro', 200, 4096, 20480, 25000],
        ];

        foreach ($packages as $index => [$category, $name, $slug, $cpu, $memory, $disk, $price]) {
            $isGame = $category === 'game';
            $eggId = $isGame ? $gameEggId : $vpsEggId;

            if ($eggId === null) {
                continue;
            }

            $attributes = [
                'name' => $isGame ? $name : $name.' — Debian',
                'description' => $isGame ? $gameDescription : $debianDescription,
                'egg_id' => $eggId,
                'cpu' => $cpu,
                'memory' => $memory,
                'disk' => $disk,
                'swap' => 0,
                'io' => 500,
                'backups' => 1,
                'databases' => 1,
                'allocations' => 1,
                'duration_days' => 30,
                'price' => $price,
                'sort_order' => 100 + $index,
                'active' => true,
                'features' => array_merge($baseFeatures, [
                    'marketing' => $isGame ? self::GAME_FEATURES : self::DEBIAN_FEATURES,
                    'category' => $isGame ? 'game' : 'debian',
                ]),
            ];

            $existing = StorePlan::query()->where('slug', $slug)->first();
            if ($existing instanceof StorePlan) {
                $existing->fill($attributes)->save();

                continue;
            }

            // Paket lama "nodebasic" identik dengan Basic (1 GB, 75%, 4 GB, Rp5.000);
            // pakai ulang barisnya agar invoice/riwayat lama tetap terhubung, lalu
            // simpan slug lama sebagai alias agar tetap bisa diakses.
            if ($slug === 'game-basic') {
                $legacy = StorePlan::query()->where('slug', 'nodebasic')->first();
                if ($legacy instanceof StorePlan && (int) $legacy->id !== (int) ($existing?->id ?? 0)) {
                    $legacy->fill($attributes)->save();

                    continue;
                }
            }

            StorePlan::query()->create($attributes + ['slug' => $slug]);
        }
    }

    /**
     * Cari id egg berdasarkan nama persis.
     */
    private function eggIdByName(string $name): ?int
    {
        $id = DB::table('eggs')->where('name', $name)->value('id');

        return $id !== null ? (int) $id : null;
    }
}
