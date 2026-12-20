# FazzLab VPS image (Debian 12)
#
# Tujuan image ini: sedekat mungkin dengan VPS Debian biasa untuk kebutuhan
# pengembangan. apt, sudo, compiler, Git, dan runtime bahasa populer sudah
# terpasang. Pengguna juga tetap bisa memasang paket lain lewat apt.
#
# Build dari root repo:
#   bash scripts/build-fazzlab-vps-images.sh
#
# Catatan keamanan:
# - Container tetap berjalan sebagai user pterodactyl (UID/GID dari Wings).
# - sudo hanya berlaku di dalam container, bukan akses root ke host.
# - systemd dan Docker-in-Docker tidak tersedia di shared Wings. Jalankan
#   service langsung (nginx, php -S, node, dsb.) atau lewat tmux/screen.
#
# UID/GID mengikuti user pterodactyl supaya proses container berjalan dengan
# identitas yang benar. Akses SSH diarsipkan; sshd hanya aktif bila
# FAZZLAB_SSH_ENABLED=true.

FROM debian:12-slim

ARG CONTAINER_UID=997
ARG CONTAINER_GID=994
ARG NODE_VERSION=22.14.0
ARG GO_VERSION=1.23.6

ENV DEBIAN_FRONTEND=noninteractive \
    LANG=C.UTF-8 \
    LC_ALL=C.UTF-8 \
    DOTNET_CLI_TELEMETRY_OPTOUT=1 \
    DOTNET_NOLOGO=1 \
    DOTNET_ROOT=/usr/local/dotnet \
    JAVA_HOME=/usr/lib/jvm/default-java \
    RUSTUP_HOME=/usr/local/rustup \
    CARGO_HOME=/usr/local/cargo \
    PATH=/usr/local/go/bin:/usr/local/cargo/bin:/usr/local/dotnet:/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin

# ---------------------------------------------------------------------------
# Paket dasar, compiler, database client, dan tool sehari-hari.
# ---------------------------------------------------------------------------
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        apt-transport-https \
        autoconf \
        automake \
        bash \
        bash-completion \
        build-essential \
        ca-certificates \
        clang \
        cmake \
        composer \
        curl \
        default-jdk \
        dnsutils \
        ffmpeg \
        file \
        g++ \
        gcc \
        gdb \
        gfortran \
        git \
        gnupg \
        gzip \
        htop \
        imagemagick \
        iproute2 \
        iputils-ping \
        jq \
        less \
        libbz2-dev \
        libffi-dev \
        libicu72 \
        liblzma-dev \
        libncurses-dev \
        libpq-dev \
        libreadline-dev \
        libsqlite3-dev \
        libssl-dev \
        libtool \
        locales \
        lsb-release \
        lua5.4 \
        make \
        man-db \
        mariadb-client \
        maven \
        nano \
        nasm \
        ncdu \
        neofetch \
        net-tools \
        netcat-openbsd \
        nginx \
        ninja-build \
        openssh-server \
        openssl \
        perl \
        php-cli \
        php-common \
        php-curl \
        php-gd \
        php-mbstring \
        php-mysql \
        php-sqlite3 \
        php-xml \
        php-zip \
        pkg-config \
        pipx \
        postgresql-client \
        procps \
        psmisc \
        python3 \
        python3-dev \
        python3-pip \
        python3-venv \
        r-base-core \
        redis-tools \
        rsync \
        ruby \
        ruby-dev \
        screen \
        sqlite3 \
        strace \
        sudo \
        tar \
        telnet \
        tini \
        tmux \
        traceroute \
        tree \
        tzdata \
        unzip \
        vim-nox \
        wget \
        xz-utils \
        zip \
        zlib1g-dev \
    && rm -rf /var/lib/apt/lists/* \
    && rm -f /usr/lib/python3*/EXTERNALLY-MANAGED

# ---------------------------------------------------------------------------
# Node.js 22 + npm (tarball resmi, checksum diverifikasi) dan corepack.
# ---------------------------------------------------------------------------
RUN set -eux; \
    cd /tmp; \
    curl -fsSLO "https://nodejs.org/dist/v${NODE_VERSION}/node-v${NODE_VERSION}-linux-x64.tar.xz"; \
    curl -fsSLO "https://nodejs.org/dist/v${NODE_VERSION}/SHASUMS256.txt"; \
    grep " node-v${NODE_VERSION}-linux-x64.tar.xz$" SHASUMS256.txt | sha256sum -c -; \
    tar --no-same-owner -xJf "node-v${NODE_VERSION}-linux-x64.tar.xz" -C /usr/local --strip-components=1; \
    rm -f "node-v${NODE_VERSION}-linux-x64.tar.xz" SHASUMS256.txt; \
    node -v; \
    npm -v; \
    corepack enable

# ---------------------------------------------------------------------------
# Go resmi.
# ---------------------------------------------------------------------------
RUN set -eux; \
    curl -fsSL "https://go.dev/dl/go${GO_VERSION}.linux-amd64.tar.gz" -o /tmp/go.tar.gz; \
    tar --no-same-owner -xzf /tmp/go.tar.gz -C /usr/local; \
    rm -f /tmp/go.tar.gz; \
    /usr/local/go/bin/go version

# ---------------------------------------------------------------------------
# .NET 8 SDK resmi Microsoft.
# ---------------------------------------------------------------------------
RUN set -eux; \
    curl -fsSL https://dot.net/v1/dotnet-install.sh -o /tmp/dotnet-install.sh; \
    bash /tmp/dotnet-install.sh --channel 8.0 --install-dir /usr/local/dotnet --no-path; \
    rm -f /tmp/dotnet-install.sh; \
    ln -sf /usr/local/dotnet/dotnet /usr/local/bin/dotnet; \
    /usr/local/bin/dotnet --version

# ---------------------------------------------------------------------------
# Rust stable melalui rustup, dipasang untuk semua user.
# ---------------------------------------------------------------------------
RUN set -eux; \
    curl --proto '=https' --tlsv1.2 -sSf https://sh.rustup.rs \
        | sh -s -- -y --profile minimal --default-toolchain stable --no-modify-path; \
    /usr/local/cargo/bin/cargo --version; \
    /usr/local/cargo/bin/rustc --version

# ---------------------------------------------------------------------------
# User container, sudo, dan konfigurasi apt.
# Wings membuang sebagian capability. Agar apt tetap bisa dipakai sebagai
# root lewat sudo, direktori kerja apt dimiliki root dan sandbox user apt
# dimatikan. Tanpa ini apt gagal menulis /var/lib/apt/lists.
# ---------------------------------------------------------------------------
RUN mkdir -p /var/lib/apt/lists/partial /var/cache/apt/archives/partial \
    && printf 'APT::Sandbox::User "root";\n' > /etc/apt/apt.conf.d/99fazzlab \
    && chown -R root:root /var/lib/apt /var/cache/apt /etc/apt \
    && chmod 0755 /var/lib/apt/lists /var/lib/apt/lists/partial \
        /var/cache/apt/archives /var/cache/apt/archives/partial \
    && groupadd -g "${CONTAINER_GID}" container \
    && useradd -m -u "${CONTAINER_UID}" -g container -s /bin/bash container \
    && echo 'container ALL=(ALL) NOPASSWD:ALL' > /etc/sudoers.d/container \
    && chmod 0440 /etc/sudoers.d/container \
    && mkdir -p /run/sshd /home/container/.ssh \
    && chown -R "${CONTAINER_UID}:${CONTAINER_GID}" /home/container /run/sshd

COPY vps-entrypoint.sh /entrypoint.sh
COPY fazzlab-profile.sh /etc/profile.d/fazzlab.sh

RUN chmod 0755 /entrypoint.sh /etc/profile.d/fazzlab.sh \
    && printf '\n. /etc/profile.d/fazzlab.sh\n' >> /etc/bash.bashrc

USER ${CONTAINER_UID}:${CONTAINER_GID}
WORKDIR /home/container
ENV HOME=/home/container

ENTRYPOINT ["/usr/bin/tini", "-g", "--"]
CMD ["/entrypoint.sh"]
