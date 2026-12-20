#!/bin/bash
#
# Entrypoint VPS FazzLab (Debian).
#
# Akses SSH diarsipkan dan nonaktif secara default. Server diakses lewat
# Konsol web panel. Blok SSH di bawah hanya berjalan bila environment server
# berisi FAZZLAB_SSH_ENABLED=true dan SSH_PUBLIC_KEY diisi panel.
#
# Selain itu entrypoint menyiapkan prompt FazzLab, menjalankan perintah startup
# egg di latar belakang, lalu mempertahankan shell interaktif sebagai proses
# utama supaya Konsol panel tetap hidup.

set -u

SSH_DIR="/home/container/.ssh"
SSH_USER="${SSH_USER:-container}"
SSH_PORT="${SERVER_PORT:-22}"

# Pterodactyl menyimpan perintah startup dalam bentuk {{VARIABLE}}. Ganti
# dengan ${VARIABLE} agar shell mengekspansi nilai dari environment server.
# Ini perilaku yang sama dengan entrypoint image Pterodactyl/Yolks.
MODIFIED_STARTUP="${STARTUP:-}"
MODIFIED_STARTUP="$(printf '%s' "$MODIFIED_STARTUP" | sed -e 's/{{/${/g' -e 's/}}/}/g')"

mkdir -p "$SSH_DIR" 2>/dev/null || true
chmod 700 "$SSH_DIR" 2>/dev/null || true

# Pastikan prompt FazzLab ikut terpasang pada volume yang sudah ada.
if [ ! -f "$HOME/.profile" ] && [ -f /etc/skel/.profile ]; then
    cp /etc/skel/.profile "$HOME/.profile" 2>/dev/null || true
fi
if [ ! -f "$HOME/.bashrc" ] && [ -f /etc/skel/.bashrc ]; then
    cp /etc/skel/.bashrc "$HOME/.bashrc" 2>/dev/null || true
fi
if [ -f "$HOME/.bashrc" ] && ! grep -q 'FAZZLAB_PROMPT' "$HOME/.bashrc" 2>/dev/null; then
    printf '\n# FAZZLAB_PROMPT\n. /etc/profile.d/fazzlab.sh\n' >> "$HOME/.bashrc" 2>/dev/null || true
fi

log() {
    printf '[FazzLab] %s\n' "$*"
}

if [ "${FAZZLAB_SSH_ENABLED:-false}" = "true" ]; then
    # Host key dibuat sekali dan disimpan di volume supaya fingerprint tidak
    # berubah setiap restart.
    if [ ! -s "$SSH_DIR/ssh_host_ed25519_key" ]; then
        ssh-keygen -q -t ed25519 -N '' -C "fazzlab-${P_SERVER_UUID:-server}" \
            -f "$SSH_DIR/ssh_host_ed25519_key" >/dev/null 2>&1 || true
    fi

    # Panel mengisi SSH_PUBLIC_KEY saat fitur SSH diaktifkan. Dukungan beberapa
    # baris memungkinkan kunci milik pemilik panel ikut ditambahkan.
    if [ -n "${SSH_PUBLIC_KEY:-}" ]; then
        printf '%s\n' "$SSH_PUBLIC_KEY" | sed '/^[[:space:]]*$/d' > "$SSH_DIR/authorized_keys"
        chmod 600 "$SSH_DIR/authorized_keys" 2>/dev/null || true
    fi

    mkdir -p /run/sshd 2>/dev/null || true

    cat > "$SSH_DIR/sshd_config" <<EOF
Port ${SSH_PORT}
ListenAddress 0.0.0.0
HostKey ${SSH_DIR}/ssh_host_ed25519_key
PidFile ${SSH_DIR}/sshd.pid
AuthorizedKeysFile ${SSH_DIR}/authorized_keys
PermitRootLogin no
PasswordAuthentication no
KbdInteractiveAuthentication no
PubkeyAuthentication yes
UsePAM no
StrictModes no
AllowUsers ${SSH_USER}
LogLevel INFO
PrintMotd no
ClientAliveInterval 60
ClientAliveCountMax 3
Subsystem sftp internal-sftp
EOF

    if [ -s "$SSH_DIR/authorized_keys" ]; then
        /usr/sbin/sshd -f "$SSH_DIR/sshd_config" -E "$SSH_DIR/sshd.log" \
            || log "SSH gagal dimulai, periksa ${SSH_DIR}/sshd.log"
        log "SSH aktif di port ${SSH_PORT} (user ${SSH_USER})."
    else
        log "SSH belum aktif: belum ada kunci publik."
    fi
else
    log "Akses SSH diarsipkan; gunakan Konsol web panel."
fi

# Perintah startup dari panel dijalankan di latar belakang. Container tetap
# hidup dengan shell interaktif supaya Konsol panel selalu tersedia.
if [ -n "$MODIFIED_STARTUP" ]; then
    log "Startup: ${MODIFIED_STARTUP}"
    ( /bin/bash -lc "$MODIFIED_STARTUP" 2>&1 | tee -a "$SSH_DIR/startup.log" ) &
    STARTUP_PID=$!
    log "Startup dijalankan di latar belakang (pid ${STARTUP_PID})."
else
    log "Tidak ada perintah startup tambahan."
fi

log "Debian 12 · apt · sudo · Node.js · Python · PHP · Ruby · Go · Java · Rust · .NET"

# Proses utama: shell. Wings mengirim perintah stop ke stdin proses ini dan
# akan menghapus/membuat ulang container saat server dijalankan kembali.
exec /bin/bash -l
