<?php

/*
|--------------------------------------------------------------------------
| IMPORT CLASS DAN CONTROLLER
|--------------------------------------------------------------------------
|
| Bagian ini digunakan untuk memanggil class yang dibutuhkan
| oleh file routes/web.php.
|
| Controller bertugas menangani proses aplikasi, seperti menampilkan
| halaman, menyimpan data, mengubah data, dan menghapus data.
|
| Model digunakan untuk berhubungan dengan tabel database.
|
| Dengan menggunakan use, kita tidak perlu menuliskan nama class
| lengkap setiap kali ingin menggunakannya.
|
*/

use App\Http\Controllers\Admin\AlatController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\PeminjamanController;
use App\Http\Controllers\Admin\PengembalianController;
use App\Http\Controllers\Admin\ActivityLogController;

use App\Http\Controllers\Petugas\PeminjamanController as PetugasPeminjamanController;
use App\Http\Controllers\Petugas\PengembalianController as PetugasPengembalianController;

use App\Http\Controllers\User\AlatController as UserAlatController;
use App\Http\Controllers\User\IdentityController as UserIdentityController;
use App\Http\Controllers\User\PeminjamanController as UserPeminjamanController;
use App\Http\Controllers\User\PengembalianController as UserPengembalianController;

use App\Http\Controllers\Petugas\LaporanController as PetugasLaporanController;
use App\Http\Controllers\Petugas\IdentitySubmissionController as PetugasIdentitySubmissionController;

use App\Models\Alat;
use App\Models\Kategori;
use App\Models\Peminjaman;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


/*
|--------------------------------------------------------------------------
| HALAMAN UTAMA (WELCOME)
|--------------------------------------------------------------------------
|
| Route ini digunakan untuk mengatur halaman pertama yang diakses
| ketika seseorang membuka website melalui alamat utama (/).
|
| Sistem akan memeriksa apakah pengunjung sudah login atau belum.
|
| Jika sudah login:
| - Admin diarahkan ke dashboard admin.
| - Petugas diarahkan ke dashboard petugas.
| - User diarahkan ke halaman katalog alat.
|
| Jika belum login:
| - Sistem menampilkan halaman welcome.
| - Pengunjung dapat melihat daftar alat.
| - Pengunjung dapat mencari alat berdasarkan nama atau kode.
| - Pengunjung dapat memfilter alat berdasarkan kategori.
|
*/

Route::get('/', function (Request $request) {

    // Memeriksa apakah pengunjung sudah login.
    if (Auth::check()) {

        // Mengambil informasi akun pengguna yang sedang login.
        $user = Auth::user();

        // Jika role pengguna adalah admin, arahkan ke dashboard admin.
        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');

        // Jika role pengguna adalah petugas, arahkan ke dashboard petugas.
        } elseif ($user->role === 'petugas') {
            return redirect()->route('petugas.dashboard');

        } else {

            // Jika role pengguna adalah user biasa,
            // arahkan ke halaman katalog alat.
            return redirect()->route('user.alats.index');
        }
    }

    $validated = $request->validate([
        'search' => ['nullable', 'string', 'max:100'],
        'kategori_id' => ['nullable', 'integer'],
    ]);

    // Mengambil daftar alat beserta informasi kategorinya.
    $alats = Alat::with('kategori')

        // Memeriksa apakah pengunjung memasukkan kata pencarian.
        ->when($validated['search'] ?? null, function($q, $search) {

            // Mencari alat berdasarkan nama atau kode alat.
            $q->where('nama_alat', 'like', "%{$search}%")
              ->orWhere('kode_alat', 'like', "%{$search}%");
        })

        // Memeriksa apakah pengunjung memilih kategori tertentu.
        ->when($validated['kategori_id'] ?? null, function($q, $katId) {

            // Menampilkan alat yang memiliki kategori sesuai pilihan.
            $q->where('kategori_id', $katId);
        })

        // Menampilkan data alat terbaru terlebih dahulu.
        ->latest()

        // Membatasi tampilan menjadi 10 alat per halaman.
        ->paginate(10);

    // Mengambil seluruh data kategori untuk pilihan filter.
    $kategoris = Kategori::all();

    // Mengirim data alat dan kategori ke halaman welcome.
    return view('welcome', compact('alats', 'kategoris'));

})->name('welcome');


/*
|--------------------------------------------------------------------------
| REVERSE GEOCODING LOKASI RUMAH
|--------------------------------------------------------------------------
|
| Endpoint ini mengubah koordinat peta menjadi teks alamat melalui
| layanan Nominatim (OpenStreetMap). Hanya admin dan user yang login
| yang dapat mengaksesnya. Petugas tidak memerlukan fitur ini karena
| tidak mengelola identitas pengguna.
|
*/

Route::middleware(['auth', 'role:admin,user', 'throttle:10,1'])
    ->get('/lokasi/reverse-geocode', [LocationController::class, 'reverse'])
    ->name('location.reverse');


/*
|--------------------------------------------------------------------------
| ROUTE KHUSUS ADMIN
|--------------------------------------------------------------------------
|
| Seluruh route di dalam group ini hanya dapat diakses oleh pengguna
| yang sudah login dan memiliki role admin.
|
| Middleware:
| - auth       : Memastikan pengguna sudah login.
| - role:admin : Memastikan pengguna memiliki hak akses admin.
|
| Prefix admin membuat alamat route diawali dengan /admin.
|
| Name admin. membuat nama route diawali dengan admin.
| Contoh:
| - admin.dashboard
| - admin.users.index
| - admin.alats.index
|
*/

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD ADMIN
        |--------------------------------------------------------------------------
        |
        | Dashboard merupakan halaman utama admin setelah login.
        |
        | Halaman ini menampilkan ringkasan informasi sistem, seperti:
        | - Jumlah seluruh pengguna.
        | - Jumlah alat yang tersedia.
        | - Jumlah kategori alat.
        | - Jumlah unit alat yang masih dipinjam.
        | - Daftar peminjaman terbaru.
        |
        */

        Route::get('/dashboard', function () {

            // Menghitung seluruh pengguna yang terdaftar.
            $totalUsers = \App\Models\User::count();

            // Menghitung jumlah jenis alat yang tersimpan.
            $totalAlat = \App\Models\Alat::count();

            // Menghitung seluruh jumlah unit alat yang pernah dipinjam.
            $totalDipinjam = \App\Models\DetailPeminjaman::sum('jumlah');

            // Menghitung jumlah unit yang sudah dikembalikan
            // dan pengembaliannya telah disetujui.
            $totalDikembalikan = \App\Models\DetailPengembalian::whereHas('pengembalian', function($q) {
                $q->where('status', 'Disetujui');
            })->sum('jumlah_dikembalikan');

            // Menghitung jumlah unit yang masih dipinjam.
            // max(0, ...) memastikan hasil tidak menjadi angka negatif.
            $peminjamanAktif = max(0, $totalDipinjam - $totalDikembalikan);

            // Menghitung jumlah kategori alat.
            $totalKategori = \App\Models\Kategori::count();

            // Mengambil lima data peminjaman terbaru.
            // Informasi peminjam dan detail alat ikut diambil.
            $recentPeminjamans = \App\Models\Peminjaman::with([
                'peminjam',
                'detailPeminjaman.alat'
            ])->latest()->take(5)->get();

            // Mengirim seluruh data ringkasan ke halaman dashboard admin.
            return view('admin.dashboard', compact(
                'totalUsers',
                'totalAlat',
                'peminjamanAktif',
                'totalKategori',
                'recentPeminjamans'
            ));

        })->name('dashboard');


        /*
        |--------------------------------------------------------------------------
        | ROUTE PROFIL ADMIN
        |--------------------------------------------------------------------------
        |
        | Mengelola informasi profil khusus akun admin.
        |
        */
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');


        /*
        |--------------------------------------------------------------------------
        | CRUD PENGGUNA
        |--------------------------------------------------------------------------
        |
        | Route ini digunakan admin untuk mengelola akun pengguna.
        |
        | CRUD merupakan singkatan dari:
        | - Create : Menambahkan data.
        | - Read   : Menampilkan data.
        | - Update : Mengubah data.
        | - Delete : Menghapus data.
        |
        | Fitur pengelolaan pengguna:
        | - Melihat daftar pengguna.
        | - Menambahkan pengguna baru.
        | - Mengubah informasi pengguna.
        | - Menghapus pengguna.
        |
        | except(['show']) berarti route untuk menampilkan detail
        | satu pengguna tidak dibuat.
        |
        */

        Route::resource('users', UserController::class)
            ->except(['show']);
        Route::get('users/{user}/delete-impact', [UserController::class, 'deleteImpact'])
            ->name('users.delete-impact');
        Route::delete('users/{user}/force', [UserController::class, 'forceDestroy'])
            ->name('users.force-destroy');


        /*
        |--------------------------------------------------------------------------
        | CRUD KATEGORI
        |--------------------------------------------------------------------------
        |
        | Route ini digunakan admin untuk mengelola kategori alat.
        |
        | Admin dapat menambahkan kategori baru, melihat daftar kategori,
        | mengubah informasi kategori, dan menghapus kategori.
        |
        */

        Route::resource('kategoris', KategoriController::class)
            ->except(['show']);
        Route::get('kategoris/{kategori}/delete-impact', [KategoriController::class, 'deleteImpact'])
            ->name('kategoris.delete-impact');
        Route::delete('kategoris/{kategori}/force', [KategoriController::class, 'forceDestroy'])
            ->name('kategoris.force-destroy');


        /*
        |--------------------------------------------------------------------------
        | CRUD ALAT
        |--------------------------------------------------------------------------
        |
        | Route ini digunakan admin untuk mengelola data alat.
        |
        | Pengelolaan meliputi:
        | - Menambahkan alat baru.
        | - Melihat daftar alat.
        | - Mengubah informasi alat.
        | - Menghapus data alat.
        |
        */

        Route::resource('alats', AlatController::class)
            ->except(['show']);
        Route::get('alats/{alat}/delete-impact', [AlatController::class, 'deleteImpact'])
            ->name('alats.delete-impact');
        Route::delete('alats/{alat}/force', [AlatController::class, 'forceDestroy'])
            ->name('alats.force-destroy');


        /*
        |--------------------------------------------------------------------------
        | CRUD PEMINJAMAN
        |--------------------------------------------------------------------------
        |
        | Route ini digunakan admin untuk mengelola data peminjaman.
        |
        | Admin dapat melihat, menambahkan, mengubah, dan menghapus
        | data peminjaman sesuai kebutuhan sistem.
        |
        */

        Route::resource('peminjamans', PeminjamanController::class)
            ->except(['show']);


        /*
        |--------------------------------------------------------------------------
        | CRUD PENGEMBALIAN
        |--------------------------------------------------------------------------
        |
        | Route ini digunakan admin untuk mengelola data pengembalian alat.
        |
        | Admin dapat melihat, menambahkan, mengubah, dan menghapus
        | data pengembalian.
        |
        */

        Route::resource('pengembalians', PengembalianController::class)
            ->except(['show']);


        /*
        |--------------------------------------------------------------------------
        | ACTIVITY LOG
        |--------------------------------------------------------------------------
        |
        | Route ini digunakan untuk menampilkan riwayat aktivitas
        | yang dilakukan oleh pengguna di dalam sistem.
        |
        | Contoh aktivitas:
        | - Menambahkan data alat.
        | - Mengubah data kategori.
        | - Menghapus data pengguna.
        |
        | Halaman ini membantu admin memantau aktivitas sistem.
        |
        */

        Route::get('activity-logs', [ActivityLogController::class, 'index'])
            ->name('activity-logs.index');
    });


/*
|--------------------------------------------------------------------------
| ROUTE KHUSUS PETUGAS
|--------------------------------------------------------------------------
|
| Seluruh route di dalam group ini hanya dapat diakses oleh pengguna
| yang sudah login dan memiliki role petugas.
|
| Middleware:
| - auth         : Memastikan pengguna sudah login.
| - role:petugas : Memastikan pengguna memiliki hak akses petugas.
|
| Prefix petugas membuat alamat route diawali dengan /petugas.
|
| Name petugas. membuat nama route diawali dengan petugas.
|
*/

Route::middleware(['auth', 'role:petugas'])
    ->prefix('petugas')
    ->name('petugas.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD PETUGAS
        |--------------------------------------------------------------------------
        |
        | Dashboard petugas menampilkan ringkasan kegiatan operasional.
        |
        | Informasi yang ditampilkan:
        | - Jumlah peminjaman aktif.
        | - Jumlah peminjaman yang menunggu persetujuan.
        | - Jumlah peminjaman yang memiliki tanggal kembali hari ini.
        | - Total stok seluruh alat.
        | - Lima data peminjaman terbaru.
        |
        */

        Route::get('/dashboard', function () {

            // Menghitung peminjaman dengan status Disetujui atau Dipinjam.
            $totalPeminjamanAktif = Peminjaman::whereIn(
                'status',
                ['Disetujui', 'Dipinjam']
            )->count();

            // Menghitung peminjaman yang masih menunggu persetujuan.
            $totalMenunggu = Peminjaman::where('status', 'Menunggu')->count();

            // Menghitung peminjaman yang tanggal rencana kembalinya hari ini.
            // Carbon::today() mengambil tanggal hari ini.
            $totalKembaliHariIni = Peminjaman::whereDate(
                'tanggal_rencana_kembali',
                Carbon::today()
            )
                ->whereIn('status', ['Disetujui', 'Dipinjam'])
                ->count();

            // Menghitung jumlah seluruh unit stok alat.
            $totalAlat = Alat::sum('stok');

            // Mengambil lima data peminjaman terbaru
            // beserta informasi pengguna yang melakukan peminjaman.
            $peminjamanTerbaru = Peminjaman::with('peminjam')
                ->latest()
                ->take(5)
                ->get();

            // Mengirim data ringkasan ke halaman dashboard petugas.
            return view('petugas.dashboard', compact(
                'totalPeminjamanAktif',
                'totalMenunggu',
                'totalKembaliHariIni',
                'totalAlat',
                'peminjamanTerbaru'
            ));

        })->name('dashboard');


        /*
        |--------------------------------------------------------------------------
        | ROUTE PROFIL PETUGAS
        |--------------------------------------------------------------------------
        |
        | Mengelola informasi profil khusus akun petugas.
        |
        */
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');


        /*
        |--------------------------------------------------------------------------
        | PENGELOLAAN PEMINJAMAN OLEH PETUGAS
        |--------------------------------------------------------------------------
        |
        | Petugas bertugas menangani proses peminjaman alat.
        |
        | Route yang tersedia:
        | - Menampilkan daftar peminjaman.
        | - Melihat detail peminjaman.
        | - Memperbarui status peminjaman.
        |
        */

        // Menampilkan seluruh daftar peminjaman.
        Route::get('/peminjamans', [PetugasPeminjamanController::class, 'index'])
            ->name('peminjamans.index');

        // Menampilkan detail salah satu peminjaman.
        Route::get('/peminjamans/{peminjaman}', [PetugasPeminjamanController::class, 'show'])
            ->name('peminjamans.show');

        // Memperbarui status peminjaman, misalnya menyetujui atau menolak.
        // PATCH digunakan karena hanya sebagian data yang diperbarui.
        Route::patch('/peminjamans/{peminjaman}/status', [
            PetugasPeminjamanController::class,
            'updateStatus'
        ])->name('peminjamans.update-status');


        /*
        |--------------------------------------------------------------------------
        | PENGELOLAAN PENGEMBALIAN OLEH PETUGAS
        |--------------------------------------------------------------------------
        |
        | Petugas bertugas memeriksa dan menangani pengembalian alat.
        |
        | Route yang tersedia:
        | - Menampilkan daftar pengembalian.
        | - Melihat detail pengembalian.
        | - Memperbarui status pengembalian.
        |
        */

        // Menampilkan daftar pengembalian.
        Route::get('/pengembalians', [PetugasPengembalianController::class, 'index'])
            ->name('pengembalians.index');

        // Menampilkan detail pengembalian berdasarkan data peminjaman.
        Route::get('/pengembalians/{peminjaman}', [PetugasPengembalianController::class, 'show'])
            ->name('pengembalians.show');

        // Memperbarui status pengembalian, misalnya menyetujui atau menolak.
        Route::patch('/pengembalians/{pengembalian}/status', [
            PetugasPengembalianController::class,
            'updateStatus'
        ])->name('pengembalians.update-status');

        // Pengajuan identitas user (persetujuan petugas)
        Route::get('/identity-submissions', [PetugasIdentitySubmissionController::class, 'index'])
            ->name('identity-submissions.index');
        Route::get('/identity-submissions/{identitySubmission}', [PetugasIdentitySubmissionController::class, 'show'])
            ->name('identity-submissions.show');
        Route::patch('/identity-submissions/{identitySubmission}/approve', [PetugasIdentitySubmissionController::class, 'approve'])
            ->name('identity-submissions.approve');
        Route::patch('/identity-submissions/{identitySubmission}/reject', [PetugasIdentitySubmissionController::class, 'reject'])
            ->name('identity-submissions.reject');


        /*
        |--------------------------------------------------------------------------
        | LAPORAN PETUGAS
        |--------------------------------------------------------------------------
        |
        | Bagian ini digunakan untuk menampilkan dan menghasilkan laporan.
        |
        | Petugas dapat mengakses:
        | - Halaman utama laporan.
        | - Laporan data peminjaman.
        | - Laporan data pengembalian.
        |
        */

   
        // Menghasilkan atau mengunduh laporan peminjaman.
        Route::get('/laporan/peminjaman', [PetugasLaporanController::class, 'exportPeminjaman'])
            ->name('laporan.peminjaman');

        // Menghasilkan atau mengunduh laporan pengembalian.
        Route::get('/laporan/pengembalian', [PetugasLaporanController::class, 'exportPengembalian'])
            ->name('laporan.pengembalian');
    });


/*
|--------------------------------------------------------------------------
| ROUTE KHUSUS USER (PEMINJAM)
|--------------------------------------------------------------------------
|
| Seluruh route di dalam group ini hanya dapat diakses oleh pengguna
| yang sudah login dan memiliki role user.
|
| Middleware:
| - auth     : Memastikan pengguna sudah login.
| - role:user : Memastikan pengguna memiliki hak akses sebagai peminjam.
|
| Prefix user membuat alamat route diawali dengan /user.
|
| Name user. membuat nama route diawali dengan user.
|
*/

Route::middleware(['auth', 'role:user'])
    ->prefix('user')
    ->name('user.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | ROUTE PROFIL USER
        |--------------------------------------------------------------------------
        |
        | Mengelola informasi profil khusus akun user/peminjam.
        |
        */
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');


        /*
        |--------------------------------------------------------------------------
        | LENGKAPI IDENTITAS
        |--------------------------------------------------------------------------
        |
        | Halaman ini tidak dilindungi middleware identity.complete agar
        | pengguna yang belum lengkap identitas tetap dapat mengisinya.
        |
        */

        Route::get('/lengkapi-identitas', [UserIdentityController::class, 'edit'])
            ->name('identity.edit');

        Route::put('/lengkapi-identitas', [UserIdentityController::class, 'update'])
            ->name('identity.update');


        /*
        |--------------------------------------------------------------------------
        | KATALOG ALAT
        |--------------------------------------------------------------------------
        |
        | Bagian ini digunakan user untuk melihat alat yang tersedia.
        |
        */

        // Menampilkan daftar alat yang dapat dipinjam.
        Route::get('/alats', [UserAlatController::class, 'index'])
            ->name('alats.index');

        // Menampilkan detail alat yang dipilih.
        // Identitas wajib lengkap sebelum halaman detail dapat dibuka.
        Route::get('/alats/{alat}', [UserAlatController::class, 'show'])
            ->middleware('identity.complete')
            ->name('alats.show');


        /*
        |--------------------------------------------------------------------------
        | PENGAJUAN PEMINJAMAN
        |--------------------------------------------------------------------------
        |
        | Bagian ini digunakan user untuk mengajukan peminjaman alat.
        |
        */

        // Menampilkan formulir peminjaman untuk alat yang dipilih.
        Route::get('/peminjamans/{alat}', [UserPeminjamanController::class, 'create'])
            ->middleware('identity.complete')
            ->name('peminjamans.index');

        // Mengirim formulir dan menyimpan pengajuan peminjaman.
        Route::post('/peminjamans/{alat}', [UserPeminjamanController::class, 'store'])
            ->middleware('identity.complete')
            ->name('peminjamans.store');


        /*
        |--------------------------------------------------------------------------
        | RIWAYAT PEMINJAMAN DAN PENGEMBALIAN
        |--------------------------------------------------------------------------
        |
        | Bagian ini digunakan user untuk melihat riwayat transaksi
        | peminjaman dan mengajukan pengembalian alat.
        |
        */

        // Menampilkan daftar riwayat peminjaman milik user.
        Route::get('/riwayat-peminjamans', [UserPengembalianController::class, 'index'])
            ->name('riwayat-peminjamans.index');

        // Menampilkan detail salah satu riwayat peminjaman.
        Route::get('/riwayat-peminjamans/{peminjaman}', [UserPengembalianController::class, 'show'])
            ->name('riwayat-peminjamans.show');

        // Menampilkan formulir untuk mengajukan pengembalian alat.
        Route::get('/riwayat-peminjamans/{peminjaman}/pengembalian', [UserPengembalianController::class, 'create'])
            ->name('riwayat-peminjamans.create');

        // Mengirim pengajuan pengembalian dan menyimpannya ke database.
        Route::post('/riwayat-peminjamans/{peminjaman}/pengembalian', [UserPengembalianController::class, 'store'])
            ->name('riwayat-peminjamans.store');
    });


/*
|--------------------------------------------------------------------------
| ROUTE AUTENTIKASI
|--------------------------------------------------------------------------
|
| Baris ini memanggil file routes/auth.php.
|
| File tersebut berisi route yang berhubungan dengan autentikasi,
| yaitu proses untuk memastikan identitas pengguna.
|
| Contohnya:
| - Login.
| - Registrasi.
| - Logout.
| - Lupa password.
| - Reset password.
|
| Dengan memisahkan route autentikasi ke file tersendiri,
| file web.php menjadi lebih terstruktur dan mudah dikelola.
|
*/

require __DIR__.'/auth.php';