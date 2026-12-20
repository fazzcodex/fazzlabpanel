#!/usr/bin/env bash
# =============================================================================
# FazzLab Panel + Wings installer (Ubuntu 22.04/24.04, Debian 12)
#
#   ./fazzlab-install.sh bundle                         # dari panel yang sudah jadi
#   ./fazzlab-install.sh panel  --domain pnl.example.com --repo fazzcodex/fazzlabpanel
#   ./fazzlab-install.sh panel  --domain pnl.example.com --bundle /root/fazzlab-panel.tar.gz
#   ./fazzlab-install.sh upgrade --domain pnl.example.com
#   ./fazzlab-install.sh wings  --panel-url https://pnl.example.com --node-id 1 --api-token ptlc_xxx
#   ./fazzlab-install.sh info
#
# Rahasia tidak pernah dicetak kecuali token admin sekali pakai yang memang
# dibutuhkan untuk login pertama.
# =============================================================================

set -Eeuo pipefail
IFS=$'\n\t'

SCRIPT_PATH="$(readlink -f "${BASH_SOURCE[0]:-$0}" 2>/dev/null || true)"
if [[ -n "$SCRIPT_PATH" && -f "$SCRIPT_PATH" && "$(basename "$SCRIPT_PATH")" == 'fazzlab-install.sh' ]]; then
    SCRIPT_DIR="$(dirname "$SCRIPT_PATH")"
else
    SCRIPT_DIR='/tmp'
fi
PANEL_DIR="${PANEL_DIR:-/var/www/pterodactyl}"
BUNDLE="${BUNDLE:-$SCRIPT_DIR/fazzlab-panel.tar.gz}"
REPO_SLUG="${FAZZLAB_REPO:-fazzcodex/fazzlabpanel}"
REPO_BRANCH="${FAZZLAB_BRANCH:-main}"
USE_GITHUB=0
MODE=""

DOMAIN="${DOMAIN:-pnl.example.com}"
APP_URL="${APP_URL:-}"
ADMIN_EMAIL="${ADMIN_EMAIL:-}"
ADMIN_USERNAME="${ADMIN_USERNAME:-admin}"
ADMIN_NAME="${ADMIN_NAME:-FazzLab Admin}"
ADMIN_PASSWORD="${ADMIN_PASSWORD:-}"
DB_NAME="${DB_NAME:-panel}"
DB_USER="${DB_USER:-pterodactyl}"
DB_PASS="${DB_PASS:-}"
DB_ROOT_PASS="${DB_ROOT_PASS:-}"
DATABASE_URL="${DATABASE_URL:-}"
DIRECT_URL="${DIRECT_URL:-}"
SSL_EMAIL="${SSL_EMAIL:-}"
ENV_FILE="${ENV_FILE:-}"
PAYMENT_BASE_URL="${PAYMENT_BASE_URL:-}"
PAYMENT_API_KEY="${PAYMENT_API_KEY:-}"
TIMEZONE="${TIMEZONE:-Asia/Jakarta}"
PANEL_NODE_URL="${PANEL_NODE_URL:-}"
NODE_ID="${NODE_ID:-}"
NODE_NAME="${NODE_NAME:-FazzLab Node}"
API_TOKEN="${API_TOKEN:-}"
WINGS_PANEL_EMAIL="${WINGS_PANEL_EMAIL:-}"
WINGS_INSECURE=0
SKIP_SSL=1
SKIP_OFFICIAL_EGGS=0
FORCE=0
BUILD_ASSETS=0
DOMAIN_SET=0
DB_NAME_SET=0
DB_USER_SET=0
DB_PASS_SET=0
DATABASE_URL_SET=0
DIRECT_URL_SET=0

if [[ -t 1 ]]; then
    C_ORANGE=$'\033[38;5;208m'
    C_BOLD=$'\033[1m'
    C_RESET=$'\033[0m'
    C_RED=$'\033[31m'
    C_GREEN=$'\033[32m'
    C_YELLOW=$'\033[33m'
else
    C_ORANGE=''; C_BOLD=''; C_RESET=''; C_RED=''; C_GREEN=''; C_YELLOW=''
fi

usage() {
    cat <<'USAGE'
FazzLab Installer — panel Pterodactyl beridentitas FazzLab (full fitur) + Wings

Pemakaian:
  fazzlab-install.sh panel    [--domain DOMAIN] [--bundle FILE] [--repo OWNER/REPO] [--branch REF]
                              [--admin-email EMAIL] [--admin-password PASS]
                              [--database-url URL] [--direct-url URL] [--env-file FILE]
                              [--ssl --ssl-email EMAIL] [--build-assets] [--force]
  fazzlab-install.sh upgrade  [opsi panel]  # ambil source terbaru dari GitHub, data & .env tetap
  fazzlab-install.sh bundle   [--panel-dir DIR] [--bundle FILE]
  fazzlab-install.sh wings    [--panel-url URL] [--node-id ID] [--api-token TOKEN]
                              [--wings-panel-email ADMIN_EMAIL] [--allow-insecure]
  fazzlab-install.sh all      [opsi panel] [opsi wings]
  fazzlab-install.sh info

Opsi umum:
  --domain NAMA              Domain panel (default pnl.example.com)
  --bundle FILE              Lokasi arsip source bundle
  --repo OWNER/REPO          Ambil source dari GitHub (default fazzcodex/fazzlabpanel)
  --branch REF               Branch/tag GitHub (default main)
  --panel-dir DIR            Target instalasi panel (default /var/www/pterodactyl)
  --admin-email EMAIL        Buat admin saat instalasi panel
  --admin-password PASS      Password admin; bila kosong dibuat acak & ditampilkan sekali
  --db-name / --db-user      Nama database & user MariaDB lokal
  --db-pass / --db-root-pass Kredensial DB (disarankan lewat env var, bukan argumen)
  --database-url URL         Gunakan database eksternal mysql/mariadb (Supabase-compatible)
  --direct-url URL           Disimpan sebagai DIRECT_URL di .env
  --env-file FILE            Impor rahasia dari file .env lama (nilai tidak dicetak).
                             Variabel spesifik VPS (APP_URL/DB/) tetap ditimpa installer.
  --ssl                      Aktifkan Let's Encrypt via certbot (butuh DNS sudah pointing)
  --ssl-email EMAIL          Email untuk certbot
  --build-assets             Build ulang assets React saat instalasi
  --skip-official-eggs       Jangan seed egg resmi Pterodactyl (tetap seed egg FazzLab)
  --force                    Timpa source panel yang sudah ada
  --panel-url URL            URL panel untuk Wings
  --node-id ID               ID node yang sudah dibuat di Admin → Nodes
  --api-token TOKEN          Token admin sementara: php artisan fazz:wings:token EMAIL
  --wings-panel-email EMAIL   Otomatis buat+cabut token instalasi bila panel ada di server ini
  --allow-insecure           Wings mengizinkan TLS panel self-signed
  -h, --help                 Tampilkan bantuan ini

Contoh cepat:
  # 1) Instal langsung dari GitHub (tanpa bundle, source diambil otomatis)
  curl -fsSL https://raw.githubusercontent.com/fazzcodex/fazzlabpanel/main/fazzlab-install.sh \
    | sudo bash -s -- panel --domain pnl.fazzlab.cloud --admin-email admin@fazzlab.cloud

  # 2) Atau dari repo yang sudah di-clone
  git clone https://github.com/fazzcodex/fazzlabpanel.git
  sudo ./fazzlabpanel/fazzlab-install.sh panel --domain pnl.fazzlab.cloud \
    --admin-email admin@fazzlab.cloud

  # 3) Upgrade/reinstall source di VPS yang sudah jalan (database, .env, dan data aman)
  curl -fsSL https://raw.githubusercontent.com/fazzcodex/fazzlabpanel/main/fazzlab-install.sh \
    | sudo bash -s -- upgrade --domain pnl.fazzlab.cloud

  # 4) Buat node di Admin → Nodes, lalu pasang Wings
  sudo ./fazzlab-install.sh wings --panel-url https://pnl.fazzlab.cloud \
    --node-id 1 --wings-panel-email admin@fazzlab.cloud
USAGE
}

log() { printf '%s\n' "$*"; }
info() { log "${C_ORANGE}==>${C_RESET} $*"; }
ok() { log "${C_GREEN}[OK]${C_RESET} $*"; }
warn() { log "${C_YELLOW}[!]${C_RESET} $*"; }
die() { log "${C_RED}[X]${C_RESET} $*" >&2; exit 1; }

ask() {
    local var="$1" prompt="$2" value
    [[ -n "${!var:-}" ]] && return 0
    read -r -p "${C_ORANGE}? ${prompt}: ${C_RESET}" value
    printf -v "$var" '%s' "$value"
}

ask_secret() {
    local var="$1" prompt="$2" value
    [[ -n "${!var:-}" ]] && return 0
    read -r -s -p "${C_ORANGE}? ${prompt}: ${C_RESET}" value
    printf '\n'
    printf -v "$var" '%s' "$value"
}

print_banner() {
    cat <<BANNER

${C_BOLD}${C_ORANGE}
  ███████╗ █████╗ ███████╗███████╗██╗      █████╗ ███████╗
  ██╔════╝██╔══██╗██╔════╝██╔════╝██║     ██╔══██╗██╔════╝
  █████╗  ███████║███████╗█████╗  ██║     ███████║███████╗
  ██╔══╝  ██╔══██║╚════██║██╔══╝  ██║     ██╔══██║╚════██║
  ██║     ██║  ██║███████║███████╗███████╗██║  ██║███████║
  ╚═╝     ╚═╝  ╚═╝╚══════╝╚══════╝╚══════╝╚═╝  ╚═╝╚══════╝
${C_RESET}  Panel server FazzLab · installer ${C_BOLD}full fitur${C_RESET}
BANNER
}

require_root() { [[ "$EUID" -eq 0 ]] || die "Jalankan sebagai root (sudo)."; }

detect_os() {
    [[ -r /etc/os-release ]] || die "/etc/os-release tidak ditemukan."
    # shellcheck disable=SC1091
    . /etc/os-release
    case "${ID:-}" in
        ubuntu|debian) ;;
        *) die "Distro ${ID:-unknown} belum didukung installer ini." ;;
    esac
    OS_ID="$ID"
    OS_VERSION="${VERSION_ID:-0}"
    case "$(uname -m)" in
        x86_64) WINGS_ARCH='amd64' ;;
        aarch64|arm64) WINGS_ARCH='arm64' ;;
        *) die "Arsitektur $(uname -m) belum didukung Wings." ;;
    esac
}

detect_php() {
    if [[ -n "${PHP_VER:-}" ]]; then
        return 0
    fi
    if command -v php >/dev/null 2>&1; then
        PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
    elif [[ "$OS_ID" == 'debian' ]]; then
        PHP_VER='8.2'
    elif [[ "$OS_VERSION" == '22.04' ]]; then
        PHP_VER='8.3'
    else
        PHP_VER='8.3'
    fi
    PHP_BIN="/usr/bin/php${PHP_VER}"
}

apt_update() { DEBIAN_FRONTEND=noninteractive apt-get update -qq; }

install_base_packages() {
    info "Memasang paket dasar..."
    apt_update
    DEBIAN_FRONTEND=noninteractive apt-get install -y -qq \
        ca-certificates curl wget git unzip zip gnupg openssl \
        software-properties-common nginx cron redis-server >/dev/null
}

install_php() {
    info "Memasang PHP ${PHP_VER} dan ekstensi..."
    if [[ "$OS_ID" == 'ubuntu' && "$OS_VERSION" == '22.04' && "$PHP_VER" == '8.3' ]]; then
        add-apt-repository -y ppa:ondrej/php >/dev/null 2>&1 || true
        apt_update
    fi
    local pkgs=(
        "php${PHP_VER}" "php${PHP_VER}-cli" "php${PHP_VER}-fpm"
        "php${PHP_VER}-curl" "php${PHP_VER}-mbstring" "php${PHP_VER}-mysql"
        "php${PHP_VER}-xml" "php${PHP_VER}-zip" "php${PHP_VER}-intl"
        "php${PHP_VER}-gd" "php${PHP_VER}-bcmath" "php${PHP_VER}-opcache"
    )
    DEBIAN_FRONTEND=noninteractive apt-get install -y -qq "${pkgs[@]}" >/dev/null
    [[ -x "$PHP_BIN" ]] || PHP_BIN="$(command -v php)"
    PHP_FPM_SOCK="/run/php/php${PHP_VER}-fpm.sock"
}

install_composer_node() {
    if ! command -v composer >/dev/null 2>&1; then
        info "Memasang Composer..."
        curl -fsSL https://getcomposer.org/installer | "$PHP_BIN" -- --install-dir=/usr/local/bin --filename=composer >/dev/null
    fi
    local node_major=0
    if command -v node >/dev/null 2>&1; then
        node_major="$(node -p 'process.versions.node.split(".")[0]' 2>/dev/null || echo 0)"
    fi
    if (( node_major < 20 )); then
        info "Memasang Node.js 20..."
        curl -fsSL https://deb.nodesource.com/setup_20.x | bash - >/dev/null 2>&1
        DEBIAN_FRONTEND=noninteractive apt-get install -y -qq nodejs >/dev/null
    fi
    corepack enable >/dev/null 2>&1 || true
}

existing_env_value() {
    local key="$1"
    [[ -f "$PANEL_DIR/.env" ]] || return 0
    grep -m1 "^${key}=" "$PANEL_DIR/.env" 2>/dev/null | cut -d= -f2- || true
}

set_env() {
    local key="$1" value="$2" escaped
    [[ -f "$PANEL_DIR/.env" ]] || return 0
    escaped="${value//\\/\\\\}"
    escaped="${escaped//&/\\&}"
    escaped="${escaped//|/\\|}"
    if grep -q "^${key}=" "$PANEL_DIR/.env"; then
        sed -i "s|^${key}=.*|${key}=${escaped}|" "$PANEL_DIR/.env"
    else
        printf '%s=%s\n' "$key" "$value" >> "$PANEL_DIR/.env"
    fi
}

random_secret() { openssl rand -base64 24 | tr -d '/+=' | cut -c1-32; }

backup_env() {
    if [[ -f "$PANEL_DIR/.env" ]]; then
        local backup
        backup="$PANEL_DIR/.env.bak.$(date +%Y%m%d%H%M%S)"
        cp -p "$PANEL_DIR/.env" "$backup"
        chmod 600 "$backup"
        info "Mencadangkan .env lama ke $(basename "$backup")."
    fi
}

download_github_source() {
    [[ "$REPO_SLUG" =~ ^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$ ]] || die "Format --repo harus OWNER/REPO, contoh: fazzcodex/fazzlabpanel."
    [[ "$REPO_BRANCH" =~ ^[A-Za-z0-9._/-]+$ ]] || die "Nama branch/tag tidak valid: $REPO_BRANCH"
    info "Mengunduh source FazzLab dari GitHub ${REPO_SLUG} (${REPO_BRANCH})..."
    local tmp archive_url
    tmp="$(mktemp /tmp/fazzlab-src.XXXXXX.tar.gz)"
    archive_url="https://github.com/${REPO_SLUG}/archive/refs/heads/${REPO_BRANCH}.tar.gz"
    if ! curl -fsSL --retry 3 --connect-timeout 15 "$archive_url" -o "$tmp"; then
        archive_url="https://github.com/${REPO_SLUG}/archive/refs/tags/${REPO_BRANCH}.tar.gz"
        if ! curl -fsSL --retry 3 --connect-timeout 15 "$archive_url" -o "$tmp"; then
            rm -f "$tmp"
            die "Gagal mengunduh source dari GitHub: ${REPO_SLUG}@${REPO_BRANCH}."
        fi
    fi
    if ! tar -xzf "$tmp" --strip-components=1 -C "$PANEL_DIR"; then
        rm -f "$tmp"
        die "Arsip source GitHub rusak atau gagal diekstrak."
    fi
    rm -f "$tmp"
    [[ -f "$PANEL_DIR/artisan" ]] || die "Arsip GitHub tidak berisi source panel FazzLab."
}

copy_local_source() {
    local src="$1" tmp
    info "Menyalin source FazzLab dari $src..."
    tmp="$(mktemp /tmp/fazzlab-src.XXXXXX.tar.gz)"
    tar \
        --exclude='./.git' --exclude='./.env' --exclude='./.env.bak.*' \
        --exclude='./vendor' --exclude='./node_modules' \
        --exclude='./bootstrap/cache/*.php' \
        --exclude='./storage/logs/*' --exclude='./storage/framework/*' \
        --exclude='./fazzlab-panel.tar.gz' --exclude='./panel.tar.gz' \
        -czf "$tmp" -C "$src" .
    tar -xzf "$tmp" -C "$PANEL_DIR"
    rm -f "$tmp"
}

extract_bundle() {
    mkdir -p "$PANEL_DIR"
    backup_env

    if (( USE_GITHUB )) || [[ ! -f "$BUNDLE" ]]; then
        if (( ! USE_GITHUB )) && [[ -f "$SCRIPT_DIR/artisan" ]]; then
            copy_local_source "$SCRIPT_DIR"
        else
            download_github_source
        fi
    else
        info "Mengekstrak bundle ke $PANEL_DIR..."
        tar -xzf "$BUNDLE" -C "$PANEL_DIR"
    fi
    [[ -f "$PANEL_DIR/artisan" ]] || die "Source panel tidak ditemukan setelah ekstraksi."
}

create_bundle() {
    require_root
    [[ -d "$PANEL_DIR/app" && -f "$PANEL_DIR/artisan" ]] || die "Panel tidak ditemukan di $PANEL_DIR."
    mkdir -p "$(dirname "$BUNDLE")"
    mkdir -p /tmp/opencode
    local tmp_bundle
    tmp_bundle="$(mktemp /tmp/opencode/fazzlab-bundle.XXXXXX.tar.gz)"
    info "Membuat bundle source FazzLab (tanpa .env/vendor/node_modules)..."
    tar \
        --exclude='./.env' --exclude='.env' --exclude='./.env.bak.*' \
        --exclude='./node_modules' --exclude='./vendor' \
        --exclude='./.git' \
        --exclude='./storage/logs/*' --exclude='./storage/framework/cache/*' \
        --exclude='./storage/framework/sessions/*' --exclude='./storage/framework/views/*' \
        --exclude='./bootstrap/cache/*' \
        --exclude='./storage/app/panel-backups/*' --exclude='./storage/app/fazz-eggs-*' \
        --exclude='./panel.tar.gz' --exclude='./fazzlab-panel.tar.gz' \
        --exclude='./public/assets/*.map' \
        -czf "$tmp_bundle" -C "$PANEL_DIR" .
    mv -f "$tmp_bundle" "$BUNDLE"
    chmod 600 "$BUNDLE"
    ok "Bundle siap: $BUNDLE ($(du -h "$BUNDLE" | cut -f1))"
    warn "Bundle ini belum punya .env; kredensial tidak ikut ter-copy."
}

setup_database() {
    if (( ! DATABASE_URL_SET )) && [[ -z "$DATABASE_URL" ]]; then
        local existing_url
        existing_url="$(existing_env_value DATABASE_URL)"
        if [[ -n "$existing_url" && "$existing_url" != 'null' ]]; then
            DATABASE_URL="$existing_url"
        fi
    fi
    if (( ! DIRECT_URL_SET )) && [[ -z "$DIRECT_URL" ]]; then
        DIRECT_URL="$(existing_env_value DIRECT_URL)"
    fi

    if [[ -n "$DATABASE_URL" ]]; then
        if [[ ! "$DATABASE_URL" =~ ^(mysql|mariadb):// ]]; then
            die "Panel ini memakai driver mysql/mariadb. DATABASE_URL harus mysql:// atau mariadb://."
        fi
        set_env DB_CONNECTION mysql
        set_env DATABASE_URL "$DATABASE_URL"
        set_env DIRECT_URL "${DIRECT_URL:-null}"
        ok "Menggunakan database eksternal dari DATABASE_URL."
        return 0
    fi

    info "Menyiapkan MariaDB lokal..."
    systemctl enable --now mariadb >/dev/null 2>&1 || die "Gagal menjalankan MariaDB."
    (( DB_NAME_SET )) || DB_NAME="$(existing_env_value DB_DATABASE)"
    (( DB_USER_SET )) || DB_USER="$(existing_env_value DB_USERNAME)"
    (( DB_PASS_SET )) || DB_PASS="$(existing_env_value DB_PASSWORD)"
    DB_NAME="${DB_NAME:-panel}"
    DB_USER="${DB_USER:-pterodactyl}"
    DB_PASS="${DB_PASS:-$(random_secret)}"
    local mysql_cmd=(mysql)
    if ! mysql -e 'SELECT 1' >/dev/null 2>&1; then
        ask_secret DB_ROOT_PASS "Password root MariaDB"
        mysql_cmd=(mysql -uroot -p"$DB_ROOT_PASS")
    fi
    "${mysql_cmd[@]}" <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
    set_env DB_CONNECTION mysql
    set_env DATABASE_URL null
    set_env DIRECT_URL "${DIRECT_URL:-null}"
    set_env DB_HOST 127.0.0.1
    set_env DB_PORT 3306
    set_env DB_DATABASE "$DB_NAME"
    set_env DB_USERNAME "$DB_USER"
    set_env DB_PASSWORD "$DB_PASS"
    ok "Database ${DB_NAME} siap."
}

import_env_file() {
    [[ -n "$ENV_FILE" ]] || return 0
    [[ -f "$ENV_FILE" ]] || die "File env tidak ditemukan: ${ENV_FILE}"
    [[ -f "$PANEL_DIR/.env" ]] || cp "$PANEL_DIR/.env.example" "$PANEL_DIR/.env"

    info "Mengimpor variabel dari env file (nilai tidak ditampilkan)..."
    local line key value
    while IFS= read -r line || [[ -n "$line" ]]; do
        line="${line%$'\r'}"
        [[ -z "$line" || "$line" == \#* ]] && continue
        [[ "$line" == *=* ]] || continue

        key="${line%%=*}"
        value="${line#*=}"
        key="$(printf '%s' "$key" | sed 's/^[[:space:]]*//; s/[[:space:]]*$//')"
        [[ "$key" =~ ^[A-Za-z_][A-Za-z0-9_]*$ ]] || continue

        value="${value%\"}"; value="${value#\"}"
        value="${value%\'}"; value="${value#\'}"
        set_env "$key" "$value"
    done < "$ENV_FILE"
    chmod 600 "$PANEL_DIR/.env"
}

write_env() {
    info "Menulis .env FazzLab..."
    [[ -f "$PANEL_DIR/.env" ]] || cp "$PANEL_DIR/.env.example" "$PANEL_DIR/.env"
    set_env APP_ENV production
    set_env APP_DEBUG false
    set_env APP_NAME '"FazzLab"'
    set_env APP_THEME fazzlab
    set_env APP_TIMEZONE "$TIMEZONE"
    set_env APP_LOCALE id
    set_env APP_ENVIRONMENT_ONLY true
    set_env APP_URL "${APP_URL:-http://$DOMAIN}"
    set_env CACHE_DRIVER redis
    set_env SESSION_DRIVER redis
    set_env QUEUE_CONNECTION redis
    set_env REDIS_HOST 127.0.0.1
    set_env REDIS_PORT 6379
    set_env REDIS_PASSWORD null
    set_env MAIL_FROM_NAME '"FazzLab"'
    set_env APP_SERVICE_AUTHOR FazzLab
    set_env PTERODACTYL_TELEMETRY_ENABLED false
    set_env PAYMENT_BASE_URL "${PAYMENT_BASE_URL:-$(existing_env_value PAYMENT_BASE_URL)}"
    set_env PAYMENT_API_KEY "${PAYMENT_API_KEY:-$(existing_env_value PAYMENT_API_KEY)}"
    set_env TELEGRAM_WEBHOOK_SECRET "${TELEGRAM_WEBHOOK_SECRET:-$(existing_env_value TELEGRAM_WEBHOOK_SECRET)}"
    local passphrase
    passphrase="$(existing_env_value FAZZ_PANEL_BACKUP_PASSPHRASE)"
    if [[ -z "$passphrase" ]]; then
        set_env FAZZ_PANEL_BACKUP_PASSPHRASE "$(random_secret)"
        warn "Passphrase Backup Panel dibuat acak dan hanya disimpan di .env (jangan dibagikan)."
    else
        ok "Passphrase Backup Panel yang sudah ada dipertahankan."
    fi
    chmod 600 "$PANEL_DIR/.env"
}

configure_store_defaults() {
    local base key
    base="${PAYMENT_BASE_URL:-$(existing_env_value PAYMENT_BASE_URL)}"
    key="${PAYMENT_API_KEY:-$(existing_env_value PAYMENT_API_KEY)}"

    if [[ -n "$base" && -n "$key" ]]; then
        (cd "$PANEL_DIR" && "$PHP_BIN" artisan tinker --execute="\Illuminate\Support\Facades\DB::table('store_settings')->where('id', 1)->update(['gateway' => 'qris', 'updated_at' => now()]);" >/dev/null)
        ok "Gateway QRIS diaktifkan di pengaturan toko."
    else
        warn "Gateway toko masih manual. Isi PAYMENT_BASE_URL/PAYMENT_API_KEY atau gunakan --env-file agar QRIS aktif."
    fi
}

write_nginx() {
    info "Menulis konfigurasi Nginx untuk ${DOMAIN}..."
    cat > /etc/nginx/sites-available/fazzlab.conf <<EOF
server {
    listen 80;
    listen [::]:80;

    server_name ${DOMAIN};

    root ${PANEL_DIR}/public;
    index index.php index.html;
    charset utf-8;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    access_log off;
    error_log /var/log/nginx/fazzlab-error.log error;
    client_max_body_size 100m;
    client_body_timeout 120s;
    sendfile off;

    location ~ \\.php\$ {
        fastcgi_split_path_info ^(.+\\.php)(/.+)\$;
        fastcgi_pass unix:${PHP_FPM_SOCK};
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param PHP_VALUE "upload_max_filesize = 100M \\n post_max_size=100M";
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        fastcgi_param HTTP_PROXY "";
        fastcgi_intercept_errors off;
        fastcgi_buffer_size 16k;
        fastcgi_buffers 4 16k;
        fastcgi_connect_timeout 300;
        fastcgi_send_timeout 300;
        fastcgi_read_timeout 300;
    }

    location ~ /\\.ht { deny all; }
}
EOF
    ln -sfn /etc/nginx/sites-available/fazzlab.conf /etc/nginx/sites-enabled/fazzlab.conf
    rm -f /etc/nginx/sites-enabled/default
    nginx -t >/dev/null 2>&1 || die "Konfigurasi Nginx tidak valid."
    systemctl enable --now nginx >/dev/null 2>&1
    systemctl reload nginx >/dev/null 2>&1 || true
    ok "Nginx aktif untuk ${DOMAIN}."
}

setup_ssl() {
    (( SKIP_SSL )) && return 0
    SSL_EMAIL="${SSL_EMAIL:-$ADMIN_EMAIL}"
    [[ -n "$SSL_EMAIL" ]] || ask SSL_EMAIL "Email untuk Let's Encrypt"
    info "Memasang sertifikat Let's Encrypt..."
    DEBIAN_FRONTEND=noninteractive apt-get install -y -qq certbot python3-certbot-nginx >/dev/null
    certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos --email "$SSL_EMAIL" --redirect || warn "Certbot gagal; panel tetap bisa diakses via HTTP."
    set_env APP_URL "https://${DOMAIN}"
}

write_services() {
    info "Menulis systemd unit FazzLab..."
    cat > /etc/systemd/system/fazzlab-banner.service <<EOF
[Unit]
Description=FazzLab Panel Console Banner
After=network.target
Before=pteroq.service

[Service]
Type=oneshot
RemainAfterExit=yes
User=www-data
Group=www-data
ExecStart=${PHP_BIN} ${PANEL_DIR}/artisan fazz:console --compact --no-ansi

[Install]
WantedBy=multi-user.target
EOF

    cat > /etc/systemd/system/pteroq.service <<EOF
[Unit]
Description=FazzLab Queue Worker (Pterodactyl)
After=redis-server.service fazzlab-banner.service
Wants=fazzlab-banner.service
Requires=redis-server.service

[Service]
User=www-data
Group=www-data
Restart=always
ExecStart=${PHP_BIN} ${PANEL_DIR}/artisan queue:work --queue=high,standard,low --sleep=3 --tries=3
StartLimitInterval=180
StartLimitBurst=30
RestartSec=5s

[Install]
WantedBy=multi-user.target
EOF

    systemctl daemon-reload
    systemctl enable --now redis-server fazzlab-banner.service pteroq.service >/dev/null 2>&1
    ok "Queue worker + banner konsol aktif."
}

write_cron() {
    local line="* * * * * ${PHP_BIN} ${PANEL_DIR}/artisan schedule:run >> /dev/null 2>&1"
    (crontab -l 2>/dev/null | grep -v 'schedule:run' || true; echo "$line") | crontab -
    ok "Scheduler FazzLab terpasang."
}

install_panel() {
    require_root
    detect_os
    detect_php
    print_banner
    if [[ "$MODE" == 'upgrade' && -f "$PANEL_DIR/artisan" ]]; then
        if (( ! DOMAIN_SET )); then
            local existing_url
            existing_url="$(existing_env_value APP_URL)"
            if [[ -n "$existing_url" && "$existing_url" != 'null' ]]; then
                if [[ -z "$APP_URL" ]]; then
                    APP_URL="$existing_url"
                fi
                DOMAIN="$(printf '%s' "$APP_URL" | sed -E 's#^[a-z]+://##; s#[/:].*$##')"
                DOMAIN="${DOMAIN:-pnl.example.com}"
            fi
        fi
        if [[ "$USE_GITHUB" -eq 0 ]]; then
            USE_GITHUB=1
        fi
    fi
    install_base_packages
    install_php
    install_composer_node
    extract_bundle
    import_env_file
    write_env
    setup_database

    info "Memasang dependency PHP..."
    (cd "$PANEL_DIR" && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader >/dev/null)

    if (( BUILD_ASSETS )) || [[ ! -f "$PANEL_DIR/public/assets/manifest.json" ]]; then
        info "Membuild assets panel..."
        (cd "$PANEL_DIR" && corepack yarn install --frozen-lockfile --non-interactive >/dev/null && corepack yarn build:production >/dev/null)
    else
        ok "Assets produksi sudah ada di bundle."
    fi

    if [[ -z "$(existing_env_value APP_KEY)" ]]; then
        (cd "$PANEL_DIR" && "$PHP_BIN" artisan key:generate --force >/dev/null)
        ok "APP_KEY dibuat."
    else
        ok "APP_KEY existing dipertahankan."
    fi
    if [[ -z "$(existing_env_value HASHIDS_SALT)" ]]; then
        set_env HASHIDS_SALT "$(random_secret)"
    fi
    (cd "$PANEL_DIR" && "$PHP_BIN" artisan config:clear >/dev/null)

    info "Menjalankan migrasi dan seed egg FazzLab..."
    (cd "$PANEL_DIR" && "$PHP_BIN" artisan migrate --force)
    if (( ! SKIP_OFFICIAL_EGGS )); then
        (cd "$PANEL_DIR" && "$PHP_BIN" artisan db:seed --class=DatabaseSeeder --force >/dev/null)
    fi
    (cd "$PANEL_DIR" && "$PHP_BIN" artisan db:seed --class=FazzEggSeeder --force)
    configure_store_defaults

    if [[ -n "$ADMIN_EMAIL" ]]; then
        ADMIN_PASSWORD="${ADMIN_PASSWORD:-$(random_secret)}"
        info "Membuat admin ${ADMIN_EMAIL}..."
        if (cd "$PANEL_DIR" && "$PHP_BIN" artisan p:user:make \
            --email="$ADMIN_EMAIL" --username="$ADMIN_USERNAME" \
            --name-first="$ADMIN_NAME" --password="$ADMIN_PASSWORD" \
            --admin=yes --no-interaction >/dev/null 2>&1); then
            ok "Admin dibuat. Password sekali pakai: ${ADMIN_PASSWORD}"
            warn "Simpan password itu sekarang; tidak ditampilkan lagi."
        else
            warn "Admin ${ADMIN_EMAIL} kemungkinan sudah ada; akun lama dipertahankan."
        fi
    fi

    chown -R www-data:www-data "$PANEL_DIR"
    chmod 600 "$PANEL_DIR/.env"
    write_nginx
    setup_ssl
    write_services
    write_cron

    info "Mengoptimalkan cache..."
    (cd "$PANEL_DIR" && "$PHP_BIN" artisan config:cache >/dev/null && "$PHP_BIN" artisan route:cache >/dev/null && "$PHP_BIN" artisan view:cache >/dev/null && "$PHP_BIN" artisan queue:restart >/dev/null)

    (cd "$PANEL_DIR" && "$PHP_BIN" artisan fazz:console --compact --no-ansi)
    ok "Panel FazzLab selesai: ${APP_URL:-http://$DOMAIN}"
}

install_wings() {
    require_root
    detect_os
    print_banner

    PANEL_NODE_URL="${PANEL_NODE_URL:-${APP_URL:-http://$DOMAIN}}"
    ask PANEL_NODE_URL "URL panel untuk Wings"
    ask NODE_ID "ID node di panel (Admin → Nodes)"

    info "Memasang Docker..."
    if ! command -v docker >/dev/null 2>&1; then
        curl -fsSL https://get.docker.com | sh >/dev/null 2>&1
    fi
    systemctl enable --now docker >/dev/null 2>&1

    getent group pterodactyl >/dev/null 2>&1 || groupadd pterodactyl
    id pterodactyl >/dev/null 2>&1 || useradd -m -s /bin/bash -g pterodactyl pterodactyl
    usermod -aG docker pterodactyl >/dev/null 2>&1 || true

    info "Memasang Wings (${WINGS_ARCH})..."
    curl -fL "https://github.com/pterodactyl/wings/releases/latest/download/wings_linux_${WINGS_ARCH}" \
        -o /usr/local/bin/wings >/dev/null
    chmod 755 /usr/local/bin/wings
    mkdir -p /etc/pterodactyl /var/lib/pterodactyl /var/log/pterodactyl /var/run/wings

    local generated=0
    if [[ -n "$WINGS_PANEL_EMAIL" && -f "$PANEL_DIR/artisan" ]]; then
        API_TOKEN="$(cd "$PANEL_DIR" && "$PHP_BIN" artisan fazz:wings:token "$WINGS_PANEL_EMAIL" --no-ansi 2>/dev/null | grep -E '^ptlc_' | tail -1)"
        generated=1
    fi
    [[ -n "$API_TOKEN" ]] || ask_secret API_TOKEN "API token admin (ptlc_...)"

    local extra=()
    (( WINGS_INSECURE )) && extra+=(--allow-insecure)
    /usr/local/bin/wings configure \
        --config-path /etc/pterodactyl/config.yml \
        --panel-url "$PANEL_NODE_URL" \
        --token "$API_TOKEN" \
        --node "$NODE_ID" \
        --override "${extra[@]}" >/dev/null

    sed -i 's/^app_name:.*/app_name: FazzLab/' /etc/pterodactyl/config.yml || true

    cat > /etc/systemd/system/wings.service <<EOF
[Unit]
Description=FazzLab Node — Pterodactyl Wings Daemon (${NODE_NAME})
After=docker.service
Requires=docker.service
PartOf=docker.service

[Service]
User=root
WorkingDirectory=/etc/pterodactyl
LimitNOFILE=4096
ExecStartPre=/bin/echo "▓▒░ FazzLab Node · Wings ${NODE_NAME} starting ░▒▓"
ExecStart=/usr/local/bin/wings
Restart=on-failure
StartLimitInterval=180
StartLimitBurst=30
RestartSec=5s

[Install]
WantedBy=multi-user.target
EOF

    systemctl daemon-reload
    systemctl enable --now wings >/dev/null 2>&1

    if (( generated )); then
        (cd "$PANEL_DIR" && "$PHP_BIN" artisan fazz:wings:token "$WINGS_PANEL_EMAIL" --revoke >/dev/null 2>&1) || true
        ok "Token instalasi dicabut otomatis."
    fi

    ok "Wings aktif. Cek: journalctl -u wings -n 30 -f"
}

show_info() {
    if [[ -f "$PANEL_DIR/artisan" ]]; then
        (cd "$PANEL_DIR" && php artisan fazz:console)
    else
        print_banner
        log "Panel belum terpasang di $PANEL_DIR."
    fi
}

parse_args() {
    while (($#)); do
        case "$1" in
            bundle|panel|wings|all|info|upgrade)
                [[ -z "$MODE" ]] && MODE="$1" || die "Mode sudah ditentukan: $MODE"
                shift
                ;;
            --domain) DOMAIN="$2"; DOMAIN_SET=1; shift 2 ;;
            --bundle) BUNDLE="$2"; shift 2 ;;
            --repo) REPO_SLUG="$2"; USE_GITHUB=1; shift 2 ;;
            --branch|--ref) REPO_BRANCH="$2"; shift 2 ;;
            --github) USE_GITHUB=1; shift ;;
            --panel-dir) PANEL_DIR="$2"; BUNDLE="${BUNDLE:-$SCRIPT_DIR/fazzlab-panel.tar.gz}"; shift 2 ;;
            --admin-email) ADMIN_EMAIL="$2"; shift 2 ;;
            --admin-password) ADMIN_PASSWORD="$2"; shift 2 ;;
            --admin-username) ADMIN_USERNAME="$2"; shift 2 ;;
            --db-name) DB_NAME="$2"; DB_NAME_SET=1; shift 2 ;;
            --db-user) DB_USER="$2"; DB_USER_SET=1; shift 2 ;;
            --db-pass) DB_PASS="$2"; DB_PASS_SET=1; shift 2 ;;
            --db-root-pass) DB_ROOT_PASS="$2"; shift 2 ;;
            --database-url) DATABASE_URL="$2"; DATABASE_URL_SET=1; shift 2 ;;
            --direct-url) DIRECT_URL="$2"; DIRECT_URL_SET=1; shift 2 ;;
            --env-file) ENV_FILE="$2"; shift 2 ;;
            --ssl) SKIP_SSL=0; shift ;;
            --ssl-email) SSL_EMAIL="$2"; shift 2 ;;
            --panel-url) PANEL_NODE_URL="$2"; shift 2 ;;
            --node-id) NODE_ID="$2"; shift 2 ;;
            --node-name) NODE_NAME="$2"; shift 2 ;;
            --api-token) API_TOKEN="$2"; shift 2 ;;
            --wings-panel-email) WINGS_PANEL_EMAIL="$2"; shift 2 ;;
            --allow-insecure) WINGS_INSECURE=1; shift ;;
            --timezone) TIMEZONE="$2"; shift 2 ;;
            --build-assets) BUILD_ASSETS=1; shift ;;
            --skip-official-eggs) SKIP_OFFICIAL_EGGS=1; shift ;;
            --force) FORCE=1; shift ;;
            -h|--help) usage; exit 0 ;;
            *) die "Argumen tidak dikenal: $1 (lihat --help)" ;;
        esac
    done
    [[ -n "$MODE" ]] || { usage; exit 1; }
}

main() {
    parse_args "$@"
    case "$MODE" in
        bundle) create_bundle ;;
        panel|upgrade) install_panel ;;
        wings) detect_php; install_wings ;;
        all) install_panel; detect_php; install_wings ;;
        info) show_info ;;
    esac
}

main "$@"
