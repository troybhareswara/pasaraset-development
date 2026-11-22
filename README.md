# PasarAset

Website katalog properti (jual & sewa) di Bali. Pengunjung menjelajah katalog lalu menghubungi owner lewat WhatsApp;
owner mengelola listing dan pengaturan situs di panel admin `/admin`.

**Stack:** Laravel 13 · PHP 8.3+ · MySQL/MariaDB · Filament v5 · Blade + Tailwind CSS v4 + Alpine.js ·
spatie/laravel-medialibrary · Pest.

Dokumen penting:
- [ARSITEKTUR.md](ARSITEKTUR.md) — sumber kebenaran (skema, route, UI, keamanan) + *Catatan Implementasi*
- [design-system/pasaraset/MASTER.md](design-system/pasaraset/MASTER.md) — design system & Brand Overrides
- [deploy/DEPLOY-HOSTINGER.md](deploy/DEPLOY-HOSTINGER.md) — panduan deploy ke Hostinger

---

## Menjalankan di komputer lokal

### 1. Prasyarat

- **PHP 8.3+** dengan ekstensi `gd`, `intl`, `fileinfo`, `zip`, `exif`, `pdo_mysql`
- **Composer 2**, **Node.js 20+** & npm
- **MySQL/MariaDB** — pilih salah satu: XAMPP, Laragon (Windows), atau Herd/DBngin (macOS)

### 2. Pasang proyek

```bash
git clone <url-repo> pasaraset && cd pasaraset
composer install
npm install
cp .env.example .env
php artisan key:generate
```

### 3. Database

Buat database kosong bernama `pasaraset` (lewat phpMyAdmin atau perintah di bawah), lalu sesuaikan `DB_*` di `.env`.

```bash
mysql -u root -e "CREATE DATABASE pasaraset CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

| Tool | `DB_HOST` | `DB_USERNAME` | `DB_PASSWORD` |
|---|---|---|---|
| XAMPP | `127.0.0.1` | `root` | *(kosong)* |
| Laragon | `127.0.0.1` | `root` | *(kosong)* |
| Herd + DBngin | `127.0.0.1` | `root` | *(kosong)* |

### 4. Akun admin

Isi di `.env`:

```dotenv
ADMIN_NAME="Owner PasarAset"
ADMIN_EMAIL=admin@pasaraset.test
ADMIN_PASSWORD=password-anda
```

Hanya email `ADMIN_EMAIL` yang boleh masuk panel admin.

### 5. Migrasi + data

```bash
php artisan migrate --seed      # buat tabel + admin + pengaturan default + 8 listing demo (hanya di APP_ENV=local)
php artisan storage:link        # agar foto bisa dibuka dari browser
```

Ingin mengulang dari nol? `php artisan migrate:fresh --seed`.
Seeder demo (`DemoPropertySeeder`) membuat foto placeholder secara lokal dengan GD, jadi bisa jalan tanpa internet.

### 6. Jalankan

```bash
php artisan serve     # http://localhost:8000
npm run dev           # (terminal kedua) Vite, CSS/JS otomatis ter-refresh saat diedit
```

- Website: http://localhost:8000
- Panel admin: http://localhost:8000/admin

---

## Perintah penting

| Perintah | Fungsi |
|---|---|
| `npm run build` | Build CSS/JS produksi ke `public/build` (**wajib sebelum commit** jika mengubah tampilan) |
| `php artisan test` | Jalankan semua test (Pest, memakai SQLite in-memory) |
| `./vendor/bin/pint` | Merapikan format kode PHP |
| `php artisan migrate:fresh --seed` | Reset database + data demo |
| `php artisan optimize:clear` | Hapus semua cache (config, route, view) |

---

## Struktur singkat

```
app/Enums/              # tipe listing, jenis, status, satuan harga, sertifikat, fasilitas, kabupaten
app/Models/Property.php # model utama: scope public()/filter(), kode PA-0001, slug, konversi foto WebP
app/Support/            # Money (format Rupiah), Area (m² + are), WhatsApp, Settings (ber-cache), Html (sanitasi)
app/Filament/           # panel admin: resource Properti, halaman Pengaturan Situs, widget dasbor
app/Http/Controllers/   # halaman publik, redirect WhatsApp, sitemap
resources/views/        # Blade: layouts, components (card, galeri, filter, SEO, ...), halaman
resources/css/app.css   # design token (@theme) — satu-satunya tempat mengganti warna
deploy/                 # deploy.sh + panduan Hostinger
```

## Deploy

Lihat [deploy/DEPLOY-HOSTINGER.md](deploy/DEPLOY-HOSTINGER.md). Ringkasnya: build asset di lokal → push ke GitHub →
di server `git clone`, `composer2 install --no-dev`, isi `.env`, `migrate`, seed admin & pengaturan, `storage:link`, `optimize`.
Update berikutnya cukup `bash deploy/deploy.sh`.
