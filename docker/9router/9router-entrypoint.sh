#!/bin/bash
#
# Entrypoint 9router FazzLab.
#
# - Menyimpan data 9router di DATA_DIR (default /home/container/.9router).
# - Membuat password dashboard awal acak bila INITIAL_PASSWORD kosong dan
#   menyimpannya di DATA_DIR/dashboard-password.txt (mode 600).
# - Menjalankan 9router pada port alokasi Pterodactyl (SERVER_PORT).
# - Menjalankan perintah startup egg di latar belakang lalu mempertahankan
#   shell interaktif sebagai proses utama agar Konsol panel tetap hidup.

set -u

export HOME="${HOME:-/home/container}"
DATA_DIR="${DATA_DIR:-$HOME/.9router}"
export DATA_DIR
mkdir -p "$DATA_DIR" 2>/dev/null || true

APP_PORT="${SERVER_PORT:-${PORT:-20128}}"
PASSWORD_FILE="$DATA_DIR/dashboard-password.txt"
NEW_PASSWORD=0

log() {
    printf '[FazzLab] %s\n' "$*"
}

if [ -z "${INITIAL_PASSWORD:-}" ]; then
    if [ -s "$PASSWORD_FILE" ]; then
        INITIAL_PASSWORD="$(head -n 1 "$PASSWORD_FILE" | tr -d '\r\n')"
    fi
    if [ -z "${INITIAL_PASSWORD:-}" ]; then
        INITIAL_PASSWORD="$(node -e "process.stdout.write(require('crypto').randomBytes(15).toString('base64url'))")"
        (umask 077; printf '%s\n' "$INITIAL_PASSWORD" > "$PASSWORD_FILE")
        NEW_PASSWORD=1
    fi
    export INITIAL_PASSWORD
fi

# Pterodactyl menyimpan perintah startup dalam bentuk {{VARIABLE}}.
MODIFIED_STARTUP="$(printf '%s' "${STARTUP:-}" | sed -e 's/{{/${/g' -e 's/}}/}/g')"

log "9router siap digunakan."
log "Dashboard: http://<IP-server>:${APP_PORT}/dashboard (port ${APP_PORT})"
if [ "$NEW_PASSWORD" = "1" ]; then
    log "Password dashboard awal: ${INITIAL_PASSWORD}"
    log "Password disimpan di ${PASSWORD_FILE} dan dapat diubah dari dashboard."
elif [ -n "${INITIAL_PASSWORD:-}" ]; then
    log "Password dashboard memakai INITIAL_PASSWORD dari panel atau ${PASSWORD_FILE}."
fi

run_router() {
    while true; do
        log "Menjalankan 9router di 0.0.0.0:${APP_PORT}..."
        /usr/local/bin/9router -p "$APP_PORT" -H 0.0.0.0 -n --skip-update -l
        local code=$?
        log "9router berhenti (kode ${code}); menjalankan ulang dalam 3 detik..."
        sleep 3
    done
}

run_router &

if [ -n "$MODIFIED_STARTUP" ]; then
    ( /bin/bash -lc "$MODIFIED_STARTUP" 2>&1 | tee -a "$HOME/startup.log" ) &
fi

log "Data: ${DATA_DIR} · Node.js $(node --version)"

# Proses utama: shell interaktif. Perintah stop egg "exit" akan menutup shell
# dan menghentikan container beserta proses 9router di latar belakang.
exec /bin/bash -l
