#!/usr/bin/env bash
#
# Build image layanan AI FazzLab yang dipakai egg "9router AI" dan "OpenClaw".
# Jalankan sebagai root (atau user yang punya akses ke Docker socket):
#
#   bash scripts/build-fazzlab-ai-images.sh
#
# UID/GID mengikuti user pterodactyl supaya proses container berjalan dengan
# identitas yang benar.

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

UID_VALUE="$(id -u pterodactyl 2>/dev/null || echo 997)"
GID_VALUE="$(id -g pterodactyl 2>/dev/null || echo 994)"

echo "[FazzLab] Build image 9router dengan UID=${UID_VALUE} GID=${GID_VALUE}"
docker build \
    -t fazzlab/9router:latest \
    --build-arg "CONTAINER_UID=${UID_VALUE}" \
    --build-arg "CONTAINER_GID=${GID_VALUE}" \
    docker/9router

echo "[FazzLab] Build image OpenClaw dengan UID=${UID_VALUE} GID=${GID_VALUE}"
docker build \
    -t fazzlab/openclaw:latest \
    --build-arg "CONTAINER_UID=${UID_VALUE}" \
    --build-arg "CONTAINER_GID=${GID_VALUE}" \
    docker/openclaw

echo "[FazzLab] Selesai: fazzlab/9router:latest, fazzlab/openclaw:latest"
