# FazzLab 9router image
#
# 9router dipasang sekali saat build (global npm) supaya server tidak perlu
# menjalankan `npm install -g` di container instalasi yang bersifat sementara.
# Entrypoint menjalankan 9router di latar belakang pada port alokasi server
# (SERVER_PORT) lalu mempertahankan shell interaktif untuk Konsol panel.
#
# Build dari root repo:
#   bash scripts/build-fazzlab-ai-images.sh

FROM node:22-bookworm-slim

ARG CONTAINER_UID=997
ARG CONTAINER_GID=994
ARG ROUTER_VERSION=0.5.123

ENV DEBIAN_FRONTEND=noninteractive \
    LANG=C.UTF-8 \
    LC_ALL=C.UTF-8 \
    NEXT_TELEMETRY_DISABLED=1 \
    HOME=/home/container \
    DATA_DIR=/home/container/.9router

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends tini; \
    rm -rf /var/lib/apt/lists/*; \
    if ! getent group "${CONTAINER_GID}" >/dev/null; then \
        groupadd -g "${CONTAINER_GID}" container; \
    fi; \
    if ! getent passwd "${CONTAINER_UID}" >/dev/null; then \
        useradd -m -u "${CONTAINER_UID}" \
            -g "$(getent group "${CONTAINER_GID}" | cut -d: -f1)" \
            -s /bin/bash container; \
    fi; \
    npm install -g "9router@${ROUTER_VERSION}"; \
    npm cache clean --force; \
    mkdir -p /home/container/.9router; \
    chown -R "${CONTAINER_UID}:${CONTAINER_GID}" /home/container; \
    9router --version

COPY 9router-entrypoint.sh /entrypoint.sh
RUN chmod 0755 /entrypoint.sh

USER ${CONTAINER_UID}:${CONTAINER_GID}
WORKDIR /home/container
EXPOSE 20128

ENTRYPOINT ["/usr/bin/tini", "-g", "--"]
CMD ["/entrypoint.sh"]
