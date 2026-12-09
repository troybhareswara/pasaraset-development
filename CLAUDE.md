# PasarAset — Panduan Proyek

Website katalog aset di Bali — properti (jual & sewa) serta mobil, motor, dan aset lainnya (jual saja) — satu owner/admin.
**Sumber kebenaran: [ARSITEKTUR.md](ARSITEKTUR.md)** (skema, enum, route, UI, keamanan, deploy) — termasuk bagian
"Catatan Implementasi" di akhirnya. Rencana kerja per fase: [PROMPT.md](PROMPT.md). Perluasan aset non-properti: §16. Jangan tambah fitur di luar §15–16.

## Stack
Laravel 13 (PHP 8.3+) · MySQL/MariaDB · Filament v5 (`/admin`) · Blade + Tailwind v4 + Alpine.js · Montserrat + Cormorant Garamond ·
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
- Identitas brand resmi: `design-system/pasaraset/brand.md` (PDF 7 hlm.) — tema **gelap + area terang** sejak redesign Figma (header, hero, kepala katalog, footer gelap; katalog, detail, kartu di permukaan terang `surface-light`/`surface-white`), palet resmi, Montserrat + serif
  Cormorant Garamond (`lining-nums`). Tombol emas berteks charcoal. Utility: `btn-primary/outline/secondary/round` (latar gelap), `btn-ink/line` (latar terang), `heading` (warna ikut permukaan), `kicker`, `chip`, `field`, `field-light`, `surface-light/white`.
- UI publik: hanya token `@theme` di `resources/css/app.css` (tanpa hex mentah); ikuti
  `design-system/pasaraset/MASTER.md` dan prinsip §9.4 (bukan "AI slop"). Ikon: Heroicons, tanpa emoji.
- Halaman publik tanpa Livewire. Form filter katalog = GET biasa.
- API Filament v5 / medialibrary: cek kode di `vendor/` atau dokumentasi versi terpasang, jangan menebak.
- Penyimpangan teknis dari ARSITEKTUR.md dicatat di "Catatan Implementasi".
- Tampilan listing apa pun (kartu, carousel, WhatsApp) lewat kontrak `App\Contracts\Listing`, bukan model langsung.
- Jangan commit `.env`.
