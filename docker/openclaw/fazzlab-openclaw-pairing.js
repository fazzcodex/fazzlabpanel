#!/usr/bin/env node
'use strict';

// Menyetujui otomatis permintaan pairing browser Control UI OpenClaw.
//
// OpenClaw hanya membuat permintaan pairing setelah koneksi WebSocket lolos
// autentikasi token/password gateway. Helper ini tidak melemahkan autentikasi:
// ia hanya menyetujui role operator dari client openclaw-control-ui, sehingga
// pemilik token gateway tidak perlu menjalankan `openclaw devices approve`
// secara manual setelah login dari browser. Permintaan dari client lain atau
// role lain tetap mengikuti alur persetujuan bawaan OpenClaw.

const fs = require('node:fs');
const path = require('node:path');
const { spawn } = require('node:child_process');

function isEnabled() {
    const value = String(process.env.OPENCLAW_AUTO_APPROVE_BROWSER ?? '1').trim().toLowerCase();
    return !['0', 'false', 'no', 'off'].includes(value);
}

if (!isEnabled()) {
    process.exit(0);
}

const stateDir = process.env.OPENCLAW_STATE_DIR || path.join(process.env.HOME || '/home/container', '.openclaw');
const dbPath = process.env.FAZZLAB_OPENCLAW_STATE_DB || path.join(stateDir, 'state', 'openclaw.sqlite');
const openclawBin = process.env.FAZZLAB_OPENCLAW_BIN || '/usr/local/bin/openclaw';
const pollMs = 1000;
const retryMs = 4000;
const commandTimeoutMs = 20000;
const cliListIntervalMs = 10000;

let DatabaseSync = null;
try {
    ({ DatabaseSync } = require('node:sqlite'));
} catch (error) {
    // Fallback ke CLI daftar perangkat bila modul SQLite tidak tersedia.
}

let db = null;
let dbUnavailableSince = 0;
let lastCliListAt = 0;
let loggedFallback = false;
const attempts = new Map();

function log(message) {
    console.log(`[FazzLab] ${message}`);
}

function closeDb() {
    if (!db) {
        return;
    }
    try {
        db.close();
    } catch (error) {
        // Abaikan.
    }
    db = null;
}

function cleanLabel(value) {
    return String(value || '')
        .replace(/[\u0000-\u001f\u007f]+/g, ' ')
        .trim()
        .slice(0, 60);
}

function runCommand(args, timeoutMs) {
    return new Promise((resolve) => {
        let child;
        try {
            child = spawn(openclawBin, args, {
                env: process.env,
                stdio: ['ignore', 'pipe', 'pipe'],
            });
        } catch (error) {
            resolve(-1);
            return;
        }

        let stdout = '';
        let settled = false;
        let timer;

        const finish = (code) => {
            if (settled) {
                return;
            }
            settled = true;
            clearTimeout(timer);
            resolve({ code, stdout });
        };

        timer = setTimeout(() => {
            try {
                child.kill('SIGTERM');
            } catch (error) {
                // Abaikan.
            }
            setTimeout(() => {
                try {
                    child.kill('SIGKILL');
                } catch (error) {
                    // Abaikan.
                }
            }, 2000).unref();
            finish(-1);
        }, timeoutMs);

        child.stdout.on('data', (chunk) => {
            if (stdout.length < 262144) {
                stdout += chunk.toString();
            }
        });
        child.stderr.on('data', () => {
            // Jangan simpan/print stderr CLI agar rahasia tidak ikut ke log.
        });
        child.on('error', () => finish(-1));
        child.on('close', (code) => finish(typeof code === 'number' ? code : -1));
    });
}

function normalizeRow(row) {
    return {
        requestId: String(row.request_id ?? row.requestId ?? '').trim(),
        displayName: row.display_name ?? row.displayName ?? null,
        platform: row.platform ?? null,
        clientId: String(row.client_id ?? row.clientId ?? ''),
        role: String(row.role ?? ''),
    };
}

function readPendingRowsFromDb() {
    if (!DatabaseSync) {
        return null;
    }

    try {
        if (!fs.existsSync(dbPath)) {
            closeDb();
            return [];
        }
        if (!db) {
            db = new DatabaseSync(dbPath, { readOnly: true });
        }
        const rows = db.prepare(
            "SELECT request_id, display_name, platform, client_id, role FROM device_pairing_pending " +
            "WHERE client_id = 'openclaw-control-ui' AND role = 'operator' AND COALESCE(silent, 0) = 0 " +
            'ORDER BY ts ASC'
        ).all();
        return rows.map(normalizeRow);
    } catch (error) {
        closeDb();
        return null;
    }
}

async function listPendingViaCli() {
    const result = await runCommand(['devices', 'list', '--json', '--timeout', '7000'], 12000);
    if (result.code !== 0) {
        return null;
    }

    try {
        const parsed = JSON.parse(result.stdout);
        if (!parsed || !Array.isArray(parsed.pending)) {
            return null;
        }
        return parsed.pending
            .filter((row) => row && row.clientId === 'openclaw-control-ui' && row.role === 'operator' && row.silent !== true)
            .map(normalizeRow);
    } catch (error) {
        return null;
    }
}

async function approveRequest(request) {
    const id = request.requestId;
    const result = await runCommand(['devices', 'approve', id, '--json', '--timeout', '15000'], commandTimeoutMs + 5000);
    const label = cleanLabel(request.displayName || request.platform || request.clientId || 'browser');

    if (result.code === 0) {
        log(`Browser Control UI disetujui otomatis (${label}; request ${id.slice(0, 8)}).`);
        return true;
    }

    log(`Persetujuan otomatis browser Control UI tertunda (request ${id.slice(0, 8)}, kode ${result.code}); mencoba lagi.`);
    return false;
}

async function tick() {
    try {
        let rows = readPendingRowsFromDb();

        if (rows === null) {
            const now = Date.now();
            if (!dbUnavailableSince) {
                dbUnavailableSince = now;
            }
            if (!loggedFallback) {
                log('State SQLite OpenClaw belum dapat dibaca; memakai daftar perangkat via CLI.');
                loggedFallback = true;
            }
            if (now - dbUnavailableSince >= 8000 && now - lastCliListAt >= cliListIntervalMs) {
                lastCliListAt = now;
                rows = await listPendingViaCli();
            } else {
                rows = [];
            }
        } else {
            dbUnavailableSince = 0;
            loggedFallback = false;
        }

        if (Array.isArray(rows)) {
            const now = Date.now();
            for (const row of rows) {
                if (!row.requestId) {
                    continue;
                }
                if (now - (attempts.get(row.requestId) || 0) < retryMs) {
                    continue;
                }
                attempts.set(row.requestId, now);
                await approveRequest(row);
            }
        }

        const now = Date.now();
        for (const [id, ts] of attempts) {
            if (now - ts > 60000) {
                attempts.delete(id);
            }
        }
    } catch (error) {
        // Jangan pernah mencetak detail error yang mungkin memuat rahasia.
    }

    setTimeout(tick, pollMs);
}

for (const signal of ['SIGTERM', 'SIGINT']) {
    process.on(signal, () => {
        closeDb();
        process.exit(0);
    });
}

log('Pemantau pairing browser OpenClaw berjalan.');
tick();
