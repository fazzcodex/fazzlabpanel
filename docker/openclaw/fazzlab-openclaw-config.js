#!/usr/bin/env node
'use strict';

// Menyiapkan konfigurasi OpenClaw untuk server Pterodactyl tanpa mencetak
// token ke konsol. Nilai lain yang sudah diatur pengguna dipertahankan.

const fs = require('node:fs');
const path = require('node:path');
const net = require('node:net');

const configPath = process.env.OPENCLAW_CONFIG_PATH;
const stateDir = process.env.OPENCLAW_STATE_DIR;
const token = process.env.OPENCLAW_GATEWAY_TOKEN || '';
const port = parseInt(process.env.FAZZLAB_GATEWAY_PORT || process.env.SERVER_PORT || '18789', 10);

if (!configPath || !stateDir || !token || !Number.isFinite(port) || port < 1 || port > 65535) {
    console.error('Konfigurasi OpenClaw tidak lengkap.');
    process.exit(1);
}

fs.mkdirSync(stateDir, { recursive: true });

let config = {};
if (fs.existsSync(configPath)) {
    const raw = fs.readFileSync(configPath, 'utf8').trim();
    if (raw !== '') {
        try {
            const parsed = JSON.parse(raw);
            if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
                config = parsed;
            }
        } catch (error) {
            const backup = configPath + '.invalid-' + Date.now();
            fs.copyFileSync(configPath, backup);
            console.error(`Konfigurasi OpenClaw tidak valid, disalin ke ${backup}.`);
            process.exit(1);
        }
    }
}

function isValidTrustedProxy(value) {
    if (typeof value !== 'string') {
        return false;
    }
    const entry = value.trim();
    if (entry === '') {
        return false;
    }
    if (net.isIP(entry)) {
        return true;
    }
    const parts = entry.split('/');
    if (parts.length !== 2 || !net.isIP(parts[0])) {
        return false;
    }
    const prefix = Number(parts[1]);
    if (!Number.isInteger(prefix) || prefix < 0) {
        return false;
    }
    return net.isIP(parts[0]) === 4 ? prefix <= 32 : prefix <= 128;
}

function detectDefaultGateway() {
    try {
        const rows = fs.readFileSync('/proc/net/route', 'utf8').trim().split('\n').slice(1);
        for (const row of rows) {
            const fields = row.trim().split(/\s+/);
            if (fields.length < 4 || fields[1] !== '00000000') {
                continue;
            }
            const hex = fields[2];
            if (!/^[0-9a-fA-F]{8}$/.test(hex) || hex === '00000000') {
                continue;
            }
            const octets = hex.match(/../g).map((part) => parseInt(part, 16)).reverse();
            const address = octets.join('.');
            if (net.isIP(address) === 4) {
                return address;
            }
        }
    } catch (error) {
        // /proc/net/route tidak tersedia di sebagian lingkungan.
    }
    return null;
}

function readManagedProxies(managedPath) {
    try {
        const parsed = JSON.parse(fs.readFileSync(managedPath, 'utf8'));
        return Array.isArray(parsed) ? parsed.filter(isValidTrustedProxy).map((value) => value.trim()) : [];
    } catch (error) {
        return [];
    }
}

function collectTrustedProxies(existing, managedPath) {
    const previousManaged = readManagedProxies(managedPath);
    const managed = [];
    const addManaged = (value) => {
        if (!isValidTrustedProxy(value)) {
            return;
        }
        const normalized = value.trim();
        if (!managed.includes(normalized)) {
            managed.push(normalized);
        }
    };

    // Gateway Docker/default container adalah satu-satunya hop lokal yang
    // meneruskan request dari cloudflared/tunnel ke container. Hanya IP tepat
    // gateway yang dipercaya agar klien eksternal tidak dapat memalsukan
    // header X-Forwarded-*.
    addManaged(detectDefaultGateway());
    addManaged('127.0.0.1');
    addManaged('::1');

    const override = process.env.OPENCLAW_TRUSTED_PROXIES || '';
    override.split(',').forEach(addManaged);

    const proxies = [];
    const addProxy = (value) => {
        if (!isValidTrustedProxy(value)) {
            return;
        }
        const normalized = value.trim();
        if (!proxies.includes(normalized)) {
            proxies.push(normalized);
        }
    };

    if (Array.isArray(existing)) {
        existing.forEach((value) => {
            if (!isValidTrustedProxy(value)) {
                return;
            }
            const normalized = value.trim();
            // Hapus hanya entri yang sebelumnya ditambahkan otomatis oleh
            // helper ini; entri yang diatur pengguna tetap dipertahankan.
            if (!previousManaged.includes(normalized)) {
                addProxy(normalized);
            }
        });
    }

    managed.forEach(addProxy);

    try {
        fs.writeFileSync(managedPath, JSON.stringify(managed) + '\n', { mode: 0o600 });
    } catch (error) {
        // Konfigurasi tetap ditulis meski daftar bantuan gagal disimpan.
    }

    return proxies;
}

const gateway = (config.gateway && typeof config.gateway === 'object') ? config.gateway : {};
const auth = (gateway.auth && typeof gateway.auth === 'object') ? gateway.auth : {};
const controlUi = (gateway.controlUi && typeof gateway.controlUi === 'object') ? gateway.controlUi : {};
const origins = Array.isArray(controlUi.allowedOrigins) ? controlUi.allowedOrigins.slice() : [];

if (!origins.includes('*')) {
    origins.push('*');
}

gateway.mode = 'local';
gateway.bind = 'lan';
gateway.port = port;
auth.mode = 'token';
auth.token = token;
controlUi.allowedOrigins = origins;
gateway.trustedProxies = collectTrustedProxies(
    gateway.trustedProxies,
    path.join(stateDir, '.fazzlab-trusted-proxies.json')
);

config.gateway = gateway;
config.gateway.auth = auth;
config.gateway.controlUi = controlUi;

fs.writeFileSync(configPath, JSON.stringify(config, null, 2) + '\n', { mode: 0o600 });
try {
    fs.chmodSync(configPath, 0o600);
} catch (error) {
    // Abaikan bila filesystem tidak mendukung chmod.
}
