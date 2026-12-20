# Installer FazzLab Panel + Wings

Satu skrip Bash untuk memasang panel Pterodactyl yang sudah di-rebrand dan dikembangkan sebagai **FazzLab** (toko, domain/subdomain, Telegram, health score, bandwidth, file history, pooling, dan lain-lain), termasuk Wings di node.

Repo: `https://github.com/fazzcodex/fazzlabpanel` · File utama: `fazzlab-install.sh`

## Instal ulang cepat dari GitHub

Di VPS baru (Ubuntu 22.04/24.04 atau Debian 12, jalankan sebagai root):

```bash
curl -fsSL https://raw.githubusercontent.com/fazzcodex/fazzlabpanel/main/fazzlab-install.sh \
  | sudo bash -s -- panel \
    --domain pnl.fazzlab.cloud \
    --admin-email admin@fazzlab.cloud
```

Source terbaru diunduh otomatis dari repo GitHub, `.env` lama (jika ada) dicadangkan, dependency dipasang, migrasi + egg FazzLab di-seed, lalu Nginx, queue worker, cron, dan admin dibuat.

Upgrade/reinstall source pada VPS yang sudah berjalan **tanpa menghapus database, `.env`, atau data server**:

```bash
curl -fsSL https://raw.githubusercontent.com/fazzcodex/fazzlabpanel/main/fazzlab-install.sh \
  | sudo bash -s -- upgrade --domain pnl.fazzlab.cloud
```

Atau clone repo lalu jalankan installer lokal:

```bash
git clone https://github.com/fazzcodex/fazzlabpanel.git
cd fazzlabpanel
sudo ./fazzlab-install.sh panel --domain pnl.fazzlab.cloud --admin-email admin@fazzlab.cloud
```

> Rahasia (`.env`, token Cloudflare/payment/Telegram, `vendor`, `node_modules`, log, backup) tidak pernah disimpan di repo. Isi ulang lewat `--env-file`, variabel lingkungan, atau **Admin → Toko → Pengaturan**.

## Ringkasan

| Mode | Fungsi |
|---|---|
| `panel` | Instalasi panel di VPS baru: dependency, MariaDB/DB eksternal, Redis, Nginx, queue worker, cron, seed egg, admin, banner konsol. Source diambil dari bundle atau GitHub. |
| `upgrade` | Ambil source terbaru dari GitHub lalu jalankan ulang instalasi tanpa menghapus database, `.env`, atau volume server. |
| `bundle` | Mengemas source panel ini menjadi `fazzlab-panel.tar.gz` tanpa `.env`, token, vendor, dan node_modules. |
| `wings` | Instalasi Docker + Wings dan auto-config memakai token admin sementara. |
| `all` | Panel lalu Wings. Node tetap harus dibuat lebih dulu di Admin → Nodes. |
| `info` | Menampilkan identitas FazzLab bergaya neofetch. |

## 1. Buat bundle di panel yang sudah jadi

```bash
cd /var/www/pterodactyl
sudo ./fazzlab-install.sh bundle --bundle /root/fazzlab-panel.tar.gz
```

Arsip hanya berisi source + assets produksi. `.env`, `bootstrap/cache/*.php`, kredensial Cloudflare/payment/Telegram, dan backup panel **tidak ikut**. Cache akan dibuat ulang oleh installer di VPS tujuan.

## 2. Pasang panel di VPS baru

```bash
# salin bundle DAN script installer ke VPS baru
scp /root/fazzlab-panel.tar.gz /var/www/pterodactyl/fazzlab-install.sh root@VPS_BARU:/root/

# di VPS baru
sudo bash /root/fazzlab-install.sh panel \
  --domain pnl.fazzlab.cloud \
  --bundle /root/fazzlab-panel.tar.gz \
  --admin-email admin@fazzlab.cloud
```

Jika password admin tidak diberikan, installer membuat password acak dan menampilkannya **sekali**. Simpan segera.

### Rahasia/payment dari panel lama

Bundle sengaja tidak membawa `.env`. Jika ingin membawa kredensial Cloudflare/payment/Telegram tanpa mengetik ulang, salin `.env` lama secara aman lalu impor:

```bash
scp /var/www/pterodactyl/.env root@VPS_BARU:/root/fazzlab.env
ssh root@VPS_BARU
sudo bash /root/fazzlab-install.sh panel \
  --domain pnl.fazzlab.cloud \
  --bundle /root/fazzlab-panel.tar.gz \
  --env-file /root/fazzlab.env \
  --admin-email admin@fazzlab.cloud
```

Installer menimpa variabel yang bergantung pada VPS baru (`APP_URL`, `DB_*`, Redis, queue, APP_KEY bila kosong), sehingga kredensial lama tidak merusak koneksi database baru. Nilai secret tidak pernah dicetak.

Alternatif tanpa file, untuk QRIS saja:

```bash
sudo PAYMENT_BASE_URL='https://...' PAYMENT_API_KEY='...' \
  bash /root/fazzlab-install.sh panel \
  --domain pnl.fazzlab.cloud \
  --bundle /root/fazzlab-panel.tar.gz \
  --admin-email admin@fazzlab.cloud
```

Jika `PAYMENT_BASE_URL` dan `PAYMENT_API_KEY` tersedia, installer otomatis memilih gateway **QRIS (Vercel)** di pengaturan toko. Jika tidak, gateway default tetap manual dan bisa diubah di admin.

Opsi database:

```bash
# MariaDB lokal (default)
sudo ./fazzlab-install.sh panel --domain pnl.example.com --db-name panel --db-user pterodactyl

# Database eksternal yang kompatibel mysql/mariadb
sudo ./fazzlab-install.sh panel --domain pnl.example.com \
  --database-url 'mysql://user:pass@host:3306/panel' \
  --direct-url 'mysql://user:pass@host:3306/panel'
```

> Panel ini menggunakan driver `mysql`/`mariadb`. `DATABASE_URL`/`DIRECT_URL` ditulis ke `.env`; URL harus skema `mysql://` atau `mariadb://`. Jika memakai Supabase Postgres murni, siapkan dulu endpoint/proxy yang kompatibel MySQL atau tambahkan driver pgsql beserta uji migrasinya.

TLS opsional (DNS sudah harus mengarah ke VPS):

```bash
sudo ./fazzlab-install.sh panel --domain pnl.example.com --admin-email admin@example.com \
  --ssl --ssl-email admin@example.com
```

Jika memakai Cloudflare Tunnel seperti instalasi saat ini, biarkan mapping `pnl.fazzlab.cloud -> localhost:80`; jalankan installer tanpa `--ssl`.

## 3. Buat node di panel

Masuk ke **Admin → Nodes**, buat node, lalu catat **ID node**-nya. Generate token admin sementara:

```bash
cd /var/www/pterodactyl
php artisan fazz:wings:token admin@fazzlab.cloud
```

Token hanya tampil sekali dan kedaluwarsa dalam 1 jam.

## 4. Pasang Wings

```bash
sudo ./fazzlab-install.sh wings \
  --panel-url https://pnl.fazzlab.cloud \
  --node-id 1 \
  --api-token ptlc_xxxx
```

Bila panel dan Wings ada di VPS yang sama, installer bisa membuat dan mencabut token sendiri:

```bash
sudo ./fazzlab-install.sh wings \
  --panel-url http://127.0.0.1 \
  --node-id 1 \
  --wings-panel-email admin@fazzlab.cloud
```

Cek:

```bash
journalctl -u wings -n 30 -f
journalctl -u pteroq -n 30 -f
```

## Console FazzLab

- `php artisan fazz:console` — banner ASCII + informasi sistem bergaya neofetch.
- `php artisan fazz:console --compact` — satu baris untuk journal/systemd.
- `php artisan p:info` — sekarang diawali banner FazzLab.
- `php artisan db:seed --class=FazzEggSeeder --force` — mencetak banner dan menyisipkan banner FazzLab ke install script egg.
- Saat order toko diprovisioning, queue worker mencatat baris `▓▒░ FazzLab Panel ... ░▒▓` di log.
- Service `fazzlab-banner.service` mencetak banner saat panel/queue start.
- Wings systemd mencetak `▓▒░ FazzLab Node ... ░▒▓` saat daemon start.

Tidak ada token, password, atau kredensial gateway yang dicetak oleh console.

## Harga server kustom (Marketplace)

- Pelanggan membuka **Marketplace → Rakit Server**, memilih egg, lalu mengatur CPU, RAM, disk, swap, dan I/O. Harga dihitung real-time.
- Rumus: `(CPU × SERVER_PRICE_CPU) + (RAM MB × SERVER_PRICE_MEMORY) + (Disk MB × SERVER_PRICE_DISK)`, dikali pengali kelas egg, dibulatkan ke atas, dan tidak di bawah minimum.
- Egg VPS (nest `FazzLab VPS` atau nama mengandung `vps`/`kvm`/`lxc`/`docker`) memakai `SERVER_PRICE_VPS_MULTIPLIER` sehingga selalu lebih mahal dari egg umum pada spesifikasi yang sama.
- Batas spesifikasi diatur di `config/server_pricing.php` (`limits`). Kapasitas node dicek sebelum pesanan dibuat; provisioning final tetap memakai deployment Pterodactyl.
- Pesanan kustom memakai paket tersembunyi (`active=false`) agar pembayaran, invoice, perpanjangan, dan upgrade tetap memakai alur toko yang sama. Spesifikasi dan environment tersimpan di pesanan, bukan di paket publik.
- Variabel yang diisi pelanggan hanya diterapkan bila egg menandainya `user_viewable` dan `user_editable`.
- Setelah mengubah nilai `SERVER_PRICE_*`, jalankan `php artisan config:cache`. Nilai yang disimpan di **Admin → Toko → Pengaturan → Harga Server Kustom** menimpa `config/server_pricing.php` dan `.env`, jadi perubahan dari admin langsung berlaku tanpa config cache.

## Akses server (SSH diarsipkan)

- Akses server sekarang hanya lewat **Konsol web panel** dan **Terminal Web per server**. Fitur SSH VPS diarsipkan: panel tidak membuat kunci baru, endpoint `/api/client/servers/{server}/ssh` tidak didaftarkan, dan blok SSH di UI dihapus.
- `FAZZLAB_SSH_ENABLED=false` di `.env` (default) menonaktifkan pembuatan kunci dan command `fazz:ssh-keys`. Biarkan `FAZZLAB_SSH_HOST` kosong selama fitur diarsipkan.
- Image VPS hanya menjalankan `sshd` bila environment server berisi `FAZZLAB_SSH_ENABLED=true` dan `SSH_PUBLIC_KEY` tersedia. Untuk server lama, hapus `.ssh/authorized_keys` dan kosongkan variabel `SSH_PUBLIC_KEY` agar SSH tidak aktif lagi.
- Egg **VPS Debian** memakai image FazzLab berbasis Debian 12. Di dalamnya sudah tersedia `apt`, `sudo`, compiler C/C++/Fortran, `git`, `curl`, `wget`, Node.js 22, npm, Python 3, PHP 8.2 + Composer, Ruby, Go, Java 17 + Maven, Rust, .NET 8, R, Lua, Perl, Nginx, SQLite, client MariaDB/PostgreSQL/Redis, `tmux`, `screen`, `htop`, `neofetch`, `nano`, `vim`, dan tool dasar lain. Bahasa/paket lain tetap bisa dipasang lewat `sudo apt install`.
- Docker-in-Docker tidak disediakan pada node Wings biasa karena tidak ada socket Docker dan container privileged tidak aman untuk hosting bersama. Egg **VPS Docker** lama dihapus dan server/blueprint-nya dipindahkan otomatis ke **VPS Debian**. Jalankan service langsung (`nginx`, `php -S`, `node`, `tmux`) atau gunakan `supervisor`; `systemd` juga tidak tersedia di dalam container.
- Wings pada node ini memakai patch kecil dari `patches/wings-fazzlab-vps.patch`. Untuk image `fazzlab/vps-*`, Wings membuat root filesystem bisa ditulis dan melepas `no-new-privileges` supaya `sudo` dan `apt install` benar-benar bekerja. Egg game tetap memakai default Wings (read-only + `no-new-privileges`).
- Setiap kali Wings di-update, build ulang dengan patch tersebut:

  ```bash
  bash scripts/build-fazzlab-wings.sh v1.13.5
  ```

  Script mengunduh Go bila belum ada, menerapkan patch, membangun Wings, mencadangkan binary lama, lalu me-restart service.
- Build image VPS di node (butuh akses Docker):

  ```bash
  bash scripts/build-fazzlab-vps-images.sh
  ```

  Script membaca UID/GID user `pterodactyl` supaya proses container berjalan dengan UID/GID yang benar, lalu membangun `fazzlab/vps-debian:12`.
- Egg **9router AI** dan **OpenClaw** (nest `FazzLab AI`) memakai image layanan khusus:

  ```bash
  bash scripts/build-fazzlab-ai-images.sh
  ```

  Script membangun `fazzlab/9router:latest` (Node.js 22 + 9router terpasang permanen saat build, bukan `npm install -g` di container instalasi) dan `fazzlab/openclaw:latest` (image resmi OpenClaw + entrypoint FazzLab). Setelah build, jalankan `php artisan migrate --force` lalu `php artisan db:seed --class=FazzEggSeeder --force` agar egg, variabel, dan blueprint resmi ikut diperbarui. Server 9router lama cukup di-**Restart** dari panel. Server OpenClaw lama perlu dibuat ulang containernya agar entrypoint terbaru terpakai (Stop server, hapus container lama di node dengan `docker rm <uuid-server>`, lalu Start dari panel); data dan token di `/home/container/.openclaw` tetap aman karena tersimpan di volume server.
- 9router berjalan otomatis di port alokasi server (`SERVER_PORT`) dan tetap menyediakan shell interaktif di Konsol panel; perintah stop egg adalah `exit`. Data tersimpan di `/home/container/.9router`. Jika `INITIAL_PASSWORD` dan `JWT_SECRET` dikosongkan, 9router membuat password awal dan secret JWT otomatis; password awal ditampilkan sekali di konsol dan disimpan di `/home/container/.9router/dashboard-password.txt` (mode 600). Nilai tersebut dapat diisi lewat **Secrets Vault**.
- OpenClaw berjalan otomatis di port alokasi server dengan bind LAN, autentikasi token, dan Control UI yang diizinkan untuk origin server. Jika `OPENCLAW_GATEWAY_TOKEN` kosong, token dibuat acak, ditampilkan sekali di konsol, dan disimpan di `/home/container/.openclaw/gateway-token.txt` (mode 600). State dan konfigurasi tersimpan di `/home/container/.openclaw` (dapat diubah lewat variabel `OPENCLAW_STATE_DIR`). Gateway membutuhkan minimal 2 GB RAM; blueprint resmi OpenClaw disetel 2 GB RAM / 4 GB disk.
- Akses OpenClaw lewat subdomain Cloudflare Tunnel tidak lagi menghasilkan `proxy_attribution_required`: entrypoint FazzLab mendeteksi IP gateway Docker container dan mengisinya ke `gateway.trustedProxies` secara sempit (hanya IP gateway tersebut dan loopback), lalu gateway memakai `X-Forwarded-For` dari cloudflared untuk atribusi klien. Daftar ini diperbarui otomatis saat container dibuat ulang dan entri `trustedProxies` yang diatur manual tetap dipertahankan. Untuk proxy tambahan, isi variabel lingkungan `OPENCLAW_TRUSTED_PROXIES` dengan daftar IP/CIDR dipisah koma (hanya tambahkan proxy yang benar-benar Anda percaya).
- Browser Control UI yang login dengan token gateway tidak lagi tertahan di `device pairing required`: entrypoint FazzLab menjalankan pemantau pairing yang otomatis menyetujui permintaan role `operator` dari client `openclaw-control-ui` setelah koneksi lolos autentikasi token/password gateway. Tidak ada bypass autentikasi; client atau role lain tetap memakai persetujuan manual `openclaw devices approve <requestId>`. Untuk menonaktifkan perilaku ini, setel variabel lingkungan container `OPENCLAW_AUTO_APPROVE_BROWSER=0` (default aktif).
- Di dalam VPS, `sudo apt update`, `sudo apt install ...`, `npm install -g`, dan `pip install` berfungsi. Patch Wings mempertahankan container VPS antar restart, jadi paket yang dipasang tetap ada saat server di-stop/start. Container hanya dibuat ulang bila image berubah atau alokasi/resource server diubah dari panel; pada kondisi itu data di `/home/container` tetap aman tetapi paket sistem yang dipasang lewat `apt` kembali ke bawaan image. Perubahan juga kembali ke image jika server di-reinstall.
- Server VPS lama harus di-restart agar memakai image dan opsi baru. Wings menghapus dan membuat ulang container setiap kali server dijalankan, jadi cukup tekan **Restart** (atau **Start** setelah **Stop**) dari panel. Volume `/var/lib/pterodactyl/volumes/<server-uuid>` tidak dihapus, sehingga data di `/home/container` tetap aman.
- Jika fitur SSH ingin diaktifkan kembali: set `FAZZLAB_SSH_ENABLED=true`, isi `FAZZLAB_SSH_HOST`, pulihkan route dan komponen UI yang masih tersimpan, lalu rebuild image VPS serta jalankan `php artisan config:cache && php artisan route:cache`.

## Terminal web per server

Setiap server bisa dibuka lewat terminal browser mandiri tanpa SSH dan tanpa port inbound. Halaman terminal berjalan di hostname sendiri, mis. `server-490c2230.fazzlab.cloud`, dan dilindungi password per server.

- Aktifkan di `.env`:

  ```dotenv
  FAZZLAB_TERMINAL_ENABLED=true
  FAZZLAB_TERMINAL_DOMAIN=fazzlab.cloud
  FAZZLAB_TERMINAL_SESSION_MINUTES=720
  SESSION_SECURE_COOKIE=true
  ```

  Setelah mengubah nilai tersebut jalankan `php artisan config:cache && php artisan route:cache`.
- Password dibuat dari **Panel → Server → Konsol → Terminal Web → Buat Password Terminal**. Password disimpan sebagai hash bcrypt, tidak pernah dikirim kembali ke browser. Ganti password akan membatalkan sesi terminal lama; nonaktifkan akan mencabut password, DNS, dan ingress hostname.
- Hostname terminal memakai format `server-<uuid-pendek>.<FAZZLAB_TERMINAL_DOMAIN>`. DNS CNAME ke Cloudflare Tunnel dan ingress `hostname -> http://localhost:80` dibuat otomatis saat password diaktifkan, memakai kredensial Cloudflare yang sama dengan subdomain server.
- Nginx panel harus mengenali hostname terminal. Contoh pada `/etc/nginx/sites-available/pterodactyl.conf`:

  ```nginx
  server_name pnl.fazzlab.cloud ~^server-[a-z0-9-]+\.fazzlab\.cloud$;
  ```

  Jalankan `nginx -t && systemctl reload nginx` setelah mengubahnya.
- Wings hanya menerima WebSocket dari origin panel atau origin yang tercantum di `allowed_origins`. Karena hostname terminal berbeda dari panel, tambahkan salah satu konfigurasi berikut ke `/etc/pterodactyl/config.yml` lalu restart Wings:

  ```yaml
  allowed_origins:
    - "*"
  ```

  JWT WebSocket tetap wajib dan hanya diterbitkan setelah password terminal valid, sehingga `"*"` tidak membuka konsol tanpa autentikasi. Alternatif yang lebih ketat adalah mendaftarkan setiap origin terminal satu per satu.
- Sesi terminal memakai cookie session Laravel yang bersifat host-only (tidak memakai `SESSION_DOMAIN=.fazzlab.cloud`), `HttpOnly`, `Secure`, dan `SameSite=Lax`. Login dibatasi 6 percobaan per menit per hostname+IP; token WebSocket dibatasi 30 permintaan per menit.
- Terminal hanya menyediakan konsol server: perintah dikirim ke server, bukan shell lokal. Tidak ada `scp`, SFTP, port forwarding, atau SSH native.

## Notifikasi pelanggan

- Email memakai konfigurasi SMTP panel; aktifkan di **Admin → Toko → Pengaturan → Notifikasi Pelanggan**.
- WhatsApp memakai Fonnte. Isi `FONNTE_TOKEN` di `.env`, jalankan `php artisan config:cache`, lalu aktifkan toggle WhatsApp di pengaturan toko.
- Pelanggan mengisi nomor WhatsApp di **Tagihan → Notifikasi WhatsApp**. Nomor disimpan pada kolom `users.phone`.
- Event yang dikirim: pembayaran diterima, server aktif, trial dimulai, pengingat masa aktif, kegagalan perpanjangan otomatis, masa aktif habis, dan autoheal server.
- Riwayat pengiriman tercatat di `store_notification_logs` dengan kanal `email` atau `whatsapp`; isi pesan dan token tidak disimpan.

## Hardening setelah instalasi

1. Isi kredensial Cloudflare/payment/Telegram hanya lewat `.env` atau **Admin → Toko → Pengaturan**. Untuk gateway QRIS, isi `PAYMENT_BASE_URL` dan `PAYMENT_API_KEY` di `.env` panel dengan nilai yang sama seperti environment variable di Vercel, lalu jalankan `php artisan config:cache`. Pilih **Admin → Toko → Pengaturan → Gateway = QRIS (Vercel)**.
2. Jalankan `php artisan fazz:panel-backup:setup --auto` bila ingin Backup Panel aktif.
3. Daftarkan webhook Telegram: isi rahasia webhook di admin lalu `php artisan fazz:telegram:webhook`.
4. Cabut token Wings: `php artisan fazz:wings:token admin@fazzlab.cloud --revoke`.
5. Hard refresh `Ctrl+F5` setelah bundle baru.
