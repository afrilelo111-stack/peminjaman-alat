# Deployment alwaysdata Free — Peminjaman Alat 3.0

Dokumen ini adalah konfigurasi deploy yang sudah diverifikasi secara lokal.
Tahap 7 akan menjalankannya di server. **Belum ada deploy yang dilakukan.**

## Ringkasan target

| Item | Nilai |
|---|---|
| Platform | alwaysdata Public Cloud — paket **Free** (0 €/bulan, non-komersial) |
| Alamat publik | `https://peminjamanalat.alwaysdata.net` |
| Akun/SSH | `peminjamanalat` |
| Host SSH | `ssh-peminjamanalat.alwaysdata.net` |
| Home | `/home/peminjamanalat` |
| Folder aplikasi | `/home/peminjamanalat/peminjaman-alat` |
| Document root | `/home/peminjamanalat/peminjaman-alat/public` |
| Path di panel | `peminjaman-alat/public` |
| PHP | 8.5 (tersedia 8.4–8.6; lock butuh >= 8.4.1) |
| Composer | 2, sudah terpasang di alwaysdata |
| Node.js | 24 LTS (untuk Vite) |
| Database | MariaDB 10.11/11.4/11.8 |
| DB host | `mysql-peminjamanalat.alwaysdata.net:3306` |
| DB name | `peminjamanalat_peminjaman` |
| DB user | `peminjamanalat_app` (hanya akses ke DB ini) |
| Storage upload | `storage/app/public` + symlink `public/storage` |
| Start command | **Tidak ada** — site tipe PHP/Apache, document root `public` |
| Cron/queue | Tidak dipakai (tidak ada job/scheduler) |

## 1. Buat akun & site

1. Daftar di `https://www.alwaysdata.com/en/register/?p=2012`, pilih paket **Free**.
2. Pilih nama akun **`peminjamanalat`** (huruf kecil; hostname tidak membedakan
   besar/kecil, jadi `peminjamanAlat` tetap tampil `peminjamanalat`).
3. Verifikasi email, lalu masuk ke panel.
4. **Environment > PHP** → pilih **8.5**. Tunggu sampai versi terpasang.
5. **Environment > Node.js** → pilih **24**.
6. **Web > Sites > Add a site**:
   - Type: **PHP**
   - Addresses: `peminjamanalat.alwaysdata.net`
   - Path: `peminjaman-alat/public`
   - PHP version: **8.5**
   - HTTPS: aktifkan Let's Encrypt dan **Redirect HTTP requests to HTTPS**
   - Advanced > Idle time: biarkan 30 menit (default) atau isi `0`
7. **Databases > MySQL**:
   - Buat database dengan suffix `peminjaman` → `peminjamanalat_peminjaman`
   - Buat user dengan nama **`peminjamanalat_app`** (di panel, nama user wajib
     berawalan `peminjamanalat_`) dan password kuat dari password manager
   - Grant **Full access** hanya untuk database tersebut
   - Jangan menulis password di chat, issue, atau git.
8. **Remote access > SSH/SFTP**: pastikan user SSH aktif. Gunakan password
   akun atau pasang SSH key publik Anda.

> Catatan free plan: 1 GB disk (file + database + email), 256 MB RAM, 1/4 CPU,
> backup 3 hari, hanya subdomain `*.alwaysdata.net`, dan tidak untuk profit.

## 2. Ekspor data lokal (dari komputer ini)

Data lokal yang akan diimpor: 2 user, 2 kategori, 1 alat, 2 peminjaman,
35 activity log, dan gambar di `storage/app/public`.

```bash
bash deploy/export-local-data.sh
```

Hasil default:

- `~/peminjaman-deploy/local-data.sql` (data-only, tanpa DDL)
- `~/peminjaman-deploy/uploads.tar.gz` (folder `alat/` dan `pengembalian/`)

Dump **tidak berisi struktur tabel** karena skema produksi dibuat oleh
migration. Ini menghindari collation MySQL 8 (`utf8mb4_0900_ai_ci`) yang tidak
didukung MariaDB. Dump sudah diuji impor ke database kosong hasil migration:
jumlah baris dan relasi cocok.

> File dump berisi hash password. Perlakukan sebagai rahasia, jangan commit,
> dan hapus setelah impor.

## 3. Deploy pertama (SSH)

```bash
ssh peminjamanalat@ssh-peminjamanalat.alwaysdata.net

cd ~
git clone https://github.com/afrilelo111-stack/peminjaman-alat.git peminjaman-alat
cd peminjaman-alat

cp .env.production.example .env
chmod 600 .env
nano .env
```

Isi di `.env` (hanya di server):

```env
APP_KEY=
APP_URL=https://peminjamanalat.alwaysdata.net
DB_HOST=mysql-peminjamanalat.alwaysdata.net
DB_PORT=3306
DB_DATABASE=peminjamanalat_peminjaman
DB_USERNAME=peminjamanalat_app
DB_PASSWORD=<password dari panel>
SEED_ADMIN_PASSWORD=<password kuat, min. 8 karakter>
SEED_PETUGAS_PASSWORD=<password kuat, min. 8 karakter>
SEED_USER_PASSWORD=<password kuat, min. 8 karakter>
```

Lalu jalankan:

```bash
php -v                                  # harus 8.5.x
composer --version                      # harus Composer 2
node -v && npm -v                       # Node 24.x

php artisan key:generate
COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev

php artisan storage:link
php artisan migrate --force --no-interaction
```

`laravel/tinker` ada di `require` (bukan `require-dev`), jadi tetap tersedia
setelah `--no-dev`.

### Build asset (Vite)

```bash
NODE_OPTIONS=--max-old-space-size=160 npm ci --no-audit --no-fund
npm run build
```

`public/build` sengaja tidak masuk git, jadi build harus dijalankan di server
(setiap update frontend) atau diunggah dari lokal bila server kehabisan RAM.

> Free plan hanya 256 MB RAM. `npm ci` tanpa batas heap bisa dibunuh OOM
> (`Killed`, exit 137). Batas `--max-old-space-size=160` sudah diuji berhasil.
> Jangan memakai `--omit=optional`, karena Vite 8 membutuhkan paket native
> rolldown dari optional dependency.

### Impor data + akun petugas

Dari komputer lokal:

```bash
scp ~/peminjaman-deploy/local-data.sql \
  peminjamanalat@ssh-peminjamanalat.alwaysdata.net:~/local-data.sql
scp ~/peminjaman-deploy/uploads.tar.gz \
  peminjamanalat@ssh-peminjamanalat.alwaysdata.net:~/uploads.tar.gz
```

Di server:

```bash
cd ~/peminjaman-alat

php artisan down || true

mysql -h mysql-peminjamanalat.alwaysdata.net \
      -u peminjamanalat_app -p \
      peminjamanalat_peminjaman < ~/local-data.sql

tar -xzf ~/uploads.tar.gz -C storage/app/public
rm -f ~/local-data.sql ~/uploads.tar.gz

# Membuat akun yang belum ada (petugas). Akun hasil impor tidak diubah.
php artisan db:seed --force --no-interaction

php artisan up
```

Data lokal tidak punya akun `petugas`, jadi seeder akan membuatnya. Password
akun yang sudah ada (admin/user hasil impor) **tidak** diubah oleh seeder.
Ganti password admin yang tidak diketahui dengan:

```bash
php artisan app:user-password admin@gmail.com
php artisan app:user-password user@gmail.com
```

Perintah tersebut meminta input tersembunyi, menghapus sesi database pengguna,
dan merotasi `remember_token`.

### Finishing

Setelah seeding, **kosongkan kembali** `SEED_ADMIN_PASSWORD`,
`SEED_PETUGAS_PASSWORD`, dan `SEED_USER_PASSWORD` di `.env`. Tujuannya agar
password tersebut tidak ikut tersimpan di `bootstrap/cache/config.php`.

```bash
nano .env        # kosongkan SEED_*_PASSWORD
chmod 600 .env

chmod -R u+rwX storage bootstrap/cache
php artisan optimize
chmod 600 bootstrap/cache/*.php 2>/dev/null || true

composer clear-cache || true
npm cache clean --force || true
rm -rf node_modules
```

`node_modules` boleh dihapus setelah build untuk menghemat kuota 1 GB; jalankan
`npm ci` lagi saat update berikutnya.

## 4. Verifikasi setelah deploy

```bash
php artisan about
php artisan migrate:status
php artisan route:list --except-vendor | head

curl -I https://peminjamanalat.alwaysdata.net/up
curl -I https://peminjamanalat.alwaysdata.net/
curl -I https://peminjamanalat.alwaysdata.net/login
ls -l public/storage
```

Yang diharapkan:

- `/up` → `200`
- `/` dan `/login` → `200`
- `/build/manifest.json` → `200`
- `public/storage` → symlink ke `../storage/app/public`
- `APP_ENV=production`, `APP_DEBUG=false`, koneksi `mysql`
- Tidak ada error 500 di `storage/logs/laravel.log`

Uji login dengan akun hasil impor/seeder, lalu lanjut ke Tahap 8.

## 5. Update setelah push ke GitHub

Panduan langkah demi langkah (backup, update, verifikasi, rollback):
[`update-manual.md`](update-manual.md).

Ringkasnya, di server:

```bash
cd ~/peminjaman-alat
bash deploy/update.sh
```

Script tersebut menjalankan, dengan maintenance mode:

```bash
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan migrate --force --no-interaction
php artisan optimize
php artisan up
```

Jika gagal di tengah jalan, situs **dibiarkan dalam maintenance mode** agar
tidak menampilkan error ke pengguna. Periksa pesan error dan
`storage/logs/laravel.log`, perbaiki, lalu jalankan `php artisan up`.

### Jika hanya mengubah tampilan

Cukup:

```bash
git pull --ff-only
NODE_OPTIONS=--max-old-space-size=160 npm ci --no-audit --no-fund
npm run build
php artisan optimize
```

### Jika mengubah `.env`

```bash
php artisan optimize:clear
php artisan optimize
```

## 6. Backup & rollback

Backup sebelum migrasi/update:

```bash
mkdir -p ~/backups
mysqldump -h mysql-peminjamanalat.alwaysdata.net -u peminjamanalat_app -p \
  peminjamanalat_peminjaman > ~/backups/db-$(date +%F-%H%M).sql
```

Rollback yang aman:

1. `git checkout <commit-stabil>` (jangan rewrite history).
2. `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`.
3. Jika migrasi terakhir bermasalah, **jangan** langsung `migrate:rollback`
   karena `down()` bisa menghapus kolom. Pulihkan dump database, lalu
   sesuaikan kode.

## 7. Penanganan secret

| Variabel | Rahasia? | Tempat penyimpanan | Catatan rotasi |
|---|---|---|---|
| `APP_KEY` | Ya | `.env` server | `php artisan key:generate`; semua sesi lama logout |
| `DB_PASSWORD` | Ya | Panel alwaysdata + `.env` | Ganti di panel, update `.env`, `optimize:clear` + `optimize` |
| `SEED_*_PASSWORD` | Ya (sekali pakai) | `.env` sementara | Kosongkan setelah seeding, lalu `optimize` |
| `MAIL_PASSWORD` | Ya (jika SMTP) | `.env` server | Ganti di penyedia email, update `.env` |
| `AWS_SECRET_ACCESS_KEY` | Ya (jika S3) | `.env` server | Tidak dipakai pada deploy ini |
| `APP_URL`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` | Tidak | `.env` server | Bukan rahasia, tetap jangan diubah sembarangan |

Aturan:

- `.env` hanya ada di server, permission `600`. Jangan pernah commit, upload ke
  GitHub, atau tempel isinya ke chat/issue.
- Jangan menulis password lewat `export DB_PASSWORD=...` di shell karena masuk
  history. Edit `.env` dengan `nano`.
- `php artisan optimize` menyalin seluruh nilai env (termasuk `APP_KEY` dan
  password DB) ke `bootstrap/cache/config.php`. Setelah optimize, jalankan
  `chmod 600 bootstrap/cache/*.php`.
- Jika `.env` berubah, jalankan `php artisan optimize:clear` lalu
  `php artisan optimize`.
- Gunakan password manager. Jangan memakai password yang sama dengan akun
  alwaysdata, SSH, atau akun aplikasi.
- Aktifkan 2FA untuk akun alwaysdata bila memungkinkan.

## 8. Aturan yang tidak boleh dilanggar

- Hanya `php artisan migrate --force`.
- Jangan pernah `migrate:fresh`, `migrate:refresh`, `migrate:reset`, atau
  `db:wipe` di lokal maupun produksi.
- Jangan commit `.env`, dump database, atau kredensial.
- Jangan jalankan `composer update` di server; gunakan lock yang ada.
- Jangan mengubah `APP_DEBUG=true` di produksi.
- Jangan menaruh document root di root aplikasi; harus `public`.

## 9. Risiko yang perlu dipantau

- **Idle 30 menit**: request pertama setelah idle lebih lambat (proses start).
- **Password demo**: ganti semua password setelah deploy.
- **Registrasi publik** masih terbuka; putuskan apakah akan dibatasi.
- **Email**: `MAIL_MAILER=log`, jadi reset password tidak mengirim email.
  Konfigurasi SMTP bila fitur itu dibutuhkan.
- **Kuota 1 GB** dipakai bersama; bersihkan `node_modules`, cache Composer,
  dan dump lama secara berkala.
- **Port database terbuka ke internet** (kebijakan alwaysdata). Gunakan
  password DB yang panjang dan unik. Jangan pakai password yang sama dengan
  akun alwaysdata atau akun aplikasi.
- **Free plan non-komersial** dan tanpa custom domain.
