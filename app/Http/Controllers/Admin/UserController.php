<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Controller Pengelolaan Pengguna
 *
 * Controller ini bertugas mengelola data pengguna dari sisi admin.
 *
 * Fitur yang tersedia:
 * 1. Menampilkan daftar pengguna.
 * 2. Mencari pengguna berdasarkan nama atau email.
 * 3. Menampilkan formulir tambah pengguna.
 * 4. Menyimpan pengguna baru.
 * 5. Menampilkan formulir edit pengguna.
 * 6. Memperbarui data pengguna.
 * 7. Menghapus pengguna.
 *
 * Sistem memiliki tiga jenis role pengguna:
 * - admin   : Memiliki hak untuk mengelola sistem.
 * - petugas : Bertugas menangani proses operasional.
 * - user    : Pengguna yang melakukan peminjaman alat.
 *
 * Perlindungan tambahan:
 * - Admin tidak boleh mengubah role akun miliknya sendiri.
 * - Admin tidak boleh menghapus akun miliknya sendiri.
 * - Admin terakhir tidak boleh kehilangan hak administrator.
 * - Pengguna yang memiliki riwayat transaksi tidak dapat dihapus.
 */
class UserController extends Controller
{
    /**
     * Menampilkan daftar seluruh pengguna.
     *
     * Admin dapat mencari pengguna berdasarkan nama atau email.
     * Data ditampilkan sebanyak 10 pengguna pada setiap halaman.
     *
     * @param Request $request Data permintaan dari pengguna.
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Membuat query untuk mengambil data pengguna.
        $users = User::query()

            // Memeriksa apakah admin memasukkan kata pencarian.
            ->when($request->search, function ($query, $search) {

                // Mencari pengguna berdasarkan nama atau email.
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })

            // Menampilkan pengguna yang terakhir ditambahkan terlebih dahulu.
            ->latest()

            // Membatasi jumlah data menjadi 10 pengguna per halaman.
            ->paginate(10)

            // Mempertahankan kata pencarian ketika berpindah halaman.
            ->withQueryString();

        // Mengirim data pengguna ke halaman daftar pengguna.
        return view('admin.users.index', compact('users'));
    }

    /**
     * Menampilkan formulir untuk menambahkan pengguna baru.
     *
     * Method ini hanya menampilkan halaman formulir.
     * Data pengguna belum disimpan ke database.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('admin.users.create');
    }

    /**
     * Menyimpan pengguna baru ke database.
     *
     * Sebelum disimpan, data akan diperiksa melalui validasi:
     * - Nama wajib diisi.
     * - Email harus memiliki format yang benar dan belum digunakan.
     * - Password minimal 8 karakter.
     * - Konfirmasi password harus sesuai.
     * - Role harus admin, petugas, atau user.
     *
     * Password dienkripsi menggunakan Hash::make()
     * sebelum disimpan ke database.
     *
     * @param Request $request Data pengguna dari formulir.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        // Memvalidasi seluruh data yang dikirim dari formulir.
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            // Email harus unik agar tidak digunakan oleh dua akun.
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],

            // Password wajib diisi, minimal 8 karakter,
            // dan harus sesuai dengan konfirmasi password.
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],

            // Role hanya boleh menggunakan pilihan yang tersedia.
            'role' => [
                'required',
                Rule::in(['admin', 'petugas', 'user']),
            ],
        ]);

        // Membuat objek pengguna baru.
        $user = new User();

        // Mengisi data pengguna berdasarkan hasil validasi.
        $user->name = $validated['name'];
        $user->email = $validated['email'];

        // Mengenkripsi password sebelum disimpan.
        $user->password = Hash::make($validated['password']);

        // Menentukan hak akses pengguna.
        $user->role = $validated['role'];

        // Menyimpan pengguna baru ke database.
        $user->save();

        // Mencatat aktivitas penambahan pengguna ke ActivityLog.
        ActivityLogger::log(
            'Tambah Pengguna',
            'Admin menambahkan pengguna dengan ID #' . $user->id .
            ', nama: ' . $user->name .
            ', email: ' . $user->email .
            ', role: ' . $user->role . '.',
            $user
        );

        // Kembali ke halaman daftar pengguna.
        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir untuk mengubah data pengguna.
     *
     * Data pengguna yang dipilih akan dikirim ke halaman edit
     * agar admin dapat melihat data sebelum mengubahnya.
     *
     * @param User $user Data pengguna yang akan diedit.
     * @return \Illuminate\View\View
     */
    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Memperbarui data pengguna yang sudah ada.
     *
     * Data yang dapat diubah:
     * - Nama.
     * - Email.
     * - Password (opsional).
     * - Role.
     *
     * Perlindungan:
     * - Email tidak boleh sama dengan email pengguna lain.
     * - Admin tidak boleh mengubah role akun miliknya sendiri.
     * - Admin terakhir tidak boleh diubah menjadi role lain.
     *
     * Proses pembaruan dilakukan menggunakan transaksi database
     * agar perubahan data tidak tersimpan sebagian jika terjadi error.
     *
     * @param Request $request Data perubahan dari formulir.
     * @param User $user Pengguna yang akan diperbarui.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, User $user)
    {
        // Memeriksa data yang dikirim dari formulir.
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            // Email harus unik, tetapi email milik pengguna
            // yang sedang diedit tetap boleh digunakan.
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            // Password boleh dikosongkan jika tidak ingin diganti.
            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],

            // Memastikan role sesuai dengan pilihan sistem.
            'role' => [
                'required',
                Rule::in(['admin', 'petugas', 'user']),
            ],
        ]);

        // Mencegah admin mengubah role akun miliknya sendiri.
        // Contohnya, admin tidak dapat mengubah role dirinya
        // dari admin menjadi petugas atau user.
        if (
            $request->user()->is($user) &&
            $validated['role'] !== 'admin'
        ) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat mengubah role akun sendiri.',
            ]);
        }

        // Menjalankan pembaruan dalam transaksi database.
        DB::transaction(function () use ($user, $validated) {

            // Mengambil dan mengunci seluruh data admin.
            // Penguncian membantu mencegah perubahan jumlah admin
            // secara bersamaan selama pemeriksaan berlangsung.
            $admins = User::where('role', 'admin')
                ->lockForUpdate()
                ->get();

            // Memeriksa apakah admin yang sedang diedit merupakan
            // admin terakhir dalam sistem.
            if (
                $user->role === 'admin' &&
                $validated['role'] !== 'admin' &&
                $admins->count() <= 1
            ) {
                throw ValidationException::withMessages([
                    'role' => 'Tidak dapat mengubah role admin terakhir.',
                ]);
            }

            // Memperbarui nama, email, dan role pengguna.
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->role = $validated['role'];

            // Password hanya diperbarui jika admin mengisi
            // kolom password pada formulir.
            if (!empty($validated['password'])) {

                // Mengenkripsi password baru sebelum disimpan.
                $user->password = Hash::make($validated['password']);
            }

            // Menyimpan seluruh perubahan pengguna ke database.
            $user->save();
        });

        // Mencatat aktivitas perubahan data pengguna ke ActivityLog.
        ActivityLogger::log(
            'Ubah Pengguna',
            'Admin memperbarui data pengguna dengan ID #' . $user->id .
            ', nama: ' . $user->name .
            ', email: ' . $user->email .
            ', role: ' . $user->role . '.',
            $user
        );

        // Kembali ke halaman daftar pengguna.
        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Menghapus data pengguna dari database.
     *
     * Sebelum penghapusan dilakukan, sistem memeriksa:
     * 1. Pengguna tidak boleh menghapus akun miliknya sendiri.
     * 2. Admin terakhir tidak boleh dihapus.
     * 3. Pengguna yang memiliki riwayat peminjaman tidak boleh dihapus.
     * 4. Pengguna yang tercatat dalam riwayat pengembalian
     *    tidak boleh dihapus.
     *
     * Proses pemeriksaan dan penghapusan dilakukan dalam
     * transaksi database.
     *
     * @param Request $request Data permintaan dari pengguna.
     * @param User $user Pengguna yang akan dihapus.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request, User $user)
    {
        // Mencegah admin menghapus akun miliknya sendiri.
        if ($request->user()->is($user)) {
            return back()->with(
                'error',
                'Anda tidak dapat menghapus akun sendiri.'
            );
        }

        // Menjalankan pemeriksaan dan penghapusan dalam transaksi.
        $result = DB::transaction(function () use ($user) {

            // Mengunci data pengguna yang akan dihapus.
            // Hal ini membantu mencegah perubahan data bersamaan.
            $user = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Jika pengguna yang akan dihapus merupakan admin,
            // sistem harus memastikan masih ada admin lainnya.
            if ($user->role === 'admin') {

                // Menghitung jumlah akun admin yang masih tersedia.
                $jumlahAdmin = User::where('role', 'admin')
                    ->lockForUpdate()
                    ->count();

                // Membatalkan penghapusan jika hanya tersisa satu admin.
                if ($jumlahAdmin <= 1) {
                    return 'last_admin';
                }
            }

            // Memeriksa apakah pengguna pernah melakukan peminjaman.
            $memilikiPeminjaman = DB::table('peminjamans')
                ->where('peminjam_id', $user->id)
                ->exists();

            // Memeriksa apakah pengguna tercatat dalam
            // riwayat pengembalian, baik sebagai petugas maupun user.
            $memilikiRiwayatPengembalian = DB::table('pengembalians')
                ->where(function ($query) use ($user) {
                    $query->where('petugas_id', $user->id)
                        ->orWhere('user_id', $user->id);
                })
                ->exists();

            // Pengguna yang memiliki riwayat transaksi
            // tidak diperbolehkan untuk dihapus.
            if (
                $memilikiPeminjaman ||
                $memilikiRiwayatPengembalian
            ) {
                return 'has_history';
            }

            // Mencatat aktivitas penghapusan sebelum data dihapus.
            ActivityLogger::log(
                'Hapus Pengguna',
                'Admin menghapus pengguna dengan ID #' . $user->id .
                ', nama: ' . $user->name .
                ', email: ' . $user->email .
                ', role: ' . $user->role . '.',
                $user
            );

            // Menghapus pengguna jika seluruh pemeriksaan berhasil.
            $user->delete();

            return 'deleted';
        });

        // Menampilkan pesan jika admin terakhir tidak dapat dihapus.
        if ($result === 'last_admin') {
            return back()->with(
                'error',
                'Admin terakhir tidak dapat dihapus.'
            );
        }

        // Menampilkan pesan jika pengguna masih memiliki riwayat.
        if ($result === 'has_history') {
            return back()->with(
                'error',
                'Pengguna tidak dapat dihapus karena masih memiliki riwayat transaksi.'
            );
        }

        // Jika penghapusan berhasil, kembali ke daftar pengguna.
        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}
