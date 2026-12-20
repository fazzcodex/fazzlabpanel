#!/bin/bash
#
# Entrypoint VPS FazzLab.
#
# Menyiapkan host key SSH di volume server (/home/container), menulis
# authorized_keys dari environment SSH_PUBLIC_KEY, lalu menjalankan sshd pada
# port allocation server (SERVER_PORT). Setelah itu perintah startup egg
# dijalankan seperti biasa.

set -u

SSH_DIR="/home/container/.ssh"
SSH_USER="${SSH_USER:-container}"
SSH_PORT="${SERVER_PORT:-22}"
mkdir -p "$SSH_DIR"
chmod 700 "$SSH_DIR" 2>/dev/null || true

log() {
    printf '[FazzLab] %s\n' "$*"
}

# Host key dibuat sekali dan disimpan di volume supaya fingerprint tidak
# berubah setiap restart.
if [ ! -s "$SSH_DIR/ssh_host_ed25519_key" ]; then
    ssh-keygen -q -t ed25519 -N '' -C "fazzlab-${P_SERVER_UUID:-server}" \
        -f "$SSH_DIR/ssh_host_ed25519_key" >/dev/null 2>&1 || true
fi

# Panel mengisi SSH_PUBLIC_KEY saat server dibuat. Dukungan beberapa baris
# memungkinkan kunci milik pemilik panel ikut ditambahkan.
if [ -n "${SSH_PUBLIC_KEY:-}" ]; then
    printf '%s\n' "$SSH_PUBLIC_KEY" | sed '/^[[:space:]]*$/d' > "$SSH_DIR/authorized_keys"
    chmod 600 "$SSH_DIR/authorized_keys" 2>/dev/null || true
fi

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

# Perintah startup dari panel dijalankan di latar belakang. Container tetap
# hidup dengan shell interaktif supaya SSH dan konsol panel selalu tersedia,
# bahkan ketika perintah startup selesai atau gagal. Ini membuat VPS terasa
# seperti VPS sungguhan, bukan container satu-proses.
MODIFIED_STARTUP="${STARTUP:-}"
MODIFIED_STARTUP="$(printf '%s' "$MODIFIED_STARTUP" | sed -e 's/{{/${/g' -e 's/}}/}/g')"
if [ -n "$MODIFIED_STARTUP" ]; then
    log "Startup: ${MODIFIED_STARTUP}"
    ( /bin/bash -lc "$MODIFIED_STARTUP" 2>&1 | tee -a "$SSH_DIR/startup.log" ) &
    STARTUP_PID=$!
    log "Startup dijalankan di latar belakang (pid ${STARTUP_PID})."
fi

# Proses utama: shell. Wings mengirim perintah stop ke stdin proses ini.
exec /bin/bash -l
