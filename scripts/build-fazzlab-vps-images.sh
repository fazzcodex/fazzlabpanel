#!/usr/bin/env bash
#
# Build image VPS FazzLab yang dipakai egg "VPS Debian".
# Jalankan sebagai root (atau user yang punya akses ke Docker socket):
#
#   bash scripts/build-fazzlab-vps-images.sh
#
# UID/GID mengikuti user pterodactyl supaya proses container berjalan dengan
# identitas yang benar. Akses SSH diarsipkan; image hanya menjalankan sshd bila
# FAZZLAB_SSH_ENABLED=true.

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

UID_VALUE="$(id -u pterodactyl 2>/dev/null || echo 997)"
GID_VALUE="$(id -g pterodactyl 2>/dev/null || echo 994)"

echo "[FazzLab] Build image VPS Debian dengan UID=${UID_VALUE} GID=${GID_VALUE}"

docker build \
    -t fazzlab/vps-debian:12 \
    --build-arg "CONTAINER_UID=${UID_VALUE}" \
    --build-arg "CONTAINER_GID=${GID_VALUE}" \
    docker/vps-debian

# Alias lama supaya server VPS yang masih memakai tag Alpine ikut mendapat
# image Debian pada recreate berikutnya.
docker tag fazzlab/vps-debian:12 fazzlab/vps-alpine:3.20

echo "[FazzLab] Selesai: fazzlab/vps-debian:12"
