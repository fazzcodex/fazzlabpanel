<?php

namespace Database\Seeders;

use Ramsey\Uuid\Uuid;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Nest;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Pterodactyl\Services\Nests\NestCreationService;
use Pterodactyl\Services\Eggs\Sharing\EggImporterService;
use Pterodactyl\Services\Eggs\Sharing\EggUpdateImporterService;
use Pterodactyl\Services\Fazz\FazzConsoleService;
use Pterodactyl\Services\Fazz\ServerBlueprintService;

/**
 * Egg FazzLab: runtime bahasa populer, VPS Debian, 9router AI, dan OpenClaw.
 */
class FazzEggSeeder extends Seeder
{
    private const AUTHOR = 'fazzlab@fazzlab.cloud';

    public function __construct(
        private NestCreationService $nests,
        private EggImporterService $importer,
        private EggUpdateImporterService $updater,
        private FazzConsoleService $console,
        private ServerBlueprintService $blueprints
    ) {
    }

    public function run(): void
    {
        foreach (explode(PHP_EOL, trim($this->console->art(false))) as $line) {
            $this->command?->line($line);
        }
        $this->command?->line('Menginstal egg FazzLab...');

        $this->importNest('FazzLab Runtime', 'Runtime bahasa pemrograman untuk aplikasi ringan.', $this->runtimeEggs());
        $this->importNest('FazzLab VPS', 'Lingkungan VPS ringan berbasis kontainer.', $this->vpsEggs());
        $this->importNest('FazzLab AI', 'Gateway AI dan tool orchestration.', $this->aiEggs());

        $blueprints = $this->blueprints->seedOfficial();
        $this->command?->info('Blueprint resmi disinkronkan: ' . $blueprints);
    }

    private function importNest(string $name, string $description, array $eggs): void
    {
        $nest = Nest::query()->where('author', self::AUTHOR)->where('name', $name)->first();

        if (!$nest) {
            $nest = $this->nests->handle([
                'name' => $name,
                'description' => $description,
            ], self::AUTHOR);
        }

        $directory = storage_path('app/fazz-eggs-' . uniqid());
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        foreach ($eggs as $egg) {
            $path = $directory . '/' . strtolower(str_replace(' ', '-', $egg['name'])) . '.json';
            file_put_contents($path, json_encode($this->payload($egg), JSON_THROW_ON_ERROR));

            $existing = Egg::query()
                ->where('nest_id', $nest->id)
                ->where('author', self::AUTHOR)
                ->where('name', $egg['name'])
                ->first();

            $file = new UploadedFile($path, basename($path), 'application/json', null, true);

            if ($existing) {
                $this->updater->handle($existing, $file);
                $this->command?->info('Diperbarui: ' . $egg['name']);
            } else {
                $this->importer->handle($file, $nest->id);
                $this->command?->comment('Dibuat: ' . $egg['name']);
            }
        }

        foreach (glob($directory . '/*.json') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($directory);
    }

    private function payload(array $egg): array
    {
        return [
            'meta' => ['version' => 'PTDL_v2', 'update_url' => null],
            'exported_at' => now()->toIso8601String(),
            'name' => $egg['name'],
            'author' => self::AUTHOR,
            'description' => $egg['description'],
            'features' => [],
            'docker_images' => $egg['images'] ?? [$egg['image_label'] => $egg['image']],
            'file_denylist' => [],
            'startup' => $egg['startup'],
            'config' => [
                'files' => '{}',
                'startup' => json_encode(['done' => $egg['done'] ?? '']),
                'logs' => '{}',
                'stop' => $egg['stop'] ?? '^C',
            ],
            'scripts' => [
                'installation' => [
                    'script' => $this->eggInstallScript($egg),
                    'container' => $egg['install_container'] ?? 'alpine:3.20',
                    'entrypoint' => 'ash',
                ],
            ],
            'variables' => $egg['variables'] ?? [],
        ];
    }

    /**
     * Banner FazzLab di console server saat egg diinstal Wings.
     * Egg tanpa install script tidak diberi langkah tambahan.
     */
    private function eggInstallScript(array $egg): string
    {
        $install = trim((string) ($egg['install'] ?? ''));
        if ($install === '') {
            return '';
        }

        $install = preg_replace('/^#![^\n]*\n/', '', $install, 1) ?? $install;

        return $this->console->installScript() . "\n" . $install;
    }

    private function variable(string $name, string $env, string $default, string $description, string $rules = 'nullable|string'): array
    {
        return [
            'name' => $name,
            'description' => $description,
            'env_variable' => $env,
            'default_value' => $default,
            'user_viewable' => true,
            'user_editable' => true,
            'rules' => $rules,
            'field_type' => 'text',
        ];
    }

    private function secretVariable(string $name, string $env, string $default, string $description, string $rules = 'nullable|string'): array
    {
        return array_merge($this->variable($name, $env, $default, $description, $rules), [
            'user_viewable' => false,
            'user_editable' => false,
        ]);
    }

    private function runtimeEggs(): array
    {
        $main = $this->variable('File Utama', 'MAIN_FILE', 'index.js', 'File yang dijalankan saat server start.', 'required|regex:/^([\\w\\d.\\/_-]+)$/');
        $nodeEnv = $this->variable('Mode Lingkungan', 'NODE_ENV', 'production', 'Mode aplikasi Node.js.');

        $eggs = [
            [
                'name' => 'Node.js 20', 'description' => 'Runtime Node.js 20 untuk aplikasi dan API.',
                'image_label' => 'Node.js 20', 'image' => 'node:20-alpine',
                'startup' => 'node {{MAIN_FILE}}', 'done' => '',
                'variables' => [$main, $nodeEnv],
            ],
            [
                'name' => 'Node.js 22', 'description' => 'Runtime Node.js 22 dengan dukungan terbaru.',
                'image_label' => 'Node.js 22', 'image' => 'node:22-alpine',
                'startup' => 'node {{MAIN_FILE}}', 'done' => '',
                'variables' => [$main, $nodeEnv],
            ],
            [
                'name' => 'Bun', 'description' => 'Runtime Bun yang cepat untuk JavaScript dan TypeScript.',
                'image_label' => 'Bun 1', 'image' => 'oven/bun:1-alpine',
                'startup' => 'bun run {{MAIN_FILE}}', 'done' => '',
                'variables' => [$this->variable('File Utama', 'MAIN_FILE', 'index.ts', 'File yang dijalankan.', 'required|regex:/^([\\w\\d.\\/_-]+)$/')],
            ],
            [
                'name' => 'Deno', 'description' => 'Runtime Deno dengan izin jaringan dan berkas.',
                'image_label' => 'Deno 2', 'image' => 'denoland/deno:alpine',
                'startup' => 'deno run --allow-net --allow-read --allow-env {{MAIN_FILE}}', 'done' => '',
                'variables' => [$this->variable('File Utama', 'MAIN_FILE', 'main.ts', 'File yang dijalankan.', 'required|regex:/^([\\w\\d.\\/_-]+)$/')],
            ],
            [
                'name' => 'PHP', 'description' => 'Server PHP bawaan untuk aplikasi web ringan.',
                'image_label' => 'PHP 8.3', 'image' => 'php:8.3-cli-alpine',
                'startup' => 'php -S 0.0.0.0:{{SERVER_PORT}} -t {{DOCUMENT_ROOT}}', 'done' => '',
                'variables' => [$this->variable('Dokumen Root', 'DOCUMENT_ROOT', 'public', 'Folder yang disajikan.', 'required|regex:/^([\\w\\d.\\/_-]+)$/')],
            ],
            [
                'name' => 'Python', 'description' => 'Runtime Python 3 untuk skrip dan aplikasi.',
                'image_label' => 'Python 3.12', 'image' => 'python:3.12-alpine',
                'startup' => 'python {{MAIN_FILE}}', 'done' => '',
                'variables' => [$this->variable('File Utama', 'MAIN_FILE', 'main.py', 'File yang dijalankan.', 'required|regex:/^([\\w\\d.\\/_-]+)$/')],
            ],
            [
                'name' => 'Go', 'description' => 'Jalankan binary Go yang sudah dibangun.',
                'image_label' => 'Go 1.22', 'image' => 'golang:1.22-alpine',
                'startup' => './{{BINARY_FILE}}', 'done' => '',
                'variables' => [$this->variable('File Binary', 'BINARY_FILE', 'app', 'Nama binary hasil build.', 'required|regex:/^([\\w\\d.\\/_-]+)$/')],
            ],
            [
                'name' => 'Rust', 'description' => 'Runtime Rust untuk membangun dan menjalankan binary Cargo.',
                'image_label' => 'Rust 1.78', 'image' => 'rust:1.78-alpine',
                'startup' => 'cargo run {{CARGO_FLAGS}}', 'done' => '',
                'variables' => [$this->variable('Flag Cargo', 'CARGO_FLAGS', '--release', 'Flag untuk perintah cargo run.')],
            ],
            [
                'name' => 'Ruby', 'description' => 'Runtime Ruby untuk aplikasi dan skrip.',
                'image_label' => 'Ruby 3.3', 'image' => 'ruby:3.3-alpine',
                'startup' => 'ruby {{MAIN_FILE}}', 'done' => '',
                'variables' => [$this->variable('File Utama', 'MAIN_FILE', 'main.rb', 'File yang dijalankan.', 'required|regex:/^([\\w\\d.\\/_-]+)$/')],
            ],
            [
                'name' => 'Java', 'description' => 'Runtime Java 21 untuk aplikasi JAR.',
                'image_label' => 'Java 21', 'image' => 'ghcr.io/pterodactyl/yolks:java_21',
                'startup' => 'java -jar {{JAR_FILE}}', 'done' => '',
                'variables' => [$this->variable('File JAR', 'JAR_FILE', 'server.jar', 'Nama file JAR.', 'required|regex:/^([\\w\\d._-]+)(\\.jar)$/')],
            ],
            [
                'name' => '.NET', 'description' => 'Runtime .NET 8 untuk aplikasi C#.',
                'image_label' => '.NET 8', 'image' => 'mcr.microsoft.com/dotnet/sdk:8.0-alpine',
                'startup' => 'dotnet {{DLL_FILE}}', 'done' => '',
                'variables' => [$this->variable('File DLL', 'DLL_FILE', 'app.dll', 'Nama file DLL aplikasi.', 'required|regex:/^([\\w\\d._-]+)(\\.dll)$/')],
            ],
            [
                'name' => 'Static Web', 'description' => 'Hosting statis HTML/CSS/JS lewat Nginx.',
                'image_label' => 'Nginx', 'image' => 'nginx:alpine',
                'startup' => 'nginx -g \'daemon off;\'', 'done' => '', 'stop' => 'nginx -s quit',
            ],
            [
                'name' => 'Hytale', 'description' => 'Server Hytale berbasis Java 21.',
                'image_label' => 'Java 21', 'image' => 'ghcr.io/pterodactyl/yolks:java_21',
                'startup' => 'java -jar {{SERVER_JARFILE}}', 'done' => 'For help, type',
                'variables' => [$this->variable('File JAR', 'SERVER_JARFILE', 'hytale-server.jar', 'Nama file JAR Hytale.', 'required|regex:/^([\\w\\d._-]+)(\\.jar)$/')],
            ],
        ];

        return $eggs;
    }

    private function vpsEggs(): array
    {
        $sshPublicKey = $this->secretVariable(
            'Kunci Publik SSH',
            'SSH_PUBLIC_KEY',
            '',
            'Diisi otomatis oleh panel. Akses SSH diarsipkan; gunakan Konsol web.'
        );

        return [
            [
                'name' => 'VPS Debian',
                'description' => 'VPS Debian 12 dengan apt, sudo, compiler, Git, Node.js 22, Python, PHP, Ruby, Go, Java, Rust, .NET, R, dan tool pengembangan lain. Akses lewat Konsol web.',
                'image_label' => 'FazzLab Debian 12', 'image' => 'fazzlab/vps-debian:12',
                'startup' => 'echo "FazzLab VPS siap digunakan"', 'done' => ['regex:FazzLab'], 'stop' => 'exit',
                'variables' => [
                    $this->variable('Zona Waktu', 'TZ', 'UTC', 'Zona waktu kontainer.'),
                    $sshPublicKey,
                ],
                'install' => "#!/bin/ash\nset -e\nprintf '%s\\n' 'FazzLab VPS Debian siap. Gunakan Konsol web panel untuk mengakses shell.'\n",
            ],
        ];
    }

    private function aiEggs(): array
    {
        return [
            [
                'name' => '9router AI',
                'description' => 'Gateway AI multi-provider dengan endpoint kompatibel OpenAI. Dashboard dan API berjalan otomatis di port alokasi server; data tersimpan di /home/container/.9router.',
                'image_label' => 'FazzLab 9router', 'image' => 'fazzlab/9router:latest',
                'startup' => 'echo "FazzLab 9router siap digunakan"', 'done' => ['regex:FazzLab'], 'stop' => 'exit',
                'variables' => [
                    $this->secretVariable('JWT Secret', 'JWT_SECRET', '', 'Opsional. Jika kosong, 9router membuat dan menyimpan secret JWT otomatis di folder data.'),
                    $this->secretVariable('Initial Password', 'INITIAL_PASSWORD', '', 'Opsional. Jika kosong, panel membuat password acak dan menampilkannya di konsol saat pertama kali dijalankan.'),
                    $this->variable('Data Directory', 'DATA_DIR', '/home/container/.9router', 'Lokasi data 9router.'),
                ],
                'install' => "#!/bin/ash\nset -e\nprintf '%s\\n' 'FazzLab 9router siap. Dashboard dan API berjalan otomatis di port alokasi server.'\n",
            ],
            [
                'name' => 'OpenClaw',
                'description' => 'Gateway AI OpenClaw lengkap dengan CLI, plugin, dan Control UI. Membutuhkan minimal 2 GB RAM; state dan konfigurasi tersimpan di /home/container/.openclaw.',
                'image_label' => 'FazzLab OpenClaw', 'image' => 'fazzlab/openclaw:latest',
                'startup' => 'echo "FazzLab OpenClaw siap digunakan"', 'done' => ['regex:FazzLab'], 'stop' => 'exit',
                'variables' => [
                    $this->secretVariable('Gateway Token', 'OPENCLAW_GATEWAY_TOKEN', '', 'Opsional. Jika kosong, token gateway dibuat acak dan disimpan di /home/container/.openclaw/gateway-token.txt.'),
                    $this->variable('Data Directory', 'OPENCLAW_STATE_DIR', '/home/container/.openclaw', 'Lokasi state dan konfigurasi OpenClaw.'),
                ],
                'install' => "#!/bin/ash\nset -e\nprintf '%s\\n' 'FazzLab OpenClaw siap. Gateway berjalan otomatis di port alokasi server.'\n",
            ],
        ];
    }
}
