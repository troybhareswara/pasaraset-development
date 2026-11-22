# One-Shot Prompt — PasarAset (untuk Claude Code di VS Code)

> Cara pakai: taruh `ARSITEKTUR.md` di root folder proyek (folder kosong), buka folder itu di VS Code,
> pastikan skill **ui-ux-pro-max** sudah terpasang, lalu salin seluruh blok di bawah ke Claude Code.

---

```
Kamu adalah senior fullstack Laravel developer sekaligus UI engineer. Bangun website PasarAset dari nol sampai siap deploy, sesuai ARSITEKTUR.md di root folder ini.

## Konteks
- PasarAset = website katalog properti (jual & sewa) di Provinsi Bali, milik satu owner.
- Pengunjung: lihat katalog → detail properti (foto, spesifikasi, deskripsi, peta) → klik WhatsApp ke owner. Tidak ada pembayaran online & tidak ada registrasi user.
- Owner: satu-satunya admin, login di /admin (Filament v5) untuk CRUD properti (maks. 7 foto/properti) dan mengubah pengaturan situs (logo bisa diganti, nomor WA, kontak, teks beranda).
- Stack: Laravel 13 (PHP 8.3+), MySQL, Filament v5, Blade + Tailwind CSS v4 + Alpine.js, spatie/laravel-medialibrary, Pest. Hosting: Hostinger Business (shared hosting).
- Saya mahasiswa yang paham dasar pemrograman: tulis kode yang bersih, idiomatis Laravel, mudah dibaca, dengan komentar singkat di bagian yang tidak jelas dengan sendirinya.

## Aturan kerja
1. BACA ARSITEKTUR.md SELURUHNYA terlebih dahulu. Dokumen itu sumber kebenaran: skema data, enum, route, halaman, aturan UI, keamanan, test, dan deploy. Jangan menambah fitur di luar lingkup (§15).
2. Jika ada hal yang ambigu atau keputusan yang menyimpang dari ARSITEKTUR.md, BERHENTI dan tanya saya. Jika kamu terpaksa menyimpang karena alasan teknis (mis. API Filament v5 berbeda), catat di bagian "Catatan Implementasi" di akhir ARSITEKTUR.md.
3. Buat CLAUDE.md di root berisi ringkasan konvensi proyek, perintah penting (dev, test, build), dan rujukan ke ARSITEKTUR.md.
4. Buat todo list per fase di bawah dan kerjakan berurutan. Di akhir setiap fase: jalankan `php artisan test` (dan `npm run build` bila menyentuh frontend), perbaiki semua error, lalu beri ringkasan singkat sebelum lanjut.
5. Identifier kode dalam bahasa Inggris; semua teks UI, label, pesan validasi, dan URL publik dalam bahasa Indonesia.
6. Jangan pernah mencetak HTML mentah yang belum disanitasi. Jangan commit .env.
7. Untuk paket pihak ketiga (Filament v5, medialibrary, plugin), cek versi terpasang dan dokumentasinya. Jangan menebak API.

## Fase

### Fase 0 — Setup
- Buat proyek Laravel 13 di folder ini (tanpa starter kit, test runner Pest). Konfigurasi .env lokal (MySQL), APP_LOCALE=id, timezone Asia/Makassar, QUEUE_CONNECTION=sync.
- Install: filament/filament ^5, filament/spatie-laravel-media-library-plugin, spatie/laravel-medialibrary, alpinejs. Set up panel Filament di /admin (login saja).
- Tambahkan variabel ADMIN_* ke .env.example (§14).

### Fase 1 — Data layer
- Semua Enum di app/Enums (§4.3) dengan label Indonesia (implement HasLabel, HasColor/HasIcon bila relevan).
- Migration properties (§4.1, termasuk index & soft delete), settings (§4.5), tabel media.
- Model Property (casts enum, json facilities, HasMedia + konversi thumb/large/og nonQueued WebP, scope `public()`, `filter($request)`, auto `code` PA-0001, auto `slug` unik, auto `published_at`). Model Setting + App\Support\Settings (cache).
- App\Support\Money, Area, WhatsApp (§8).
- Seeder: AdminUserSeeder (dari env), SettingSeeder (default PasarAset), DemoPropertySeeder (HANYA local: 8 listing Bali realistis dengan variasi jenis/tipe/kabupaten/status; gambar placeholder dibuat lokal dengan GD, tanpa download dari internet).
- Unit test untuk Money, Area, WhatsApp.

### Fase 2 — Panel admin (Filament v5)
- AdminPanelProvider: warna primary = palet brand hijau (§9.2), font Plus Jakarta Sans, brandName/brandLogo/favicon dari Settings (fallback teks "PasarAset"), bahasa Indonesia, link "Lihat Website".
- User implements FilamentUser, canAccessPanel hanya untuk ADMIN_EMAIL.
- PropertyResource lengkap sesuai §7.3: form bertahap dengan field tampil/sembunyi live per jenis (§4.4), opsi price_unit menyesuaikan listing_type, pratinjau harga live, input "tempel koordinat", upload foto reorderable maxFiles(7) + image editor, section SEO. Tabel dengan kolom, filter, pencarian, aksi (lihat di website, duplikat, hapus/pulihkan, ubah status massal).
- Halaman ManageSettings (§7.4) termasuk upload logo, logo gelap, favicon, hero image. Hapus cache saat simpan.
- Dasbor: StatsOverview + tabel 5 properti paling banyak dilihat (§7.2).
- Test: tamu diarahkan ke login; admin bisa membuka list & form create; validasi price_unit dan leasehold.

### Fase 3 — Design system (WAJIB pakai skill ui-ux-pro-max)
- Panggil skill ui-ux-pro-max dan ikuti SKILL.md-nya (setup, SKILL_DIR, dsb.).
- Jalankan `--design-system --persist -p "PasarAset" --output-dir .` dengan query & dial di §9.1, lalu pencarian pelengkap per domain/stack yang tercantum di sana (laravel + html-tailwind).
- Tulis "Brand Overrides" di bagian atas design-system/pasaraset/MASTER.md: primary hijau brand (§9.2), netral stone, font Plus Jakarta Sans, radius & prinsip "bukan AI slop" (§9.4). Override ini mengalahkan saran skill jika bertentangan.
- Terapkan token ke resources/css/app.css via @theme Tailwind v4. Komponen hanya boleh memakai token, bukan hex mentah.
- Tunjukkan ringkasan design system ke saya (warna, font, radius, contoh komponen) sebelum lanjut ke Fase 4.

### Fase 4 — Halaman publik (pakai ui-ux-pro-max untuk setiap keputusan UI)
- Sebelum membangun tiap halaman, baca MASTER.md (dan pages/<halaman>.md jika ada). Untuk masalah UI spesifik (galeri/lightbox, filter mobile, card, form), lakukan pencarian --domain ux yang relevan.
- Bangun komponen Blade (§3) lalu halaman: layout (header/footer), beranda (§6.2), katalog + filter GET + bottom sheet mobile + empty state (§6.3), card (§6.4), detail dengan galeri + lightbox Alpine (keyboard, swipe, focus trap), panel harga sticky, bar WA sticky mobile, spesifikasi, legalitas, fasilitas, peta Google embed tanpa API key sesuai show_exact_location, properti serupa (§6.5), tentang (§6.6), 404 (§6.7).
- Route WhatsApp redirect + penghitung klik (throttle), view counter sekali per sesi (§5).
- Patuhi §9.4 secara ketat: rapi, simpel, user friendly, foto sebagai fokus, tanpa gradien ungu, glassmorphism, emoji ikon, section fitur generik, atau statistik/testimoni palsu.
- Test fitur: semua halaman 200, draft 404 & tersembunyi, filter benar, klik WA bertambah & redirect benar.

### Fase 5 — SEO, performa, keamanan
- Komponen SEO: title/description, canonical, Open Graph (og conversion), JSON-LD RealEstateListing & Organization, sitemap.xml, robots.txt (§10).
- Gambar: srcset, width/height, lazy loading, fetchpriority untuk gambar utama.
- Sanitasi rich text, forceScheme https di production, cek §11 satu per satu.

### Fase 6 — QA akhir
- Jalankan Pre-Delivery Checklist dari skill ui-ux-pro-max dan periksa ulang tiap halaman terhadap checklist itu serta §9.5 (kontras 4.5:1, fokus terlihat, target sentuh 44px, alt text, tanpa scroll horizontal di 375/768/1024/1440, prefers-reduced-motion).
- Jalankan `php artisan test`, `npm run build`, `./vendor/bin/pint`. Semua harus hijau/bersih.
- Laporkan apa saja yang sudah diverifikasi dan apa yang perlu saya cek manual di browser.

### Fase 7 — Siap deploy ke Hostinger
- Hapus /public/build dari .gitignore (asset hasil build ikut di-commit).
- Tulis deploy/DEPLOY-HOSTINGER.md (langkah demi langkah untuk pemula, sesuai §13: hPanel PHP 8.3+, ekstensi, database, SSH, struktur folder + symlink public_html beserta fallback .htaccess, composer2, .env produksi, migrate, seed admin & settings, storage:link, optimize, filament:optimize) dan deploy/deploy.sh untuk update.
- Tulis README.md: cara menjalankan lokal (Laragon/Herd/XAMPP + MySQL), membuat akun admin, menjalankan demo seeder, build asset, menjalankan test.

## Definisi selesai
- Owner bisa login di /admin, membuat/mengedit/menghapus properti dengan maks. 7 foto yang bisa diurutkan, dan mengganti logo/nomor WA dari Pengaturan Situs, lalu perubahan langsung terlihat di website.
- Pengunjung bisa memfilter katalog, membuka detail lengkap dengan galeri, peta, dan tombol WhatsApp berisi pesan otomatis (judul, kode, link).
- Tampilan konsisten dengan design-system/pasaraset/MASTER.md, responsif, aksesibel, dan tidak terlihat seperti template AI generik.
- Semua test lulus, build sukses, dokumentasi deploy Hostinger tersedia.

Mulai dengan membaca ARSITEKTUR.md, lalu tampilkan rencana todo per fase sebelum menulis kode.
```
