#!/bin/bash
#
# Entrypoint OpenClaw FazzLab.
#
# - Menyimpan state OpenClaw di OPENCLAW_STATE_DIR (default
#   /home/container/.openclaw).
# - Membuat token gateway acak bila OPENCLAW_GATEWAY_TOKEN kosong dan
#   menyimpannya di gateway-token.txt (mode 600).
# - Menulis konfigurasi gateway agar bind ke LAN pada SERVER_PORT dengan auth
#   token dan Control UI mengizinkan origin server.
# - Menjalankan gateway di latar belakang lalu mempertahankan shell interaktif
#   sebagai proses utama agar Konsol panel tetap hidup.

set -u

export HOME="${HOME:-/home/container}"
export OPENCLAW_STATE_DIR="${OPENCLAW_STATE_DIR:-$HOME/.openclaw}"
export OPENCLAW_CONFIG_PATH="${OPENCLAW_CONFIG_PATH:-$OPENCLAW_STATE_DIR/openclaw.json}"
mkdir -p "$OPENCLAW_STATE_DIR" 2>/dev/null || true

APP_PORT="${SERVER_PORT:-${OPENCLAW_GATEWAY_PORT:-18789}}"
TOKEN_FILE="$OPENCLAW_STATE_DIR/gateway-token.txt"
NEW_TOKEN=0

log() {
    printf '[FazzLab] %s\n' "$*"
}

if [ -z "${OPENCLAW_GATEWAY_TOKEN:-}" ]; then
    if [ -s "$TOKEN_FILE" ]; then
        OPENCLAW_GATEWAY_TOKEN="$(head -n 1 "$TOKEN_FILE" | tr -d '\r\n')"
    fi
    if [ -z "${OPENCLAW_GATEWAY_TOKEN:-}" ]; then
        OPENCLAW_GATEWAY_TOKEN="$(node -e "process.stdout.write(require('crypto').randomBytes(24).toString('base64url'))")"
        (umask 077; printf '%s\n' "$OPENCLAW_GATEWAY_TOKEN" > "$TOKEN_FILE")
        NEW_TOKEN=1
    fi
fi
export OPENCLAW_GATEWAY_TOKEN

FAZZLAB_GATEWAY_PORT="$APP_PORT" node /usr/local/bin/fazzlab-openclaw-config.js || {
    log "Gagal menyiapkan konfigurasi OpenClaw di ${OPENCLAW_CONFIG_PATH}."
}

MODIFIED_STARTUP="$(printf '%s' "${STARTUP:-}" | sed -e 's/{{/${/g' -e 's/}}/}/g')"

log "OpenClaw siap digunakan."
log "Gateway: http://<IP-server>:${APP_PORT}/ (port ${APP_PORT})"
if [ "$NEW_TOKEN" = "1" ]; then
    log "Token gateway awal: ${OPENCLAW_GATEWAY_TOKEN}"
    log "Token disimpan di ${TOKEN_FILE} (juga dapat diatur lewat variabel OPENCLAW_GATEWAY_TOKEN)."
else
    log "Token gateway tersimpan di ${TOKEN_FILE} atau variabel OPENCLAW_GATEWAY_TOKEN."
fi

run_gateway() {
    while true; do
        log "Menjalankan OpenClaw Gateway di 0.0.0.0:${APP_PORT}..."
        cd /app || exit 1
        node /app/openclaw.mjs gateway
        local code=$?
        log "OpenClaw Gateway berhenti (kode ${code}); menjalankan ulang dalam 5 detik..."
        sleep 5
    done
}

run_gateway &

case "$(printf '%s' "${OPENCLAW_AUTO_APPROVE_BROWSER:-1}" | tr '[:upper:]' '[:lower:]')" in
    0|false|no|off)
        log "Persetujuan otomatis browser Control UI nonaktif."
        ;;
    *)
        (
            while true; do
                node /usr/local/bin/fazzlab-openclaw-pairing.js
                sleep 5
            done
        ) &
        log "Persetujuan otomatis browser Control UI aktif (khusus operator Control UI yang sudah lolos token)."
        ;;
esac

if [ -n "$MODIFIED_STARTUP" ]; then
    ( /bin/bash -lc "$MODIFIED_STARTUP" 2>&1 | tee -a "$HOME/startup.log" ) &
fi

log "State: ${OPENCLAW_STATE_DIR} · Node.js $(node --version) · $(openclaw --version 2>/dev/null | head -n 1)"

# Proses utama: shell interaktif. Perintah stop egg "exit" akan menutup shell
# dan menghentikan container beserta gateway di latar belakang.
exec /bin/bash -l
