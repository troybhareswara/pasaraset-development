# Tugas: Rapikan Teks Publik PasarAset

Rapikan seluruh teks publik PasarAset supaya terdengar profesional, faktual, dan konsisten dengan brand gelap-emas.
**Jangan ubah** layout, warna, route, fitur, atau skema data. Satu-satunya perubahan tampilan yang boleh: aksen italic di §2.

Baca dulu: `CLAUDE.md`, `design-system/pasaraset/brand.md`, `design-system/pasaraset/MASTER.md` (Brand Overrides).

---

## 1. Aturan penulisan (berlaku untuk semua teks)

- Bahasa Indonesia baku yang luwes. Pembaca disapa **"Anda"**, pemilik menyebut diri **"kami"**.
- **Sentence case** untuk judul, kalimat, dan tombol ("Aset pilihan di Bali", bukan "Aset Pilihan Di Bali").
  Huruf kapital hanya untuk nav, kicker, dan badge (sudah diatur lewat CSS `uppercase`).
- Kalimat pendek dan aktif. Setiap klaim harus bisa dicek pembeli di listing. Kalau tidak bisa dibuktikan, hapus.
- Kata **"properti"** hanya untuk konteks properti. Untuk daftar campuran, pakai "aset" atau sebutkan kategorinya.
- **Dilarang:**
  - kata/frasa: temukan, wujudkan, nikmati, impian, terbaik, terpercaya, premium, eksklusif, solusi,
    kesempatan emas, jangan lewatkan, bangun masa depan, nilainya teruji, "bukan sekadar … tetapi …"
  - kata penguat kosong: sangat, benar-benar, tentunya, pastinya, sungguh
  - em dash (—), tanda seru, emoji
  - judul listing bernada iklan pasar bekas: "tangguh segala medan", "mulus seperti baru", "irit dan senyap", "siap pakai"

## 2. Pola judul

- Hanya **hero** dan **CTA penutup** yang memakai judul dua klausa. Klausa kedua adalah aksen: `italic text-gold-300`
  dengan Cormorant Garamond.
- Tambahkan `@import '@fontsource-variable/cormorant-garamond/wght-italic.css';` di `resources/css/app.css`
  (paketnya sudah terpasang, baru file normal yang diimpor). Terapkan `italic` pada `<span>` aksen di hero dan CTA penutup.
- H2 section lain tetap satu frasa pendek. **Jangan** menambah eyebrow bernomor ("01 / …") di atas section.

## 3. Perubahan wajib

### 3.1 `app/Support/Settings.php` → `DEFAULTS`
| Key | Teks baru |
|---|---|
| `hero_title` | `Aset pilihan di Bali. Langsung dari pemiliknya.` |
| `hero_subtitle` | `Properti, mobil, motor, dan aset lainnya dengan foto asli dan spesifikasi lengkap. Dokumen bisa Anda periksa saat survei. Tanya harga lewat WhatsApp.` |
| `about_content` | `PasarAset adalah katalog aset milik kami di Bali: tanah, rumah, villa, properti komersial, mobil, motor, dan aset lainnya.\n\nSetiap listing memuat foto asli, spesifikasi, dan kode listing. Dokumen asli bisa Anda periksa saat survei atau saat melihat unit. Hubungi kami lewat WhatsApp untuk menanyakan harga atau menjadwalkan survei.` |
| `default_meta_description` | `Katalog properti, mobil, motor, dan aset lainnya di Bali, langsung dari pemiliknya. Foto asli, spesifikasi lengkap, tanya harga via WhatsApp.` |

`SettingSeeder` memakai `firstOrCreate`, jadi database yang sudah ada tidak ikut berubah. Buat **migration data** yang
memperbarui keempat key ini **hanya jika nilainya masih sama persis dengan default lama**, supaya ubahan owner di
Pengaturan Situs tidak tertimpa.

### 3.2 `resources/views/home.blade.php`
| Bagian | Sekarang | Ganti jadi |
|---|---|---|
| Subjudul "Jelajahi aset" | Properti, kendaraan, hingga aset bernilai lainnya — semua dalam satu katalog. | Properti, kendaraan, dan aset lainnya dalam satu katalog. |
| Subjudul "Pilihan Kami" | Aset yang kami rekomendasikan: legalitas jelas, kondisi terjaga, nilainya teruji. | Aset yang sedang kami tawarkan, lengkap dengan foto dan spesifikasi. |
| Link "Lihat semua" (Pilihan Kami) dan tombol "Lihat semua properti" (Baru ditambahkan) | mengarah ke katalog properti padahal daftarnya campuran | Ganti jadi link ke `#kategori` berlabel **"Pilih kategori"** |
| Subjudul "Baru ditambahkan" | Properti, kendaraan, dan aset terbaru dari seluruh Bali. | Listing terbaru dari semua kategori. |
| Langkah 3 | Lihat langsung & proses | Survei dan cek dokumen |
| Teks CTA penutup | Ceritakan kebutuhan Anda (jenis, lokasi, dan budget). Kami bantu carikan properti yang sesuai. | Ceritakan aset yang Anda cari: jenis, lokasi, dan budget. Kami kabari jika ada yang sesuai. |
| Pesan WA CTA penutup | …mencari properti dengan kriteria: | …mencari aset dengan kriteria: |
| Tombol "Jelajahi katalog" | ke katalog properti | link ke `#kategori`, label **"Pilih kategori"** |
| Empty state | Ceritakan properti yang Anda cari lewat WhatsApp. | Ceritakan aset yang Anda cari lewat WhatsApp. |

### 3.3 Komponen dan halaman lain
- `components/header.blade.php`: pesan WA → `Halo PasarAset, saya ingin bertanya tentang aset yang dijual.`
- `components/footer.blade.php`: daftar "Jelajahi" → tambahkan link Mobil, Motor, dan Aset lainnya (`route('assets.index', …)`) di bawah Properti dijual/disewakan.
- `errors/404.blade.php`: tombol "Lihat katalog properti" → **"Pilih kategori"** ke `route('home').'#kategori'`.
- Cek juga `properties/*`, `assets/*`, `pages/about`, `components/*` terhadap aturan §1, lalu perbaiki yang melanggar.

### 3.4 Format judul listing
| Kategori | Format | Contoh |
|---|---|---|
| Properti | `{Jenis} {fakta pembeda} di {Kawasan}` | Villa 3 kamar dengan kolam renang di Ubud |
| Mobil | `{Merek} {Model} {Varian} {Tahun}, {warna/transmisi}` | Toyota Fortuner 2.5 G Diesel 2021, hitam |
| Motor | `{Merek} {Model} {Tahun}, {warna/fakta}` | Vespa Primavera 150 2022, merah |
| Aset lainnya | `{Jenis} {merek/model}, {fakta}` | Rolex Submariner Date two-tone, fullset |

- Tulis ulang semua judul di `database/seeders/DemoAssetSeeder.php` dan `DemoPropertySeeder.php` sesuai format ini.
  Ambil tahun, warna, dan varian **dari data seeder itu sendiri**, jangan mengarang.
- Periksa deskripsi demo terhadap §1.
- Tambahkan format di atas sebagai `helperText` field judul di `PropertyForm` dan `AssetForm` (Filament),
  supaya owner menulis judul baru dengan pola yang sama.

### 3.5 Pusatkan teks
Pindahkan semua teks statis publik (heading, subjudul, tombol, empty state, pesan WA default, 404) ke `lang/id/site.php`
dan panggil lewat `__('site.…')`. Teks dari Pengaturan Situs tetap dari `Settings`.

## 4. Verifikasi

1. Grep `resources/views`, `lang/id`, `app/Support/Settings.php`, `database/seeders`, dan `app/Filament`
   untuk setiap kata terlarang di §1 dan karakter `—`. Hasilnya harus nol.
2. Jalankan `php artisan test`. Jika ada test yang gagal hanya karena teks berubah, perbarui teks yang di-assert.
3. Jalankan `npm run build` dan `./vendor/bin/pint`.
4. Tambahkan poin baru di "Catatan Implementasi" ARSITEKTUR.md: ringkasan aturan penulisan ini dan migration data settings.
5. Laporkan: file yang diubah, hasil grep, hasil test, dan teks yang perlu dicek owner di browser.
