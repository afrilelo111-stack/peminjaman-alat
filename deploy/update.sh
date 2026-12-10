#!/usr/bin/env bash
#
# Jalankan DI SERVER alwaysdata, dari dalam folder aplikasi.
# Update kode + dependency + asset + migrasi, dengan maintenance mode.
#
# Pemakaian:
#   cd ~/peminjaman-alat
#   bash deploy/update.sh
#
# Sebelum menjalankan, sebaiknya buat backup database:
#   mkdir -p ~/backups
#   mysqldump -h mysql-peminjamanalat.alwaysdata.net -u peminjamanalat_app -p \
#     peminjamanalat_peminjaman > ~/backups/db-$(date +%F-%H%M).sql
#
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

on_error() {
    echo "" >&2
    echo "UPDATE GAGAL. Situs DIBIARKAN dalam maintenance mode agar tidak" >&2
    echo "menampilkan error ke pengguna." >&2
    echo "Perbaiki masalahnya, lalu jalankan: php artisan up" >&2
}
trap on_error ERR

php artisan down || true

git pull --ff-only
COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --optimize-autoloader --no-interaction

# Free plan hanya punya 256 MB RAM. Batasi heap agar npm tidak dibunuh OOM.
NODE_OPTIONS=--max-old-space-size=160 npm ci --no-audit --no-fund
npm run build

php artisan migrate --force --no-interaction
php artisan optimize
chmod 600 bootstrap/cache/*.php 2>/dev/null || true

php artisan up
trap - ERR

echo "Update selesai. Periksa https://peminjamanalat.alwaysdata.net/up"
