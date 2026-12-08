# Tugas: Revisi Client PasarAset (Desember 2026)

Kerjakan 5 revisi di bawah ini secara berurutan, **satu fase per revisi**. Di akhir setiap fase jalankan
`php artisan test` dan `npm run build`, perbaiki semua error, beri ringkasan singkat, lalu lanjut ke fase berikutnya.

Baca dulu: `CLAUDE.md`, `ARSITEKTUR.md` (termasuk "Catatan Implementasi"), `PRODUCT.md`, `PROMPT-PENULISAN.md`,
`design-system/pasaraset/brand.md`, `design-system/pasaraset/MASTER.md`.

**Aturan tetap:**
- Tema **gelap-emas** dan semua token di `resources/css/app.css` tidak berubah. Jangan pakai hex mentah.
- Pakai skill **ui-ux-pro-max** untuk setiap keputusan UI (pencarian `--domain ux` sesuai masalahnya), lalu jalankan
  Pre-Delivery Checklist-nya di fase terakhir.
- Teks baru mengikuti `PROMPT-PENULISAN.md`. Teks statis masuk ke `lang/id/site.php` dan `lang/en/site.php`, tidak di-hardcode di Blade.
- Panel admin Filament tetap berbahasa Indonesia.
- Hostinger shared hosting: tanpa queue worker, tanpa cron, tanpa ffmpeg. Jangan menambah fitur yang membutuhkan salah satunya.
- Cek API Filament v5 / medialibrary di `vendor/`, jangan menebak.
- Setiap keputusan teknis baru dicatat sebagai poin baru di "Catatan Implementasi" ARSITEKTUR.md.
  Perbarui juga §15/§16 dan `PRODUCT.md` karena multi-bahasa dan video kini masuk lingkup.
- Jika ada yang ambigu, berhenti dan tanya saya.

---

## Fase 1: Foto "Jelajahi aset" tidak terpotong

Masalah: kotak kategori di beranda berasio potret (`aspect-[4/5]` di HP, `sm:aspect-[3/4]`), sedangkan foto listing
lanskap 4:3, sehingga `object-cover` memotong kiri-kanan foto (jam dan mobil terpotong).

- Ubah kotak kategori ke rasio **4:3** di semua ukuran layar. Grid tetap 2 kolom di HP, 4 kolom di desktop.
- Foto ditampilkan **utuh**: lapisan belakang = foto yang sama dengan `object-cover` + blur + gelap; lapisan depan =
  foto `object-contain`. Foto berasio lain (potret/persegi) tetap utuh tanpa ruang kosong.
- Pakai konversi `large` (bukan `thumb` yang sudah di-crop 4:3).
- Teks (nama kategori, jumlah listing, ikon) tetap terbaca: pertahankan gradien bawah.
- Tes visual di 390 px dan 1440 px.

## Fase 2: Dua bahasa (Indonesia default, English)

### Routing
- Bahasa Indonesia tanpa awalan (URL sekarang tidak berubah). English memakai awalan `/en`
  (`/en`, `/en/properti`, `/en/properti/{slug}`, `/en/mobil/...`, `/en/tentang`). Slug sama untuk kedua bahasa.
- Implementasi tanpa paket tambahan: daftarkan grup route publik dua kali (tanpa awalan dengan nama asli, dan
  dengan awalan `en` serta nama `en.*`), plus middleware `SetLocale` yang memanggil `App::setLocale()`.
- Buat helper `localized_route($name, $params = [])` yang memilih nama route sesuai locale aktif, lalu ganti
  semua `route(...)` di view publik, komponen, controller (redirect), dan sitemap dengan helper ini.
- Route WhatsApp redirect, sitemap.xml, dan `/admin` tidak digandakan.

### Tombol ganti bahasa
- Di header desktop: tombol teks **ID | EN** di sebelah kanan navigasi (bahasa aktif berwarna emas,
  `aria-current`). Di HP: ada di dalam menu, di atas tombol WhatsApp.
- Pindah bahasa membuka halaman yang **sama** di bahasa lain (route + parameter + query string filter tetap).
- `<html lang>` mengikuti locale. Tambah `<link rel="alternate" hreflang="id|en|x-default">` di setiap halaman,
  dan kedua versi URL masuk `sitemap.xml`.

### Teks tampilan
- Buat `lang/en/site.php` dengan kunci yang sama persis dengan `lang/id/site.php`. Tambahkan test yang gagal
  bila ada kunci yang tidak ada di salah satu file.
- Label enum yang tampil di publik (jenis properti, status, sertifikat, zonasi, furnitur, fasilitas, kategori aset,
  tipe bodi, transmisi, bahan bakar, kondisi, fitur kendaraan, satuan harga) dibuat bisa diterjemahkan lewat
  `lang/{id,en}/enums.php`. Admin tetap memakai label Indonesia.
- Format angka per bahasa:
  - ID: `Rp 1,6 M` (miliar), `Rp 350 jt`, `/bulan`, `/tahun`, `/are`.
  - EN: `Rp 1.6B`, `Rp 350M`, `/month`, `/year`, `/are`. Pemisah ribuan dan desimal mengikuti bahasa.
  - Luas: ID `500 m² (5 are)`, EN `500 m² (5 are)` dengan keterangan "1 are = 100 m²" di halaman detail properti.
  - Perbarui unit test `Money` dan `Area` untuk kedua bahasa.
- Pesan WhatsApp otomatis tetap dalam bahasa Indonesia (yang membaca owner), tetapi tambahkan "(EN)" di akhir pesan
  bila pengunjung datang dari versi English, supaya owner tahu harus membalas dalam bahasa Inggris.

### Konten listing dan pengaturan
- Migration: tambah kolom nullable `title_en`, `description_en`, `meta_title_en`, `meta_description_en` di tabel
  `properties` dan `assets`. Aset lainnya: label–nilai spesifikasi bebas cukup satu bahasa.
- Form admin: section baru **"Versi English (opsional)"** yang tertutup secara default, berisi field di atas.
  Helper text: "Kosongkan jika belum ada terjemahan. Website akan menampilkan versi Indonesia."
- Tabel admin: kolom/ikon kecil "EN" (sudah/belum ada terjemahan) dan filter "Belum ada versi English".
- Accessor di model, misalnya `displayTitle()` dan `displayDescriptionHtml()` (juga lewat kontrak `App\Contracts\Listing`),
  mengembalikan versi EN bila locale `en` dan kolom terisi; selain itu versi Indonesia. Pakai di kartu, detail,
  SEO, JSON-LD, dan carousel. Deskripsi EN juga disanitasi seperti deskripsi Indonesia.
- Pengaturan Situs: tambah versi EN untuk `tagline`, `hero_title`, `hero_subtitle`, `about_content`,
  `default_meta_description` (fallback ke versi Indonesia bila kosong). Kelompokkan dalam tab/section "English".

## Fase 3: Minimal 2 nomor WhatsApp, pengunjung memilih

- Pengaturan Situs: ganti field tunggal `whatsapp_number` dengan **Repeater "Kontak WhatsApp"** berisi
  `label` (mis. "Bli Made · Owner", wajib, maks. 40 karakter) dan `number` (validasi format Indonesia).
  **Minimal 2, maksimal 5**, bisa diurutkan. Simpan sebagai JSON di key `whatsapp_contacts`.
- Migration data: nomor lama (`whatsapp_number`) otomatis jadi kontak pertama berlabel "Admin". Owner diminta
  menambah kontak kedua; selama baru ada 1 kontak, situs tetap berfungsi dengan 1 nomor (jangan error).
- `App\Support\WhatsApp`: fungsi untuk daftar kontak dan `link(Listing $listing, int $contact)` / `chat(?string $message, int $contact)`.
- **Perilaku tombol "Tanya via WhatsApp"** (detail, bar bawah HP, header "Hubungi kami", CTA beranda, halaman Tentang):
  - Klik membuka **panel pemilih kontak**: popover di desktop, bottom sheet di HP. Isinya judul "Pilih kontak WhatsApp",
    lalu satu tombol besar per kontak (label + nomor tersamar sebagian, ikon WhatsApp).
  - Klik kontak membuka WhatsApp ke nomor itu dengan pesan template berisi kode listing.
  - Panel dibuat dengan Alpine + `<dialog>` (fokus terkunci, Esc menutup, fokus kembali ke tombol pemicu).
    Tanpa JS: tampilkan daftar link langsung, tidak ada fitur yang hilang.
  - Bila hanya ada 1 kontak, tombol langsung membuka WhatsApp tanpa panel.
- Route redirect WhatsApp menerima parameter kontak (`/properti/{slug}/whatsapp?kontak=1`), tetap menambah
  `whatsapp_clicks`, dengan validasi indeks kontak (indeks tidak valid → kontak pertama).
- Footer dan halaman Tentang menampilkan semua kontak. JSON-LD `Organization` memakai kontak pertama.
- Test: minimal 2 kontak tervalidasi di admin, redirect ke nomor yang benar per indeks, migrasi nomor lama.

## Fase 4: Video per listing (upload sendiri, pola Harley-Davidson)

### Admin
- Collection medialibrary baru `video` di trait `HasListingGallery`: **maksimal 1 video per listing**,
  hanya `video/mp4`, maksimal **100 MB** (simpan sebagai konstanta agar mudah diubah).
- Field upload di form Properti dan Aset, section "Video (opsional)", dengan helper text:
  "Format MP4 (H.264), maksimal 100 MB, durasi ideal 30–90 detik. Video dari iPhone: ekspor sebagai 'Most Compatible'
  agar bisa diputar di semua browser."
- Field kedua opsional: **gambar sampul video** (collection `video_poster`, 1 gambar, konversi WebP 1600 px).
  Bila kosong, sampul memakai foto cover listing. Tidak ada pembuatan thumbnail otomatis (tidak ada ffmpeg).
- Upload besar: publish konfigurasi Livewire dan naikkan batas upload sementara (`temporary_file_upload.rules`)
  sesuai konstanta. Tulis di `deploy/DEPLOY-HOSTINGER.md` langkah menaikkan `upload_max_filesize`, `post_max_size`,
  dan `max_execution_time` di hPanel → PHP Configuration, dan bahwa batas itu harus ≥ batas video.
- Saat listing dihapus permanen atau video diganti, file lama ikut terhapus (perilaku medialibrary).

### Halaman detail (meniru galeri Harley-Davidson)
- Galeri mendapat tab penyaring **"Semua (n) · Foto (n) · Video (1)"**. Tab hanya tampil bila listing punya video.
- Di tab "Semua", video menjadi item **pertama**: tampil sebagai sampul + tombol play bulat emas di tengah + label durasi
  bila tersedia dari metadata (jika tidak tersedia, cukup label "Video").
- Klik play: `<video controls playsinline preload="none" poster="...">` diputar di tempat (desktop) atau di lightbox
  (HP), dengan tombol layar penuh. **Tidak autoplay, tidak preload**, supaya bandwidth hosting hemat.
- Lightbox yang sudah ada (`<dialog>`) mendukung item video: video berhenti saat lightbox ditutup atau pindah item.
- Aksesibilitas: tombol play ber-`aria-label` "Putar video {judul}", fokus terlihat, `prefers-reduced-motion` dihormati.

### Kartu listing
- Bila listing punya video, tampilkan badge kecil ikon play + "Video" di pojok foto (pojok yang tidak bertabrakan
  dengan badge status). Berlaku di katalog, beranda, dan properti serupa.

### Lain-lain
- JSON-LD detail: tambahkan `VideoObject` (name, thumbnailUrl, contentUrl, uploadDate).
- Demo seeder tidak perlu video. Test: upload ditolak untuk non-MP4 dan file > batas; halaman detail
  menampilkan tab Video hanya bila ada video; badge video di kartu.

## Fase 5: Lebih "clean" ala Porsche (tetap gelap-emas)

Prinsip dari porsche.com: foto mendominasi, teks sangat sedikit, satu tindakan per kartu, header minimal.
Sudut tetap kecil sesuai brand.md.

- **Kurangi teks di beranda:** hapus paragraf subjudul di bawah H2 section "Jelajahi aset", "Pilihan kami",
  "Baru ditambahkan", dan "Properti per wilayah" (judul saja sudah cukup). Subjudul hero dan langkah "Cara membeli" tetap.
- **Kartu "Pilihan kami":** hapus angka serif besar 01–06 di kartu. Isi kartu: foto penuh, chip kecil
  (Dijual · Villa), judul, lokasi, harga, dan satu tombol panah bulat emas di kanan bawah. Penghitung "01 / 06"
  dan panah carousel tetap.
- **Kartu listing umum:** maksimal 3 spesifikasi dalam satu baris (tanpa turun baris), judul memakai
  `text-wrap: pretty` (bukan `balance`) agar tidak patah janggal seperti "Harley-Davidson Fat / Boy 114 2020".
- **Header:** navigasi tetap, tambah tombol bahasa (Fase 2), tidak ada elemen lain.

Sekaligus perbaiki temuan review UI sebelumnya:
1. Peta Google di detail berwarna putih terang: gelapkan iframe dengan filter CSS (`invert(0.9) hue-rotate(180deg)`
   + sedikit `grayscale`) dan bingkai sesuai kartu. Hormati `prefers-contrast`.
2. Spesifikasi di detail HP satu per baris: jadikan grid **2 kolom** di HP.
3. "Properti serupa" hanya 1 kartu: bila kurang dari 3, lengkapi dengan listing terbaru dari kategori mana pun;
   bila tetap 0, sembunyikan section.
4. Tab pencarian hero di HP terpotong ("LAINN…"): kecilkan padding agar 4 tab muat di 390 px.
5. Link "Pilih kategori" di section "Pilihan kami" tanpa nama aksesibel: beri teks yang terbaca screen reader.
6. Legalitas "Masa sewa: Leasehold 25 tahun" → "Masa sewa: 25 tahun".
7. Hapus kotak emas kecil tanpa fungsi di pojok kanan atas panel harga.
8. Breadcrumb detail di HP: tampilkan hanya "← {Kategori}" agar tidak pecah dua baris.

## Fase 6: QA akhir

- Pre-Delivery Checklist ui-ux-pro-max untuk semua halaman yang berubah, di 390, 768, 1024, 1440 px, dalam kedua bahasa.
- Grep kata terlarang dan karakter `—` sesuai `PROMPT-PENULISAN.md` di `lang/id` dan `lang/en`.
- `php artisan test`, `npm run build`, `./vendor/bin/pint`: semua hijau.
- Laporan akhir: daftar file yang berubah, migration baru (urutan menjalankannya di server), pengaturan hPanel yang
  harus diubah owner (batas upload), dan hal yang perlu dicek manual di browser
  (pemutaran video di iPhone Safari dan Android Chrome, panel pemilih WhatsApp, pindah bahasa).
