# Deploy PasarAset ke Hostinger (paket Business)

Panduan langkah demi langkah untuk memasang PasarAset di **subdomain development `pasar.bhareswara.site`**.
Saat domain final siap, lihat bagian [Pindah ke domain final](#9-pindah-ke-domain-final).

> Konvensi di panduan ini:
> - `u123456789` = username hosting Anda (terlihat di hPanel → **Akun** → *Detail Akun*, atau di prompt SSH).
> - Perintah diawali `$` dijalankan di terminal **SSH server**, perintah diawali `💻` dijalankan di **komputer lokal**.

---

## 0. Yang perlu disiapkan

- Akses hPanel Hostinger dengan domain `bhareswara.site` sudah aktif.
- Akun GitHub (repo **private** untuk kode PasarAset).
- Di komputer lokal: proyek sudah lulus `php artisan test` dan `npm run build` sudah dijalankan.

---

## 1. Siapkan hPanel

1. **Subdomain** — hPanel → *Domains* → *Subdomains* → buat `pasar` untuk `bhareswara.site`.
   Catat **folder dokumen** subdomain yang ditampilkan, biasanya salah satu dari:
   - `~/domains/bhareswara.site/public_html/pasar`, atau
   - `~/domains/pasar.bhareswara.site/public_html` (jika memilih *custom folder*).
   Folder ini kita sebut **`DOCROOT`**.
2. **SSL** — hPanel → *Security* → *SSL* → pasang SSL gratis untuk `pasar.bhareswara.site`. Tunggu sampai status aktif.
3. **Versi PHP** — hPanel → *Advanced* → *PHP Configuration* → pilih **PHP 8.3** atau **8.4**.
   Di tab *PHP Extensions*, pastikan aktif: `gd` (atau `imagick`), `intl`, `fileinfo`, `zip`, `exif`, `pdo_mysql`, `mbstring`.
4. **Database** — hPanel → *Databases* → *Management* → buat database + user baru. Catat:
   - nama database, mis. `u123456789_pasaraset`
   - username, mis. `u123456789_pasaraset`
   - password (buat yang kuat)
4a. **Batas upload untuk video listing** — hPanel → *Advanced* → *PHP Configuration* → tab *PHP Options*, naikkan:
   - `upload_max_filesize` ke **128M**
   - `post_max_size` ke **128M** (selalu ≥ `upload_max_filesize`)
   - `max_execution_time` ke **300** (detik, agar upload 100 MB di koneksi lambat tidak terputus)
   - `max_input_time` ke **300**

   Batas video listing adalah **100 MB** (konstanta `MAX_VIDEO_MB` di `app/Models/Concerns/HasListingGallery.php`, juga dipakai
   `config/livewire.php`). Batas PHP di atas **harus ≥ batas video**; jika Anda mengubah konstanta, ubah batas PHP juga.
   Tanpa ini unggahan video gagal tanpa pesan yang jelas (foto 8 MB tetap bisa naik). Simpan, lalu periksa dengan
   `php -i | grep -E "upload_max|post_max"` lewat SSH (atau halaman phpinfo sementara).
5. **SSH** — hPanel → *Advanced* → *SSH Access* → aktifkan. Catat host, port (biasanya `65002`), dan username.

---

## 2. Kirim kode ke GitHub (sekali saja)

```bash
💻 cd PasarAset
💻 git remote add origin git@github.com:USERNAME/pasaraset.git   # repo private yang sudah Anda buat
💻 git push -u origin main
```

> Folder `public/build` (hasil `npm run build`) **ikut di-commit**, karena menjalankan Node di shared hosting merepotkan.
> Setiap mengubah tampilan: jalankan `npm run build` di lokal, lalu commit & push.

---

## 3. Masuk SSH & hubungkan server ke GitHub

```bash
💻 ssh -p 65002 u123456789@IP_SERVER
$ php -v          # harus 8.3 atau 8.4. Jika masih versi lama, keluar-masuk SSH lagi setelah mengubah versi di hPanel.
$ composer2 -V    # Hostinger menyediakan composer2
```

Buat *deploy key* agar server bisa `git clone` repo private:

```bash
$ ssh-keygen -t ed25519 -C "hostinger-pasaraset" -f ~/.ssh/id_ed25519 -N ""
$ cat ~/.ssh/id_ed25519.pub
```

Salin isi kunci itu ke GitHub → repo → *Settings* → *Deploy keys* → *Add deploy key* (cukup **read-only**).

---

## 4. Clone kode (di luar folder web)

Kode Laravel disimpan di `~/pasaraset`, **bukan** di dalam folder web, sehingga file `.env` dan kode tidak pernah bisa diakses dari browser.

```bash
$ cd ~
$ git clone git@github.com:USERNAME/pasaraset.git pasaraset
$ cd ~/pasaraset
$ composer2 install --no-dev --optimize-autoloader --no-scripts
$ php artisan package:discover --ansi
$ php artisan filament:upgrade
```

> **Kenapa `--no-scripts`?** Hostinger mematikan fungsi PHP `proc_open`, sehingga skrip otomatis Composer
> (yang menjalankan `php artisan ...`) gagal dengan pesan *"The Process class relies on proc_open"*.
> Karena itu dua perintah artisan di atas dijalankan manual. `deploy/deploy.sh` sudah melakukannya.

---

## 5. Hubungkan subdomain ke folder `public`

Ganti folder `DOCROOT` dengan *symlink* ke `~/pasaraset/public`
(contoh di bawah memakai `~/domains/bhareswara.site/public_html/pasar`; sesuaikan dengan `DOCROOT` Anda):

```bash
$ DOCROOT=~/domains/bhareswara.site/public_html/pasar
$ mv "$DOCROOT" "${DOCROOT}_backup"          # simpan isi lama (biasanya hanya default.php)
$ ln -s ~/pasaraset/public "$DOCROOT"
$ ls -la "$(dirname "$DOCROOT")"              # pastikan terlihat: pasar -> /home/u123456789/pasaraset/public
```

### Jika symlink tidak berfungsi (fallback)

Beberapa server menolak symlink sebagai folder dokumen (halaman *403 Forbidden*). Alternatifnya, letakkan kode **di dalam** `DOCROOT`
dan alihkan semua request ke subfolder `public` dengan `.htaccess`:

```bash
$ rm "$DOCROOT" && mv ~/pasaraset "$DOCROOT"        # pindahkan kode ke folder subdomain
$ cat > "$DOCROOT/.htaccess" <<'HTACCESS'
<IfModule mod_rewrite.c>
    RewriteEngine On
    # Semua request diarahkan ke public/ → .env, vendor, storage tidak bisa dibuka dari browser.
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
HTACCESS
```

Setelah itu, cek bahwa `https://pasar.bhareswara.site/.env` menampilkan **404**, bukan isi file.
(Pada opsi ini, semua perintah berikutnya dijalankan di `"$DOCROOT"`, bukan `~/pasaraset`.)

---

## 6. Konfigurasi `.env` produksi

```bash
$ cd ~/pasaraset
$ cp .env.example .env
$ nano .env
```

Ubah nilai berikut (sisanya biarkan default):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pasar.bhareswara.site

LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=u123456789_pasaraset
DB_USERNAME=u123456789_pasaraset
DB_PASSWORD=password_database_anda

ADMIN_NAME="Owner PasarAset"
ADMIN_EMAIL=email-owner@contoh.com
ADMIN_PASSWORD=password-admin-yang-kuat
```

Simpan (`Ctrl+O`, Enter, `Ctrl+X`), lalu:

```bash
$ php artisan key:generate
$ chmod 600 .env
```

> **Jangan pernah** commit `.env` ke Git. Simpan salinan password di password manager.

---

## 7. Database, admin, storage, cache

```bash
$ php artisan migrate --force
$ php artisan db:seed --class=AdminUserSeeder --force
$ php artisan db:seed --class=SettingSeeder --force
$ php artisan storage:link || ln -s ~/pasaraset/storage/app/public ~/pasaraset/public/storage
$ php artisan optimize
$ php artisan filament:optimize
```

> **Jangan** menjalankan `DemoPropertySeeder` di produksi (seeder itu juga menolak berjalan di luar env `local`).

Buka **https://pasar.bhareswara.site/admin**, login dengan `ADMIN_EMAIL`/`ADMIN_PASSWORD`, lalu:

1. **Pengaturan Situs** → isi **nomor WhatsApp**, kontak, logo, dan teks beranda → *Simpan*.
2. **Properti** → tambahkan listing pertama (minimal 1 foto) dengan status **Tersedia**.
3. Buka https://pasar.bhareswara.site dan coba tombol **Tanya via WhatsApp**.

Setelah login berhasil, Anda boleh menghapus baris `ADMIN_PASSWORD` dari `.env` (akun sudah tersimpan di database). `AdminUserSeeder` hanya membuat akun admin pertama bila belum ada admin di database; setelah itu nama tampilan, email login, dan kata sandi diganti langsung lewat halaman **Akun saya** (`/admin/akun`). Menjalankan `AdminUserSeeder` lagi tidak akan mengubah data atau mereset kata sandi admin yang sudah ada.

---

## 8. Update berikutnya

Di lokal: ubah kode → `php artisan test` → `npm run build` (jika menyentuh tampilan) → commit → `git push`. Lalu di server:

```bash
$ cd ~/pasaraset
$ bash deploy/deploy.sh
```

Skrip ini menjalankan: mode maintenance → `git pull` → `composer2 install --no-dev -o --no-scripts` → `package:discover` → `filament:upgrade` → `migrate --force` → `optimize:clear` → `optimize` → `filament:optimize` → online lagi.

**Tidak perlu** queue worker maupun cron: `QUEUE_CONNECTION=sync` dan konversi foto berjalan langsung saat upload.

---

## 9. Pindah ke domain final

1. Pasang domain di hPanel + aktifkan SSL.
2. Arahkan folder dokumen domain baru ke kode yang sama:
   ```bash
   $ mv ~/domains/DOMAIN-FINAL/public_html ~/domains/DOMAIN-FINAL/public_html_backup
   $ ln -s ~/pasaraset/public ~/domains/DOMAIN-FINAL/public_html
   ```
3. Ubah `APP_URL=https://DOMAIN-FINAL` di `.env`, lalu `php artisan optimize`.
4. Edit `public/robots.txt` di lokal: aktifkan baris `Sitemap: https://DOMAIN-FINAL/sitemap.xml`, commit, deploy.
5. (Opsional) Daftarkan domain di Google Search Console dan kirim `sitemap.xml`.

> Selama masih di subdomain development, Anda boleh mencegah Google mengindeks situs dengan mengganti isi
> `public/robots.txt` menjadi `User-agent: *` + `Disallow: /`. Kembalikan sebelum domain final dipakai.

---

## 10. Email (opsional, untuk reset password admin)

Buat akun email di hPanel → *Emails*, lalu isi di `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=noreply@bhareswara.site
MAIL_PASSWORD=password_email
MAIL_FROM_ADDRESS=noreply@bhareswara.site
MAIL_FROM_NAME="PasarAset"
```

Jalankan `php artisan optimize`. Link **Lupa password** di halaman login admin otomatis muncul saat `MAIL_MAILER=smtp`.

---

## 11. Masalah umum

| Gejala | Penyebab & solusi |
|---|---|
| **500 Server Error** | Lihat `storage/logs/laravel.log`. Sering karena `.env` salah atau `APP_KEY` kosong (`php artisan key:generate`). |
| **403 Forbidden** di subdomain | Symlink ditolak → pakai fallback `.htaccess` (langkah 5). |
| *"Call to undefined function exec()"* saat `storage:link` | Hostinger mematikan `exec`. Buat link manual: `ln -s ~/pasaraset/storage/app/public ~/pasaraset/public/storage`. |
| Foto tidak muncul | Pastikan `public/storage` ada (`ls -la public/storage`); pastikan `APP_URL` memakai `https://` dan domain yang benar. |
| Tampilan berantakan / CSS tidak ada | `public/build` belum ter-commit. Jalankan `npm run build` di lokal, commit, push, deploy. |
| Panel admin tanpa gaya | Jalankan `php artisan filament:upgrade` lalu `php artisan optimize`. |
| *"The Process class relies on proc_open"* saat `composer2 install` | Normal di Hostinger. Pakai `--no-scripts`, lalu `php artisan package:discover` + `php artisan filament:upgrade`. |
| Perubahan `.env` tidak berlaku | Konfigurasi ter-cache → `php artisan optimize:clear && php artisan optimize`. |
| `Permission denied` saat upload | `chmod -R 775 storage bootstrap/cache`. |
| Upload foto besar gagal | hPanel → *PHP Configuration* → naikkan `upload_max_filesize` & `post_max_size` ke ≥ 16M. |
| Upload video gagal / berhenti di tengah | Batas PHP belum ≥ 100 MB: lihat langkah 1.4a (`upload_max_filesize`, `post_max_size`, `max_execution_time`). Pastikan juga formatnya MP4 (H.264); video iPhone diekspor sebagai "Most Compatible". |
| Video tidak bisa diputar di sebagian browser | Codec bukan H.264/AAC. Ekspor ulang sebagai MP4 H.264. Situs tidak mengonversi video (tanpa ffmpeg di hosting). |

### Backup

Foto listing tersimpan di `storage/app/public` (tidak ada di Git). Aktifkan backup otomatis Hostinger,
atau unduh berkala folder itu bersama ekspor database dari hPanel → *Databases* → *phpMyAdmin*.
