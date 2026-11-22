# PasarAset — Panduan Proyek

Website katalog properti (jual & sewa) di Bali, satu owner/admin.
**Sumber kebenaran: [ARSITEKTUR.md](ARSITEKTUR.md)** (skema, enum, route, UI, keamanan, deploy) — termasuk bagian
"Catatan Implementasi" di akhirnya. Rencana kerja per fase: [PROMPT.md](PROMPT.md). Jangan tambah fitur di luar §15.

## Stack
Laravel 13 (PHP 8.3+) · MySQL/MariaDB · Filament v5 (`/admin`) · Blade + Tailwind v4 + Alpine.js ·
spatie/laravel-medialibrary (konversi WebP `nonQueued`) · symfony/html-sanitizer · Pest.
Hosting: Hostinger Business (shared), dev domain `pasar.bhareswara.site`.

## Perintah
```bash
php artisan serve          # server lokal (MySQL dari XAMPP di 127.0.0.1:3306, db `pasaraset`)
npm run dev                # Vite dev server
npm run build              # build asset produksi (public/build ikut di-commit)
php artisan test           # Pest (SQLite in-memory)
./vendor/bin/pint          # format kode
php artisan migrate:fresh --seed   # reset DB + seeder (demo hanya di env local)
```

## Konvensi
- Identifier kode **bahasa Inggris**; teks UI, label enum, pesan validasi, URL publik **bahasa Indonesia**.
- Locale `id`, timezone `Asia/Makassar`, `QUEUE_CONNECTION=sync` (tanpa queue worker/cron).
- Blade selalu `{{ }}`; `{!! !!}` hanya untuk HTML yang sudah disanitasi.
- UI publik: hanya token `@theme` di `resources/css/app.css` (tanpa hex mentah); ikuti
  `design-system/pasaraset/MASTER.md` dan prinsip §9.4 (bukan "AI slop"). Ikon: Heroicons, tanpa emoji.
- Halaman publik tanpa Livewire. Form filter katalog = GET biasa.
- API Filament v5 / medialibrary: cek kode di `vendor/` atau dokumentasi versi terpasang, jangan menebak.
- Penyimpangan teknis dari ARSITEKTUR.md dicatat di "Catatan Implementasi".
- Jangan commit `.env`.
