# FazzLab Panel

Panel hosting berbasis Pterodactyl dengan identitas **FazzLab** — tema gelap oranye, toko paket & VPS, giveaway, terminal web per server, notifikasi, dan egg siap pakai (VPS Debian, 9router AI, OpenClaw).

Repo ini berisi source panel + installer sehingga instalasi ulang di VPS baru bisa dilakukan dengan satu perintah.

## Instal cepat

Requirement: VPS baru **Ubuntu 22.04/24.04** atau **Debian 12**, akses root, DNS domain sudah mengarah ke VPS.

```bash
curl -fsSL https://raw.githubusercontent.com/fazzcodex/fazzlabpanel/main/fazzlab-install.sh \
  | sudo bash -s -- panel \
    --domain pnl.fazzlab.cloud \
    --admin-email admin@fazzlab.cloud
```

Jika `--admin-password` tidak diisi, installer membuat password acak dan menampilkannya **sekali** di akhir instalasi.

Installer akan:

- memasang dependency sistem, PHP 8.3/8.2, Composer, Node.js, MariaDB, Redis, Nginx, cron, dan queue worker;
- mengunduh source terbaru dari repo ini;
- membuat database + `.env` (atau mengimpor dari `--env-file`);
- menjalankan migrasi dan seed egg resmi + egg FazzLab;
- memasang konfigurasi Nginx dan systemd;
- membuat akun admin jika `--admin-email` diberikan.

### Upgrade / install ulang source

Untuk memperbarui source di VPS yang sudah berjalan tanpa menghapus database, `.env`, atau volume server:

```bash
curl -fsSL https://raw.githubusercontent.com/fazzcodex/fazzlabpanel/main/fazzlab-install.sh \
  | sudo bash -s -- upgrade --domain pnl.fazzlab.cloud
```

`.env` lama otomatis dicadangkan ke `.env.bak.<waktu>` sebelum source diperbarui.

### Dari clone Git

```bash
git clone https://github.com/fazzcodex/fazzlabpanel.git
cd fazzlabpanel
sudo ./fazzlab-install.sh panel \
  --domain pnl.fazzlab.cloud \
  --admin-email admin@fazzlab.cloud
```

### Opsi penting

```bash
# membawa kredensial dari .env lama tanpa mengetik ulang
sudo ./fazzlab-install.sh panel --domain pnl.fazzlab.cloud \
  --env-file /root/fazzlab.env --admin-email admin@fazzlab.cloud

# database eksternal mysql/mariadb
sudo ./fazzlab-install.sh panel --domain pnl.fazzlab.cloud \
  --database-url 'mysql://user:pass@host:3306/panel'

# ambil branch/tag tertentu dari repo
sudo ./fazzlab-install.sh panel --repo fazzcodex/fazzlabpanel --branch main

# pasang TLS Let's Encrypt (DNS harus sudah pointing)
sudo ./fazzlab-install.sh panel --domain pnl.example.com --ssl --ssl-email admin@example.com
```

Lihat `./fazzlab-install.sh --help` untuk semua opsi.

## Wings di node

Setelah panel aktif, buat node di **Admin → Nodes**, lalu pasang Wings:

```bash
# di panel, buat token admin sementara (tampil sekali, kedaluwarsa 1 jam)
php artisan fazz:wings:token admin@fazzlab.cloud

# di node
curl -fsSL https://raw.githubusercontent.com/fazzcodex/fazzlabpanel/main/fazzlab-install.sh \
  | sudo bash -s -- wings \
    --panel-url https://pnl.fazzlab.cloud \
    --node-id 1 \
    --api-token ptlc_xxxx
```

Jika panel dan Wings di VPS yang sama:

```bash
sudo ./fazzlab-install.sh wings \
  --panel-url http://127.0.0.1 \
  --node-id 1 \
  --wings-panel-email admin@fazzlab.cloud
```

## Image khusus (VPS & AI egg)

Di node yang memiliki Docker:

```bash
# image VPS Debian 12 lengkap (apt, sudo, compiler, Node, Python, PHP, Go, Java, Rust, dll.)
bash scripts/build-fazzlab-vps-images.sh

# image 9router AI dan OpenClaw
bash scripts/build-fazzlab-ai-images.sh

# Wings dengan patch VPS FazzLab
bash scripts/build-fazzlab-wings.sh v1.13.5
```

Setelah build image, jalankan di panel:

```bash
php artisan migrate --force
php artisan db:seed --class=FazzEggSeeder --force
```

## Fitur utama

- **Toko & Marketplace**: paket langganan, harga server kustom, trial, voucher, referral, invoice, auto-renew, auto-suspend, backup.
- **Giveaway**: pendaftaran ditutup terjadwal, pemenang diundi acak, server otomatis diprovisi.
- **Akses server**: Konsol web panel + terminal web per server (password per server, hostname sendiri) tanpa SSH.
- **Egg FazzLab**: VPS Debian (LXC-style, apt/sudo berfungsi), 9router AI, OpenClaw (auto trusted-proxy + auto-approve browser Control UI setelah token valid).
- **Notifikasi**: email, WhatsApp (Fonnte), Telegram, status page, landing page.
- **Branding FazzLab**: tema gelap oranye, banner konsol/neofetch di panel, node, dan egg.

Dokumentasi lengkap: [`FAZZLAB-INSTALL.md`](FAZZLAB-INSTALL.md).

## Keamanan

- Repo ini **tidak** menyimpan `.env`, token Cloudflare/payment/Telegram, `APP_KEY`, `vendor`, `node_modules`, log, atau backup.
- Isi kredensial lewat `--env-file`, variabel lingkungan, atau **Admin → Toko → Pengaturan**.
- Jangan pernah commit token atau file `.env` ke Git.

## Kredit

Dibangun di atas [Pterodactyl Panel](https://github.com/pterodactyl/panel) (MIT). Modifikasi, installer, tema, toko, dan egg FazzLab dikelola oleh FazzLab.
