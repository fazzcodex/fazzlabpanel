<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Nest;
use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;

/**
 * Identitas FazzLab untuk console/CLI.
 *
 * Tidak ada rahasia yang dicetak: token, password, dan kredensial gateway sengaja
 * tidak pernah masuk ke keluaran console maupun log provisioning.
 */
class FazzConsoleService
{
    /** Logo ASCII bergaya neofetch, tanpa warna. */
    private const ART = [
        '  ███████╗ █████╗ ███████╗███████╗██╗      █████╗ ███████╗',
        '  ██╔════╝██╔══██╗██╔════╝██╔════╝██║     ██╔══██╗██╔════╝',
        '  █████╗  ███████║███████╗█████╗  ██║     ███████║███████╗',
        '  ██╔══╝  ██╔══██║╚════██║██╔══╝  ██║     ██╔══██║╚════██║',
        '  ██║     ██║  ██║███████║███████╗███████╗██║  ██║███████║',
        '  ╚═╝     ╚═╝  ╚═╝╚══════╝╚══════╝╚══════╝╚═╝  ╚═╝╚══════╝',
        '  Panel server · dark/orange · dibuat untuk FazzLab',
    ];

    /**
     * Banner lengkap untuk artisan/seed/installer.
     */
    public function art(bool $color = true): string
    {
        $lines = array_map(static fn (string $line): string => '  ' . $line, self::ART);
        $body = implode(PHP_EOL, $lines);

        if (!$color) {
            return $body . PHP_EOL;
        }

        return "\033[1;38;5;208m" . $body . "\033[0m" . PHP_EOL;
    }

    /**
     * Versi satu baris untuk journal/systemd/log provisioning.
     */
    public function compact(bool $color = true): string
    {
        $text = sprintf(
            'FazzLab Panel %s · PHP %s · %s · %s',
            (string) config('app.version', 'dev'),
            PHP_VERSION,
            (string) config('database.default', 'mysql'),
            (string) config('app.url', 'localhost')
        );

        return $color ? "\033[1;38;5;208m▓▒░ " . $text . " ░▒▓\033[0m" : '▓▒░ ' . $text . ' ░▒▓';
    }

    /**
     * Data bergaya neofetch. Aman dipanggil sebelum migrasi: query yang gagal
     * ditampilkan sebagai "n/a" dan tidak menghentikan instalasi.
     *
     * @return array<string,string>
     */
    public function info(): array
    {
        $driver = (string) config('database.default', 'mysql');

        return [
            'Panel' => 'FazzLab ' . (string) config('app.version', 'dev'),
            'Edisi' => 'Fazz Pro · dark/orange',
            'Alamat' => (string) config('app.url', 'localhost'),
            'OS' => php_uname('s') . ' ' . php_uname('r'),
            'PHP' => PHP_VERSION,
            'Database' => $driver . ' (' . (string) config("database.connections.$driver.database", '-') . ')',
            'Redis' => (string) config('database.redis.default.host', '127.0.0.1') . ':' . (string) config('database.redis.default.port', 6379),
            'Cache' => (string) config('cache.default', 'file'),
            'Queue' => (string) config('queue.default', 'sync'),
            'Sesi' => (string) config('session.driver', 'file'),
            'Zona Waktu' => (string) config('app.timezone', 'UTC'),
            'Server' => (string) $this->count(Server::class),
            'Pengguna' => (string) $this->count(User::class),
            'Nest / Egg' => $this->count(Nest::class) . ' / ' . $this->count(Egg::class),
            'Node' => (string) $this->count(Node::class),
            'Beban' => implode(' ', array_map(static fn (float $v): string => number_format($v, 2), $this->load())),
        ];
    }

    /**
     * Skrip small shell yang dipakai pada install script egg. BusyBox ash aman.
     */
    public function installScript(): string
    {
        $lines = ["#!/bin/ash", "printf '\\n'"];

        foreach (self::ART as $line) {
            $lines[] = "printf '%s\\n' '" . str_replace("'", "'\\''", $line) . "'";
        }

        $lines[] = "printf '\\n'";

        return implode(PHP_EOL, $lines) . PHP_EOL;
    }

    private function count(string $model): int|string
    {
        try {
            return $model::query()->count();
        } catch (Throwable) {
            return 'n/a';
        }
    }

    /**
     * @return array<int,float>
     */
    private function load(): array
    {
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : false;

        return $load === false ? [0.0, 0.0, 0.0] : [(float) ($load[0] ?? 0), (float) ($load[1] ?? 0), (float) ($load[2] ?? 0)];
    }
}
