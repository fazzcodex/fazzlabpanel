# FazzLab VPS Docker image (ARSIP)
#
# Egg "VPS Docker" sudah dihapus karena Docker-in-Docker membutuhkan socket
# Docker host atau container privileged, yang tidak aman untuk hosting bersama.
# Gunakan image fazzlab/vps-debian:12 dan jalankan service langsung.
#
# File ini dipertahankan hanya sebagai referensi.
#
# Berbasis image VPS Debian FazzLab, ditambah Docker CLI + Compose plugin.
# Menjalankan container dari dalam VPS ini membutuhkan Docker socket node yang
# di-mount oleh Wings. Tanpa socket, apt/console tetap berfungsi normal.
#
# Build (setelah fazzlab/vps-debian:12):
#   docker build -t fazzlab/vps-docker:27-cli -f docker/vps-docker/Dockerfile .

FROM fazzlab/vps-debian:12

USER root

COPY --from=docker:27-cli /usr/local/bin/docker /usr/local/bin/docker
COPY --from=docker:27-cli /usr/local/libexec/docker/cli-plugins/ /usr/local/libexec/docker/cli-plugins/

RUN chmod 0755 /usr/local/bin/docker /usr/local/libexec/docker/cli-plugins/* \
    && groupadd -g 999 docker 2>/dev/null || true \
    && usermod -aG docker container 2>/dev/null || true

USER 997:994
WORKDIR /home/container
ENV HOME=/home/container
