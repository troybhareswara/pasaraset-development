#!/usr/bin/env node
/**
 * Membungkus data pasaraset-screens.json ke dalam ui.html untuk Figma Local Development Plugin,
 * sehingga user cukup klik 1 tombol di aplikasi Figma Desktop Mac tanpa perlu server atau kuota MCP.
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PLUGIN_DIR = path.resolve(__dirname, '..');
const DATA_PATH = path.join(PLUGIN_DIR, 'data', 'pasaraset-screens.json');
const UI_PATH = path.join(PLUGIN_DIR, 'ui.html');

if (!fs.existsSync(DATA_PATH)) {
  console.error('Data belum ada. Jalankan capture.mjs terlebih dahulu.');
  process.exit(1);
}

const rawJson = fs.readFileSync(DATA_PATH, 'utf8');
const parsed = JSON.parse(rawJson);
// Aman untuk disisipkan di tag <script>
const safeJson = rawJson.replace(/<\/script/gi, '<\\/script');

const html = `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <title>PasarAset UI/UX Mockup Importer</title>
  <style>
    :root {
      --ink: #110d03;
      --charcoal: #252422;
      --gold: #c8a149;
      --gold-light: #f8e9a6;
      --canvas: #f2f2f2;
      --muted: #5c574e;
      --line: rgba(17, 13, 3, 0.12);
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: var(--canvas);
      color: var(--ink);
      font-size: 13px;
      line-height: 1.45;
      display: flex;
      flex-direction: column;
      height: 100vh;
    }
    .header {
      background: var(--ink);
      color: #fff;
      padding: 16px 18px;
      border-bottom: 1px solid rgba(200, 161, 73, 0.3);
    }
    .header h1 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      letter-spacing: 0.02em;
      color: var(--gold-light);
    }
    .header p {
      margin: 4px 0 0;
      font-size: 12px;
      color: #b9b3a8;
    }
    .toolbar {
      display: flex;
      gap: 6px;
      padding: 10px 16px;
      background: #fff;
      border-bottom: 1px solid var(--line);
      flex-wrap: wrap;
    }
    .chip {
      border: 1px solid var(--line);
      background: #fff;
      color: var(--ink);
      border-radius: 2px;
      padding: 5px 10px;
      font-size: 11.5px;
      font-weight: 600;
      cursor: pointer;
    }
    .chip:hover { border-color: var(--gold); }
    .chip.active {
      background: var(--ink);
      color: var(--gold-light);
      border-color: var(--ink);
    }
    .list {
      flex: 1;
      overflow-y: auto;
      padding: 12px 16px;
    }
    .group-title {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--muted);
      margin: 10px 0 6px;
    }
    .group-title:first-child { margin-top: 0; }
    .item {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 6px 8px;
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 2px;
      margin-bottom: 5px;
      cursor: pointer;
    }
    .item:hover { border-color: rgba(200, 161, 73, 0.7); }
    .item input { margin: 0; accent-color: var(--ink); cursor: pointer; }
    .item-title { flex: 1; font-weight: 500; font-size: 12.5px; }
    .item-meta {
      font-size: 11px;
      color: var(--muted);
      background: #f5f4f0;
      padding: 2px 6px;
      border-radius: 2px;
      font-variant-numeric: tabular-nums;
    }
    .footer {
      background: #fff;
      border-top: 1px solid var(--line);
      padding: 12px 16px;
    }
    .progress-wrap {
      display: none;
      margin-bottom: 10px;
    }
    .progress-wrap.show { display: block; }
    .progress-bar {
      height: 6px;
      background: #e6e3dc;
      border-radius: 2px;
      overflow: hidden;
      margin-top: 6px;
    }
    .progress-fill {
      height: 100%;
      width: 0%;
      background: linear-gradient(90deg, var(--gold-light), var(--gold));
      transition: width 180ms ease;
    }
    .status {
      font-size: 12px;
      color: var(--muted);
    }
    .status.error { color: #b91c1c; font-weight: 600; }
    .status.done { color: #15803d; font-weight: 600; }
    .actions {
      display: flex;
      gap: 8px;
    }
    .btn-primary {
      flex: 1;
      background: linear-gradient(90deg, var(--gold-light), var(--gold));
      color: var(--ink);
      border: 0;
      border-radius: 2px;
      padding: 10px 14px;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
    }
    .btn-primary:disabled { opacity: 0.55; cursor: not-allowed; }
    .btn-secondary {
      background: #fff;
      color: var(--ink);
      border: 1px solid var(--line);
      border-radius: 2px;
      padding: 10px 12px;
      font-size: 12.5px;
      font-weight: 600;
      cursor: pointer;
    }
  </style>
</head>
<body>
  <div class="header">
    <h1>PasarAset UI/UX Mockup Importer</h1>
    <p id="meta-info">Memuat paket layar PasarAset...</p>
  </div>

  <div class="toolbar">
    <button type="button" class="chip active" data-preset="all">Semua (${parsed.screens.length})</button>
    <button type="button" class="chip" data-preset="customer">Customer</button>
    <button type="button" class="chip" data-preset="admin">Admin</button>
    <button type="button" class="chip" data-preset="desktop">Desktop 1440</button>
    <button type="button" class="chip" data-preset="mobile">Mobile 390</button>
  </div>

  <div class="list" id="screen-list"></div>

  <div class="footer">
    <div class="progress-wrap" id="progress-wrap">
      <div class="status" id="status-text">Menyiapkan...</div>
      <div class="progress-bar"><div class="progress-fill" id="progress-fill"></div></div>
    </div>
    <div class="actions">
      <button type="button" class="btn-primary" id="btn-build">Bangun Mockup di Figma</button>
      <button type="button" class="btn-secondary" id="btn-close">Tutup</button>
    </div>
  </div>

  <script id="pasaraset-data" type="application/json">${safeJson}</script>
  <script>
    const bundle = JSON.parse(document.getElementById('pasaraset-data').textContent);
    const listEl = document.getElementById('screen-list');
    const metaEl = document.getElementById('meta-info');
    const btnBuild = document.getElementById('btn-build');
    const btnClose = document.getElementById('btn-close');
    const progressWrap = document.getElementById('progress-wrap');
    const statusText = document.getElementById('status-text');
    const progressFill = document.getElementById('progress-fill');

    metaEl.textContent = bundle.screens.length + ' layar siap impor (Customer & Admin, Desktop 1440px & Mobile 390px) · 0 kuota MCP';

    const selected = new Set(bundle.screens.map((s) => s.id));

    function renderList() {
      listEl.innerHTML = '';
      for (const group of ['customer', 'admin']) {
        const screens = bundle.screens.filter((s) => s.group === group);
        if (!screens.length) continue;
        const h = document.createElement('div');
        h.className = 'group-title';
        h.textContent = group === 'customer' ? 'Customer (Web Publik)' : 'Admin Panel (/admin)';
        listEl.appendChild(h);

        for (const s of screens) {
          const label = document.createElement('label');
          label.className = 'item';
          const cb = document.createElement('input');
          cb.type = 'checkbox';
          cb.checked = selected.has(s.id);
          cb.addEventListener('change', () => {
            if (cb.checked) selected.add(s.id);
            else selected.delete(s.id);
            updateBuildLabel();
          });

          const title = document.createElement('span');
          title.className = 'item-title';
          title.textContent = s.title;

          const meta = document.createElement('span');
          meta.className = 'item-meta';
          meta.textContent = (s.viewport === 'desktop' ? '1440' : '390') + 'x' + s.height;

          label.appendChild(cb);
          label.appendChild(title);
          label.appendChild(meta);
          listEl.appendChild(label);
        }
      }
      updateBuildLabel();
    }

    function updateBuildLabel() {
      btnBuild.disabled = selected.size === 0;
      btnBuild.textContent = 'Bangun ' + selected.size + ' Layar di Figma';
    }

    document.querySelectorAll('.chip').forEach((chip) => {
      chip.addEventListener('click', () => {
        document.querySelectorAll('.chip').forEach((c) => c.classList.remove('active'));
        chip.classList.add('active');
        const p = chip.dataset.preset;
        selected.clear();
        for (const s of bundle.screens) {
          if (
            p === 'all' ||
            (p === 'customer' && s.group === 'customer') ||
            (p === 'admin' && s.group === 'admin') ||
            (p === 'desktop' && s.viewport === 'desktop') ||
            (p === 'mobile' && s.viewport === 'mobile')
          ) {
            selected.add(s.id);
          }
        }
        renderList();
      });
    });

    function base64ToBytes(b64) {
      const bin = atob(b64);
      const bytes = new Uint8Array(bin.length);
      for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
      return bytes;
    }

    function collectHashes(node, out) {
      if (!node) return;
      if (node.imageHash) out.add(node.imageHash);
      if (Array.isArray(node.fills)) {
        for (const f of node.fills) if (f.imageHash) out.add(f.imageHash);
      }
      if (Array.isArray(node.children)) {
        for (const c of node.children) collectHashes(c, out);
      }
    }

    let queue = [];
    let currentIdx = 0;
    const sentHashes = new Set();

    function sendNextScreen() {
      if (currentIdx >= queue.length) {
        parent.postMessage({ pluginMessage: { type: 'finish-import' } }, '*');
        return;
      }
      const screen = queue[currentIdx];
      const pct = Math.round((currentIdx / queue.length) * 100);
      progressFill.style.width = pct + '%';
      statusText.className = 'status';
      statusText.textContent = 'Membangun (' + (currentIdx + 1) + '/' + queue.length + '): ' + screen.title + ' (' + screen.width + 'px)...';

      // Kirim gambar unik yang dibutuhkan layar ini bila belum dikirim ke code.js
      const needed = new Set();
      for (const child of screen.children || []) collectHashes(child, needed);
      const toSend = [];
      for (const h of needed) {
        if (!sentHashes.has(h) && bundle.images[h]) {
          sentHashes.add(h);
          toSend.push({ hash: h, bytes: base64ToBytes(bundle.images[h]) });
        }
      }

      if (toSend.length > 0) {
        parent.postMessage({ pluginMessage: { type: 'register-images', items: toSend } }, '*');
      } else {
        parent.postMessage({ pluginMessage: { type: 'build-screen', screen } }, '*');
      }
    }

    window.onmessage = (event) => {
      const msg = event.data && event.data.pluginMessage;
      if (!msg) return;
      if (msg.type === 'ready-for-screens') {
        sendNextScreen();
      } else if (msg.type === 'images-registered') {
        const screen = queue[currentIdx];
        parent.postMessage({ pluginMessage: { type: 'build-screen', screen } }, '*');
      } else if (msg.type === 'screen-built') {
        currentIdx++;
        sendNextScreen();
      } else if (msg.type === 'import-done') {
        progressFill.style.width = '100%';
        statusText.className = 'status done';
        statusText.textContent = 'Selesai! ' + msg.createdCount + ' layar berhasil dibangun di Figma.';
        btnBuild.disabled = false;
        btnBuild.textContent = 'Bangun Ulang';
      } else if (msg.type === 'error') {
        statusText.className = 'status error';
        statusText.textContent = 'Galat: ' + msg.message;
        btnBuild.disabled = false;
      }
    };

    btnBuild.addEventListener('click', () => {
      // Urutkan: Customer desktop -> Customer mobile -> Admin desktop -> Admin mobile
      // agar baris desktop selesai dulu sebelum baris mobile menentukan posisi Y di bawahnya.
      const order = { 'customer:desktop': 1, 'customer:mobile': 2, 'admin:desktop': 3, 'admin:mobile': 4 };
      queue = bundle.screens
        .filter((s) => selected.has(s.id))
        .sort((a, b) => (order[a.group + ':' + a.viewport] || 9) - (order[b.group + ':' + b.viewport] || 9));
      currentIdx = 0;
      progressWrap.classList.add('show');
      progressFill.style.width = '2%';
      statusText.className = 'status';
      statusText.textContent = 'Memulai impor ' + queue.length + ' layar...';
      btnBuild.disabled = true;
      parent.postMessage({ pluginMessage: { type: 'start-import' } }, '*');
    });

    btnClose.addEventListener('click', () => {
      parent.postMessage({ pluginMessage: { type: 'close' } }, '*');
    });

    renderList();
  </script>
</body>
</html>
`;

fs.writeFileSync(UI_PATH, html);
const sizeMb = (fs.statSync(UI_PATH).size / (1024 * 1024)).toFixed(2);
console.log(`ui.html berhasil dibuat di ${UI_PATH} (${sizeMb} MB, ${parsed.screens.length} layar).`);
