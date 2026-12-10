#!/usr/bin/env node
/**
 * PasarAset DOM-to-Figma Extractor
 * Menangkap struktur DOM, gaya CSS terkomputasi, SVG, dan gambar asli dari
 * http://localhost:8000 dan http://localhost:8000/admin menggunakan Chrome DevTools Protocol (CDP),
 * lalu menyimpannya menjadi paket data siap-impor untuk Figma Local Development Plugin.
 */

import { spawn } from 'node:child_process';
import { createHash } from 'node:crypto';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PLUGIN_DIR = path.resolve(__dirname, '..');
const DATA_DIR = path.join(PLUGIN_DIR, 'data');
const CHROME_PATH = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const BASE_URL = 'http://localhost:8000';
const ADMIN_EMAIL = process.env.ADMIN_EMAIL || 'admin@pasaraset.test';
const ADMIN_PASSWORD = process.env.ADMIN_PASSWORD || 'Y5DJUeMjgFiUO3UT';

const SCREENS = [
    // Customer (Web Publik)
    { id: 'cust-home', group: 'customer', title: '01 - Beranda', path: '/', viewports: [1440, 390] },
    { id: 'cust-properties', group: 'customer', title: '02 - Katalog Properti', path: '/properti', viewports: [1440, 390] },
    { id: 'cust-property-detail', group: 'customer', title: '03 - Detail Properti', path: '/properti/villa-3-kamar-dengan-kolam-renang-di-ubud', viewports: [1440, 390] },
    { id: 'cust-cars', group: 'customer', title: '04 - Katalog Mobil', path: '/mobil', viewports: [1440, 390] },
    { id: 'cust-car-detail', group: 'customer', title: '05 - Detail Mobil', path: '/mobil/porsche-panamera-4s-29-v6-2019-jet-black', viewports: [1440, 390] },
    { id: 'cust-motorcycles', group: 'customer', title: '06 - Katalog Motor', path: '/motor', viewports: [1440, 390] },
    { id: 'cust-others', group: 'customer', title: '07 - Katalog Aset Lainnya', path: '/aset-lainnya', viewports: [1440, 390] },
    { id: 'cust-other-detail', group: 'customer', title: '08 - Detail Aset Lainnya', path: '/aset-lainnya/rolex-submariner-date-two-tone-fullset', viewports: [1440, 390] },
    { id: 'cust-about', group: 'customer', title: '09 - Tentang Kami', path: '/tentang', viewports: [1440, 390] },

    // Admin Panel
    { id: 'admin-login', group: 'admin', title: '01 - Login Admin', path: '/admin/login', auth: false, viewports: [1440, 390] },
    { id: 'admin-dashboard', group: 'admin', title: '02 - Dasbor', path: '/admin', auth: true, viewports: [1440, 390] },
    { id: 'admin-properties', group: 'admin', title: '03 - Daftar Properti', path: '/admin/properti', auth: true, viewports: [1440, 390] },
    { id: 'admin-property-edit', group: 'admin', title: '04 - Edit Properti', path: '/admin/properti/26/edit', auth: true, viewports: [1440, 390] },
    { id: 'admin-assets', group: 'admin', title: '05 - Daftar Aset', path: '/admin/aset?tab=car', auth: true, viewports: [1440, 390] },
    { id: 'admin-asset-edit', group: 'admin', title: '06 - Edit Aset', path: '/admin/aset/10/edit', auth: true, viewports: [1440, 390] },
    { id: 'admin-settings', group: 'admin', title: '07 - Pengaturan Situs', path: '/admin/pengaturan', auth: true, viewports: [1440, 390] },
    { id: 'admin-account', group: 'admin', title: '08 - Akun Saya', path: '/admin/akun', auth: true, viewports: [1440, 390] },
];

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
                if (handlers) {
                    for (const fn of [...handlers]) fn(msg.params);
                }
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

    once(method, predicate = () => true, timeoutMs = 20000) {
        return new Promise((resolve, reject) => {
            const timer = setTimeout(() => {
                off();
                reject(new Error(`Timeout waiting for ${method}`));
            }, timeoutMs);
            const handler = (params) => {
                if (predicate(params)) {
                    clearTimeout(timer);
                    off();
                    resolve(params);
                }
            };
            const off = () => {
                const set = this.listeners.get(method);
                if (set) set.delete(handler);
            };
            if (!this.listeners.has(method)) this.listeners.set(method, new Set());
            this.listeners.get(method).add(handler);
        });
    }

    async eval(expression, awaitPromise = true) {
        const res = await this.send('Runtime.evaluate', {
            expression,
            returnByValue: true,
            awaitPromise,
        });
        if (res.exceptionDetails) {
            const text = res.exceptionDetails.exception?.description || res.exceptionDetails.text;
            throw new Error(`Page eval error: ${text}`);
        }
        return res.result?.value;
    }

    close() {
        try {
            this.ws?.close();
        } catch {}
    }
}

async function launchChrome(port) {
    const userDataDir = fs.mkdtempSync(path.join(os.tmpdir(), 'pasaraset-cdp-'));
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

    let targets = null;
    for (let i = 0; i < 60; i++) {
        try {
            const res = await fetch(`http://127.0.0.1:${port}/json/list`);
            if (res.ok) {
                targets = await res.json();
                const page = targets.find((t) => t.type === 'page');
                if (page?.webSocketDebuggerUrl) {
                    return { proc, userDataDir, wsUrl: page.webSocketDebuggerUrl };
                }
            }
        } catch {}
        await sleep(150);
    }
    proc.kill('SIGKILL');
    throw new Error('Failed to start Chrome CDP');
}

async function setViewport(cdp, width, height, mobile = false) {
    await cdp.send('Emulation.setDeviceMetricsOverride', {
        width,
        height,
        deviceScaleFactor: 1,
        mobile,
    });
    await cdp.send('Emulation.setEmulatedMedia', {
        features: [{ name: 'prefers-reduced-motion', value: 'reduce' }],
    });
}

async function navigateAndWait(cdp, url) {
    const loaded = cdp.once('Page.loadEventFired', () => true, 25000);
    await cdp.send('Page.navigate', { url });
    await loaded;
    await sleep(400);
    await cdp.eval(`(async () => {
        // Paksa semua lazy image agar dimuat sebelum capture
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
        // Tunggu sedikit agar Livewire/Alpine selesai hidrasi
        await new Promise(r => setTimeout(r, 350));
    })()`);
}

async function loginAdmin(cdp) {
    console.log('Login ke panel admin...');
    await setViewport(cdp, 1440, 900, false);
    await navigateAndWait(cdp, `${BASE_URL}/admin/login`);

    // Fokus email lalu ketik via CDP Input.insertText (paling akurat untuk Livewire/Alpine)
    await cdp.eval(`(() => {
        const el = document.querySelector('input[type="email"], input[id*="email"]');
        if (!el) throw new Error('Input email tidak ditemukan');
        el.focus();
        el.select?.();
    })()`);
    await cdp.send('Input.insertText', { text: ADMIN_EMAIL });
    await sleep(150);

    await cdp.eval(`(() => {
        const el = document.querySelector('input[type="password"]');
        if (!el) throw new Error('Input password tidak ditemukan');
        el.focus();
        el.select?.();
    })()`);
    await cdp.send('Input.insertText', { text: ADMIN_PASSWORD });
    await sleep(250);

    await cdp.eval(`(() => {
        const btn = document.querySelector('button[type="submit"]');
        if (!btn) throw new Error('Tombol login tidak ditemukan');
        btn.click();
    })()`);

    for (let i = 0; i < 40; i++) {
        await sleep(250);
        const href = await cdp.eval('location.href');
        if (href.includes('/admin') && !href.includes('/admin/login')) {
            await sleep(500);
            console.log('Login admin berhasil:', href);
            return;
        }
    }
    const debug = await cdp.eval('document.body.innerText.slice(0, 400)');
    throw new Error('Gagal login ke panel admin: ' + debug);
}

/**
 * Fungsi yang dieksekusi di dalam halaman Chrome untuk mengekstrak seluruh DOM visual
 * menjadi pohon node terstruktur yang sangat dekat dengan spesifikasi Figma Plugin API.
 */
async function extractPageInBrowser() {
    const colorCanvas = document.createElement('canvas');
    colorCanvas.width = 1;
    colorCanvas.height = 1;
    const colorCtx = colorCanvas.getContext('2d', { willReadFrequently: true });

    const colorCache = new Map();
    function parseColor(cssColor) {
        if (!cssColor || cssColor === 'transparent' || cssColor === 'none') return null;
        if (colorCache.has(cssColor)) return colorCache.get(cssColor);
        colorCtx.clearRect(0, 0, 1, 1);
        colorCtx.fillStyle = 'rgba(0,0,0,0)';
        colorCtx.fillStyle = cssColor;
        colorCtx.fillRect(0, 0, 1, 1);
        const [r, g, b, a] = colorCtx.getImageData(0, 0, 1, 1).data;
        const res = a === 0 ? null : {
            r: +(r / 255).toFixed(4),
            g: +(g / 255).toFixed(4),
            b: +(b / 255).toFixed(4),
            a: +(a / 255).toFixed(4),
        };
        colorCache.set(cssColor, res);
        return res;
    }

    function splitTopLevel(str, sep = ',') {
        const parts = [];
        let depth = 0;
        let cur = '';
        for (let i = 0; i < str.length; i++) {
            const ch = str[i];
            if (ch === '(') depth++;
            else if (ch === ')') depth--;
            if (ch === sep && depth === 0) {
                parts.push(cur.trim());
                cur = '';
            } else {
                cur += ch;
            }
        }
        if (cur.trim()) parts.push(cur.trim());
        return parts;
    }

    function parseLinearGradient(bgImage) {
        const idx = bgImage.indexOf('linear-gradient(');
        if (idx === -1) return null;
        let depth = 0;
        let end = -1;
        for (let i = idx + 'linear-gradient('.length; i < bgImage.length; i++) {
            if (bgImage[i] === '(') depth++;
            else if (bgImage[i] === ')') {
                if (depth === 0) { end = i; break; }
                depth--;
            }
        }
        if (end === -1) return null;
        const inner = bgImage.slice(idx + 'linear-gradient('.length, end);
        const parts = splitTopLevel(inner);
        if (parts.length < 2) return null;

        let angleDeg = 180;
        let stopStart = 0;
        const first = parts[0].toLowerCase();
        if (first.endsWith('deg')) {
            angleDeg = parseFloat(first);
            stopStart = 1;
        } else if (first.startsWith('to ')) {
            stopStart = 1;
            const dir = first.slice(3).trim();
            const map = {
                'top': 0, 'right': 90, 'bottom': 180, 'left': 270,
                'top right': 45, 'right top': 45,
                'bottom right': 135, 'right bottom': 135,
                'bottom left': 225, 'left bottom': 225,
                'top left': 315, 'left top': 315,
            };
            angleDeg = map[dir] ?? 180;
        }

        const rawStops = parts.slice(stopStart);
        const stops = [];
        rawStops.forEach((part) => {
            const m = part.match(/^(.*?)\s+(-?\d+(?:\.\d+)?%?)$/);
            let colorStr = part;
            let pos = null;
            if (m && !m[1].endsWith(',')) {
                colorStr = m[1].trim();
                const val = m[2];
                if (val.endsWith('%')) pos = parseFloat(val) / 100;
            }
            const c = parseColor(colorStr) || { r: 0, g: 0, b: 0, a: 0 };
            stops.push({ color: c, position: pos });
        });

        if (stops.length >= 2) {
            if (stops[0].position === null) stops[0].position = 0;
            if (stops[stops.length - 1].position === null) stops[stops.length - 1].position = 1;
            for (let i = 1; i < stops.length - 1; i++) {
                if (stops[i].position === null) {
                    stops[i].position = i / (stops.length - 1);
                }
            }
        }
        return { type: 'GRADIENT_LINEAR', angleDeg, stops };
    }

    function parseShadows(boxShadow) {
        if (!boxShadow || boxShadow === 'none') return { shadows: [], insetBorders: [] };
        const items = splitTopLevel(boxShadow);
        const shadows = [];
        const insetBorders = [];
        for (const item of items) {
            const isInset = /\binset\b/i.test(item);
            const cleaned = item.replace(/\binset\b/gi, '').trim();
            const colorMatch = cleaned.match(/(rgba?\([^)]+\)|hsla?\([^)]+\)|oklch\([^)]+\)|oklab\([^)]+\)|color\([^)]+\)|#[0-9a-fA-F]{3,8})/);
            const color = colorMatch ? parseColor(colorMatch[1]) : null;
            if (!color) continue;
            const withoutColor = cleaned.replace(colorMatch[1], '').trim();
            const nums = (withoutColor.match(/-?\d+(?:\.\d+)?px/g) || []).map((v) => parseFloat(v));
            const [x = 0, y = 0, blur = 0, spread = 0] = nums;
            if (isInset && x === 0 && y === 0 && blur === 0 && spread > 0) {
                insetBorders.push({ width: spread, color });
            } else if (blur > 0 || x !== 0 || y !== 0 || spread !== 0) {
                shadows.push({
                    type: isInset ? 'INNER_SHADOW' : 'DROP_SHADOW',
                    x, y, blur, spread, color,
                });
            }
        }
        return { shadows, insetBorders };
    }

    const imageUrls = new Map();
    function registerImage(url, w, h) {
        if (!url || url.startsWith('data:image/svg')) return url;
        const abs = url.startsWith('data:') ? url : new URL(url, location.href).href;
        const cur = imageUrls.get(abs);
        const isPng = /\.png(\?|$)/i.test(abs) || abs.startsWith('data:image/png');
        if (!cur || w > cur.maxW || h > cur.maxH) {
            imageUrls.set(abs, {
                maxW: Math.max(cur?.maxW || 0, Math.ceil(w || 0)),
                maxH: Math.max(cur?.maxH || 0, Math.ceil(h || 0)),
                isPng,
            });
        }
        return abs;
    }

    function extractBgUrl(bgImage) {
        if (!bgImage || bgImage === 'none') return null;
        const m = bgImage.match(/url\(["']?([^"')]+)["']?\)/);
        return m ? m[1] : null;
    }

    function serializeSvg(svgEl, rect) {
        const clone = svgEl.cloneNode(true);
        const cs = getComputedStyle(svgEl);
        const color = cs.color || '#000000';
        const resolvedColor = (() => {
            const c = parseColor(color);
            if (!c) return '#000000';
            const hex = (n) => Math.round(n * 255).toString(16).padStart(2, '0');
            return '#' + hex(c.r) + hex(c.g) + hex(c.b);
        })();

        clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
        const w = Math.max(1, Math.round(rect.width * 100) / 100);
        const h = Math.max(1, Math.round(rect.height * 100) / 100);
        clone.setAttribute('width', String(w));
        clone.setAttribute('height', String(h));
        if (!clone.getAttribute('viewBox')) {
            const vb = svgEl.viewBox?.baseVal;
            if (vb && vb.width && vb.height) {
                clone.setAttribute('viewBox', `${vb.x} ${vb.y} ${vb.width} ${vb.height}`);
            } else {
                clone.setAttribute('viewBox', `0 0 ${w} ${h}`);
            }
        }
        clone.removeAttribute('class');
        clone.removeAttribute('style');

        const origNodes = [svgEl, ...svgEl.querySelectorAll('*')];
        const cloneNodes = [clone, ...clone.querySelectorAll('*')];
        for (let i = 0; i < origNodes.length; i++) {
            const o = origNodes[i];
            const cNode = cloneNodes[i];
            if (!cNode) continue;
            const ocs = getComputedStyle(o);
            const tag = o.tagName.toLowerCase();
            if (['path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse'].includes(tag)) {
                const fill = ocs.fill;
                const stroke = ocs.stroke;
                if (fill && fill !== 'none') {
                    const fc = parseColor(fill);
                    if (fc) {
                        const hex = (n) => Math.round(n * 255).toString(16).padStart(2, '0');
                        cNode.setAttribute('fill', '#' + hex(fc.r) + hex(fc.g) + hex(fc.b));
                        if (fc.a < 0.99) cNode.setAttribute('fill-opacity', String(fc.a));
                    }
                } else {
                    cNode.setAttribute('fill', 'none');
                }
                if (stroke && stroke !== 'none') {
                    const sc = parseColor(stroke);
                    if (sc) {
                        const hex = (n) => Math.round(n * 255).toString(16).padStart(2, '0');
                        cNode.setAttribute('stroke', '#' + hex(sc.r) + hex(sc.g) + hex(sc.b));
                        if (sc.a < 0.99) cNode.setAttribute('stroke-opacity', String(sc.a));
                        if (ocs.strokeWidth) cNode.setAttribute('stroke-width', ocs.strokeWidth);
                        if (ocs.strokeLinecap) cNode.setAttribute('stroke-linecap', ocs.strokeLinecap);
                        if (ocs.strokeLinejoin) cNode.setAttribute('stroke-linejoin', ocs.strokeLinejoin);
                    }
                }
            }
            if (cNode.getAttribute('fill') === 'currentColor') cNode.setAttribute('fill', resolvedColor);
            if (cNode.getAttribute('stroke') === 'currentColor') cNode.setAttribute('stroke', resolvedColor);
        }
        return clone.outerHTML;
    }

    function applyTextTransform(str, transform) {
        if (transform === 'uppercase') return str.toUpperCase();
        if (transform === 'lowercase') return str.toLowerCase();
        if (transform === 'capitalize') return str.replace(/\b\w/g, (l) => l.toUpperCase());
        return str;
    }

    function normalizeFontFamily(cssFont) {
        if (!cssFont) return 'Montserrat';
        const lower = cssFont.toLowerCase();
        if (lower.includes('cormorant')) return 'Cormorant Garamond';
        if (lower.includes('montserrat')) return 'Montserrat';
        if (lower.includes('inter')) return 'Inter';
        if (lower.includes('mono') || lower.includes('jetbrains') || lower.includes('menlo')) return 'JetBrains Mono';
        return 'Montserrat';
    }

    function isHidden(el, cs, rect) {
        if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) === 0) return true;
        if (el.classList?.contains('sr-only')) return true;
        if (rect.width <= 0.5 && rect.height <= 0.5) return true;
        if (rect.width <= 1.5 && rect.height <= 1.5 && cs.overflow === 'hidden' && cs.position === 'absolute') return true;
        return false;
    }

    function getCornerRadii(cs, w, h) {
        const cap = Math.min(w, h) / 2;
        const p = (v) => {
            const n = parseFloat(v) || 0;
            return Math.min(Math.round(n * 10) / 10, Math.round(cap * 10) / 10);
        };
        return [
            p(cs.borderTopLeftRadius),
            p(cs.borderTopRightRadius),
            p(cs.borderBottomRightRadius),
            p(cs.borderBottomLeftRadius),
        ];
    }

    function extractPseudo(el, pseudo, parentRect) {
        const cs = getComputedStyle(el, pseudo);
        const content = cs.content;
        if (!content || content === 'none' || content === 'normal') return null;
        const bg = parseColor(cs.backgroundColor);
        const bgUrl = extractBgUrl(cs.backgroundImage);
        const text = content.replace(/^["']|["']$/g, '');
        const w = parseFloat(cs.width) || 0;
        const h = parseFloat(cs.height) || 0;
        if (!text && !bg && !bgUrl && (!w || !h)) return null;
        if (text && text.length > 0 && cs.position !== 'absolute') {
            return null;
        }
        if (bg && w > 0 && h > 0 && cs.position === 'absolute') {
            const left = parseFloat(cs.left) || 0;
            const top = parseFloat(cs.top) || 0;
            return {
                type: 'RECT',
                name: pseudo,
                x: Math.round((parentRect.left + left) * 10) / 10,
                y: Math.round((parentRect.top + top) * 10) / 10,
                w: Math.round(w * 10) / 10,
                h: Math.round(h * 10) / 10,
                fills: [{ type: 'SOLID', color: bg }],
                radii: getCornerRadii(cs, w, h),
            };
        }
        return null;
    }

    const pageWidth = document.documentElement.clientWidth;
    const pageHeight = Math.max(document.documentElement.scrollHeight, document.body.scrollHeight);
    const bodyBg = parseColor(getComputedStyle(document.body).backgroundColor)
        || parseColor(getComputedStyle(document.documentElement).backgroundColor)
        || { r: 0.0667, g: 0.051, b: 0.0118, a: 1 };

    function walk(el, depth = 0) {
        if (!el || el.nodeType !== 1) return null;
        const tag = el.tagName.toLowerCase();
        if (['script', 'style', 'noscript', 'template', 'link', 'meta', 'head', 'title', 'dialog'].includes(tag)) return null;

        const cs = getComputedStyle(el);
        const rect = el.getBoundingClientRect();
        if (isHidden(el, cs, rect)) return null;

        const x = Math.round((rect.left + window.scrollX) * 10) / 10;
        const y = Math.round((rect.top + window.scrollY) * 10) / 10;
        const w = Math.round(rect.width * 10) / 10;
        const h = Math.round(rect.height * 10) / 10;
        const opacity = Math.round(parseFloat(cs.opacity) * 1000) / 1000;

        if (tag === 'svg') {
            if (w < 1 || h < 1) return null;
            return {
                type: 'SVG',
                name: el.getAttribute('aria-label') || 'icon',
                x, y, w, h, opacity,
                svg: serializeSvg(el, rect),
            };
        }

        if (tag === 'img') {
            const src = el.currentSrc || el.getAttribute('src');
            if (!src) return null;
            const radii = getCornerRadii(cs, w, h);
            if (src.startsWith('data:image/svg+xml')) {
                try {
                    const decoded = src.includes(';base64,')
                        ? atob(src.split(';base64,')[1])
                        : decodeURIComponent(src.replace(/^data:image\/svg\+xml(?:;utf8)?,/, ''));
                    if (decoded.trim().startsWith('<svg')) {
                        // Jika SVG mengandung <text> (seperti avatar inisial), bangun sebagai FRAME + TEXT agar teks tetap muncul di Figma
                        const textMatch = decoded.match(/<text[^>]*>([^<]+)<\/text>/i);
                        if (textMatch) {
                            const initials = textMatch[1].trim();
                            return {
                                type: 'FRAME',
                                name: el.alt || 'Avatar',
                                tag: 'avatar',
                                x, y, w, h, opacity,
                                fills: [{ type: 'SOLID', color: { r: 0.0667, g: 0.051, b: 0.0118, a: 1 } }],
                                insetBorders: [{ width: 1, color: { r: 0.7843, g: 0.6314, b: 0.2863, a: 0.6 } }],
                                radii: [w / 2, w / 2, w / 2, w / 2],
                                clips: true,
                                children: [{
                                    type: 'TEXT',
                                    name: initials,
                                    x: x + Math.round((w - initials.length * 8) / 2),
                                    y: y + Math.round((h - 15) / 2),
                                    w: Math.max(12, initials.length * 9),
                                    h: 15,
                                    text: initials,
                                    fontFamily: 'Montserrat',
                                    fontWeight: 600,
                                    italic: false,
                                    fontSize: Math.round(w * 0.34),
                                    lineHeight: Math.round(w * 0.42),
                                    letterSpacing: 0,
                                    align: 'center',
                                    color: { r: 0.9725, g: 0.9137, b: 0.651, a: 1 },
                                    opacity: 1,
                                    singleLine: true,
                                }],
                            };
                        }
                        return { type: 'SVG', name: el.alt || 'avatar', x, y, w, h, opacity, radii, svg: decoded };
                    }
                } catch {}
            }
            const imgUrl = registerImage(src, w, h);
            return {
                type: 'IMAGE',
                name: el.alt || 'image',
                x, y, w, h, opacity, radii,
                src: imgUrl,
                objectFit: cs.objectFit || 'cover',
                grayscale: (cs.filter || '').includes('grayscale'),
                dim: (cs.filter || '').includes('brightness'),
            };
        }

        if (tag === 'iframe') {
            const radii = getCornerRadii(cs, w, h);
            return {
                type: 'MAP',
                name: el.title || 'Peta Lokasi',
                x, y, w, h, opacity, radii,
                title: el.title || 'Google Maps',
            };
        }

        const fills = [];
        const bgColor = parseColor(cs.backgroundColor);
        if (bgColor) fills.push({ type: 'SOLID', color: bgColor });

        const bgImage = cs.backgroundImage;
        if (bgImage && bgImage !== 'none') {
            const grad = parseLinearGradient(bgImage);
            if (grad) fills.push(grad);
            const bgUrl = extractBgUrl(bgImage);
            if (bgUrl && !bgUrl.startsWith('data:image/svg')) {
                fills.push({ type: 'IMAGE', src: registerImage(bgUrl, w, h), objectFit: cs.backgroundSize === 'contain' ? 'contain' : 'cover' });
            }
        }

        const { shadows, insetBorders } = parseShadows(cs.boxShadow);
        const borders = {
            t: parseFloat(cs.borderTopWidth) || 0,
            r: parseFloat(cs.borderRightWidth) || 0,
            b: parseFloat(cs.borderBottomWidth) || 0,
            l: parseFloat(cs.borderLeftWidth) || 0,
            tc: parseColor(cs.borderTopColor),
            rc: parseColor(cs.borderRightColor),
            bc: parseColor(cs.borderBottomColor),
            lc: parseColor(cs.borderLeftColor),
        };
        const hasBorder = (borders.t > 0 && borders.tc) || (borders.r > 0 && borders.rc) || (borders.b > 0 && borders.bc) || (borders.l > 0 && borders.lc);
        const radii = getCornerRadii(cs, w, h);
        const clips = ['hidden', 'clip', 'scroll', 'auto'].includes(cs.overflowX) || ['hidden', 'clip', 'scroll', 'auto'].includes(cs.overflowY);

        const children = [];

        if (tag === 'input' || tag === 'textarea' || tag === 'select') {
            const inputType = (el.getAttribute('type') || 'text').toLowerCase();
            if (inputType !== 'hidden' && inputType !== 'radio' && inputType !== 'checkbox' && inputType !== 'file') {
                let text = '';
                let isPlaceholder = false;
                if (tag === 'select') {
                    const opt = el.options?.[el.selectedIndex];
                    text = opt ? opt.textContent.trim() : '';
                } else if (inputType === 'password') {
                    text = el.value ? '••••••••' : (el.placeholder || '');
                    isPlaceholder = !el.value;
                } else {
                    text = el.value || el.placeholder || '';
                    isPlaceholder = !el.value;
                }
                if (text) {
                    const padL = parseFloat(cs.paddingLeft) || 0;
                    const padR = parseFloat(cs.paddingRight) || 0;
                    const padT = parseFloat(cs.paddingTop) || 0;
                    const padB = parseFloat(cs.paddingBottom) || 0;
                    const fontSize = parseFloat(cs.fontSize) || 14;
                    const lineHeight = parseFloat(cs.lineHeight) || fontSize * 1.4;
                    const innerH = Math.max(lineHeight, h - padT - padB);
                    const textY = tag === 'textarea'
                        ? y + padT
                        : y + padT + Math.max(0, (h - padT - padB - lineHeight) / 2);
                    const textColor = isPlaceholder
                        ? { r: 0.45, g: 0.43, b: 0.39, a: 1 }
                        : (parseColor(cs.color) || { r: 0.067, g: 0.051, b: 0.012, a: 1 });
                    children.push({
                        type: 'TEXT',
                        name: text.slice(0, 32),
                        x: Math.round((x + padL) * 10) / 10,
                        y: Math.round(textY * 10) / 10,
                        w: Math.max(4, Math.round((w - padL - padR) * 10) / 10),
                        h: Math.round(innerH * 10) / 10,
                        text: applyTextTransform(text, cs.textTransform),
                        fontFamily: normalizeFontFamily(cs.fontFamily),
                        fontWeight: parseInt(cs.fontWeight, 10) || 400,
                        italic: cs.fontStyle === 'italic',
                        fontSize: Math.round(fontSize * 10) / 10,
                        lineHeight: Math.round(lineHeight * 10) / 10,
                        letterSpacing: parseFloat(cs.letterSpacing) || 0,
                        align: cs.textAlign || 'left',
                        color: textColor,
                        opacity: 1,
                        singleLine: tag !== 'textarea',
                    });
                }
            }
            if ((inputType === 'checkbox' || inputType === 'radio') && el.checked) {
                children.push({
                    type: 'RECT',
                    name: 'checked-dot',
                    x: Math.round((x + w * 0.28) * 10) / 10,
                    y: Math.round((y + h * 0.28) * 10) / 10,
                    w: Math.round(w * 0.44 * 10) / 10,
                    h: Math.round(h * 0.44 * 10) / 10,
                    fills: [{ type: 'SOLID', color: { r: 1, g: 1, b: 1, a: 1 } }],
                    radii: [99, 99, 99, 99],
                });
            }
            if (tag === 'select' && bgImage && bgImage.includes('data:image/svg')) {
                children.push({
                    type: 'SVG',
                    name: 'chevron-down',
                    x: Math.round((x + w - 28) * 10) / 10,
                    y: Math.round((y + (h - 16) / 2) * 10) / 10,
                    w: 16,
                    h: 16,
                    opacity: 1,
                    svg: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="m6 9 6 6 6-6" stroke="#5C574E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                });
            }
        } else {
            const beforeNode = extractPseudo(el, '::before', { left: x, top: y });
            if (beforeNode) children.push(beforeNode);

            for (const child of el.childNodes) {
                if (child.nodeType === 3) {
                    const raw = child.textContent;
                    if (!raw || !raw.trim()) continue;
                    const range = document.createRange();
                    range.selectNodeContents(child);
                    const tr = range.getBoundingClientRect();
                    if (tr.width < 0.5 || tr.height < 0.5) continue;
                    const collapsed = raw.replace(/\s+/g, ' ').trim();
                    if (!collapsed) continue;
                    const fontSize = parseFloat(cs.fontSize) || 14;
                    const lineHeight = parseFloat(cs.lineHeight) || fontSize * 1.4;
                    const tx = Math.round((tr.left + window.scrollX) * 10) / 10;
                    const ty = Math.round((tr.top + window.scrollY) * 10) / 10;
                    const tw = Math.ceil(tr.width + 2);
                    const th = Math.ceil(tr.height + 1);
                    const textColor = parseColor(cs.color) || { r: 0.067, g: 0.051, b: 0.012, a: 1 };
                    const isSingleLine = tr.height <= lineHeight * 1.45;
                    children.push({
                        type: 'TEXT',
                        name: collapsed.slice(0, 36),
                        x: tx,
                        y: ty,
                        w: tw,
                        h: th,
                        text: applyTextTransform(collapsed, cs.textTransform),
                        fontFamily: normalizeFontFamily(cs.fontFamily),
                        fontWeight: parseInt(cs.fontWeight, 10) || 400,
                        italic: cs.fontStyle === 'italic',
                        fontSize: Math.round(fontSize * 10) / 10,
                        lineHeight: Math.round(lineHeight * 10) / 10,
                        letterSpacing: parseFloat(cs.letterSpacing) || 0,
                        align: cs.textAlign || 'left',
                        underline: (cs.textDecorationLine || '').includes('underline'),
                        color: textColor,
                        opacity: 1,
                        singleLine: isSingleLine,
                    });
                } else if (child.nodeType === 1) {
                    const childNode = walk(child, depth + 1);
                    if (childNode) {
                        if (Array.isArray(childNode)) children.push(...childNode);
                        else children.push(childNode);
                    }
                }
            }

            const afterNode = extractPseudo(el, '::after', { left: x, top: y });
            if (afterNode) children.push(afterNode);
        }

        const hasVisual = fills.length > 0 || hasBorder || insetBorders.length > 0 || shadows.length > 0 || opacity < 0.999;
        const keepContainer = hasVisual || clips || ['header', 'nav', 'main', 'section', 'article', 'aside', 'footer', 'form', 'table'].includes(tag);

        if (!keepContainer) {
            if (children.length === 0) return null;
            if (children.length === 1) return children[0];
            return children;
        }

        if (!hasVisual && children.length === 0) return null;

        const cls = typeof el.className === 'string' ? el.className.split(/\s+/).find((c) => c.startsWith('pa-') || c.startsWith('fi-')) : '';
        const name = el.getAttribute('aria-label') || el.id || cls || tag;

        return {
            type: 'FRAME',
            name: String(name).slice(0, 48),
            tag,
            x, y, w, h,
            opacity,
            fills,
            borders: hasBorder ? borders : null,
            insetBorders: insetBorders.length ? insetBorders : null,
            shadows: shadows.length ? shadows : null,
            radii,
            clips,
            children,
        };
    }

    function shiftSubtreeY(node, dy) {
        if (!node || dy === 0) return;
        node.y = Math.round((node.y + dy) * 10) / 10;
        if (Array.isArray(node.children)) {
            for (const c of node.children) shiftSubtreeY(c, dy);
        }
    }

    const rootChildren = [];
    for (const child of document.body.children) {
        const node = walk(child, 1);
        if (node) {
            const list = Array.isArray(node) ? node : [node];
            for (const item of list) {
                rootChildren.push(item);
            }
        }
    }

    // Sesuaikan elemen fixed bawah (navigasi bawah admin HP / bar WhatsApp sticky HP)
    // agar menempel di akhir halaman penuh, tidak memotong konten di tengah mockup.
    function adjustFixedNodes(nodes) {
        for (const n of nodes) {
            if (!n) continue;
            if (n.name === 'pa-bottom-nav' || n.name === 'Navigasi utama') {
                if (pageWidth < 1024 && n.y < pageHeight - n.h - 20) {
                    shiftSubtreeY(n, (pageHeight - n.h) - n.y);
                }
            }
            if (n.tag === 'aside' && n.name.includes('fi-sidebar') && pageWidth >= 1024 && n.h < pageHeight) {
                n.h = pageHeight;
            }
            if (Array.isArray(n.children)) adjustFixedNodes(n.children);
        }
    }
    adjustFixedNodes(rootChildren);

    // Deteksi elemen [data-sticky-bar] secara khusus bila tidak bernamakan class
    const stickyBar = document.querySelector('[data-sticky-bar]');
    if (stickyBar && pageWidth < 1024) {
        const sbRect = stickyBar.getBoundingClientRect();
        const targetY = Math.round((sbRect.top + window.scrollY) * 10) / 10;
        const dy = (pageHeight - sbRect.height) - targetY;
        if (dy > 20) {
            for (const n of rootChildren) {
                if (Math.abs(n.y - targetY) < 2 && Math.abs(n.w - sbRect.width) < 4) {
                    shiftSubtreeY(n, dy);
                }
            }
        }
    }

    return {
        width: pageWidth,
        height: pageHeight,
        background: bodyBg,
        children: rootChildren,
        images: Object.fromEntries(imageUrls.entries()),
    };
}

const EXTRACT_PAGE_SCRIPT = `(${extractPageInBrowser.toString()})()`;

/**
 * Mengambil gambar unik lewat Chrome (untuk dukungan WebP -> JPEG/PNG resize di Canvas,
 * karena Figma Plugin API hanya mendukung PNG/JPEG/GIF, bukan WebP mentah!).
 */
async function encodeImagesInChrome(cdp, imageMetaMap) {
    const entries = Object.entries(imageMetaMap);
    console.log(`Mengonversi ${entries.length} gambar unik ke PNG/JPEG terkompresi untuk Figma...`);
    const encoded = {};

    // Proses dalam batch kecil agar tidak membebani memori browser
    const BATCH = 6;
    for (let i = 0; i < entries.length; i += BATCH) {
        const slice = entries.slice(i, i + BATCH);
        const batchResult = await cdp.eval(`(async () => {
            const items = ${JSON.stringify(slice)};
            const out = {};
            for (const [url, meta] of items) {
                try {
                    const img = new Image();
                    img.crossOrigin = 'anonymous';
                    await new Promise((res, rej) => {
                        const t = setTimeout(() => rej(new Error('timeout')), 6000);
                        img.onload = () => { clearTimeout(t); res(); };
                        img.onerror = () => { clearTimeout(t); rej(new Error('load err')); };
                        img.src = url;
                    });
                    const maxSide = meta.maxW > 900 ? 1280 : Math.max(320, Math.min(800, Math.round(Math.max(meta.maxW, meta.maxH) * 1.25)));
                    let tw = img.naturalWidth || 1;
                    let th = img.naturalHeight || 1;
                    const scale = Math.min(1, maxSide / Math.max(tw, th));
                    tw = Math.max(1, Math.round(tw * scale));
                    th = Math.max(1, Math.round(th * scale));

                    const canvas = document.createElement('canvas');
                    canvas.width = tw;
                    canvas.height = th;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, tw, th);

                    // Cek transparansi (misalnya logo putih PNG/WebP di latar gelap)
                    let hasAlpha = false;
                    if (tw <= 600 && th <= 300) {
                        const data = ctx.getImageData(0, 0, tw, th).data;
                        for (let p = 3; p < data.length; p += 16) {
                            if (data[p] < 250) { hasAlpha = true; break; }
                        }
                    }
                    const dataUrl = (hasAlpha || meta.isPng)
                        ? canvas.toDataURL('image/png')
                        : canvas.toDataURL('image/jpeg', 0.80);
                    out[url] = dataUrl.split(',')[1];
                } catch (e) {
                    // Lewati gambar eksternal/gagal
                }
            }
            return out;
        })()`);
        Object.assign(encoded, batchResult || {});
    }
    return encoded;
}

async function captureScreen(cdp, screen, width) {
    const isMobile = width <= 480;
    const viewH = isMobile ? 844 : 900;
    const url = `${BASE_URL}${screen.path}`;
    await setViewport(cdp, width, viewH, isMobile);
    await navigateAndWait(cdp, url);

    // Gulir bertahap untuk memicu semua lazy images & memastikan ukuran akhir stabil, lalu kembali ke atas
    await cdp.eval(`(async () => {
        const h = document.body.scrollHeight;
        for (let y = 0; y <= h; y += 800) {
            window.scrollTo(0, y);
            await new Promise(r => setTimeout(r, 40));
        }
        window.scrollTo(0, 0);
        await new Promise(r => setTimeout(r, 150));
    })()`);

    const data = await cdp.eval(EXTRACT_PAGE_SCRIPT);
    return {
        id: `${screen.id}-${width}`,
        group: screen.group,
        title: screen.title,
        viewport: isMobile ? 'mobile' : 'desktop',
        width,
        height: data.height,
        path: screen.path,
        background: data.background,
        children: data.children,
        images: data.images,
    };
}

function replaceImageUrlsWithHashes(node, urlToHash) {
    if (!node) return;
    if (node.type === 'IMAGE' && node.src && urlToHash[node.src]) {
        node.imageHash = urlToHash[node.src];
        delete node.src;
    }
    if (Array.isArray(node.fills)) {
        for (const fill of node.fills) {
            if (fill.type === 'IMAGE' && fill.src && urlToHash[fill.src]) {
                fill.imageHash = urlToHash[fill.src];
                delete fill.src;
            }
        }
    }
    if (Array.isArray(node.children)) {
        for (const child of node.children) {
            replaceImageUrlsWithHashes(child, urlToHash);
        }
    }
}

async function main() {
    fs.mkdirSync(DATA_DIR, { recursive: true });
    const port = 9222 + Math.floor(Math.random() * 500);
    const { proc, userDataDir, wsUrl } = await launchChrome(port);
    const cdp = new CDPClient(wsUrl);

    try {
        await cdp.connect();
        await cdp.send('Page.enable');
        await cdp.send('Runtime.enable');

        const results = [];
        const allImageMeta = {};
        let loggedIn = false;

        for (const screen of SCREENS) {
            if (screen.auth && !loggedIn) {
                await loginAdmin(cdp);
                loggedIn = true;
            }
            for (const width of screen.viewports) {
                process.stdout.write(`Menangkap ${screen.group} | ${screen.title} (${width}px)... `);
                const captured = await captureScreen(cdp, screen, width);
                for (const [url, meta] of Object.entries(captured.images)) {
                    const prev = allImageMeta[url];
                    if (!prev || meta.maxW > prev.maxW || meta.maxH > prev.maxH) {
                        allImageMeta[url] = meta;
                    }
                }
                delete captured.images;
                results.push(captured);
                console.log(`OK (${captured.width}x${captured.height})`);
            }
        }

        // Kembali ke origin localhost sebelum encode image agar CORS aman
        await navigateAndWait(cdp, BASE_URL);
        const encodedImages = await encodeImagesInChrome(cdp, allImageMeta);

        // Deduplikasi gambar dengan hash pendek
        const urlToHash = {};
        const imagesByHash = {};
        for (const [url, b64] of Object.entries(encodedImages)) {
            const hash = createHash('sha1').update(b64).digest('hex').slice(0, 12);
            urlToHash[url] = hash;
            imagesByHash[hash] = b64;
        }

        for (const screen of results) {
            for (const child of screen.children) {
                replaceImageUrlsWithHashes(child, urlToHash);
            }
        }

        const bundle = {
            generatedAt: new Date().toISOString(),
            baseUrl: BASE_URL,
            screens: results,
            images: imagesByHash,
        };

        const outPath = path.join(DATA_DIR, 'pasaraset-screens.json');
        fs.writeFileSync(outPath, JSON.stringify(bundle));
        const sizeMb = (fs.statSync(outPath).size / (1024 * 1024)).toFixed(2);
        console.log(`\nSelesai! ${results.length} layar dan ${Object.keys(imagesByHash).length} gambar unik disimpan ke ${outPath} (${sizeMb} MB).`);
    } finally {
        cdp.close();
        proc.kill('SIGTERM');
        try {
            fs.rmSync(userDataDir, { recursive: true, force: true });
        } catch {}
    }
}

main().catch((err) => {
    console.error(err);
    process.exit(1);
});
