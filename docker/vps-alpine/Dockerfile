# FazzLab VPS image (Alpine) — ARSIP
#
# Egg VPS sekarang memakai fazzlab/vps-debian:12. Tag fazzlab/vps-alpine:3.20
# hanya alias lama yang diarahkan ke image Debian oleh build script.
# File ini dipertahankan sebagai referensi.
#
# Pterodactyl/Wings menjalankan container dengan UID/GID host (biasanya user
# `pterodactyl`). Image ini menyediakan OpenSSH yang berjalan sebagai user
# container, jadi SSH bisa aktif tanpa memberi container akses root.
#
# Build dengan:
#   docker build -t fazzlab/vps-alpine:3.20 \
#     --build-arg CONTAINER_UID=$(id -u pterodactyl) \
#     --build-arg CONTAINER_GID=$(id -g pterodactyl) \
#     docker/vps-alpine

FROM alpine:3.20

ARG CONTAINER_UID=997
ARG CONTAINER_GID=994

RUN apk add --no-cache \
        bash \
        ca-certificates \
        curl \
        openssh \
        shadow \
        tini \
    && addgroup -g "${CONTAINER_GID}" container 2>/dev/null || true \
    && adduser -D -u "${CONTAINER_UID}" -G container -h /home/container -s /bin/bash container 2>/dev/null || true \
    && mkdir -p /home/container/.ssh /home/container/sshd \
    && chown -R "${CONTAINER_UID}:${CONTAINER_GID}" /home/container

COPY vps-entrypoint.sh /entrypoint.sh
RUN chmod 0755 /entrypoint.sh

USER ${CONTAINER_UID}:${CONTAINER_GID}
WORKDIR /home/container
ENV HOME=/home/container

ENTRYPOINT ["/sbin/tini", "-g", "--"]
CMD ["/entrypoint.sh"]
