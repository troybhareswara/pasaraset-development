#!/usr/bin/env node
/**
 * Menjalankan Figma official html-to-design capture.js secara otomatis lewat Chrome CDP
 * untuk halaman live http://localhost:8000 dan http://localhost:8000/admin pada viewport presisi (Desktop 1440 / Mobile 390).
 */

import { spawn } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';

const CHROME_PATH = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const BASE_URL = 'http://localhost:8000';
const ADMIN_EMAIL = process.env.ADMIN_EMAIL || 'admin@pasaraset';
const ADMIN_PASSWORD = process.env.ADMIN_PASSWORD || 'Y5DJUeMjgFiUO3UT';
const PROMPT_ID = process.env.PROMPT_ID || '3f9a7c21-6e8b-4a52-9d41-8b2f6c10e7a4';

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

class CDPClient {
    constructor(wsUrl) {
        this.wsUrl = wsUrl;
        this.nextId = 1;
        this.pending = new Map();
        this.listeners = new Map();
    }
    async connect() {
        this.ws = new WebSocket(this.wsUrl);
        await new Promise((resolve, reject) => {
            this.ws.addEventListener('open', resolve, { once: true });
            this.ws.addEventListener('error', reject, { once: true });
        });
        this.ws.addEventListener('message', (event) => {
            const msg = JSON.parse(event.data);
            if (msg.id && this.pending.has(msg.id)) {
                const { resolve, reject } = this.pending.get(msg.id);
                this.pending.delete(msg.id);
                if (msg.error) reject(new Error(`${msg.error.code}: ${msg.error.message}`));
                else resolve(msg.result);
            } else if (msg.method) {
                const handlers = this.listeners.get(msg.method);
                if (handlers) for (const fn of [...handlers]) fn(msg.params);
            }
        });
    }
    send(method, params = {}) {
        const id = this.nextId++;
        return new Promise((resolve, reject) => {
            this.pending.set(id, { resolve, reject });
            this.ws.send(JSON.stringify({ id, method, params }));
        });
    }
    once(method, predicate = () => true, timeoutMs = 25000) {
        return new Promise((resolve, reject) => {
            const timer = setTimeout(() => { off(); reject(new Error(`Timeout waiting for ${method}`)); }, timeoutMs);
            const handler = (params) => { if (predicate(params)) { clearTimeout(timer); off(); resolve(params); } };
            const off = () => { this.listeners.get(method)?.delete(handler); };
            if (!this.listeners.has(method)) this.listeners.set(method, new Set());
            this.listeners.get(method).add(handler);
        });
    }
    async eval(expression, awaitPromise = true) {
        const res = await this.send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise });
        if (res.exceptionDetails) {
            throw new Error(res.exceptionDetails.exception?.description || res.exceptionDetails.text);
        }
        return res.result?.value;
    }
    close() { try { this.ws?.close(); } catch {} }
}

async function launchChrome(port) {
    const userDataDir = fs.mkdtempSync(path.join(os.tmpdir(), 'pasaraset-figma-'));
    const proc = spawn(
        CHROME_PATH,
        [
            `--remote-debugging-port=${port}`,
            `--user-data-dir=${userDataDir}`,
            '--headless=new',
            '--disable-gpu',
            '--no-sandbox',
            '--hide-scrollbars',
            '--force-device-scale-factor=1',
            '--window-size=1440,900',
            'about:blank',
        ],
        { stdio: 'ignore' },
    );
    for (let i = 0; i < 60; i++) {
        try {
            const res = await fetch(`http://127.0.0.1:${port}/json/list`);
            if (res.ok) {
                const targets = await res.json();
                const page = targets.find((t) => t.type === 'page');
                if (page?.webSocketDebuggerUrl) return { proc, userDataDir, wsUrl: page.webSocketDebuggerUrl };
            }
        } catch {}
        await sleep(150);
    }
    proc.kill('SIGKILL');
    throw new Error('Gagal menjalankan Chrome CDP');
}

async function navigateAndWait(cdp, url) {
    const loaded = cdp.once('Page.loadEventFired', () => true, 25000);
    await cdp.send('Page.navigate', { url });
    await loaded;
    await sleep(400);
    await cdp.eval(`(async () => {
        document.querySelectorAll('img[loading="lazy"]').forEach(img => { img.loading = 'eager'; });
        await document.fonts.ready;
        const imgs = [...document.querySelectorAll('img')];
        await Promise.all(imgs.map(img => {
            if (img.complete && img.naturalWidth > 0) return Promise.resolve();
            return new Promise(res => {
                const t = setTimeout(res, 4000);
                img.addEventListener('load', () => { clearTimeout(t); res(); }, { once: true });
                img.addEventListener('error', () => { clearTimeout(t); res(); }, { once: true });
            });
        }));
        const h = document.body.scrollHeight;
        for (let y = 0; y <= h; y += 900) {
            window.scrollTo(0, y);
            await new Promise(r => setTimeout(r, 35));
        }
        window.scrollTo(0, 0);
        await new Promise(r => setTimeout(r, 350));
    })()`);
}

async function loginAdmin(cdp) {
    await cdp.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
    await navigateAndWait(cdp, `${BASE_URL}/admin/login`);
    await cdp.eval(`(() => { const el = document.querySelector('input[type="email"], input[id*="email"]'); el.focus(); })()`);
    await cdp.send('Input.insertText', { text: ADMIN_EMAIL });
    await sleep(120);
    await cdp.eval(`(() => { const el = document.querySelector('input[type="password"]'); el.focus(); })()`);
    await cdp.send('Input.insertText', { text: ADMIN_PASSWORD });
    await sleep(200);
    await cdp.eval(`(() => { document.querySelector('button[type="submit"]').click(); })()`);
    for (let i = 0; i < 40; i++) {
        await sleep(250);
        const href = await cdp.eval('location.href');
        if (href.includes('/admin') && !href.includes('/admin/login')) {
            await sleep(400);
            console.log('Login admin OK:', href);
            return;
        }
    }
    throw new Error('Gagal login admin');
}

async function main() {
    const jobsPath = process.argv[2];
    if (!jobsPath) {
        console.error('Usage: node push-to-figma.mjs <jobs.json>');
        process.exit(1);
    }
    const jobs = JSON.parse(fs.readFileSync(jobsPath, 'utf8'));

    console.log('Mengunduh Figma capture.js resmi...');
    const capRes = await fetch('https://mcp.figma.com/mcp/html-to-design/capture.js');
    if (!capRes.ok) throw new Error(`Gagal unduh capture.js: HTTP ${capRes.status}`);
    const captureScript = await capRes.text();

    const port = 9322 + Math.floor(Math.random() * 400);
    const { proc, userDataDir, wsUrl } = await launchChrome(port);
    const cdp = new CDPClient(wsUrl);

    try {
        await cdp.connect();
        await cdp.send('Page.enable');
        await cdp.send('Runtime.enable');
        await cdp.send('Emulation.setEmulatedMedia', {
            features: [{ name: 'prefers-reduced-motion', value: 'reduce' }],
        });

        let loggedIn = false;
        for (const job of jobs) {
            if (job.auth && !loggedIn) {
                await loginAdmin(cdp);
                loggedIn = true;
            }
            const isMobile = job.width <= 480;
            await cdp.send('Emulation.setDeviceMetricsOverride', {
                width: job.width,
                height: isMobile ? 844 : 900,
                deviceScaleFactor: 1,
                mobile: isMobile,
            });
            process.stdout.write(`Mengirim ke Figma: ${job.label} (${job.width}px) [${job.captureId.slice(0, 8)}]... `);
            await navigateAndWait(cdp, `${BASE_URL}${job.path}`);

            const endpoint = `https://mcp.figma.com/mcp/capture/${job.captureId}/submit?bindVariables=true&promptId=${PROMPT_ID}`;
            const result = await cdp.eval(`(async () => {
                // Pantau fetch ke endpoint submit agar langsung tahu begitu upload selesai tanpa menggantung
                let resolveSubmit;
                const submitDone = new Promise((r) => { resolveSubmit = r; });
                const origFetch = window.fetch.bind(window);
                window.fetch = async (...args) => {
                    const res = await origFetch(...args);
                    const url = typeof args[0] === 'string' ? args[0] : (args[0]?.url || '');
                    if (url.includes('/mcp/capture/') && url.includes('/submit')) {
                        resolveSubmit({ status: res.status, ok: res.ok });
                    }
                    return res;
                };

                const s = document.createElement('script');
                s.textContent = ${JSON.stringify(captureScript)};
                document.head.appendChild(s);
                await new Promise(r => setTimeout(r, 300));
                if (!window.figma || !window.figma.captureForDesign) {
                    throw new Error('window.figma.captureForDesign tidak tersedia');
                }
                const capPromise = window.figma.captureForDesign({
                    captureId: ${JSON.stringify(job.captureId)},
                    endpoint: ${JSON.stringify(endpoint)},
                    selector: 'body',
                });
                const outcome = await Promise.race([
                    submitDone,
                    capPromise.then((v) => ({ done: true, v })),
                    new Promise((r) => setTimeout(() => r({ timeout: true }), 18000)),
                ]);
                await new Promise(r => setTimeout(r, 500));
                return outcome;
            })()`);
            console.log('TERKIRIM', JSON.stringify(result));
            await sleep(400);
        }
    } finally {
        cdp.close();
        proc.kill('SIGTERM');
        try { fs.rmSync(userDataDir, { recursive: true, force: true }); } catch {}
    }
}

main().catch((err) => {
    console.error(err);
    process.exit(1);
});
