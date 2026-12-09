#!/usr/bin/env bash
#
# Ekspor DATA lokal (tanpa struktur tabel) untuk diimpor ke alwaysdata.
# Skema produksi dibuat oleh `php artisan migrate`; file ini hanya berisi baris.
#
# Pemakaian:
#   bash deploy/export-local-data.sh [output.sql]
#
# Default output: ~/peminjaman-deploy/local-data.sql
# File berisi hash password pengguna. Jangan di-commit dan hapus setelah impor.
#
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

OUT="${1:-$HOME/peminjaman-deploy/local-data.sql}"
OUT_DIR="$(dirname "$OUT")"
UPLOADS_OUT="$OUT_DIR/uploads.tar.gz"

for cmd in php mysqldump tar; do
    if ! command -v "$cmd" >/dev/null 2>&1; then
        echo "ERROR: '$cmd' tidak ditemukan di PATH." >&2
        exit 1
    fi
done

mkdir -p "$OUT_DIR"
umask 077

cfg() {
    php artisan tinker --execute="echo config('database.connections.mysql.$1');" 2>/dev/null | tail -n1
}

DB_HOST="$(cfg host)"
DB_PORT="$(cfg port)"
DB_USER="$(cfg username)"
DB_NAME="$(cfg database)"
DB_PASS="$(cfg password)"

if [ -z "$DB_HOST" ] || [ -z "$DB_USER" ] || [ -z "$DB_NAME" ]; then
    echo "ERROR: kredensial database lokal tidak terbaca dari Laravel." >&2
    exit 1
fi

TABLES=(
    users
    kategoris
    alats
    peminjamans
    detail_peminjamans
    pengembalians
    detail_pengembalians
    activity_logs
)

DUMP_OPTS=(
    --no-create-info
    --no-tablespaces
    --skip-triggers
    --skip-add-locks
    --skip-disable-keys
    --complete-insert
    --single-transaction
    --quick
)

# Opsi khusus MySQL (tidak ada di mysqldump MariaDB).
if mysqldump --help 2>/dev/null | grep -q -- '--set-gtid-purged'; then
    DUMP_OPTS+=(--set-gtid-purged=OFF)
fi

MYSQL_PWD="$DB_PASS" mysqldump \
    "${DUMP_OPTS[@]}" \
    -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" "${TABLES[@]}" > "$OUT"

chmod 600 "$OUT"

UPLOAD_DIRS=()
[ -d storage/app/public/alat ] && UPLOAD_DIRS+=(alat)
[ -d storage/app/public/pengembalian ] && UPLOAD_DIRS+=(pengembalian)

if [ ${#UPLOAD_DIRS[@]} -gt 0 ]; then
    tar -czf "$UPLOADS_OUT" -C storage/app/public "${UPLOAD_DIRS[@]}"
    chmod 600 "$UPLOADS_OUT"
    echo "OK: arsip upload -> $UPLOADS_OUT"
fi

echo "OK: dump data   -> $OUT"
echo
echo "Langkah berikutnya (dari komputer lokal):"
echo "  scp \"$OUT\" peminjamanalat@ssh-peminjamanalat.alwaysdata.net:~/local-data.sql"
if [ ${#UPLOAD_DIRS[@]} -gt 0 ]; then
    echo "  scp \"$UPLOADS_OUT\" peminjamanalat@ssh-peminjamanalat.alwaysdata.net:~/uploads.tar.gz"
fi
echo
echo "PENTING: file dump berisi data pengguna. Jangan commit; hapus setelah impor."
