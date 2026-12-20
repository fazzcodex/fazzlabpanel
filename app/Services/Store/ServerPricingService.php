<?php

namespace Pterodactyl\Services\Store;

use Throwable;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Models\StoreSetting;

/**
 * Menghitung harga server dari spesifikasi resource dan kelas egg.
 *
 * Harga dasar memakai tarif CPU, RAM, dan disk. Egg VPS mendapat pengali
 * khusus sehingga selalu lebih mahal dari egg umum pada spesifikasi yang sama.
 * Nilai di database (Admin → Toko → Pengaturan) menimpa nilai config/.env.
 */
class ServerPricingService
{
    /**
     * Cache pengaturan toko per instance agar tidak query berulang.
     *
     * @var array<string, mixed>|null
     */
    private ?array $settingValues = null;

    /**
     * Hitung kutipan harga untuk satu egg dan spesifikasi.
     *
     * @param array{cpu?: int, memory?: int, disk?: int} $spec
     * @return array<string, mixed>
     */
    public function quote(Egg $egg, array $spec, ?int $durationDays = null): array
    {
        $cpu = max(0, (int) ($spec['cpu'] ?? 0));
        $memory = max(0, (int) ($spec['memory'] ?? 0));
        $disk = max(0, (int) ($spec['disk'] ?? 0));

        $rates = $this->effectiveRates();
        $cpuRate = (float) $rates['cpu_per_percent'];
        $memoryRate = (float) $rates['memory_per_mb'];
        $diskRate = (float) $rates['disk_per_mb'];

        $breakdown = [
            [
                'label' => 'CPU ' . number_format($cpu, 0, ',', '.') . '%',
                'amount' => round($cpu * $cpuRate, 2),
            ],
            [
                'label' => 'RAM ' . number_format($memory, 0, ',', '.') . ' MB',
                'amount' => round($memory * $memoryRate, 2),
            ],
            [
                'label' => 'Disk ' . number_format($disk, 0, ',', '.') . ' MB',
                'amount' => round($disk * $diskRate, 2),
            ],
        ];

        $base = round(array_sum(array_column($breakdown, 'amount')), 2);
        $tier = $this->tierForEgg($egg);
        $subtotal = round($base * (float) $tier['multiplier'], 2);

        // Minimum ikut diskalakan dengan pengali kelas agar VPS tetap lebih
        // mahal dari egg umum, bahkan pada spesifikasi paling kecil.
        $roundTo = $this->effectiveRoundTo();
        $minimum = ceil(
            ($this->effectiveMinimum() * (float) $tier['multiplier']) / $roundTo
        ) * $roundTo;
        $price = max($minimum, ceil($subtotal / $roundTo) * $roundTo);

        return [
            'tier' => $tier['tier'],
            'tier_label' => $tier['label'],
            'multiplier' => (float) $tier['multiplier'],
            'base_price' => $base,
            'subtotal' => $subtotal,
            'minimum_price' => round($minimum, 2),
            'price' => round($price, 2),
            'duration_days' => max(1, (int) ($durationDays ?? config('server_pricing.duration_days', 30))),
            'breakdown' => $breakdown,
        ];
    }

    /**
     * Harga acuan untuk paket yang sudah tersimpan.
     *
     * @return array<string, mixed>
     */
    public function quoteForPlan(StorePlan $plan): array
    {
        $egg = $plan->egg;
        if (!$egg instanceof Egg) {
            $egg = new Egg(['name' => (string) $plan->name]);
        }

        return $this->quote($egg, [
            'cpu' => (int) $plan->cpu,
            'memory' => (int) $plan->memory,
            'disk' => (int) $plan->disk,
        ], (int) $plan->duration_days);
    }

    /**
     * Tentukan kelas harga sebuah egg.
     *
     * @return array{tier: string, label: string, multiplier: float}
     */
    public function tierForEgg(Egg $egg): array
    {
        $tiers = (array) config('server_pricing.tiers', []);
        $tier = 'general';

        if ($this->isVpsEgg($egg)) {
            $tier = 'vps';
        }

        $definition = (array) ($tiers[$tier] ?? $tiers['general'] ?? []);
        $multipliers = $this->effectiveMultipliers();

        return [
            'tier' => $tier,
            'label' => (string) ($definition['label'] ?? ($tier === 'vps' ? 'VPS' : 'Umum')),
            'multiplier' => (float) ($multipliers[$tier] ?? 1.0),
        ];
    }

    /**
     * Egg dianggap VPS bila nest atau namanya cocok dengan aturan konfigurasi.
     */
    public function isVpsEgg(Egg $egg): bool
    {
        $nestIds = array_map('intval', (array) config('server_pricing.vps_nest_ids', []));
        if (!empty($nestIds) && in_array((int) $egg->nest_id, $nestIds, true)) {
            return true;
        }

        $haystack = strtolower(trim((string) $egg->name));

        foreach ((array) config('server_pricing.vps_egg_keywords', []) as $keyword) {
            $keyword = strtolower(trim((string) $keyword));
            if ($keyword !== '' && str_contains($haystack, $keyword)) {
                return true;
            }
        }

        $nest = $egg->nest;
        $nestName = strtolower(trim((string) ($nest?->name ?? '')));
        foreach ((array) config('server_pricing.vps_nest_keywords', []) as $keyword) {
            $keyword = strtolower(trim((string) $keyword));
            if ($keyword !== '' && str_contains($nestName, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Data untuk kalkulator harga di sisi klien.
     *
     * @param iterable<int, Egg> $eggs
     * @return array<string, mixed>
     */
    public function clientConfig(iterable $eggs = []): array
    {
        $eggTiers = [];

        foreach ($eggs as $egg) {
            $tier = $this->tierForEgg($egg);
            $eggTiers[(int) $egg->id] = [
                'tier' => $tier['tier'],
                'label' => $tier['label'],
                'multiplier' => $tier['multiplier'],
            ];
        }

        $tiers = (array) config('server_pricing.tiers', []);
        $multipliers = $this->effectiveMultipliers();
        foreach (['general', 'vps'] as $key) {
            if (isset($tiers[$key]) && is_array($tiers[$key])) {
                $tiers[$key]['multiplier'] = $multipliers[$key];
            }
        }

        return [
            'rates' => $this->effectiveRates(),
            'tiers' => $tiers,
            'limits' => config('server_pricing.limits', []),
            'minimum_price' => $this->effectiveMinimum(),
            'round_to' => $this->effectiveRoundTo(),
            'duration_days' => (int) config('server_pricing.duration_days', 30),
            'egg_tiers' => $eggTiers,
        ];
    }

    /**
     * Tarif efektif: database menimpa config/.env.
     *
     * @return array{cpu_per_percent: float, memory_per_mb: float, disk_per_mb: float}
     */
    private function effectiveRates(): array
    {
        $config = (array) config('server_pricing.rates', []);

        return [
            'cpu_per_percent' => max(0, $this->number('server_price_cpu', (float) ($config['cpu_per_percent'] ?? 20))),
            'memory_per_mb' => max(0, $this->number('server_price_memory', (float) ($config['memory_per_mb'] ?? 2))),
            'disk_per_mb' => max(0, $this->number('server_price_disk', (float) ($config['disk_per_mb'] ?? 0.1))),
        ];
    }

    private function effectiveMinimum(): float
    {
        return max(0, $this->number(
            'server_price_minimum',
            (float) config('server_pricing.minimum_price', 5000)
        ));
    }

    private function effectiveRoundTo(): float
    {
        return max(1, $this->number(
            'server_price_round',
            (float) config('server_pricing.round_to', 500)
        ));
    }

    /**
     * @return array{general: float, vps: float}
     */
    private function effectiveMultipliers(): array
    {
        $tiers = (array) config('server_pricing.tiers', []);

        return [
            'general' => max(0.1, $this->number(
                'server_price_general_multiplier',
                (float) ($tiers['general']['multiplier'] ?? 1.0)
            )),
            'vps' => max(0.1, $this->number(
                'server_price_vps_multiplier',
                (float) ($tiers['vps']['multiplier'] ?? 1.75)
            )),
        ];
    }

    /**
     * Nilai numerik dari pengaturan toko; null/kosong berarti pakai fallback.
     */
    private function number(string $key, float $fallback): float
    {
        $raw = $this->settings()[$key] ?? null;

        if ($raw === null || $raw === '') {
            return $fallback;
        }

        return is_numeric($raw) ? (float) $raw : $fallback;
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        if ($this->settingValues !== null) {
            return $this->settingValues;
        }

        try {
            $row = StoreSetting::query()->find(1);
            $this->settingValues = $row?->getAttributes() ?? [];
        } catch (Throwable) {
            $this->settingValues = [];
        }

        return $this->settingValues;
    }

    /**
     * Validasi batas spesifikasi. Mengembalikan pesan error pertama atau null.
     *
     * @param array<string, mixed> $spec
     */
    public function validateSpec(array $spec): ?string
    {
        $limits = (array) config('server_pricing.limits', []);
        $labels = [
            'cpu' => 'CPU',
            'memory' => 'RAM',
            'disk' => 'Disk',
            'swap' => 'Swap',
            'io' => 'I/O',
        ];

        foreach ($limits as $key => $range) {
            if (!array_key_exists($key, $spec)) {
                continue;
            }

            $value = (int) $spec[$key];
            $min = (int) ($range['min'] ?? 0);
            $max = (int) ($range['max'] ?? PHP_INT_MAX);

            if ($value < $min) {
                return sprintf('%s minimal %s.', $labels[$key] ?? $key, number_format($min, 0, ',', '.'));
            }

            if ($value > $max) {
                return sprintf('%s maksimal %s.', $labels[$key] ?? $key, number_format($max, 0, ',', '.'));
            }
        }

        return null;
    }
}
