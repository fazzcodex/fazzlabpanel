# FazzLab OpenClaw image
#
# Berbasis image resmi OpenClaw agar seluruh CLI, plugin, dan runtime bawaan
# tersedia. Entrypoint FazzLab menyiapkan state di /home/container/.openclaw,
# menulis konfigurasi gateway (bind LAN, port alokasi, auth token), lalu
# menjalankan gateway di latar belakang dan mempertahankan shell interaktif
# untuk Konsol panel.
#
# Build dari root repo:
#   bash scripts/build-fazzlab-ai-images.sh

FROM openclaw/openclaw:latest

ARG CONTAINER_UID=997
ARG CONTAINER_GID=994

ENV HOME=/home/container \
    OPENCLAW_STATE_DIR=/home/container/.openclaw

USER root

RUN set -eux; \
    if ! getent group "${CONTAINER_GID}" >/dev/null; then \
        groupadd -g "${CONTAINER_GID}" container; \
    fi; \
    if ! getent passwd "${CONTAINER_UID}" >/dev/null; then \
        useradd -m -u "${CONTAINER_UID}" \
            -g "$(getent group "${CONTAINER_GID}" | cut -d: -f1)" \
            -s /bin/bash container; \
    fi; \
    mkdir -p /home/container/.openclaw; \
    chown -R "${CONTAINER_UID}:${CONTAINER_GID}" /home/container

COPY openclaw-entrypoint.sh /entrypoint.sh
COPY fazzlab-openclaw-config.js /usr/local/bin/fazzlab-openclaw-config.js
COPY fazzlab-openclaw-pairing.js /usr/local/bin/fazzlab-openclaw-pairing.js
RUN chmod 0755 /entrypoint.sh /usr/local/bin/fazzlab-openclaw-config.js /usr/local/bin/fazzlab-openclaw-pairing.js

USER ${CONTAINER_UID}:${CONTAINER_GID}
WORKDIR /home/container
EXPOSE 18789
HEALTHCHECK --interval=30s --timeout=10s --start-period=120s --retries=5 \
    CMD ["node", "/app/dist/docker-healthcheck.js"]

ENTRYPOINT ["/usr/bin/tini", "-s", "--"]
CMD ["/entrypoint.sh"]
