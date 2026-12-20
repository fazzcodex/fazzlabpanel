#!/usr/bin/env bash
#
# Build Wings dengan patch FazzLab VPS.
#
# Patch ini membuat container dari image `fazzlab/vps-*` memakai root filesystem
# yang bisa ditulis, melepas `no-new-privileges`, dan mempertahankan container
# antar restart supaya `sudo apt install`, `npm install -g`, `pip install`, dan
# perubahan sistem lain bertahan seperti VPS biasa. Egg game tetap memakai
# default Wings (read-only + no-new-privileges + container dibuat ulang).
#
# Pemakaian (sebagai root):
#
#   bash scripts/build-fazzlab-wings.sh
#   bash scripts/build-fazzlab-wings.sh v1.13.5
#
# Setiap kali Wings di-update, jalankan ulang script ini agar patch ikut
# diterapkan. Binary lama disimpan sebagai /usr/local/bin/wings.bak-<waktu>.

set -euo pipefail

WINGS_VERSION="${1:-v1.13.5}"
GO_VERSION="${GO_VERSION:-1.27.4}"

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
WORK_DIR="${FAZZLAB_WINGS_BUILD_DIR:-/tmp/opencode/fazzlab-wings-build}"
SRC_DIR="${WORK_DIR}/wings"
GO_DIR="${WORK_DIR}/go"
PATCH_FILE="${ROOT_DIR}/patches/wings-fazzlab-vps.patch"

if [ "$(id -u)" -ne 0 ]; then
    echo "Jalankan sebagai root (butuh akses /usr/local/bin dan systemctl)." >&2
    exit 1
fi

if [ ! -f "$PATCH_FILE" ]; then
    echo "Patch tidak ditemukan: $PATCH_FILE" >&2
    exit 1
fi

if ! command -v git >/dev/null 2>&1; then
    echo "git belum terpasang." >&2
    exit 1
fi

if ! command -v curl >/dev/null 2>&1; then
    echo "curl belum terpasang." >&2
    exit 1
fi

mkdir -p "$WORK_DIR"

if [ ! -x "${GO_DIR}/bin/go" ]; then
    echo "[FazzLab] Mengunduh Go ${GO_VERSION}"
    rm -rf "$GO_DIR"
    curl -fsSL "https://go.dev/dl/go${GO_VERSION}.linux-amd64.tar.gz" -o "${WORK_DIR}/go.tar.gz"
    tar -xzf "${WORK_DIR}/go.tar.gz" -C "$WORK_DIR"
    rm -f "${WORK_DIR}/go.tar.gz"
fi

echo "[FazzLab] Menyiapkan sumber Wings ${WINGS_VERSION}"
rm -rf "$SRC_DIR"
git clone --depth 1 --branch "$WINGS_VERSION" https://github.com/pterodactyl/wings.git "$SRC_DIR"

echo "[FazzLab] Menerapkan patch VPS"
git -C "$SRC_DIR" apply --check "$PATCH_FILE"
git -C "$SRC_DIR" apply "$PATCH_FILE"

echo "[FazzLab] Membangun Wings"
(
    cd "$SRC_DIR"
    GOTOOLCHAIN=local \
    GOPATH="${WORK_DIR}/gopath" \
    GOCACHE="${WORK_DIR}/gocache" \
    "${GO_DIR}/bin/go" build \
        -trimpath \
        -ldflags="-s -w -X github.com/pterodactyl/wings/system.Version=${WINGS_VERSION}-fazzlab" \
        -o "${WORK_DIR}/wings-fazzlab" \
        .
)

if [ ! -x "${WORK_DIR}/wings-fazzlab" ]; then
    echo "Build gagal: binary tidak ditemukan." >&2
    exit 1
fi

BACKUP="/usr/local/bin/wings.bak-$(date -u +%Y%m%d-%H%M%S)"
if [ -f /usr/local/bin/wings ]; then
    cp -a /usr/local/bin/wings "$BACKUP"
    echo "[FazzLab] Backup binary lama: $BACKUP"
fi

install -m 0755 "${WORK_DIR}/wings-fazzlab" /usr/local/bin/wings
systemctl restart wings

echo "[FazzLab] Wings aktif: $(systemctl is-active wings)"
/usr/local/bin/wings version 2>&1 | head -2
