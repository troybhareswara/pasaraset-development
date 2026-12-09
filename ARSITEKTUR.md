# ARSITEKTUR — PasarAset

> Dokumen ini adalah **sumber kebenaran** proyek. Setiap keputusan teknis mengikuti dokumen ini.
> Jika ada yang perlu menyimpang, tanyakan dulu ke owner, lalu perbarui dokumen ini.

---

## 1. Ringkasan Produk

**PasarAset** adalah website katalog properti (jual & sewa) di **Provinsi Bali** milik satu owner.

- **Pengunjung (publik)**: melihat katalog → klik card → halaman detail (foto, spesifikasi, deskripsi, peta) → jika tertarik, klik tombol **WhatsApp** ke nomor owner.
- **Owner (admin tunggal)**: login ke panel admin → CRUD listing properti, kelola foto, ubah pengaturan situs (logo, nomor WA, kontak, teks beranda).
- **Tidak ada**: pembayaran online, registrasi user publik, multi-agen, keranjang, booking online, chat internal.
- **Skala**: ±5–10 listing aktif, maks. **7 foto per properti**. Desain harus tetap terlihat penuh & rapi dengan jumlah listing sedikit.

### Jenis properti yang didukung
Tanah, Rumah, Villa, Ruko, Apartemen, Gudang, Ruang Usaha (komersial).

### Konvensi khas Bali yang wajib didukung
- Harga tanah sering ditulis **per are** (1 are = 100 m²). Tampilkan luas dalam **m² dan are**.
- Sewa tanah/villa jangka panjang sering ditulis **per are per tahun** atau **per tahun**.
- Status kepemilikan **Freehold (SHM/HGB)** vs **Leasehold (Hak Sewa, mis. 25 tahun)** sangat penting bagi pembeli.
- Lokasi dikenal per **kabupaten/kota** + **kawasan** (Canggu, Ubud, Uluwatu, Sanur, dll.), bukan selalu per kecamatan.

---

## 2. Tech Stack

| Lapisan | Pilihan | Catatan |
|---|---|---|
| Bahasa | **PHP 8.3+** | Wajib untuk Laravel 13. Pilih PHP 8.3/8.4 di hPanel Hostinger |
| Framework | **Laravel 13** | Skeleton default (tanpa starter kit), test runner **Pest** |
| Database | **MySQL** (Hostinger menyediakan MySQL/MariaDB) | Hindari fitur yang hanya ada di MySQL 8 (mis. `CHECK` constraint kompleks). Migrasi harus jalan di MariaDB 10.6+ juga |
| Admin panel | **Filament v5** di path `/admin` | Mendukung Laravel 13. Cek dokumentasi v5 jika API berbeda dari v3/v4 |
| Frontend publik | **Blade + Tailwind CSS v4 + Alpine.js** | Server-rendered (SEO bagus, ringan di shared hosting). **Tidak** memakai Livewire di halaman publik |
| Build asset | **Vite** | Build di lokal (`npm run build`), hasil `public/build` ikut di-deploy |
| Gambar | **spatie/laravel-medialibrary** + **filament/spatie-laravel-media-library-plugin** | Konversi WebP otomatis, **nonQueued** (tanpa queue worker) |
| Ikon | **Heroicons** via blade-icons (sudah ikut Filament) | SVG saja. **Dilarang emoji sebagai ikon** |
| Font | **Plus Jakarta Sans** (Google Fonts, self-host via `@fontsource-variable/plus-jakarta-sans` atau `<link>` dengan `display=swap`) | Font buatan desainer Indonesia (Tokotype), sangat terbaca, cocok untuk brand lokal |
| Sanitasi HTML | Renderer rich content Filament **atau** `symfony/html-sanitizer` | Deskripsi rich text **tidak boleh** dicetak mentah tanpa sanitasi |
| Testing | **Pest** | Feature test untuk alur utama |
| UI/UX | Skill **ui-ux-pro-max** | Wajib dipakai saat membangun semua UI publik (lihat §9) |

### Paket Composer (rencana)
```
filament/filament:^5.0
filament/spatie-laravel-media-library-plugin:^5.0
spatie/laravel-medialibrary
symfony/html-sanitizer        # jika renderer Filament tidak dipakai
pestphp/pest (dev)
```
### Paket NPM (rencana)
```
alpinejs
@fontsource-variable/plus-jakarta-sans   # opsional, jika self-host font
```

---

## 3. Struktur Folder (target)

```
app/
├── Enums/
│   ├── ListingType.php        # sale, rent
│   ├── PropertyType.php       # land, house, villa, shophouse, apartment, warehouse, commercial
│   ├── PropertyStatus.php     # draft, available, reserved, sold, rented
│   ├── PriceUnit.php          # total, per_are, per_month, per_year, per_are_per_year
│   ├── Certificate.php        # shm, hgb, hak_pakai, strata, girik, leasehold, other
│   ├── Zoning.php             # residential, tourism, commercial, agricultural, other
│   ├── Furnishing.php         # unfurnished, semi, full
│   ├── Facility.php           # daftar fasilitas preset (lihat §4.3)
│   └── BaliRegency.php        # 9 kabupaten/kota Bali
├── Filament/
│   ├── Resources/Properties/  # PropertyResource + Pages + Schemas + Tables
│   ├── Pages/ManageSettings.php
│   └── Widgets/               # StatsOverview, TopPropertiesTable
├── Http/Controllers/
│   ├── HomeController.php
│   ├── PropertyController.php         # index (katalog), show (detail)
│   ├── WhatsAppRedirectController.php # hitung klik WA lalu redirect
│   ├── PageController.php             # tentang
│   └── SitemapController.php
├── Models/
│   ├── Property.php
│   ├── Setting.php
│   └── User.php
├── Support/
│   ├── Money.php              # format Rupiah (pendek & lengkap)
│   ├── Area.php               # format m² + are
│   ├── WhatsApp.php           # normalisasi nomor & builder link wa.me
│   └── Settings.php           # akses setting ber-cache
└── Providers/Filament/AdminPanelProvider.php

resources/
├── css/app.css                # Tailwind v4 + @theme design tokens
├── js/app.js                  # Alpine + komponen (gallery, lightbox, menu, share)
└── views/
    ├── layouts/app.blade.php
    ├── components/            # header, footer, property-card, badge, price, spec-item,
    │                          # filter-form, gallery, whatsapp-button, breadcrumb, empty-state, seo
    ├── home.blade.php
    ├── properties/index.blade.php
    ├── properties/show.blade.php
    ├── pages/about.blade.php
    └── errors/404.blade.php   # halaman 404 yang sesuai brand

database/
├── migrations/
└── seeders/
    ├── AdminUserSeeder.php     # dari env ADMIN_NAME/ADMIN_EMAIL/ADMIN_PASSWORD
    ├── SettingSeeder.php       # nilai default PasarAset
    └── DemoPropertySeeder.php  # HANYA env local; 8 listing contoh Bali + gambar placeholder lokal (GD)

design-system/pasaraset/       # dihasilkan skill ui-ux-pro-max (MASTER.md + pages/)
tests/Feature/
deploy/
├── deploy.sh                  # skrip update di server Hostinger
└── DEPLOY-HOSTINGER.md        # panduan deploy langkah demi langkah
```

**Konvensi:** identifier kode dalam **bahasa Inggris**. Teks UI, label enum, URL publik dalam **bahasa Indonesia** (versi English tersedia di awalan `/en`, lihat §16 dan Catatan #24); panel admin tetap Indonesia. `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Makassar` (WITA).

---

## 4. Model Data

### 4.1 Tabel `properties`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| code | string(20) unique | Kode listing otomatis, format `PA-0001`. Dipakai di pesan WA |
| title | string(150) | |
| slug | string(180) unique | Otomatis dari title, unik, bisa diedit |
| listing_type | string(10) | `ListingType`: sale / rent |
| property_type | string(20) | `PropertyType` |
| status | string(15) default `draft` | `PropertyStatus` |
| is_featured | boolean default false | Tampil di section "Pilihan" beranda |
| price | unsigned bigint | Rupiah, tanpa desimal |
| price_unit | string(20) default `total` | `PriceUnit` |
| is_negotiable | boolean default true | Label "Nego" |
| land_area | decimal(10,2) null | m² |
| building_area | decimal(10,2) null | m² |
| bedrooms | unsigned tinyint null | |
| bathrooms | unsigned tinyint null | |
| floors | unsigned tinyint null | |
| frontage | decimal(6,2) null | Lebar muka (m) |
| road_access | decimal(5,2) null | Lebar jalan akses (m) |
| certificate | string(20) null | `Certificate` |
| lease_years | unsigned smallint null | Wajib jika certificate = leasehold |
| zoning | string(20) null | `Zoning` |
| furnishing | string(15) null | `Furnishing` |
| facilities | json null | array key dari `Facility` |
| regency | string(20) | `BaliRegency` |
| area | string(100) | Kawasan, mis. "Canggu", "Ubud" |
| address | string(255) null | Alamat detail (opsional) |
| show_exact_location | boolean default false | Jika false: peta hanya menunjukkan kawasan, bukan titik koordinat |
| latitude | decimal(10,7) null | |
| longitude | decimal(10,7) null | |
| description | longText | Rich text (HTML tersanitasi saat render) |
| meta_title | string(70) null | Override SEO |
| meta_description | string(160) null | Override SEO |
| views_count | unsigned int default 0 | |
| whatsapp_clicks | unsigned int default 0 | |
| published_at | timestamp null | Diisi otomatis saat status pertama kali keluar dari draft |
| timestamps, deleted_at | | Soft delete |

**Index:** `(status, listing_type, property_type)`, `regency`, `price`, `published_at`, `is_featured`.

### 4.2 Foto — tabel `media` (spatie/laravel-medialibrary)
- Collection: `gallery`, **maks. 7 file**, `jpg/jpeg/png/webp`, maks. 8 MB per file.
- Urutan ditentukan `order_column`; **foto pertama = cover**.
- Konversi (semua `->nonQueued()`, format **WebP**):
  - `thumb` — 640×480 (crop) → card katalog
  - `large` — lebar 1600 (proporsional) → galeri detail
  - `og` — 1200×630 (crop) → Open Graph / preview WhatsApp
- Gunakan `srcset` (`thumb`/`large`) + `width`/`height` eksplisit + `loading="lazy"` (kecuali gambar hero/cover pertama: `fetchpriority="high"`).

### 4.3 Enum & label (semua enum mengimplementasikan `HasLabel`, dan bila relevan `HasColor`/`HasIcon` dari Filament)

- **ListingType**: sale → "Dijual", rent → "Disewakan"
- **PropertyType**: land → "Tanah", house → "Rumah", villa → "Villa", shophouse → "Ruko", apartment → "Apartemen", warehouse → "Gudang", commercial → "Ruang Usaha"
- **PropertyStatus**: draft → "Draf" (tidak tampil publik), available → "Tersedia", reserved → "Booking", sold → "Terjual", rented → "Tersewa"
- **PriceUnit**: total → "" (tanpa suffix), per_are → "/are", per_month → "/bulan", per_year → "/tahun", per_are_per_year → "/are/tahun"
  - Validasi: `sale` hanya boleh `total` atau `per_are`; `rent` hanya `per_month`, `per_year`, `per_are_per_year`.
- **Certificate**: SHM, HGB, Hak Pakai, Strata Title (SHMSRS), Girik/Petok D, Leasehold (Hak Sewa), Lainnya
- **Zoning**: Perumahan, Pariwisata/Akomodasi, Komersial, Pertanian/Jalur Hijau, Lainnya
- **Furnishing**: Tanpa Furnitur, Semi Furnished, Fully Furnished
- **Facility** (preset, ikon Heroicons): kolam renang, taman, carport, garasi, AC, water heater, dapur, keamanan 24 jam, listrik PLN, air PDAM/sumur, internet, view laut, view sawah, view gunung/hutan, dekat pantai, akses jalan mobil
- **BaliRegency**: Badung, Bangli, Buleleng, Gianyar, Jembrana, Karangasem, Klungkung, Tabanan, Kota Denpasar

### 4.4 Aturan field per jenis properti (form admin & tampilan detail)

| Field | Tanah | Rumah / Villa | Ruko | Apartemen | Gudang / Ruang Usaha |
|---|---|---|---|---|---|
| land_area | wajib | wajib | wajib | – | opsional |
| building_area | – | wajib | wajib | wajib | wajib |
| bedrooms / bathrooms | – | wajib | opsional | wajib | – |
| floors | – | opsional | opsional | opsional (lantai unit) | opsional |
| frontage / road_access | opsional | opsional | opsional | – | opsional |
| zoning | opsional | – | – | – | opsional |
| furnishing | – | opsional | – | opsional | – |
| facilities | opsional | opsional | opsional | opsional | opsional |

Field yang tidak relevan **disembunyikan** (bukan sekadar dikosongkan) di form maupun di halaman publik. Hanya spesifikasi yang terisi yang ditampilkan.

### 4.5 Tabel `settings`
`id`, `key` (string unique), `value` (text/json null), timestamps. Diakses lewat `App\Support\Settings` dengan `Cache::rememberForever`, cache dihapus setiap kali disimpan.

| Key | Default |
|---|---|
| site_name | PasarAset |
| tagline | Properti pilihan di Bali |
| logo | null → fallback logo teks "PasarAset" |
| logo_dark | null (opsional, untuk latar gelap/footer) |
| favicon | null → fallback favicon default |
| whatsapp_number | (diisi owner) |
| whatsapp_template | `Halo PasarAset, saya tertarik dengan {title} ({code}). {url}` |
| phone, email, address | null |
| instagram_url, facebook_url, tiktok_url | null |
| hero_title, hero_subtitle, hero_image | teks default + null (fallback: cover listing unggulan) |
| about_content | teks default singkat |
| default_meta_description | teks default |

### 4.6 Tabel `users`
Default Laravel + kolom `is_admin` (boolean, default `false`, tidak masuk `#[Fillable]`). Hanya **1 admin**, dibuat pertama kali lewat `AdminUserSeeder` dari env (`ADMIN_NAME`/`ADMIN_EMAIL`/`ADMIN_PASSWORD`). `User implements FilamentUser` dengan `canAccessPanel()` → `true` bila `is_admin` bernilai `true` (dengan fallback `email = ADMIN_EMAIL` untuk database yang belum dimigrasi), sehingga admin tetap bisa mengakses panel setelah mengganti email di `/admin/akun`.

---

## 5. Routing

| Method | URL | Nama route | Keterangan |
|---|---|---|---|
| GET | `/` | home | Beranda |
| GET | `/properti` | properties.index | Katalog + filter (query string) |
| GET | `/properti/{property:slug}` | properties.show | Detail; 404 jika draft/soft-deleted |
| GET | `/properti/{property:slug}/whatsapp` | properties.whatsapp | `whatsapp_clicks++` lalu redirect 302 ke wa.me. `throttle:30,1`, header `X-Robots-Tag: noindex` |
| GET | `/tentang` | about | Tentang + kontak |
| GET | `/sitemap.xml` | sitemap | Home, katalog, tentang, semua listing publik |
| — | `/admin/*` | Filament | Login admin, CRUD, pengaturan |

**Parameter filter katalog** (semua opsional, nama Indonesia agar URL mudah dibagikan):
`tipe` (jual|sewa), `jenis` (tanah|rumah|villa|ruko|apartemen|gudang|ruang-usaha), `kabupaten` (slug), `harga_min`, `harga_max`, `q` (kata kunci judul/kawasan), `urut` (terbaru|termurah|termahal). Pagination 12/halaman.

**Aturan tampil publik:** status ≠ draft. Status `sold`/`rented` tetap tampil dengan badge dan diurutkan **paling akhir**.

**View counter:** `views_count++` maksimal sekali per sesi per listing (simpan id di session). Jangan hitung bot (cek user-agent sederhana).

---

## 6. Halaman Publik (konten & perilaku)

### 6.1 Layout global
- **Header** (sticky, latar putih, border bawah tipis): logo (dari settings) • nav: *Dijual*, *Disewakan*, *Semua Properti*, *Tentang* • tombol "Hubungi Kami" (WA). Mobile: tombol menu (≥44px) → panel menu.
- **Footer**: logo, tagline, kontak (WA, telepon, email, alamat), sosial media (hanya yang terisi), navigasi, © tahun PasarAset.

### 6.2 Beranda `/`
1. **Hero**: foto (setting `hero_image` atau cover listing unggulan), judul + subjudul, **kotak pencarian**: toggle Dijual/Disewakan, jenis properti, kabupaten, tombol "Cari".
2. **Properti Pilihan**: listing `is_featured` (maks. 6). Jika kosong, pakai listing terbaru.
3. **Terbaru**: 6 listing terbaru + link "Lihat semua properti".
4. **Jelajahi per wilayah**: hanya kabupaten yang punya listing aktif, dengan jumlahnya.
5. **Cara membeli/menyewa** (3 langkah faktual): Pilih properti → Chat via WhatsApp → Survei lokasi & proses legal.
6. **CTA penutup**: "Belum menemukan yang cocok? Ceritakan kebutuhan Anda" → WA.

> **Dilarang** membuat statistik/testimoni palsu ("1000+ klien puas"). Hanya data nyata.

### 6.3 Katalog `/properti`
- Judul dinamis sesuai filter (mis. "Tanah Dijual di Badung").
- Desktop: filter di sidebar kiri. Mobile: tombol "Filter" → panel bawah (bottom sheet) dengan Alpine; tampilkan jumlah filter aktif.
- Baris atas: jumlah hasil, chip filter aktif (bisa dihapus satu per satu), dropdown urutan.
- Grid card: 1 kolom (mobile), 2 (tablet), 3 (desktop).
- **Empty state**: pesan jelas + tombol reset filter + CTA WA.
- Form filter memakai GET biasa (tanpa JS pun berfungsi).

### 6.4 Card properti (komponen `x-property-card`)
- Seluruh card adalah satu `<a>` ke detail (area klik besar, fokus terlihat).
- Foto cover rasio 4:3 (`thumb`), badge kiri atas: *Dijual/Disewakan* + jenis. Jika sold/rented: overlay gelap tipis + label "Terjual"/"Tersewa".
- Harga pendek + unit (mis. **Rp 1,6 M**, **Rp 45 jt/are**, **Rp 350 jt/tahun**) + label "Nego" jika ada.
- Judul (maks. 2 baris, `line-clamp-2`).
- Lokasi: ikon pin + "Kawasan, Kabupaten".
- Baris spesifikasi ikon: LT (m²), LB, KT, KM — hanya yang terisi.
- Hover: sedikit naik/ganti border (150–250 ms). Hormati `prefers-reduced-motion`.

### 6.5 Detail `/properti/{slug}`
- Breadcrumb: Beranda › Properti › {Jenis} › {Judul}.
- **Galeri**: desktop 1 foto besar + grid 4 kecil ("+N foto" di tile terakhir); mobile carousel geser dengan indikator "1/7". Klik → **lightbox** (Alpine): navigasi panah & keyboard (←/→/Esc), swipe, fokus terkunci (focus trap), tombol tutup berlabel.
- Kepala: badge tipe & status, judul (h1), kode listing, lokasi.
- **Panel harga** (sticky di sidebar desktop): harga lengkap (Rp 1.600.000.000) + unit, harga per are/m² otomatis untuk tanah, tombol **"Tanya via WhatsApp"** (ke route `properties.whatsapp`), tombol **Bagikan** (Web Share API, fallback salin link + toast).
- Mobile: **bar bawah sticky** berisi harga + tombol WhatsApp.
- **Spesifikasi utama** (grid ikon): luas tanah (m² + are), luas bangunan, KT, KM, lantai, lebar muka, akses jalan, furnitur.
- **Legalitas**: sertifikat, masa leasehold ("Leasehold 25 tahun"), zonasi.
- **Deskripsi** (rich text tersanitasi, tipografi nyaman dibaca, maks. ~70 karakter per baris).
- **Fasilitas**: daftar ikon + label.
- **Lokasi**: embed Google Maps tanpa API key:
  - `show_exact_location = true` + koordinat → `https://www.google.com/maps?q={lat},{lng}&z=15&output=embed`
  - selain itu → `https://www.google.com/maps?q={area}, {regency}, Bali&z=13&output=embed` + catatan "Lokasi persis diinformasikan saat survei"
  - Tombol "Buka di Google Maps". Iframe `loading="lazy"` + `title`.
- **Properti serupa**: 3 listing (jenis sama atau kabupaten sama, bukan listing ini).

### 6.6 Tentang `/tentang`
Konten `about_content` dari settings + blok kontak + tombol WA.

### 6.7 404
Halaman 404 sesuai brand dengan tombol ke katalog.

---

## 7. Panel Admin (Filament v5)

### 7.1 Panel
- Path `/admin`, **login saja** (tanpa registrasi). Reset password: opsional, hanya aktif bila SMTP sudah dikonfigurasi.
- Branding: `brandName` & `brandLogo` dari settings (fallback teks), favicon dari settings, **warna primary = hijau brand** (palet sama dengan frontend), font Plus Jakarta Sans, bahasa Indonesia.
- Navigasi: *Dasbor*, *Properti*, *Pengaturan Situs*. Tombol "Lihat Website" di user menu / topbar.

### 7.2 Dasbor
- **StatsOverview**: Listing tersedia • Booking • Terjual/Tersewa • Total dilihat • Total klik WhatsApp.
- **Tabel "Paling banyak dilihat"**: 5 teratas (judul, views, klik WA, rasio klik).

### 7.3 Resource Properti
**Tabel:** thumbnail cover, kode, judul (+ kawasan di bawahnya), badge tipe & jenis, harga terformat, kabupaten, badge status (berwarna), toggle *Unggulan*, views, klik WA, diperbarui.
Filter: tipe, jenis, status, kabupaten, unggulan, terhapus (trashed). Pencarian: judul, kode, kawasan.
Aksi baris: *Lihat di website* (tab baru), *Edit*, *Duplikat* (replicate tanpa foto, status draft), *Hapus*. Aksi massal: ubah status, hapus, pulihkan.

**Form** (section/tab yang rapi, label & helper text bahasa Indonesia):
1. **Informasi Utama**: judul, slug (auto, bisa diedit), tipe (Dijual/Disewakan), jenis, status, unggulan.
2. **Harga**: harga (input dengan pemisah ribuan, prefix "Rp"), satuan harga (opsi menyesuaikan tipe listing), nego. Tampilkan **pratinjau harga** (mis. "Rp 1,6 M/are") secara live.
3. **Lokasi**: kabupaten (select), kawasan, alamat, tampilkan lokasi persis (toggle), latitude, longitude. Helper: "Di Google Maps, klik kanan titik lokasi → klik koordinat untuk menyalin". Opsional: satu input "Tempel koordinat" yang otomatis memecah `-8.65, 115.13` ke lat/lng.
4. **Spesifikasi**: field tampil/sembunyi live sesuai §4.4. Suffix "m²", "m".
5. **Legalitas**: sertifikat, masa leasehold (tampil & wajib hanya jika leasehold), zonasi.
6. **Fasilitas**: CheckboxList (grid 2–3 kolom).
7. **Deskripsi**: RichEditor (toolbar ringkas: bold, italic, heading, list, link).
8. **Foto**: `SpatieMediaLibraryFileUpload` collection `gallery`, multiple, **reorderable** (drag), **maxFiles(7)**, image editor (crop/rotate), preview grid, helper "Foto pertama menjadi cover. Seret untuk mengurutkan."
9. **SEO** (collapsible, tertutup default): meta title, meta description, dengan hitungan karakter.

Validasi server-side sesuai §4.3/§4.4. `code` dan `published_at` diisi otomatis (model events/observer).

### 7.4 Halaman Pengaturan Situs (`ManageSettings`)
Form custom page Filament untuk semua key §4.5, dikelompokkan: *Identitas* (nama, tagline, logo, logo gelap, favicon), *Kontak & WhatsApp* (nomor WA dengan validasi format Indonesia, template pesan + daftar placeholder `{title} {code} {url} {price}`), *Sosial Media*, *Beranda* (hero), *Tentang*, *SEO default*. Tombol simpan → hapus cache settings → notifikasi sukses.
**Logo bisa diganti kapan saja** dan langsung berlaku di header, footer, panel admin, favicon.

---

## 8. Logika Pendukung

- **Money::short(int)**: ≥ 1 M → "Rp 1,6 M"; ≥ 1 jt → "Rp 350 jt"; selain itu format penuh. Desimal koma, maks. 1–2 digit, buang ",0".
- **Money::full(int)**: "Rp 1.600.000.000".
- **Property::formattedPrice()**: harga pendek + suffix `PriceUnit`.
- **Area::format(m²)**: "500 m² (5 are)".
- **Harga per are/m²** untuk tanah dijual dengan `price_unit = total`: price ÷ (land_area/100).
- **WhatsApp::normalize()**: `08xx`/`+628xx`/`628xx` → `628xx`.
- **WhatsApp::link(Property)**: `https://wa.me/{nomor}?text={urlencode(template terisi)}`.
- **Slug unik** otomatis; jika judul berubah setelah publish, slug **tidak** berubah otomatis (agar link yang sudah dibagikan tidak mati).
- **Cache**: settings di-cache; katalog tidak perlu cache (data kecil).

---

## 9. Design System & Arahan UI (wajib pakai skill ui-ux-pro-max)

### 9.1 Langkah wajib sebelum menulis UI publik
1. Jalankan design system dan **simpan** ke proyek:
   ```bash
   python "$SKILL_DIR/scripts/search.py" "real estate property listing marketplace trustworthy" \
     --design-system --persist -p "PasarAset" --output-dir . --variance 3 --motion 3 --density 4
   ```
2. Pencarian pelengkap (satu intent per query), contoh:
   - `"image gallery lightbox" --domain ux`
   - `"filter mobile bottom sheet" --domain ux`
   - `"card clickable focus" --domain ux`
   - `"form labels validation" --domain ux`
   - `"blade tailwind components" --stack laravel` dan `--stack html-tailwind`
3. **Override brand** di `design-system/pasaraset/MASTER.md` (tulis di bagian atas sebagai "Brand Overrides"): warna primary **hijau** (§9.2) dan font **Plus Jakarta Sans** (§9.3), menggantikan saran warna/font dari skill jika berbeda.
4. Sebelum selesai, jalankan **Pre-Delivery Checklist** dari skill.

### 9.2 Warna (token Tailwind v4 di `resources/css/app.css` via `@theme`)
Satu tempat untuk mengganti warna. **Komponen tidak boleh memakai hex mentah**, hanya token.

```
--color-brand-50:  #F1F8F3
--color-brand-100: #DCEFE2
--color-brand-200: #BBDFC8
--color-brand-300: #8EC8A6
--color-brand-400: #5CAA7F
--color-brand-500: #3A8E62
--color-brand-600: #2A734E   ← primary (tombol, link) — kontras teks putih ±5.7:1
--color-brand-700: #235C40   ← hover/pressed
--color-brand-800: #1E4A35
--color-brand-900: #1A3D2D   ← footer / teks heading opsional
--color-brand-950: #0D2219
```
- Netral: skala **stone** (hangat, cocok untuk nuansa Bali), latar halaman `stone-50`, card putih, border `stone-200`, teks utama `stone-900`, teks sekunder `stone-600`.
- Status: Tersedia = brand, Booking = amber, Terjual/Tersewa = stone gelap, error = red.
- Kontras teks minimal 4.5:1.
- Panel Filament memakai palet brand yang sama (`->colors(['primary' => [...]])`).

### 9.3 Tipografi
- **Plus Jakarta Sans** untuk heading & body. Body 16px, line-height 1.6. Skala heading jelas (mis. 36/30/24/20/18 di desktop, lebih kecil di mobile). Harga memakai `font-semibold` + `tabular-nums`.

### 9.4 Prinsip visual — "rapi, simpel, user friendly, **bukan AI slop**"
**Lakukan:**
- Foto properti adalah bintang utama; layout memberi ruang pada foto.
- Banyak whitespace, grid konsisten, radius konsisten (card 12px, input/tombol 8px).
- Border 1px tipis > bayangan tebal. Bayangan hanya halus saat hover.
- Hierarki jelas: harga & lokasi mudah dipindai.
- Microcopy natural bahasa Indonesia, sopan, singkat ("Tanya via WhatsApp", bukan "Unlock your dream property today!").
- Ikon SVG Heroicons, ukuran & stroke konsisten.

**Jangan:**
- Gradien ungu/biru, teks bergradien, glassmorphism, blob/animasi latar berlebihan.
- Emoji sebagai ikon.
- Section generik "3 kartu fitur dengan ikon dalam lingkaran" yang tidak berisi informasi nyata.
- Statistik, testimoni, logo partner, atau rating palsu.
- `rounded-3xl` + `shadow-2xl` di mana-mana, animasi masuk di setiap elemen.
- Lorem ipsum di build akhir.

### 9.5 Aksesibilitas & responsif
- Target sentuh ≥ 44×44px; fokus keyboard terlihat (ring brand); semua gambar punya `alt` bermakna (judul + "foto ke-N"); tombol ikon punya `aria-label`.
- Uji tampilan di 375, 768, 1024, 1440 px; tanpa scroll horizontal.
- `prefers-reduced-motion` dihormati.

---

## 10. SEO & Performa

- `<title>` & meta description per halaman (detail: `{judul} – {harga} | PasarAset`).
- Open Graph + Twitter card; `og:image` = konversi `og` cover → preview rapi saat link dibagikan di WhatsApp.
- `<link rel="canonical">`; katalog dengan filter → canonical ke URL bersih + `noindex` jika ada parameter selain `tipe`/`jenis`/`kabupaten`.
- JSON-LD `RealEstateListing` (+ `Offer` harga IDR) di halaman detail; `Organization` di beranda.
- `sitemap.xml` dinamis + `public/robots.txt` (disallow `/admin`).
- Gambar WebP, lazy load, dimensi eksplisit (CLS < 0.1), font `display=swap`.
- Produksi: `php artisan optimize`, `php artisan filament:optimize`, `APP_DEBUG=false`.

---

## 11. Keamanan

- Registrasi publik **tidak ada**; hanya 1 admin, `canAccessPanel` memeriksa kolom `is_admin` (tidak mass-assignable, dengan fallback `ADMIN_EMAIL` untuk database sebelum migrasi).
- Login Filament sudah punya rate limiting; gunakan password kuat.
- Upload: validasi MIME & ukuran; hanya gambar.
- Rich text disanitasi saat render (whitelist tag dasar: p, h2–h4, strong, em, ul, ol, li, a[href], br).
- Semua output Blade memakai `{{ }}`; `{!! !!}` hanya untuk HTML yang sudah disanitasi.
- HTTPS dipaksa di produksi (`URL::forceScheme('https')` bila `APP_ENV=production`) + SSL Hostinger.
- `.env` tidak pernah di-commit.

---

## 12. Testing (Pest)

Minimal feature test:
- Beranda, katalog, detail, tentang, sitemap → 200.
- Listing **draft** → 404 di detail & tidak muncul di katalog/sitemap.
- Filter katalog (`tipe`, `jenis`, `kabupaten`, rentang harga, urut) memberi hasil yang benar.
- Route WhatsApp menambah `whatsapp_clicks` dan redirect ke `wa.me` dengan teks berisi kode listing.
- `Money::short`, `Area::format`, `WhatsApp::normalize` (unit test).
- Validasi: `price_unit` tidak valid untuk tipe listing → gagal; leasehold tanpa `lease_years` → gagal.
- Tamu tidak bisa akses `/admin` (redirect login); admin bisa membuka halaman list Properti.

---

## 13. Deploy ke Hostinger (paket Business, shared hosting)

Ringkas (versi lengkap ditulis di `deploy/DEPLOY-HOSTINGER.md`):

1. **hPanel**: pasang domain, aktifkan SSL, set **PHP 8.3+**, aktifkan ekstensi `gd` (atau `imagick`), `intl`, `fileinfo`, `zip`, `exif`. Buat database MySQL + user (catat nama berprefix `u123456_`). Aktifkan **SSH Access**.
2. **Struktur folder** di server:
   ```
   ~/domains/{DOMAIN}/
   ├── pasaraset/        ← kode Laravel (git clone di sini)
   └── public_html  →  symlink ke pasaraset/public
   ```
   ```bash
   cd ~/domains/{DOMAIN}
   git clone <repo> pasaraset
   mv public_html public_html_backup && ln -s pasaraset/public public_html
   ```
   Fallback jika symlink tidak bisa: `.htaccess` di `public_html` yang me-rewrite semua request ke `pasaraset/public`.
3. **Install**:
   ```bash
   cd pasaraset
   composer2 install --no-dev --optimize-autoloader   # Hostinger menyediakan composer & composer2
   cp .env.example .env && nano .env                  # APP_ENV=production, APP_DEBUG=false, APP_URL, DB_*, ADMIN_*
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --class=AdminUserSeeder --force
   php artisan db:seed --class=SettingSeeder --force
   php artisan storage:link
   php artisan optimize && php artisan filament:optimize
   ```
4. **Asset**: jalankan `npm run build` di lokal; folder `public/build` **di-commit** (hapus dari `.gitignore`) karena menjalankan Node di shared hosting merepotkan.
5. **Update berikutnya**: `deploy/deploy.sh` → `git pull`, `composer2 install --no-dev -o`, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan optimize`, `php artisan filament:optimize`.
6. **Tidak perlu** queue worker maupun cron (`QUEUE_CONNECTION=sync`, konversi gambar nonQueued).
7. Email (opsional, untuk reset password): SMTP email Hostinger di `.env`.

---

## 14. Environment (`.env.example` tambahan)

```
APP_NAME=PasarAset
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_TIMEZONE=Asia/Makassar
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=public
MEDIA_DISK=public

ADMIN_NAME="Owner PasarAset"
ADMIN_EMAIL=
ADMIN_PASSWORD=
```

---

## 15. Di Luar Lingkup (fase berikutnya, jangan dikerjakan sekarang)
Kalkulator KPR, artikel/blog, form lead tersimpan di database, virtual tour 360°, multi-admin/agen, favorit/bookmark, perbandingan properti.

---

## 16. Perluasan: Aset Non-Properti (disetujui owner 2026-12-02)

Nama "Pasar Aset" → selain properti, owner menjual **aset pribadi**: **Mobil**, **Motor**, dan **Aset Lainnya** (kategori tak menentu,
mis. kapal, jam tangan, peralatan usaha). Aset non-properti **hanya dijual** (tanpa sewa). Properti (§4–§7) tidak berubah.

- **Model `Asset`** (tabel `assets`), kategori `AssetCategory` (car/motorcycle/other). Field per kategori diatur
  `AssetCategory::FIELD_RULES` (pola sama dengan `PropertyType`): identitas (merek, model, varian, tahun, warna, kondisi),
  tipe bodi / tipe motor, mesin (transmisi, bahan bakar, cc, km, kursi), dokumen (BPKB, BPKB a.n. sendiri, STNK, pajak s/d,
  wilayah plat — bukan nomor lengkap, faktur, kunci serep), riwayat (pemilik ke-, servis resmi, buku servis, catatan kondisi),
  fitur (`VehicleFeature`); aset lainnya: jenis aset (sub-kategori bebas), spesifikasi bebas (label–nilai), kelengkapan.
- **Status** sama dengan properti tanpa "Tersewa" (`PropertyStatus::saleOptions()`). **Kode** `MB-0001` / `MT-0001` / `AL-0001`.
- **Kontrak `App\Contracts\Listing`** (Property & Asset): kartu (`x-listing-card`), carousel beranda, galeri, dan pesan WhatsApp
  memakai kontrak ini, sehingga tampilan sama untuk semua kategori.
- **Rute publik**: `/mobil`, `/motor`, `/aset-lainnya` (katalog + filter: merek, tipe bodi/motor, transmisi, bahan bakar, tahun minimum,
  kondisi, jenis aset, kabupaten, harga, kata kunci; urut terbaru/harga/tahun/km), detail `/{kategori}/{slug}` (kategori salah → 301),
  `/{kategori}/{slug}/whatsapp`. Lokasi tanpa peta (aset bergerak). JSON-LD `Car` / `Motorcycle` / `Product`. Masuk sitemap.
- **Beranda**: tab pencarian Properti · Mobil · Motor · Lainnya; ubin "Jelajahi aset" per kategori (hanya yang punya listing aktif);
  "Pilihan Kami" & "Baru ditambahkan" mencampur semua kategori. Navigasi: PROPERTI | MOBIL | MOTOR | ASET LAINNYA | TENTANG.
- **Admin**: grup menu "Listing" — Properti, Mobil, Motor, Aset Lainnya. Tiga menu terakhir = satu `AssetResource` dengan tab per kategori;
  kategori dikunci setelah dibuat (kode bergantung padanya). Dasbor menggabungkan statistik properti + aset.

- **Video listing (2026-12-08, masuk lingkup atas permintaan client)**: satu video MP4 unggahan owner per listing (properti dan aset),
  diputar di galeri detail. Streaming/embed pihak ketiga dan pembuatan thumbnail otomatis tetap di luar lingkup. Lihat Catatan #26.
- **Dua bahasa (2026-12-08, masuk lingkup atas permintaan client)**: situs publik Indonesia (default, tanpa awalan) dan English (awalan `/en`),
  untuk properti maupun aset. Admin tetap Indonesia. Detail teknis di Catatan Implementasi #24.

---

## Catatan Implementasi

Keputusan yang disepakati dengan owner (2026-11-22) untuk hal yang ambigu di dokumen ini:

1. **Filter & urutan harga** (`harga_min`, `harga_max`, `urut=termurah|termahal`): memakai kolom virtual "harga efektif".
   - Listing **jual** dengan `price_unit = per_are` → `price × (land_area / 100)` (total perkiraan).
   - Listing jual `total` dan semua listing **sewa** → `price` apa adanya (satuan sewa memang tidak bisa disetarakan).
2. **Font**: self-host via `@fontsource-variable/plus-jakarta-sans` (tanpa request ke Google Fonts).
3. **Sanitasi rich text**: `symfony/html-sanitizer` dengan whitelist persis §11.
4. **RichEditor** Filament disimpan sebagai **HTML** (bukan JSON).
5. **Domain development**: `pasar.bhareswara.site` (subdomain di Hostinger). Domain final menyusul; cukup ganti `APP_URL` + pasang domain di hPanel.
6. **Git**: repo lokal, commit per fase. Remote (GitHub) ditambahkan saat siap deploy.
7. **Form admin "bertahap"** = 9 section bernomor berurutan dalam satu halaman (bukan wizard), agar form create & edit identik dan error validasi terlihat sekaligus.
8. **Konversi `large`**: `Fit::Max` 1600×1600 (tidak pernah memperbesar gambar kecil); foto portrait dibatasi tinggi 1600 px, bukan lebar.
9. **Aturan field per jenis (§4.4)** disimpan di `PropertyType::FIELD_RULES` dan dipakai bersama oleh form admin & halaman detail. Field yang disembunyikan tidak dikosongkan di DB, tapi juga tidak pernah ditampilkan.
10. **URL admin** memakai bahasa Indonesia: `/admin/properti`, `/admin/pengaturan`.
11. **Pengaturan Situs**: file logo/hero lama tidak otomatis dihapus saat diganti (ditandai `ponytail:` di `ManageSettings::save`).
12. **Design system** (`design-system/pasaraset/MASTER.md`): output skill ui-ux-pro-max menyarankan teal/biru, Cinzel/Josefin Sans, "Exaggerated Minimalism", dan GSAP — semuanya ditimpa oleh "Brand Overrides" sesuai §9. Tombol WhatsApp memakai hijau brand (bukan hijau WhatsApp) agar tetap satu warna aksen.
13. **Beranda**: section "Terbaru" tidak mengulang listing yang sudah tampil di "Properti Pilihan".
14. **Filter harga** memakai pilihan rentang (10 jt … 20 M), bukan input angka bebas, agar mudah di mobile & URL tetap bersih. Field kosong tidak dikirim (`dropEmptyFields`).
15. **Lightbox** memakai elemen `<dialog>` native (`showModal()`): fokus terkunci, Esc menutup, fokus kembali ke pemicu — tanpa plugin tambahan.
16. **Alamat detail** hanya ditampilkan di publik jika `show_exact_location` aktif (melindungi privasi lokasi).
17. **Kompatibilitas PHP 8.3**: `composer.json` memakai `config.platform.php = 8.3.0` agar `composer.lock` selalu cocok dengan server Hostinger (PHP 8.3), walau dikembangkan di PHP 8.4. Akibatnya: Symfony 7.4, Pest 4, PHPUnit 12. Hapus pin ini hanya jika server sudah PHP 8.4+.
18. **Redesign beranda (2026-11-23)**: pencarian hero = tab Dijual/Disewakan di atas kapsul tersegmentasi Lokasi | Jenis | Harga maksimum | Cari (desktop satu baris, mobile kartu berbaris); preset harga dari `Property::PRICE_STEPS`. Urutan section mengikuti pola marketplace — hero foto penuh + pencarian → "Cari berdasarkan jenis" (hanya jenis dengan listing aktif, beserta jumlahnya) → Properti Pilihan (bento: 1 sorotan besar + kartu) → Baru ditambahkan (pita putih) → wilayah (ubin foto dari listing terbaru di wilayah itu) → langkah (pita gelap) → CTA terbelah. Di mobile, daftar Pilihan & Terbaru digeser horizontal. Font (Plus Jakarta Sans) dan palet hijau tidak berubah.
19. **Rebrand ke identitas resmi (2026-12-02)**: palet hijau diganti charcoal + emas sesuai `design-system/pasaraset/brand.md`; logo resmi (PNG dipangkas dari file desainer) di header/footer/admin/favicon/OG. Header & footer gelap karena wordmark logo putih. Radius dikecilkan sistemik (logo tanpa lengkung). Status Booking memakai oranye agar tidak tertukar dengan emas. Panel admin default mode gelap. Aturan detail di `MASTER.md` (Brand Overrides).
20. **Tema gelap mewah sesuai PDF brand (2026-12-02, menggantikan sebagian #19)**: seluruh situs publik gelap (kanvas `#110D03`, permukaan `#252422`, teks `#F2F2F2`, gradien emas resmi). Font diganti ke **Montserrat** (resmi PDF) + **Cormorant Garamond** untuk judul/angka (serif mockup website PDF), keduanya self-host via fontsource — menggantikan Plus Jakarta Sans atas keputusan owner. Beranda mengikuti mockup: hero penuh dengan judul dua warna (kalimat pertama `hero_title` putih, sisanya emas), header transparan, carousel "Properti Pilihan". Bahasa tetap Indonesia; pemilih bahasa ID/EN dicatat sebagai ide fitur berikutnya (belum dibangun).
21. **Aset non-properti (§16, 2026-12-02)**: satu tabel `assets` untuk mobil/motor/aset lainnya (bukan tabel per kategori dan bukan EAV) — field kendaraan bertipe agar filter tajam, sisanya diatur `FIELD_RULES`. Ikon mobil/motor dari Tabler Icons (MIT) di `resources/svg` (set blade-icons `pa-`), karena Heroicons tidak punya ikon kendaraan. Logika galeri foto dipindah ke trait `HasListingGallery`, penghitung view ke trait `CountsViews`, unduhan foto demo ke trait seeder `DownloadsDemoPhotos` (dipakai bersama properti & aset).
22. **Aturan penulisan teks publik (2026-12-03, PROMPT-PENULISAN.md)**: bahasa baku yang luwes, pembaca "Anda", pemilik "kami"; sentence case untuk judul, kalimat, tombol (kapital hanya lewat CSS untuk nav, kicker, badge); kalimat pendek dan faktual, setiap klaim harus bisa dicek pembeli; "properti" hanya untuk konteks properti, daftar campuran memakai "aset". Dilarang: kata promosi kosong (temukan, nikmati, impian, terbaik, terpercaya, premium, eksklusif, solusi, dsb.), penguat kosong (sangat, benar-benar, dsb.), em dash, tanda seru, emoji, judul bernada iklan pasar bekas. Hanya hero dan CTA penutup yang memakai judul dua klausa dengan klausa kedua sebagai aksen `italic text-gold-300` (Cormorant Garamond italic). Pola judul listing: properti `{Jenis} {fakta pembeda} di {Kawasan}`, mobil `{Merek} {Model} {Varian} {Tahun}, {warna/transmisi}`, motor `{Merek} {Model} {Tahun}, {warna/fakta}`, aset lainnya `{Jenis} {merek/model}, {fakta}` (juga sebagai helper text di form admin). Teks statis publik dipusatkan di `lang/id/site.php` (`__('site.…')`); teks dari Pengaturan Situs tetap lewat `Settings`. Migration data `update_default_site_copy` memperbarui `hero_title`, `hero_subtitle`, `about_content`, `default_meta_description` **hanya** bila nilainya masih sama persis dengan salah satu default lama (versi awal atau versi rebrand), sehingga ubahan owner tidak tertimpa. Label enum disesuaikan ke sentence case (mis. "Aset lainnya", "Ruang usaha", "Fully furnished"); nama legal dan nama tempat tetap ("Hak Pakai", "Kota Denpasar"). "Halaman tidak ditemukan" menjadi "Halaman tidak ada" karena mengandung kata terlarang "temukan".
23. **Ubin kategori beranda 4:3 menampilkan foto utuh (2026-12-08, PROMPT-REVISI-CLIENT Fase 1)**: ubin "Jelajahi aset" memakai `aspect-[4/3]` (sama dengan foto listing) dengan foto asli ditampilkan utuh (`object-contain`) di atas lapisan latar blur dari foto yang sama (`blur-2xl`, gelap), sehingga tidak ada bagian foto yang terpotong dan sisi kosong tidak tampak hitam polos. Hanya memakai token `@theme`.
24. **Dua bahasa Indonesia + English (2026-12-08, PROMPT-REVISI-CLIENT Fase 2)**:
    - **Routing**: route publik (beranda, katalog, detail, tentang) didaftarkan dua kali di `routes/web.php`: tanpa awalan (nama asli, Indonesia) dan `Route::prefix('en')->name('en.')` (English). Slug sama untuk kedua bahasa (`/en/properti/{slug}`, `/en/mobil/...`). Route WhatsApp, sitemap, dan `/admin` tidak digandakan. Middleware `SetLocale` (global) menetapkan locale dari awalan URL (`/en` atau `/en/*` → `en`, selain itu `id`); karena `/admin` bukan `/en`, admin selalu Indonesia. Helper `localized_route()` dan `alternate_url()` ada di `app/Support/helpers.php` (autoload Composer); semua tautan publik memakai `localized_route()`.
    - **Teks statis**: `lang/{id,en}/site.php` dan `lang/{id,en}/enums.php` (label enum lewat `getLabel()`). `TranslationParityTest` gagal bila ada kunci yang hanya ada di salah satu bahasa atau ada case enum tanpa terjemahan. `fallback_locale` = `id`; `phpunit.xml` mengunci `APP_LOCALE`/`APP_FALLBACK_LOCALE` ke `id`. Format angka mengikuti bahasa (`Money`, `Area`: "Rp 1,6 M" / "Rp 1.6B", pemisah ribuan dan desimal ikut bahasa), di versi English halaman detail properti menampilkan catatan "1 are = 100 m²".
    - **SEO**: `<html lang>` mengikuti locale, `og:locale` `id_ID`/`en_US`, `<link rel="alternate" hreflang="id|en|x-default">` di setiap halaman yang punya padanan (tanpa query string; `x-default` = Indonesia), sitemap memuat kedua versi tiap halaman dengan `xhtml:link`. Pilihan bahasa "ID | EN" (`x-language-switch`) di header desktop dan menu mobile membuka halaman yang sama (route, parameter, dan query filter tetap) di bahasa lain.
    - **Konten listing**: migration menambah `title_en`, `description_en`, `meta_title_en`, `meta_description_en` (nullable) di `properties` dan `assets`. Trait `HasEnglishVersion` menyediakan `displayTitle()`, `displayDescriptionHtml()` (disanitasi `Html::sanitize`), `displayDescriptionText()`, `displayMetaTitle()`, `displayMetaDescription()`, `hasEnglish()`; `displayTitle()` dan `displayDescriptionHtml()` juga ada di kontrak `Listing` dan dipakai kartu, carousel, galeri, detail, SEO, dan JSON-LD. Locale `en` + kolom EN terisi → English, selain itu kembali ke Indonesia (per kolom). Slug tidak diterjemahkan.
    - **Pengaturan Situs**: `tagline`, `hero_title`, `hero_subtitle`, `about_content`, `default_meta_description` punya pasangan `*_en` (bagian "Versi English", terlipat). `Settings::text($key)` membaca nilai mentah `{key}_en` bila locale `en` dan terisi, selain itu Indonesia (tidak memakai `get()` karena `get()` mengisi default saat nilai kosong). Migration `update_site_copy_and_add_english` menghapus klaim dokumen dari default lama (hanya bila nilainya masih default sebelumnya) dan mengisi baris `*_en` dengan teks default English bila belum ada.
    - **Admin**: bagian "Versi English (opsional)" (terlipat, `EnglishVersionSection`) di form Properti dan Aset; kolom "EN" (centang bila judul dan deskripsi English terisi) dan filter "Belum ada versi English" di kedua tabel.
    - **WhatsApp**: pesan otomatis tetap Indonesia (owner yang membacanya). Pengunjung versi English membuka `…/whatsapp?bahasa=en`, dan `WhatsApp::link()` menambahkan " (EN)" di akhir pesan; pesan umum (header, CTA) di `lang/en/site.php` juga berbahasa Indonesia ber-"(EN)".
25. **Kontak WhatsApp 1 sampai 2 nomor dengan pemilih (2026-12-08, PROMPT-REVISI-CLIENT Fase 3, diubah atas permintaan owner)**: brief awal meminta minimal 2 dan maksimal 5 kontak; owner memutuskan **minimal 1 dan maksimal 2** (`WhatsApp::MAX_CONTACTS = 2`), jadi kontak kedua tidak wajib.
    - **Data**: key `whatsapp_contacts` di tabel settings berisi JSON `[{label, number}]` (label wajib maks. 40 karakter, nomor format Indonesia, disimpan dinormalkan ke `62…`). `Settings::set()` otomatis meng-encode array ke JSON. Field lama `whatsapp_number` dihapus; migration `convert_whatsapp_number_to_contacts` memindahkannya menjadi kontak pertama berlabel "Admin". Di Pengaturan Situs berupa Repeater (min 1, maks 2, bisa diurutkan); urutan pertama = kontak utama.
    - **Kode**: `WhatsApp::contacts()`, `contact($index)` (indeks tidak valid → kontak pertama, belum ada kontak → nomor kosong, situs tidak error), `mask()`, `link($listing, $contact)`, `chat($message, $contact)`, `chatLinks()` dan `listingLinks()` (entri untuk `x-whatsapp-button`). `Listing::whatsappUrl(int $contact = 0)`.
    - **Tombol**: `x-whatsapp-button :links="…"` dipakai di semua tempat (detail, bar bawah HP, header, CTA beranda, katalog kosong, Tentang). Satu kontak = tautan langsung; dua kontak = panel `<dialog>` native (`showModal()`: fokus terkunci, Esc menutup, fokus kembali ke tombol pemicu, klik latar menutup) yang tampil sebagai bottom sheet di HP dan kartu di tengah layar di desktop (dipilih ketimbang popover berposisi agar tidak terpotong sticky header atau panel harga). Tanpa JS: tombol disembunyikan (`x-cloak`) dan `<noscript>` menampilkan daftar tautan langsung. Nomor ditampilkan tersamar (`+62 812 ••••• 890`).
    - **Redirect**: `…/whatsapp?kontak={indeks 0-based}` (tanpa parameter = kontak pertama; nilai non-numerik atau di luar jangkauan → kontak pertama), tetap menambah `whatsapp_clicks` dan bisa digabung dengan `bahasa=en` (#24). Footer dan Tentang menampilkan semua kontak; JSON-LD `Organization` memakai kontak pertama.
26. **Video per listing (2026-12-08, PROMPT-REVISI-CLIENT Fase 4)**:
    - **Data**: collection medialibrary `video` (`singleFile`, hanya `video/mp4`) dan `video_poster` (`singleFile`, JPG/PNG/WebP) di trait `HasListingGallery`; `singleFile` membuat video/sampul baru menggantikan dan menghapus file lama, penghapusan permanen listing ikut menghapus file. Batas ukuran = konstanta `MAX_VIDEO_MB = 100` (`MAX_VIDEO_KB`), dipakai form admin (`maxSize`) dan `config/livewire.php` (`temporary_file_upload.rules` = `max:MAX_VIDEO_KB`; file config dipublikasikan untuk ini). Konversi `thumb/large/og` dibatasi ke koleksi `gallery` (tanpa ffmpeg video tidak punya konversi); sampul punya konversi `poster` (WebP maks. 1600 px). Batas PHP hPanel harus ≥ batas video (deploy/DEPLOY-HOSTINGER.md langkah 1.4a).
    - **Sampul**: gambar sampul bila diunggah, selain itu foto cover listing (`videoPosterUrl()`); tidak dibuat otomatis dari video. Durasi tidak ditampilkan karena tidak ada cara membacanya tanpa ffmpeg atau memuat metadata (melanggar "tanpa preload"); label cukup "Video".
    - **Admin**: bagian "Video (opsional)" (terlipat) di form Properti dan Aset berisi upload MP4 dan upload gambar sampul, dengan helper text soal H.264 dan "Most Compatible" iPhone.
    - **Detail**: galeri (`x-gallery`, `x-gallery.mosaic`, `x-gallery.play`, Alpine `gallery`) mendapat tab "Semua (n) · Foto (n) · Video (1)" hanya bila ada video (tab butuh JS; tanpa JS galeri tampil lengkap). Video selalu item pertama di tab Semua: sampul + tombol play bulat emas + label "Video". Desktop: klik play memutar `<video controls playsinline preload="none">` di tempat (tile besar); HP: video diputar di lightbox `<dialog>` yang sama dengan foto (navigasi item, counter "n dari total", video berhenti saat lightbox ditutup, saat pindah item, dan saat ganti tab). Tanpa `autoplay`; `.play()` hanya dipanggil dari klik tombol play dan kegagalannya ditangkap. Tombol play ber-`aria-label` "Putar video {judul}", `motion-reduce` menonaktifkan animasi tombol.
    - **Kartu & SEO**: badge kecil ikon play + "Video" di pojok kiri bawah foto kartu (pojok kanan atas dipakai badge status) dan di kartu carousel beranda (`Listing::hasVideo()`). Halaman detail menambah JSON-LD `VideoObject` (name, description, thumbnailUrl, contentUrl, uploadDate) bila ada video dan sampul; tanpa gambar apa pun untuk `thumbnailUrl`, `VideoObject` tidak dikeluarkan.
27. **Tampilan lebih bersih ala Porsche + 8 perbaikan UI (2026-12-08, PROMPT-REVISI-CLIENT Fase 5)**: tema gelap-emas, token, dan sudut kecil tidak berubah.
    - **Beranda**: subjudul di bawah H2 "Jelajahi aset", "Pilihan kami", "Baru ditambahkan", dan "Properti per wilayah" dihapus (kunci `*_text` dibuang dari `lang/id` dan `lang/en`); subjudul hero dan langkah "Cara membeli" tetap. Kartu "Pilihan kami" kini: foto penuh, chip kecil (`x-badge tone="white"`: jenis, Video, status bila bukan tersedia), judul `text-pretty`, lokasi, harga, dan satu panah bulat emas di kanan bawah (dekoratif; teks "Lihat detail" hanya untuk screen reader); angka serif 01–06 dan label "Pilihan" dihapus, penghitung "01 / 06" dan panah carousel tetap. Link "Pilih kategori" diberi `aria-label` yang memuat teks tampak ("Pilih kategori aset").
    - **Kartu listing**: maksimal 3 spesifikasi dalam satu baris (`array_slice` + `flex-nowrap overflow-hidden`), judul `text-pretty` (menimpa `text-wrap: balance` bawaan h1–h3).
    - **Header**: tanpa elemen baru; tombol bahasa dari #24 tetap satu-satunya tambahan.
    - **Perbaikan UI**: (1) peta embed Google digelapkan lewat utility `map-dark` (`invert(0.9) hue-rotate(180deg) grayscale(0.25)`, nonaktif di `prefers-contrast: more`) dengan bingkai `ring-1` seperti kartu; (2) spesifikasi detail 2 kolom di HP; (3) "serupa" dilengkapi sampai 3 lewat trait `SimilarListings::fillSimilar()` (listing aktif terbaru dari properti dan aset, tanpa duplikat, tanpa Terjual/Tersewa dan draf), section disembunyikan bila tetap kosong; (4) tab pencarian hero memakai padding dan tracking lebih kecil di HP agar 4 tab muat di 390 px (Indonesia dan English); (5) nama aksesibel link kategori (di atas); (6) "Masa sewa: 25 tahun" sudah dari #24 (`lease_years` hanya angka); (7) kotak emas kecil di panel harga dihapus; (8) `x-breadcrumb` di HP menampilkan satu tautan "← {Kategori}" (butir ke-2, mis. Properti/Mobil), trail penuh mulai `sm`.
28. **Redesign UI mengikuti Figma (2026-12-08)**: hanya tampilan yang berubah; route, controller, query, filter GET, WhatsApp (1–2 kontak + redirect), dua bahasa, video, SEO, dan admin tidak disentuh.
    - **Tema**: gelap untuk header, hero, ubin kategori, langkah, penutup, footer, dan kepala katalog; terang untuk hasil katalog, halaman detail, Tentang, serta pita Pilihan/Baru ditambahkan/Wilayah. Token baru di `@theme`: `muted` (#5C574E, teks redup di terang), `mist` (#B9B3A8, teks redup di gelap); radius 2 px. Utility baru: `surface-light`, `surface-white` (ikut `scheme-light` dan `option` terang), `btn-ink`, `btn-line`, `field-light`, `chip`, `bg-gold-sheen` (gradien tombol utama mendatar). `heading` tidak lagi memaksa warna terang; warnanya ikut permukaan. `prose-pa` kini untuk latar terang.
    - **Beranda**: panel pencarian putih bertab (form per kategori tetap sama), dua tombol di hero, ubin kategori potret 3:4 `object-cover` (menggantikan #23), pill kategori di "Baru ditambahkan" menyaring kartu di browser (tanpa JS semua tampil), penutup berisi daftar kontak WhatsApp. Semua section lama tetap ada.
    - **Katalog**: komponen `x-catalog-layout` dipakai properti dan aset. Tipe (Semua/Dijual/Disewakan) dan, untuk aset, kondisi atau jenis aset (bila pilihannya ≤ 4) tampil sebagai segmen di kepala gelap, terhubung ke `#filter-form` lewat atribut `form`, dan langsung mengirim form saat dipilih; filter yang jadi segmen tidak diulang di bar. Filter lain menjadi bar putih mendatar yang menempel di desktop dan tetap bottom sheet di HP. Tombol Reset hanya di HP; di desktop memakai "Hapus semua" pada chip filter aktif.
    - **Detail**: baris status bertitik (`x-listing-status`) menggantikan badge di kepala; panel harga kartu putih; spesifikasi berupa sel bergaris (`x-spec-item` tanpa ikon); peta tetap embed Google `map-dark` (keputusan owner).
    - **Teks baru**: `catalog.price_min_short`, `catalog.price_max_short` (id + en).
29. **Redesign UI panel admin mengikuti Figma (2026-12-09, `design-system/pasaraset/pages/PasarAset-Admin.figcraft`)**: hanya tampilan admin; route `/admin/*`, model, validasi, aksi tabel (duplikat, hapus, pulihkan, ubah status massal), dan logika simpan tidak berubah.
    - **Tema**: tema Vite sendiri `resources/css/filament/admin/theme.css` (`->viteTheme()`, input di `vite.config.js`), kelas `pa-*` untuk view di `resources/views/filament/admin`. Mode gelap Filament dimatikan (`->darkMode(false)`): sidebar `#110D03` setinggi layar, konten `#F2F2F2`, kartu putih 2 px, tombol utama gradien emas berteks charcoal, judul halaman Cormorant Garamond. Font dibundel dari `@fontsource` (`LocalFontProvider`), avatar inisial lokal (`InitialsAvatarProvider`, tanpa ui-avatars.com). Logo panel = logo untuk latar gelap.
    - **Kerangka**: footer sidebar (Lihat website + kartu pemilik + keluar) dan nama di topbar lewat render hook; jumlah listing di menu; cari global "Cari judul atau kode listing" dengan ⌘K/Ctrl K. HP: topbar gelap (menu, logo tengah, ikon cari, avatar) dan navigasi bawah 4 menu (`bottom-nav.blade.php`).
    - **Login**: `App\Filament\Pages\Auth\Login` + `auth/login.blade.php`, foto kiri `public/images/admin-login.webp` (statis).
    - **Dasbor**: `App\Filament\Pages\Dashboard` (tombol Buat aset berupa menu kategori + Buat properti), widget Blade `StatsOverview` (5 kartu) dan `TopListings` (menggantikan `TopPropertiesTable` + `TopAssetsTable`; dua tabel di desktop, satu kartu bertab di HP).
    - **Daftar listing**: filter cepat di toolbar (`HasQuickFilters` + `table/quick-filters.blade.php`) terikat ke `tableFilters.{nama}.value`, jadi tetap filter Filament biasa; filter yang sama disembunyikan dari dropdown "Filter lain". Aset mendapat filter Merek, Jenis, dan Kondisi; ganti tab kategori membuang ketiganya. Tab status Properti hanya tampil di HP; di HP baris tabel tampil sebagai kartu (CSS).
    - **Form**: `App\Filament\Schemas\FormLayout` = section bernomor kiri + kolom kanan menempel berisi kartu Publikasi (status, unggulan, kategori untuk aset, tombol simpan dari `HasPublicationPanel`) dan panel "Bagian formulir" (centang dibaca dari `$wire.data`, tanpa request). Tipe listing dan kondisi berupa segmen (`ToggleButtons`), fasilitas/fitur/dokumen berupa chip, kamar/kursi/pemilik ke- punya tombol −/+, Lokasi properti punya pratinjau peta dari koordinat (latitude/longitude tetap disimpan; isiannya tampil hanya bila ada galat). Urutan section aset: utama, harga, lokasi, identitas & mesin, dokumen, fitur, (spesifikasi), kondisi & riwayat, deskripsi, foto, video, SEO, English; nomor ikut section yang tampil per kategori. Toggle dokumen & riwayat aset menjadi checkbox chip (nilai boolean sama).
    - **Pengaturan Situs**: menu bagian kiri (lompat + sorot) dan bar simpan gelap menempel di bawah dengan status "Ada perubahan yang belum disimpan"; kontak WhatsApp memakai repeater tabel bernomor.
    - **Teks Filament yang ditimpa**: `lang/vendor/filament-panels/id/global-search.php`, `lang/vendor/filament/id/components/pagination.php`.
30. **Penyesuaian tampilan publik ke Figma, putaran 2 (2026-12-09)**: hanya Blade, CSS, dan teks. Route, controller, query, filter GET, penghitung klik WhatsApp, dan dua bahasa tidak berubah.
    - **Beranda**: overlay hero lebih gelap di HP (teks terbaca di atas foto terang). "Pilihan minggu ini" = satu kartu besar foto kiri + ringkasan kanan; listing pilihan lain bergantian lewat panah (Alpine, tanpa JS kartu pertama yang tampil). Tombol WhatsApp di kartu memakai `WhatsApp::listingLinks()` sehingga klik terhitung. "Baru ditambahkan" berjudul sans kecil dengan pill dan tautan "Lihat semua" yang mengikuti pill. Bagian "Properti per wilayah" pindah ke kolom footer; "Cara membeli" jadi baris tiga langkah di bagian penutup; baris kontak penutup memakai inisial + tombol "Chat".
    - **Kartu listing**: satuan harga lebih kecil ("Rp 15 jt /bulan"), label "Bisa nego", spesifikasi tanpa singkatan luas ("300 m² tanah · 180 m² bangunan · 2 KT"). Tetap maksimal 3 spesifikasi dalam satu baris.
    - **Katalog**: bar filter properti satu baris di 1024px (kolom menyusut, tidak turun baris); bar filter aset boleh dua baris karena filternya banyak. Kartu `x-catalog-cta` ("Mencari aset lain?") mengisi slot kosong baris terakhir di layar xl, hanya di halaman terakhir.
    - **Detail**: `x-whatsapp-picker` di panel harga menampilkan pilihan "Kirim ke" bila ada dua kontak (tombol menuju route redirect `?kontak=n`); bar bawah HP tetap memakai panel pemilih. Judul memakai `text-pretty`.
    - **Footer**: 4 kolom (brand, Jelajahi, Wilayah, Kontak). Wilayah hanya kabupaten yang punya properti tersedia/booking.
    - **Jelajahi aset**: ubin kategori memakai rasio 4:3 (sama dengan foto listing) agar foto tidak terpotong; label dan jumlah listing pindah ke bawah foto supaya selalu terbaca. Pilihan kontak "Kirim ke" memakai radio buatan sendiri (`appearance-none`) karena radio bawaan Safari terpotong.
    - **Tampilan HP (2026-12-09)**: footer 2 kolom di HP (Jelajahi + Wilayah berdampingan); langkah membeli bertumpuk di HP; segmen katalog memakai border (ring terpotong oleh wadah geser); tombol Terapkan/Reset menempel di bawah bottom sheet filter; "Listing serupa" digeser ke samping di HP; footer diberi ruang bawah bila ada bar WhatsApp menempel (`[data-sticky-bar]` di app.css). Spesifikasi kartu memakai container query: kartu sempit menampilkan "LT 200 m²", kartu lebar "200 m² tanah", jadi tidak pernah terpotong.
31. **Perbaikan hasil review panel admin (2026-12-09)**: hanya CSS tema admin, satu view widget, dan dua baris PHP tampilan; route, query, validasi, dan aksi tidak berubah.
    - **Kolom menempel**: Flex Filament membungkus tiap kolom dengan div tanpa kelas yang setinggi isinya, jadi `position: sticky` tidak bekerja. Pembungkus kolom kanan form (`.pa-form-aside`) dan menu Pengaturan (`.pa-settings-nav`) kini `align-self: stretch`. Kolom kanan dibatasi setinggi layar; panel "Bagian formulir" yang menggulir sendiri bila layar pendek, kartu Publikasi tetap utuh.
    - **Bar simpan Pengaturan**: yang menempel kini pembungkus footer form (`.fi-sc-form > :has(.pa-savebar)`), di HP di atas navigasi bawah.
    - **Tombol simpan form di HP/tablet**: `.pa-publication-actions` jadi bar tetap di atas navigasi bawah (perlu `height: auto`, karena `.fi-sc-actions` bawaan setinggi 100%).
    - **Lainnya**: label "Sampul" dipindah ke bawah tombol hapus dan nama file; toolbar tabel satu baris di ≥1280px (kolom cari dan filter cepat menyusut); kartu Booking menulis kode dulu (`PA-0012 · judul`) dan semua catatan kartu statistik punya `title`; navigasi bawah disembunyikan saat menu samping HP terbuka; filter Unggulan berlabel "Semua".
32. **Perbaikan hasil review panel admin, tahap 2 (2026-12-09)**:
    - Judul di "Paling banyak dilihat" tampil dua baris dengan tooltip; email di kartu pengguna sidebar muat penuh (tooltip untuk yang panjang).
    - Select wajib tidak punya tombol × (`Select::configureUsing` di `AppServiceProvider`: `selectablePlaceholder` mati bila field wajib; `<select>` bawaan browser dikecualikan). Select opsional tetap bisa dikosongkan.
    - Form di HP: select di grid dua kolom (Spesifikasi) memakai satu baris penuh; nilai select selalu satu baris; awalan Alamat URL memakai `<span class="pa-url-host">` agar domain disembunyikan di HP.
    - Kontak WhatsApp di Pengaturan (repeater bertumpuk, container query `< 36rem`): kartu ringkas nomor | nama + nomor | hapus + urutkan, tombol 40px.
    - Login: panel foto mulai 56rem (layar 1024px dengan scrollbar lebarnya di bawah 1024px), judul memakai `clamp()`.
    - Bar simpan Pengaturan tidak lagi menempel saat menggulir: atas permintaan klien, bar diam di akhir form (`.pa-savebar { position: static }`).
    - Kotak unggah Logo, Logo latar gelap, Favicon, dan Foto hero: tinggi 96px diatur di `.filepond--drop-label` (bukan root) supaya panel bergaris FilePond memenuhi kotak; bingkai putih + ring Filament dilepas; teks kotak gelap ditimpa di `@layer components` karena Filament memakai `!important` di layer itu.
    - Label "Sampul" di foto pertama galeri admin dihapus atas permintaan klien; teks bantuan "Foto pertama menjadi sampul." tetap ada.
    - Kondisi & riwayat (form aset): dua chip servis dibungkus `Fieldset` "Riwayat servis" (legend bergaya label, `.pa-fieldset-plain`) supaya sejajar dengan "Pemilik ke-"; panah bawaan browser di input angka yang punya tombol −/+ disembunyikan (juga Kamar tidur/mandi).
    - Kondisi aset lainnya (Baru / Bekas seperti baru / Bekas): section Informasi utama memakai satu kolom bila pilihan kondisi lebih dari dua, jadi segmen mendapat satu baris penuh; label segmen tidak pernah turun baris (`minmax(max-content, 1fr)` + `nowrap`).
33. **Halaman Akun saya & hak akses admin berbasis `is_admin` (2026-12-10)**:
    - **Halaman `/admin/akun`**: `App\Filament\Pages\Auth\EditProfile` (`extends Filament\Auth\Pages\EditProfile`, slug `akun`, label "Akun saya", `->profile(EditProfile::class, isSimple: false)` di `AdminPanelProvider`, `maxContentWidth` `4xl`, `inlineLabel(false)`). Terdiri dari 3 section: "Profil" (Nama tampilan = `users.name`, Email), "Kata sandi" (Kata sandi baru + konfirmasi), dan "Konfirmasi perubahan" (Kata sandi saat ini) yang hanya tampil bila email atau kata sandi baru berubah. Ganti email cukup dikonfirmasi dengan kata sandi saat ini tanpa verifikasi email (SMTP belum diatur). Notifikasi simpan: "Akun tersimpan".
    - **Akses navigasi**: item "Akun saya" tampil di menu avatar topbar; kartu nama + email di bawah sidebar (`sidebar-footer.blade.php`) dibungkus tautan `.pa-sidebar-user-link` ke `filament()->getProfileUrl()`, tombol keluar tetap terpisah.
    - **Kolom `is_admin` & `canAccessPanel()`**: migrasi `2026_12_10_100000_add_is_admin_to_users_table` menambahkan `users.is_admin` (boolean default `false`) dan menandai akun yang cocok dengan `config('app.admin.email')` sebagai `true`. Kolom `is_admin` tidak masuk `#[Fillable]`. `User::canAccessPanel()` memeriksa `is_admin` dengan fallback `email = ADMIN_EMAIL` agar admin tidak terkunci setelah mengganti email.
    - **Perilaku `AdminUserSeeder`**: hanya membuat akun admin pertama dari env (`ADMIN_NAME`/`ADMIN_EMAIL`/`ADMIN_PASSWORD`) lalu `forceFill(['is_admin' => true])` bila belum ada user `is_admin`; bila sudah ada, seeder tidak mengubah nama, email, maupun kata sandi admin. `UserFactory` ditambah state `admin()`.
    - **Tes**: `tests/Feature/AccountTest.php` mencakup akses halaman, penolakan non-admin, ganti nama tampilan, ganti email (wajib kata sandi saat ini dan tetap bisa masuk `/admin`), ganti kata sandi dan validasi konfirmasi, serta perilaku `AdminUserSeeder`.
