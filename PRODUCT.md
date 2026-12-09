# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users
Pembeli lokal di Indonesia (terutama Bali) yang mencari properti, mobil, motor, atau aset lain untuk dibeli, atau properti untuk disewa. Mereka biasanya membuka situs dari HP, membandingkan beberapa listing, lalu menghubungi owner lewat WhatsApp. Situs tersedia dalam Indonesia (default) dan English (awalan `/en`) untuk pembeli asing yang tinggal atau berinvestasi di Bali; admin tetap Indonesia dan pesan WhatsApp ke owner tetap Indonesia.

## Product Purpose
Katalog aset milik satu owner di Bali: properti (dijual dan disewakan) serta mobil, motor, dan aset lainnya (dijual saja). Pengunjung menjelajahi listing, membaca spesifikasi, lalu menanyakan harga atau menjadwalkan survei lewat WhatsApp. Berhasil bila pengunjung cukup yakin pada listing untuk menghubungi owner. Tidak ada transaksi, akun pengguna, atau form lead di situs.

## Positioning
Semua aset adalah milik pribadi owner dan dijual langsung, tanpa agen atau perantara. Klaim "langsung dari pemiliknya" boleh dipakai di seluruh situs.

## Operating Context
- Satu owner mengelola semua listing lewat panel admin `/admin` (Filament). Tidak ada agen atau multi-admin.
- Pembeli menghubungi owner lewat tombol WhatsApp (1 atau 2 kontak; bila 2, pembeli memilih kontak dulu); kode listing (PA-, MB-, MT-, AL-) ikut terkirim di pesan.
- Hosting shared Hostinger; tanpa queue worker dan cron.

## Capabilities and Constraints
- Setiap listing boleh punya satu video MP4 unggahan owner (maks. 100 MB), diputar di halaman detail tanpa autoplay; tanpa YouTube/embed dan tanpa konversi video.
- Properti: jual dan sewa, harga per are untuk tanah, sertifikat (SHM, HGB, leasehold, dsb.), peta kawasan.
- Mobil, motor, dan aset lainnya: hanya dijual. Dokumen kendaraan ditampilkan hanya bila dicentang owner; hanya wilayah plat yang tampil, bukan nomor lengkap. Aset lainnya memakai spesifikasi bebas (label dan nilai).
- Tanpa Livewire di halaman publik; filter katalog berupa form GET biasa.
- Teks statis publik ada di `lang/id/site.php` dan `lang/en/site.php` (kunci harus sama); teks yang bisa diubah owner ada di Pengaturan Situs (versi English opsional, kosong = tampil Indonesia). Listing punya judul, deskripsi, dan meta English opsional.
- Sumber kebenaran teknis: `ARSITEKTUR.md`. Aturan penulisan: `PROMPT-PENULISAN.md` (dicatat sebagai #22 di Catatan Implementasi).

## Brand Commitments
Identitas resmi dari PDF brand (7 halaman) ada di `design-system/pasaraset/brand/` dan diringkas di `design-system/pasaraset/brand.md`: monogram "P" emas pada badge charcoal, palet `#110D03`, `#252422`, `#F2F2F2`, gradien emas; tipografi Montserrat. Situs publik memakai tema gelap untuk header, hero, kepala katalog, dan footer, dengan area terang (#F2F2F2 dan kartu putih) untuk katalog dan detail listing, sesuai redesign Figma (2026-12-08). Sapaan "Anda" untuk pembaca dan "kami" untuk owner.

## Evidence on Hand
- Foto asli tiap listing: dikonfirmasi owner.
- Dokumen asli yang bisa diperiksa saat survei: **belum dikonfirmasi owner**. Teks default hero dan halaman Tentang saat ini menyebutnya; perlu dikonfirmasi atau dihapus.
- Tidak ada testimoni, riwayat penjualan, statistik, atau klaim reputasi. Jangan membuat atau menampilkannya.
- Foto demo Unsplash hanya ada di lingkungan lokal dan tidak boleh dianggap listing nyata.

## Product Principles
- Setiap klaim harus bisa dicek pembeli di listing; yang tidak bisa dibuktikan dihapus.
- Satu tindakan utama: bertanya lewat WhatsApp dengan kode listing yang sudah terisi.
- Properti dan aset lain berbagi satu pengalaman katalog, tetapi data dan istilahnya tidak dicampur.
- Informasi yang dicari pembeli (harga, spesifikasi, dokumen) harus mudah ditemukan dari HP.
- Angka, testimoni, dan reputasi hanya tampil bila datanya nyata.
