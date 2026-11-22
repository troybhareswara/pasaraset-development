#!/usr/bin/env bash
# Update PasarAset di server Hostinger. Jalankan dari folder proyek:  bash deploy/deploy.sh
set -euo pipefail

cd "$(dirname "$0")/.."

# Mode maintenance selama update; dipastikan aktif kembali walau ada langkah yang gagal.
php artisan down --retry=60 || true
trap 'php artisan up' EXIT

git pull --ff-only
# --no-scripts: Hostinger mematikan proc_open, jadi skrip Composer (artisan) dijalankan manual di bawah.
composer2 install --no-dev --optimize-autoloader --no-interaction --no-scripts
php artisan package:discover --ansi
php artisan filament:upgrade
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize

echo "✓ Update selesai."
