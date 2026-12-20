<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Wings hanya menganggap server "running" setelah output console cocok dengan
 * salah satu pola di config_startup. Banyak egg bawaan masih memakai nilai
 * kosong atau placeholder, sehingga server buatan pengguna berhenti di status
 * "starting". Migrasi ini menormalkan pola deteksi tersebut.
 */
return new class () extends Migration {
    public function up(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('eggs')) {
            return;
        }

        $eggs = DB::table('eggs')->get(['id', 'name', 'startup', 'config_startup']);

        foreach ($eggs as $egg) {
            $startup = $this->decode($egg->config_startup);
            $done = $startup['done'] ?? null;

            $broken = empty($done)
                || (is_string($done) && (trim($done) === '' || str_contains(strtolower($done), 'change this')));

            if (!$broken) {
                continue;
            }

            $startup['done'] = ['regex:.*'];

            DB::table('eggs')->where('id', $egg->id)->update([
                'config_startup' => json_encode($startup),
                'updated_at' => now(),
            ]);
        }

        // VPS Mini tidak menghasilkan output sama sekali. Tambahkan baris readiness
        // agar Wings bisa menandai server running tanpa bergantung pada output acak.
        $vpsMini = DB::table('eggs')->where('name', 'VPS Mini')->first();
        if ($vpsMini !== null) {
            $startup = $this->decode($vpsMini->config_startup);
            $startup['done'] = ['FazzLab VPS siap digunakan'];

            DB::table('eggs')->where('id', $vpsMini->id)->update([
                'startup' => "sh -c \"echo 'FazzLab VPS siap digunakan'; while true; do sleep 3600; done\"",
                'config_startup' => json_encode($startup),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Perbaikan data tidak dibalik agar server yang sudah berjalan tidak rusak.
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(?string $value): array
    {
        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }
};
