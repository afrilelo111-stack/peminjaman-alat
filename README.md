# Sistem Peminjaman Alat

Aplikasi web untuk mengelola peminjaman alat laboratorium/inventaris secara terpusat. Sistem ini menggantikan pencatatan manual dengan alur digital: katalog alat publik, pengajuan peminjaman oleh pengguna, persetujuan oleh petugas, pengembalian alat dengan bukti foto, penyesuaian stok otomatis, laporan Excel, dan riwayat aktivitas.

Aplikasi menggunakan pendekatan berbasis peran (**admin**, **petugas**, **user**) dengan autentikasi session Laravel Breeze.

![PHP](https://img.shields.io/badge/PHP-%5E8.3-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?logo=laravel&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.x-06B6D4?logo=tailwindcss&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-8.x-646CFF?logo=vite&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-yellow.svg)

---

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [Tech Stack](#tech-stack)
- [Persyaratan Sistem](#persyaratan-sistem)
- [Instalasi](#instalasi)
- [Konfigurasi Environment](#konfigurasi-environment)
- [Cara Penggunaan](#cara-penggunaan)
- [Struktur Folder](#struktur-folder)
- [Dokumentasi Route](#dokumentasi-route)
- [Skema Database](#skema-database)
- [Menjalankan Test](#menjalankan-test)
- [Deployment](#deployment)
- [Kontribusi](#kontribusi)
- [Lisensi](#lisensi)
- [Catatan Teknis & TODO](#catatan-teknis--todo)

---

## Fitur Utama

### Publik (tanpa login)

- Katalog alat pada halaman utama dengan pencarian berdasarkan nama atau kode alat.
- Filter katalog berdasarkan kategori.
- Pagination katalog (10 alat per halaman).
- Halaman login dan registrasi akun.

### User / Peminjam

- Registrasi akun baru dengan role default `user`.
- Login dan otomatis diarahkan ke katalog sesuai role.
- Peringatan saat login jika memiliki peminjaman yang melewati tanggal rencana kembali.
- Melihat katalog alat dengan pencarian (nama, kode, atau kategori) dan filter kategori.
- Melihat detail alat beserta stok dan kondisinya.
- Mengajukan peminjaman satu jenis alat per pengajuan, dengan jumlah, tanggal pinjam, tanggal rencana kembali, dan keterangan.
- Melihat riwayat peminjaman sendiri dengan filter pencarian alat, kategori, tanggal pinjam, dan status.
- Melihat status keterlambatan pengembalian.
- Mengajukan pengembalian penuh atau sebagian, dengan kondisi alat dan foto bukti.
- Tidak dapat mengakses atau memproses peminjaman milik pengguna lain.

### Petugas

- Dashboard ringkasan: peminjaman aktif, menunggu persetujuan, jatuh tempo hari ini, total stok, dan peminjaman terbaru.
- Melihat daftar dan detail peminjaman.
- Menyetujui atau menolak peminjaman berstatus `Menunggu`.
- Stok otomatis dikembalikan jika peminjaman ditolak.
- Melihat daftar dan detail pengembalian.
- Menyetujui atau menolak pengembalian berstatus `Menunggu`.
- Stok hanya bertambah untuk alat yang dikembalikan dalam kondisi `Baik`.
- Status peminjaman otomatis menjadi `Dikembalikan` ketika seluruh jumlah alat sudah disetujui kembali.
- Halaman laporan dan ekspor data ke Excel (`.xlsx`) untuk peminjaman dan pengembalian.

### Admin

- Dashboard ringkasan: total pengguna, total alat, total kategori, unit masih dipinjam, dan peminjaman terbaru.
- CRUD pengguna beserta penetapan role (`admin`, `petugas`, `user`).
- Perlindungan akun: admin tidak dapat mengubah role akun sendiri, menurunkan admin terakhir, menghapus akun sendiri, atau menghapus pengguna yang masih memiliki riwayat transaksi.
- CRUD kategori. Kategori yang masih digunakan oleh alat tidak dapat dihapus.
- CRUD alat: nama, deskripsi, kode unik, kategori, gambar, stok, dan kondisi (`Baik`, `Rusak`, `Perlu Perbaikan`).
- CRUD peminjaman, termasuk pembuatan peminjaman multi-alat untuk user tertentu.
- CRUD pengembalian, termasuk pemilihan petugas pemroses dan unggah foto bukti.
- Penyesuaian stok otomatis saat data peminjaman/pengembalian ditambah, diubah, atau dihapus.
- Melihat log aktivitas seluruh pengguna dengan filter pencarian, role, dan jenis aktivitas.

### Lintas Fitur

- Otorisasi berbasis role menggunakan middleware `role` (`app/Http/Middleware/CheckRole.php`).
- Pencatatan aktivitas otomatis melalui service `App\Services\ActivityLogger`.
- Transaksi database dan `lockForUpdate()` untuk menjaga konsistensi stok pada proses peminjaman dan pengembalian.
- Halaman error kustom 403 dan 404.
- Respons JSON untuk request `api/*` atau request yang meminta JSON (meskipun saat ini belum ada route API).

---

## Tech Stack

| Lapisan | Teknologi |
|---|---|
| Bahasa | PHP `^8.3` |
| Framework | Laravel `^13.17` (terpasang 13.39.0) |
| Autentikasi | Laravel Breeze (session-based), tanpa Sanctum/Passport/Jetstream |
| Otorisasi | Kolom `users.role` + middleware kustom `role` |
| Ekspor laporan | `maatwebsite/excel` `^4.0` (PhpSpreadsheet) |
| Tampilan | Blade, Tailwind CSS 3, Alpine.js 3 |
| Build frontend | Vite 8, `laravel-vite-plugin`, PostCSS, Autoprefixer |
| Database | SQLite (default `.env.example`) atau MySQL/MariaDB |
| Testing | Pest 5 + PHPUnit |
| Formatter | Laravel Pint |
| Tool tambahan | Laravel Tinker, Laravel Pail (dev) |

Catatan frontend:

- Layout `admin`, `petugas`, dan `guest` memuat aset melalui `@vite(...)`.
- Layout `app` (katalog publik) dan `user` memuat Tailwind melalui CDN. Karena itu, tampilan publik/user tetap membutuhkan koneksi internet meskipun aset Vite sudah dibangun.

---

## Persyaratan Sistem

- **PHP >= 8.3** dengan ekstensi:
  - `ctype`, `filter`, `hash`, `mbstring`, `openssl`, `session`, `tokenizer`
  - `pdo`, `pdo_sqlite` (untuk SQLite) atau `pdo_mysql` (untuk MySQL/MariaDB)
  - `fileinfo` (validasi unggahan gambar)
  - `zip` (ekspor `.xlsx`)
  - `gd` (opsional, direkomendasikan untuk pemrosesan gambar)
- **Composer 2.x**
- **Node.js `^20.19.0` atau `>=22.12.0`** (kebutuhan Vite 8) dan npm
- **SQLite 3** atau **MySQL/MariaDB**
- Git

---

## Instalasi

> Perintah di bawah hanya untuk dokumentasi. Jalankan di lingkungan lokal/development.

### 1. Clone repository

```bash
git clone https://github.com/afrilelo111-stack/peminjaman-alat.git
cd peminjaman-alat
```

### 2. Install dependency backend

```bash
composer install
```

### 3. Siapkan environment

```bash
cp .env.example .env
php artisan key:generate
```

Sesuaikan `APP_NAME`, `APP_URL`, dan konfigurasi database pada `.env`. Lihat [Konfigurasi Environment](#konfigurasi-environment).

### 4. Siapkan database

**Opsi A — SQLite (default):**

`.env.example` sudah menggunakan `DB_CONNECTION=sqlite`. Pastikan file database tersedia:

```bash
touch database/database.sqlite
```

**Opsi B — MySQL/MariaDB:**

Buat database terlebih dahulu, lalu ubah `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=peminjaman_alat
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Jalankan migrasi dan seeder

```bash
php artisan migrate --seed
```

### 6. Install dependency frontend dan build aset

```bash
npm install
npm run build
```

### 7. Buat symbolic link storage

Diperlukan agar gambar alat dan foto bukti pengembalian dapat diakses publik.

```bash
php artisan storage:link
```

### 8. Jalankan aplikasi

```bash
php artisan serve
```

Buka `http://localhost:8000`.

Untuk pengembangan frontend dengan hot reload, jalankan Vite di terminal terpisah:

```bash
npm run dev
```

### Alternatif: script Composer `setup`

Repository menyediakan script `composer setup` yang menjalankan `composer install`, menyalin `.env` jika belum ada, membuat application key, migrasi, `npm install`, dan `npm run build`.

```bash
composer setup
```

Script tersebut **tidak** menjalankan seeder. Jalankan `php artisan migrate --seed` secara terpisah jika membutuhkan akun contoh.

---

## Konfigurasi Environment

Konfigurasi utama diambil dari `.env`. Jangan mengompensasi nilai rahasia asli ke repository.

| Variabel | Default `.env.example` | Keterangan |
|---|---|---|
| `APP_NAME` | `Laravel` | Nama aplikasi yang tampil di UI. Disarankan diubah, misalnya `Sistem Peminjaman Alat`. |
| `APP_ENV` | `local` | Gunakan `production` di server produksi. |
| `APP_KEY` | *(kosong)* | Wajib dibuat dengan `php artisan key:generate`. |
| `APP_DEBUG` | `true` | Set `false` di produksi. |
| `APP_URL` | `http://localhost:8000` | URL dasar aplikasi; dipakai juga untuk URL disk publik. |
| `APP_LOCALE` | `en` | Bahasa aplikasi. Teks UI saat ini ditulis langsung dalam Bahasa Indonesia. |
| `APP_FALLBACK_LOCALE` | `en` | Locale cadangan. |
| `APP_FAKER_LOCALE` | `en_US` | Locale Faker untuk seeder/factory. |
| `BCRYPT_ROUNDS` | `12` | Jumlah putaran hashing password. |
| `LOG_CHANNEL` | `stack` | Channel logging. |
| `LOG_LEVEL` | `debug` | Level log; gunakan `warning`/`error` di produksi. |
| `DB_CONNECTION` | `sqlite` | Driver database: `sqlite` atau `mysql`. |
| `DB_HOST` | `127.0.0.1` | Host database (MySQL). |
| `DB_PORT` | `3306` | Port database (MySQL). |
| `DB_DATABASE` | `laravel` | Nama database (MySQL) atau path file (SQLite). |
| `DB_USERNAME` | `root` | Username database. |
| `DB_PASSWORD` | *(kosong)* | Password database. |
| `SESSION_DRIVER` | `database` | Session disimpan di tabel `sessions`; jalankan migrasi. |
| `SESSION_LIFETIME` | `120` | Masa berlaku session (menit). |
| `SESSION_ENCRYPT` | `false` | Enkripsi payload session. |
| `CACHE_STORE` | `database` | Cache disimpan di tabel `cache`. |
| `QUEUE_CONNECTION` | `database` | Queue memakai tabel `jobs`; saat ini belum ada job yang di-queue. |
| `FILESYSTEM_DISK` | `local` | Disk default. Unggahan aplikasi secara eksplisit memakai disk `public`. |
| `MAIL_MAILER` | `log` | Email (mis. reset password) ditulis ke log, bukan dikirim. Gunakan SMTP di produksi. |
| `MAIL_HOST` | `127.0.0.1` | Host SMTP. |
| `MAIL_PORT` | `2525` | Port SMTP. |
| `MAIL_USERNAME` | `null` | Username SMTP. |
| `MAIL_PASSWORD` | `null` | Password SMTP. |
| `MAIL_FROM_ADDRESS` | `hello@example.com` | Alamat pengirim email. |
| `MAIL_FROM_NAME` | `${APP_NAME}` | Nama pengirim email. |
| `AWS_ACCESS_KEY_ID` | *(kosong)* | Opsional; hanya diperlukan jika memakai disk S3. |
| `AWS_SECRET_ACCESS_KEY` | *(kosong)* | Opsional; hanya untuk S3. |
| `AWS_DEFAULT_REGION` | `us-east-1` | Opsional; hanya untuk S3. |
| `AWS_BUCKET` | *(kosong)* | Opsional; hanya untuk S3. |
| `VITE_APP_NAME` | `${APP_NAME}` | Nama aplikasi untuk aset frontend. |

Catatan:

- Aplikasi **tidak membutuhkan API key pihak ketiga** untuk fitur yang ada.
- `SESSION_DRIVER`, `CACHE_STORE`, dan `QUEUE_CONNECTION` memakai database, sehingga tabel `sessions`, `cache`, dan `jobs` harus sudah dimigrasikan.
- Untuk produksi, konfigurasikan SMTP agar fitur lupa/reset password benar-benar mengirim email.

---

## Cara Penggunaan

### Akun default dari seeder

`database/seeders/DatabaseSeeder.php` membuat **satu akun user biasa**:

| Email | Password | Role |
|---|---|---|
| `test@example.com` | `password` | `user` |

Password berasal dari default `UserFactory`. **Tidak ada akun admin atau petugas yang di-seed.** Segera ubah password akun contoh jika dipakai.

Untuk bootstrap admin pertama, promosikan akun tersebut melalui Tinker (hanya dijalankan manual, bukan bagian instalasi otomatis):

```bash
php artisan tinker
```

```php
App\Models\User::where('email', 'test@example.com')->update(['role' => 'admin']);
```

Setelah itu, login sebagai admin dan buat akun petugas/user melalui menu **Admin → Pengguna**. Role dapat dipilih saat membuat atau mengubah pengguna.

### Alur utama aplikasi

1. **Admin** menyiapkan kategori dan data alat (stok, kondisi, gambar).
2. **User** melihat katalog publik atau katalog setelah login, lalu memilih alat.
3. **User** mengajukan peminjaman. Stok langsung dikurangi saat pengajuan dibuat dan status peminjaman menjadi `Menunggu`.
4. **Petugas** menyetujui atau menolak pengajuan.
   - `Disetujui`: peminjaman aktif; stok tetap terpotong.
   - `Ditolak`: stok alat dikembalikan otomatis.
5. **User** mengajukan pengembalian (penuh/sebagian) dengan kondisi alat dan foto bukti. Status pengembalian menjadi `Menunggu`.
6. **Petugas** menyetujui atau menolak pengembalian.
   - `Disetujui`: stok bertambah hanya untuk alat berkondisi `Baik`.
   - `Ditolak`: stok tidak berubah.
7. Jika seluruh jumlah alat pada peminjaman sudah disetujui kembali, status peminjaman berubah menjadi `Dikembalikan`.
8. **Petugas** dapat mengunduh laporan peminjaman/pengembalian dalam format Excel.
9. **Admin** memantau seluruh transaksi dan log aktivitas.

### Alur status

**Peminjaman:**

```text
Menunggu ──► Disetujui ──► Dikembalikan
    └──────► Ditolak
```

**Pengembalian:**

```text
Menunggu ──► Disetujui
    └──────► Ditolak
```

### Matriks akses role

| Kemampuan | Admin | Petugas | User |
|---|:---:|:---:|:---:|
| Melihat katalog alat setelah login | — | — | ✅ |
| Mengajukan peminjaman | — | — | ✅ |
| Menyetujui/menolak peminjaman | — | ✅ | — |
| Mengajukan pengembalian | — | — | ✅ |
| Menyetujui/menolak pengembalian | — | ✅ | — |
| CRUD pengguna/kategori/alat | ✅ | — | — |
| CRUD peminjaman/pengembalian | ✅ | — | — |
| Ekspor laporan Excel | — | ✅ | — |
| Melihat log aktivitas | ✅ | — | — |

Middleware `role` akan mengembalikan **401** jika pengguna belum login dan **403** jika role tidak sesuai.

Katalog publik di `/` dapat dibuka tanpa login. Jika pengunjung sudah login, `/` akan mengarahkan admin ke `/admin/dashboard`, petugas ke `/petugas/dashboard`, dan user ke `/user/alats`.

---

## Struktur Folder

```text
.
├── app/
│   ├── Exports/                       # Export Excel: PeminjamanExport, PengembalianExport
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/                 # CRUD user, kategori, alat, peminjaman, pengembalian, log
│   │   │   ├── Auth/                  # Controller autentikasi Breeze
│   │   │   ├── Petugas/               # Persetujuan, pengembalian, laporan
│   │   │   ├── User/                  # Katalog, pengajuan, riwayat, pengembalian
│   │   │   └── ProfileController.php
│   │   ├── Middleware/CheckRole.php   # Middleware otorisasi berbasis role
│   │   └── Requests/                  # LoginRequest, ProfileUpdateRequest
│   ├── Models/                        # User, Kategori, Alat, Peminjaman, DetailPeminjaman,
│   │                                  # Pengembalian, DetailPengembalian, ActivityLog
│   ├── Services/ActivityLogger.php    # Pencatatan log aktivitas
│   └── View/Components/               # AppLayout, GuestLayout
├── bootstrap/app.php                  # Routing, alias middleware `role`, handler error JSON
├── config/                            # Konfigurasi Laravel
├── database/
│   ├── factories/UserFactory.php
│   ├── migrations/                    # Skema tabel domain + tabel framework
│   ├── seeders/DatabaseSeeder.php
│   └── database.sqlite                # Database SQLite (default)
├── public/
│   ├── build/                         # Hasil build Vite
│   ├── images/                        # Logo aplikasi
│   └── storage/                       # Symlink ke storage/app/public
├── resources/
│   ├── css/app.css                    # Entry Tailwind
│   ├── js/app.js                      # Entry Alpine.js
│   └── views/
│       ├── admin/                     # Dashboard & CRUD admin
│       ├── auth/                      # Login, register, reset password, verifikasi
│       ├── layouts/                   # Layout admin, petugas, user, app, guest
│       ├── petugas/                   # Dashboard, peminjaman, pengembalian, laporan
│       ├── user/                      # Katalog, form peminjaman, riwayat
│       ├── components/                # Komponen Blade
│       ├── errors/                    # Halaman 403 dan 404
│       └── profile/                   # Halaman profil
├── routes/
│   ├── web.php                        # Route utama & grup role
│   ├── auth.php                       # Route autentikasi Breeze
│   └── console.php                    # Command `inspire`
├── storage/                           # Log, cache, file unggahan
├── tests/
│   ├── Feature/                       # Test auth & profil (Pest)
│   └── Unit/                          # Test contoh
├── composer.json
├── package.json
├── vite.config.js
├── tailwind.config.js
├── postcss.config.js
└── phpunit.xml
```

---

## Dokumentasi Route

Aplikasi ini adalah **monolit web berbasis Blade** dan **tidak menyediakan REST API**. Tidak ada `routes/api.php`, Sanctum, maupun Passport. Route berikut diambil dari `routes/web.php` dan `routes/auth.php`.

Route `POST`, `PUT`, `PATCH`, dan `DELETE` menggunakan proteksi CSRF bawaan Laravel.

### Publik & autentikasi

| Method | Endpoint | Deskripsi | Auth |
|---|---|---|---|
| `GET` | `/` | Katalog alat publik; mendukung `search` dan `kategori_id` | Publik |
| `GET` | `/up` | Health check bawaan Laravel | Publik |
| `GET` | `/register` | Form registrasi | Guest |
| `POST` | `/register` | Simpan registrasi (role `user`) | Guest |
| `GET` | `/login` | Form login | Guest |
| `POST` | `/login` | Proses login dan redirect sesuai role | Guest |
| `POST` | `/logout` | Logout | Login |
| `GET` | `/forgot-password` | Form lupa password | Guest |
| `POST` | `/forgot-password` | Kirim tautan reset password | Guest |
| `GET` | `/reset-password/{token}` | Form reset password | Guest |
| `POST` | `/reset-password` | Simpan password baru | Guest |
| `GET` | `/verify-email` | Halaman pemberitahuan verifikasi email | Login |
| `GET` | `/verify-email/{id}/{hash}` | Verifikasi email (signed + throttle) | Login |
| `POST` | `/email/verification-notification` | Kirim ulang email verifikasi | Login |
| `GET` | `/confirm-password` | Form konfirmasi password | Login |
| `POST` | `/confirm-password` | Konfirmasi password | Login |
| `PUT` | `/password` | Ubah password | Login |
| `GET` | `/profile` | Form edit profil | Login |
| `PATCH` | `/profile` | Perbarui profil | Login |
| `DELETE` | `/profile` | Hapus akun sendiri | Login |

### Admin (`auth` + `role:admin`)

| Method | Endpoint | Deskripsi | Auth |
|---|---|---|---|
| `GET` | `/admin/dashboard` | Dashboard ringkasan admin | `admin` |
| `GET` | `/admin/users` | Daftar pengguna | `admin` |
| `GET` | `/admin/users/create` | Form tambah pengguna | `admin` |
| `POST` | `/admin/users` | Simpan pengguna | `admin` |
| `GET` | `/admin/users/{user}/edit` | Form edit pengguna | `admin` |
| `PUT/PATCH` | `/admin/users/{user}` | Perbarui pengguna | `admin` |
| `DELETE` | `/admin/users/{user}` | Hapus pengguna | `admin` |
| `GET` | `/admin/kategoris` | Daftar kategori | `admin` |
| `GET` | `/admin/kategoris/create` | Form tambah kategori | `admin` |
| `POST` | `/admin/kategoris` | Simpan kategori | `admin` |
| `GET` | `/admin/kategoris/{kategori}/edit` | Form edit kategori | `admin` |
| `PUT/PATCH` | `/admin/kategoris/{kategori}` | Perbarui kategori | `admin` |
| `DELETE` | `/admin/kategoris/{kategori}` | Hapus kategori | `admin` |
| `GET` | `/admin/alats` | Daftar alat | `admin` |
| `GET` | `/admin/alats/create` | Form tambah alat | `admin` |
| `POST` | `/admin/alats` | Simpan alat | `admin` |
| `GET` | `/admin/alats/{alat}/edit` | Form edit alat | `admin` |
| `PUT/PATCH` | `/admin/alats/{alat}` | Perbarui alat | `admin` |
| `DELETE` | `/admin/alats/{alat}` | Hapus alat | `admin` |
| `GET` | `/admin/peminjamans` | Daftar peminjaman | `admin` |
| `GET` | `/admin/peminjamans/create` | Form tambah peminjaman | `admin` |
| `POST` | `/admin/peminjamans` | Simpan peminjaman | `admin` |
| `GET` | `/admin/peminjamans/{peminjaman}/edit` | Form edit peminjaman | `admin` |
| `PUT/PATCH` | `/admin/peminjamans/{peminjaman}` | Perbarui peminjaman | `admin` |
| `DELETE` | `/admin/peminjamans/{peminjaman}` | Hapus peminjaman | `admin` |
| `GET` | `/admin/pengembalians` | Daftar pengembalian | `admin` |
| `GET` | `/admin/pengembalians/create` | Form tambah pengembalian | `admin` |
| `POST` | `/admin/pengembalians` | Simpan pengembalian | `admin` |
| `GET` | `/admin/pengembalians/{pengembalian}/edit` | Form edit pengembalian | `admin` |
| `PUT/PATCH` | `/admin/pengembalians/{pengembalian}` | Perbarui pengembalian | `admin` |
| `DELETE` | `/admin/pengembalians/{pengembalian}` | Hapus pengembalian | `admin` |
| `GET` | `/admin/activity-logs` | Log aktivitas + filter | `admin` |

Catatan: route resource `show` tidak didaftarkan untuk admin. Method `show` pada `Admin\PeminjamanController` hanya mengalihkan ke halaman edit.

### Petugas (`auth` + `role:petugas`)

| Method | Endpoint | Deskripsi | Auth |
|---|---|---|---|
| `GET` | `/petugas/dashboard` | Dashboard ringkasan petugas | `petugas` |
| `GET` | `/petugas/peminjamans` | Daftar peminjaman | `petugas` |
| `GET` | `/petugas/peminjamans/{peminjaman}` | Detail peminjaman | `petugas` |
| `PATCH` | `/petugas/peminjamans/{peminjaman}/status` | Setujui/tolak peminjaman | `petugas` |
| `GET` | `/petugas/pengembalians` | Daftar peminjaman dengan proses pengembalian | `petugas` |
| `GET` | `/petugas/pengembalians/{peminjaman}` | Detail pengembalian | `petugas` |
| `PATCH` | `/petugas/pengembalians/{pengembalian}/status` | Setujui/tolak pengembalian | `petugas` |
| `GET` | `/petugas/laporan` | Halaman laporan | `petugas` |
| `GET` | `/petugas/laporan/peminjaman` | Unduh laporan peminjaman `.xlsx` | `petugas` |
| `GET` | `/petugas/laporan/pengembalian` | Unduh laporan pengembalian `.xlsx` | `petugas` |

### User (`auth` + `role:user`)

| Method | Endpoint | Deskripsi | Auth |
|---|---|---|---|
| `GET` | `/user/alats` | Katalog alat (pencarian + filter kategori) | `user` |
| `GET` | `/user/alats/{alat}` | Detail alat | `user` |
| `GET` | `/user/peminjamans/{alat}` | Form pengajuan peminjaman | `user` |
| `POST` | `/user/peminjamans/{alat}` | Simpan pengajuan peminjaman | `user` |
| `GET` | `/user/riwayat-peminjamans` | Riwayat peminjaman milik user | `user` |
| `GET` | `/user/riwayat-peminjamans/{peminjaman}` | Detail riwayat peminjaman | `user` |
| `GET` | `/user/riwayat-peminjamans/{peminjaman}/pengembalian` | Form pengajuan pengembalian | `user` |
| `POST` | `/user/riwayat-peminjamans/{peminjaman}/pengembalian` | Simpan pengajuan pengembalian | `user` |

Catatan: route `GET /user/peminjamans/{alat}` memiliki nama `user.peminjamans.index`, tetapi fungsinya adalah menampilkan **form create**, bukan daftar peminjaman.

---

## Skema Database

### Tabel utama

| Tabel | Kolom penting | Keterangan |
|---|---|---|
| `users` | `id`, `name`, `email` (unik), `password`, `role`, `email_verified_at`, timestamps | `role` bertipe enum `admin`, `petugas`, `user`; default `user`. |
| `kategoris` | `id`, `nama_kategori`, `deskripsi` (nullable), timestamps | Pengelompokan alat. |
| `alats` | `id`, `kategori_id` (FK), `nama_alat`, `deskripsi` (nullable), `kode_alat` (unik), `gambar` (nullable), `stok`, `kondisi`, timestamps | `kondisi`: `Baik`, `Rusak`, `Perlu Perbaikan`. `kategori_id` memakai `restrictOnDelete`. |
| `peminjamans` | `id`, `peminjam_id` (FK), `disetujui_oleh` (FK nullable), `tanggal_pinjam`, `tanggal_rencana_kembali`, `status`, `keterangan` (nullable), timestamps | Status enum: `Menunggu`, `Disetujui`, `Ditolak`, `Dikembalikan`; default `Menunggu`. |
| `detail_peminjamans` | `id`, `peminjaman_id` (FK), `alat_id` (FK), `jumlah`, timestamps | Satu baris per alat dalam peminjaman. Unik pada (`peminjaman_id`, `alat_id`). |
| `pengembalians` | `id`, `peminjaman_id` (FK), `user_id` (FK nullable), `petugas_id` (FK nullable), `tanggal_pengembalian`, `catatan` (nullable), `status`, timestamps | `status` berupa string; aplikasi menulis `Menunggu`/`Disetujui`/`Ditolak`. |
| `detail_pengembalians` | `id`, `pengembalian_id` (FK), `detail_peminjaman_id` (FK), `jumlah_dikembalikan`, `kondisi_alat`, `gambar_bukti` (nullable) | Tanpa timestamps. Unik pada (`pengembalian_id`, `detail_peminjaman_id`). |
| `activity_logs` | `id`, `user_id` (FK nullable), `activity`, `description`, `subject_type` (nullable), `subject_id` (nullable), `ip_address` (nullable), timestamps | Audit trail aktivitas. |

### Tabel framework

`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

### Relasi

- `Kategori` **1 → N** `Alat`
- `User` (peminjam) **1 → N** `Peminjaman` melalui `peminjam_id`
- `User` (penyetuju) **1 → N** `Peminjaman` melalui `disetujui_oleh`
- `Peminjaman` **1 → N** `DetailPeminjaman`
- `Alat` **1 → N** `DetailPeminjaman`
- `Peminjaman` **1 → N** `Pengembalian`
- `Pengembalian` **1 → N** `DetailPengembalian`
- `DetailPeminjaman` **1 → N** `DetailPengembalian`
- `User` (petugas) **1 → N** `Pengembalian` melalui `petugas_id`
- `User` (pengaju) **1 → N** `Pengembalian` melalui `user_id`
- `User` **1 → N** `ActivityLog`

### Perilaku foreign key

- `detail_peminjamans.peminjaman_id` → `cascadeOnDelete`
- `detail_pengembalians.pengembalian_id` → `cascadeOnDelete`
- `peminjamans.disetujui_oleh` → `nullOnDelete`
- `activity_logs.user_id` → `nullOnDelete`
- `alats.kategori_id`, `detail_peminjamans.alat_id`, `pengembalians.peminjaman_id`, dan `detail_pengembalians.detail_peminjaman_id` → `restrictOnDelete`

### Aturan stok

- Stok **dikurangi saat pengajuan peminjaman dibuat**, bukan saat disetujui.
- Penolakan peminjaman mengembalikan stok sesuai jumlah yang diajukan.
- Persetujuan pengembalian hanya menambah stok untuk kondisi `Baik`.
- Alat berkondisi `Rusak` atau `Perlu Perbaikan` tidak otomatis kembali ke stok tersedia.
- Pengembalian sebagian didukung; status peminjaman menjadi `Dikembalikan` setelah total pengembalian yang disetujui mencukupi jumlah pinjaman untuk setiap alat.
- Operasi stok dijalankan dalam transaksi database dengan `lockForUpdate()` untuk mengurangi risiko race condition.

---

## Menjalankan Test

Test menggunakan **Pest 5** dan PHPUnit, dengan database SQLite in-memory (`phpunit.xml`).

```bash
# Menjalankan seluruh test
php artisan test

# Alternatif melalui script Composer (membersihkan config terlebih dahulu)
composer test

# Menjalankan Pest langsung
./vendor/bin/pest

# Filter test tertentu
./vendor/bin/pest --filter=Authentication
```

Cakupan test saat ini:

- `tests/Feature/Auth/*`: login, registrasi, verifikasi email, reset password, konfirmasi password, update password.
- `tests/Feature/ProfileTest.php`: halaman dan pembaruan profil.
- `tests/Feature/ExampleTest.php` dan `tests/Unit/ExampleTest.php`: test contoh.

Belum ada test domain untuk peminjaman, pengembalian, stok, role middleware, atau ekspor laporan. Lihat [Catatan Teknis & TODO](#catatan-teknis--todo).

---

## Deployment

Repositori **belum menyertakan** Docker, `docker-compose.yml`, Laravel Sail, Makefile, atau workflow CI/CD (`.github/workflows`). Deployment dilakukan secara manual.

Langkah umum untuk produksi:

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Sesuaikan `.env` produksi:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.example
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=peminjaman_alat
DB_USERNAME=...
DB_PASSWORD=...
MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=...
```

Lalu:

```bash
php artisan migrate --force
php artisan storage:link

npm install
npm run build

php artisan optimize
```

Checklist produksi:

- Arahkan document root web server ke folder `public/`.
- Pastikan `storage/` dan `bootstrap/cache/` dapat ditulis oleh proses web server.
- Jalankan `php artisan optimize` setiap kali konfigurasi/route berubah.
- Gunakan HTTPS dan set `APP_DEBUG=false`.
- Konfigurasikan SMTP agar reset password berfungsi.
- Backup database secara berkala.
- **Queue worker belum diperlukan** untuk fitur saat ini karena belum ada job yang di-queue. Jika nanti menambahkan job, jalankan `php artisan queue:work`.
- **Scheduler** saat ini hanya berisi command `inspire`; belum ada tugas terjadwal yang perlu dijalankan.

---

## Kontribusi

1. Fork repository dan buat branch fitur/perbaikan.
2. Ikuti gaya kode yang sudah ada (komentar berbahasa Indonesia, pola controller per role).
3. Jalankan formatter sebelum commit:

   ```bash
   ./vendor/bin/pint
   ```

4. Jalankan test:

   ```bash
   php artisan test
   ```

5. Buat pull request dengan deskripsi perubahan yang jelas.

Belum ada file `CONTRIBUTING.md` atau panduan kontribusi khusus di repositori ini.

---

## Lisensi

Proyek dinyatakan berlisensi **MIT** pada `composer.json`. Namun, belum ada file `LICENSE` di root repositori.

**TODO: perlu dikonfirmasi** — tambahkan file `LICENSE` MIT dan pastikan pemilik proyek menyetujui lisensi tersebut.

---

## Catatan Teknis & TODO

Hal-hal berikut ditemukan saat analisis kode dan perlu dikonfirmasi atau ditindaklanjuti:

- **Nama resmi aplikasi/instansi belum pasti.** `.env.example` masih memakai `APP_NAME=Laravel`, sedangkan view memakai fallback `Sistem Peminjaman Alat`. **TODO: perlu dikonfirmasi** nama resmi dan instansi pemilik.
- **Akun admin/petugas tidak disediakan seeder.** Hanya `test@example.com` (role `user`) yang dibuat. Perlu keputusan operasional tentang cara bootstrap admin pertama (Tinker, seeder baru, atau command khusus).
- **Verifikasi email tidak ditegakkan.** Route verifikasi tersedia, tetapi model `User` tidak mengimplementasikan `MustVerifyEmail` dan tidak ada middleware `verified` pada route utama. **TODO: perlu dikonfirmasi** apakah verifikasi email wajib.
- **Registrasi publik terbuka.** Siapa pun dapat mendaftar dan otomatis mendapat role `user`. **TODO: perlu dikonfirmasi** apakah ini sesuai kebutuhan produksi.
- **Cakupan test domain masih kosong.** Belum ada test untuk alur peminjaman, pengembalian, stok, middleware role, dan ekspor laporan. Disarankan menambah feature test sebelum perubahan besar.
- **Halaman profil dan laporan berpotensi tidak menampilkan konten.** `resources/views/profile/edit.blade.php` dan `resources/views/petugas/laporan/index.blade.php` memakai `<x-app-layout>`, sedangkan `resources/views/layouts/app.blade.php` tidak merender `$slot`. **TODO: perlu dikonfirmasi/diperbaiki.**
- **Filter tanggal laporan tidak konsisten.** Form laporan mengirim `tanggal_mulai`/`tanggal_selesai`, sedangkan controller menvalidasi `tanggal` (peminjaman) dan `tanggal_selesai` (pengembalian). Akibatnya filter tanggal mulai pada laporan peminjaman berpotensi diabaikan. **TODO: perlu dikonfirmasi/diperbaiki.**
- **Default status pengembalian di database adalah `Disetujui`,** sedangkan aplikasi selalu menulis `Menunggu` secara eksplisit. Sebaiknya default migration diselaraskan menjadi `Menunggu` untuk menghindari data yang tidak konsisten jika insert dilakukan di luar aplikasi.
- **Timezone aplikasi masih `UTC`** (hardcoded di `config/app.php`). Jika pengguna berada di WIB/WITA/WIT, pertimbangkan mengubah timezone agar perhitungan keterlambatan dan tanggal sesuai. **TODO: perlu dikonfirmasi.**
- **Belum ada Docker/CI/CD.** Deployment masih manual; lihat bagian [Deployment](#deployment).
- **File `LICENSE` belum tersedia** meskipun `composer.json` menyatakan MIT.
