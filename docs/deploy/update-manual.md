# Update Manual — alwaysdata

Panduan langkah demi langkah memperbarui aplikasi di
`https://peminjamanalat.alwaysdata.net` setelah perubahan di-push ke GitHub.

Deploy **tidak otomatis**. Push ke GitHub hanya memperbarui kode di GitHub;
server baru berubah setelah Anda menjalankan langkah di bawah.

## Ringkasan alur

```
laptop: commit + push  ->  SSH ke server  ->  backup DB  ->  update  ->  verifikasi
```

## 0. Dari komputer lokal: commit dan push

```bash
cd /home/radcio/Documents/peminjaman-alat3.0
git status
git add -A
git commit -m "jelaskan perubahan Anda"
git push origin main
```

Pastikan tidak ada file rahasia yang ikut ter-commit (`.env`, dump database).
`.env` dan `.env.production` sudah di-ignore oleh git.

## 1. Masuk ke server

```bash
ssh peminjamanalat@ssh-peminjamanalat.alwaysdata.net
cd /home/peminjamanalat/peminjaman-alat
```

## 2. Backup database (wajib sebelum update)

```bash
mkdir -p ~/backups
mysqldump -h mysql-peminjamanalat.alwaysdata.net \
  -u peminjamanalat_app -p \
  peminjamanalat_peminjaman > ~/backups/db-$(date +%F-%H%M).sql
```

Masukkan password database saat diminta (input tidak terlihat). Jangan tulis
password di command line.

Cek hasilnya:

```bash
ls -lh ~/backups/
```

## 3. Jalankan update

Cara termudah:

```bash
bash deploy/update.sh
```

Script tersebut menjalankan, dengan maintenance mode:

1. `git pull --ff-only`
2. `composer install --no-dev --optimize-autoloader`
3. `NODE_OPTIONS=--max-old-space-size=160 npm ci --no-audit --no-fund`
4. `npm run build`
5. `php artisan migrate --force`
6. `php artisan optimize`
7. `chmod 600 bootstrap/cache/*.php`
8. `php artisan up`

Jika ada langkah yang gagal, situs **dibiarkan maintenance** agar pengguna tidak
melihat error. Perbaiki masalah, lalu jalankan `php artisan up`.

## 4. Verifikasi setelah update

```bash
php artisan migrate:status | tail -5
curl -I https://peminjamanalat.alwaysdata.net/up
curl -I https://peminjamanalat.alwaysdata.net/
curl -I https://peminjamanalat.alwaysdata.net/login
tail -30 storage/logs/laravel.log
```

Yang diharapkan:

- `/up` → `200`
- `/` dan `/login` → `200`
- `migrate:status` → semua `Ran`
- log tidak berisi error baru

Uji juga di browser: buka situs, login, buka dashboard sesuai role.

## 5. Kalau hanya mengubah tampilan (tanpa migrasi/dependency)

```bash
cd /home/peminjamanalat/peminjaman-alat
git pull --ff-only
NODE_OPTIONS=--max-old-space-size=160 npm ci --no-audit --no-fund
npm run build
php artisan optimize
```

## 6. Kalau hanya mengubah `.env`

```bash
nano .env          # edit, simpan: Ctrl+O, Enter, Ctrl+X
chmod 600 .env
php artisan optimize:clear
php artisan optimize
chmod 600 bootstrap/cache/*.php
```

## 7. Rollback kalau update bermasalah

1. Kembali ke commit terakhir yang stabil:
   ```bash
   git log --oneline -10
   git checkout <commit-stabil>
   ```
2. Pasang ulang dependency dan aset:
   ```bash
   COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --optimize-autoloader
   NODE_OPTIONS=--max-old-space-size=160 npm ci --no-audit --no-fund
   npm run build
   php artisan optimize
   ```
3. Jika migrasi terakhir merusak data, **jangan** `migrate:rollback`
   (bisa menghapus kolom). Pulihkan backup:
   ```bash
   mysql -h mysql-peminjamanalat.alwaysdata.net \
     -u peminjamanalat_app -p \
     peminjamanalat_peminjaman < ~/backups/db-TANGGAL.sql
   ```
4. Setelah pulih, `php artisan up`.

## 8. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| Situs terus “maintenance” | update gagal di tengah | cek error, perbaiki, `php artisan up` |
| `npm ci` → `Killed` / exit 137 | RAM 256 MB | gunakan `NODE_OPTIONS=--max-old-space-size=160` (sudah ada di `update.sh`) |
| `vite: not found` | `node_modules/.bin` tidak terbentuk | jalankan `npm ci` ulang dengan perintah di atas |
| Error 500 setelah update | config cache lama | `php artisan optimize:clear && php artisan optimize` |
| Gambar tidak muncul | symlink storage hilang | `php artisan storage:link` |
| `git pull` gagal | file diubah langsung di server | `git status`, kembalikan/commit dulu, jangan edit file di server |
| DB access denied | password DB berubah | perbarui `.env`, lalu `optimize:clear` + `optimize` |

## 9. Aturan yang tidak boleh dilanggar

- Jangan pernah `migrate:fresh`, `migrate:refresh`, `migrate:reset`, atau
  `db:wipe` di server.
- Jangan commit `.env`, dump database, atau kredensial.
- Jangan jalankan `composer update` di server; gunakan `composer.lock`.
- Jangan mengubah `APP_DEBUG=true` di produksi.
- Jangan edit file aplikasi langsung di server; ubah di lokal lalu push.

## 10. Checklist cepat

- [ ] Perubahan sudah di-commit dan di-push ke `main`
- [ ] Backup database dibuat
- [ ] `bash deploy/update.sh` selesai tanpa error
- [ ] `/up`, `/`, `/login` merespons 200
- [ ] `storage/logs/laravel.log` bersih
- [ ] Login dan dashboard berfungsi
