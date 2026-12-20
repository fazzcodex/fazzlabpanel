<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Buat tabel artikel bantuan toko beserta panduan awalnya.
     */
    public function up(): void
    {
        if (!Schema::hasTable('store_knowledge_articles')) {
            Schema::create('store_knowledge_articles', function (Blueprint $table) {
                $table->id();
                $table->string('title', 191);
                $table->string('slug', 191)->unique();
                $table->string('category', 64);
                $table->text('body');
                $table->unsignedTinyInteger('active')->default(1);
                $table->unsignedInteger('views')->default(0);
                $table->timestamps();
            });
        }

        $this->seedArticles();
    }

    /**
     * Isi artikel contoh sekali saja tanpa menimpa suntingan admin.
     */
    private function seedArticles(): void
    {
        if (!Schema::hasTable('store_knowledge_articles') || DB::table('store_knowledge_articles')->count() > 0) {
            return;
        }

        $now = now();

        DB::table('store_knowledge_articles')->insertOrIgnore([
            [
                'title' => 'Cara Membuat Server',
                'slug' => 'cara-membuat-server',
                'category' => 'Memulai',
                'body' => '<p>Server dibuat otomatis setelah pesanan lunas. Berikut langkah singkatnya:</p>'
                    . '<ol><li>Buka <strong>Paket &amp; Harga</strong> lalu pilih paket yang sesuai.</li>'
                    . '<li>Isi nama server, lalu lanjutkan ke pembayaran.</li>'
                    . '<li>Selesaikan pembayaran dan tunggu status pesanan berubah menjadi <strong>Server Aktif</strong>.</li>'
                    . '<li>Buka menu <strong>Pesanan Saya</strong> untuk melihat alamat panel dan data login server.</li></ol>'
                    . '<p>Bila server belum muncul setelah pembayaran, buka tiket bantuan dengan menyertakan kode pesanan.</p>',
                'active' => 1,
                'views' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'title' => 'Cara Perpanjang Server',
                'slug' => 'cara-perpanjang',
                'category' => 'Langganan',
                'body' => '<p>Perpanjang masa aktif sebelum server kedaluwarsa agar data tidak terhapus.</p>'
                    . '<ol><li>Buka <strong>Pesanan Saya</strong> lalu pilih pesanan dengan status <strong>Server Aktif</strong>.</li>'
                    . '<li>Klik tombol <strong>Perpanjang</strong> dan selesaikan pembayaran pesanan baru.</li>'
                    . '<li>Setelah verifikasi, masa aktif server bertambah sesuai durasi paket.</li></ol>'
                    . '<p>Anda juga bisa mengaktifkan <strong>Perpanjangan otomatis</strong> pada halaman detail pesanan.</p>',
                'active' => 1,
                'views' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'title' => 'Memasang Custom Domain',
                'slug' => 'custom-domain',
                'category' => 'Server',
                'body' => '<p>Setiap server mendapat subdomain otomatis. Anda bisa memakai domain sendiri dengan langkah berikut:</p>'
                    . '<ol><li>Siapkan domain yang sudah Anda miliki dan akses pengaturan DNS-nya.</li>'
                    . '<li>Buat record <strong>CNAME</strong> atau <strong>A</strong> yang mengarah ke alamat server yang tertera di panel.</li>'
                    . '<li>Daftarkan domain tersebut pada pengaturan domain di panel server Anda.</li>'
                    . '<li>Tunggu propagasi DNS beberapa menit hingga domain dapat diakses.</li></ol>'
                    . '<p>Perubahan DNS bisa memakan waktu hingga 24 jam tergantung penyedia domain.</p>',
                'active' => 1,
                'views' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'title' => 'Masalah Pembayaran',
                'slug' => 'masalah-pembayaran',
                'category' => 'Pembayaran',
                'body' => '<p>Bila pembayaran belum terverifikasi, periksa hal-hal berikut:</p>'
                    . '<ul><li>Pastikan kode pesanan dicantumkan sebagai keterangan transfer.</li>'
                    . '<li>Pastikan jumlah transfer sesuai dengan total pada rincian biaya.</li>'
                    . '<li>Klik tombol <strong>Saya sudah bayar</strong> pada halaman pesanan.</li>'
                    . '<li>Simpan bukti transfer untuk dibagikan kepada admin melalui tiket.</li></ul>'
                    . '<p>Status pesanan akan berubah menjadi <strong>Lunas</strong> setelah admin memverifikasi pembayaran manual.</p>',
                'active' => 1,
                'views' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Hapus tabel artikel bila ada.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_knowledge_articles');
    }
};
