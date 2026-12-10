# PasarAset UI/UX Mockup Importer (Figma Local Development Plugin)

Plugin lokal untuk aplikasi **Figma Desktop di Mac** yang membangun seluruh tampilan web **PasarAset** (`http://localhost:8000` dan `http://localhost:8000/admin`) sebagai **editable design layers** di Figma tanpa memakai kuota Figma MCP sama sekali (0 kuota MCP, 100% lokal).

## Cara memakai di aplikasi Figma Desktop (Mac)

1. Buka aplikasi **Figma Desktop** di Mac Anda, lalu buat file Design baru (atau buka file Design tujuan).
2. Di menu bar atas Figma Desktop, klik:
   **Plugins > Development > Import plugin from manifest...**
3. Pilih file berikut:
   `design-system/pasaraset/figma-plugin/manifest.json`
4. Setelah terimpor, jalankan plugin lewat menu:
   **Plugins > Development > PasarAset UI/UX Mockup Importer**
5. Di jendela plugin, pilih layar yang diinginkan (bawaannya semua **34 layar** terpilih: Customer Desktop & Mobile + Admin Desktop & Mobile), lalu klik **Bangun 34 Layar di Figma**.
6. Tunggu beberapa detik sampai progress bar mencapai 100%. Plugin otomatis menata hasil ke dalam 2 halaman (aman untuk Figma Starter Plan):
   - **Customer (Web Publik)**: baris atas Desktop `1440px`, baris bawah Mobile `390px`
   - **Admin Panel**: baris atas Desktop `1440px`, baris bawah Mobile `390px`

## Daftar 34 layar yang disertakan

### Customer (`http://localhost:8000`) - Desktop 1440px & Mobile 390px
1. Beranda (`/`)
2. Katalog Properti (`/properti`)
3. Detail Properti (`/properti/villa-3-kamar-dengan-kolam-renang-di-ubud`)
4. Katalog Mobil (`/mobil`)
5. Detail Mobil (`/mobil/porsche-panamera-4s-29-v6-2019-jet-black`)
6. Katalog Motor (`/motor`)
7. Katalog Aset Lainnya (`/aset-lainnya`)
8. Detail Aset Lainnya (`/aset-lainnya/rolex-submariner-date-two-tone-fullset`)
9. Tentang Kami (`/tentang`)

### Admin Panel (`http://localhost:8000/admin`) - Desktop 1440px & Mobile 390px
1. Login Admin (`/admin/login`)
2. Dasbor (`/admin`)
3. Daftar Properti (`/admin/properti`)
4. Edit Properti (`/admin/properti/26/edit`)
5. Daftar Aset (`/admin/aset?tab=car`)
6. Edit Aset (`/admin/aset/10/edit`)
7. Pengaturan Situs (`/admin/pengaturan`)
8. Akun Saya (`/admin/akun`)

## Memperbarui data layar di kemudian hari

Jika tampilan web berubah dan Anda ingin memperbarui mockup Figma:

```bash
ADMIN_EMAIL=admin@pasaraset node design-system/pasaraset/figma-plugin/scripts/capture.mjs
node design-system/pasaraset/figma-plugin/scripts/build-ui.mjs
```

Lalu jalankan kembali plugin dari menu **Plugins > Development > PasarAset UI/UX Mockup Importer** di Figma Desktop.
