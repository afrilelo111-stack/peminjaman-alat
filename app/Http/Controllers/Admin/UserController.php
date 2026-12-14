<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use App\Rules\IndonesianPhoneNumber;
use App\Services\ActivityLogger;
use App\Services\ForceDeleteService;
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
        // Pencarian juga mencakup nama lengkap dan NISN agar admin mudah
        // menemukan pengguna berdasarkan data identitasnya.
        $users = User::query()
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('nama_lengkap', 'like', "%{$search}%")
                      ->orWhere('nisn', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $userIds = $users->getCollection()->pluck('id');

        $peminjamanCounts = Peminjaman::selectRaw('peminjam_id, COUNT(*) as total')
            ->whereIn('peminjam_id', $userIds)
            ->groupBy('peminjam_id')
            ->pluck('total', 'peminjam_id');

        $pengembalianUserCounts = Pengembalian::selectRaw('user_id, COUNT(*) as total')
            ->whereIn('user_id', $userIds)
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $pengembalianPetugasCounts = Pengembalian::selectRaw('petugas_id, COUNT(*) as total')
            ->whereIn('petugas_id', $userIds)
            ->groupBy('petugas_id')
            ->pluck('total', 'petugas_id');

        $disetujuiCounts = Peminjaman::selectRaw('disetujui_oleh, COUNT(*) as total')
            ->whereIn('disetujui_oleh', $userIds)
            ->groupBy('disetujui_oleh')
            ->pluck('total', 'disetujui_oleh');

        $users->getCollection()->transform(function ($user) use ($peminjamanCounts, $pengembalianUserCounts, $pengembalianPetugasCounts, $disetujuiCounts) {
            $user->peminjaman_count = (int) ($peminjamanCounts[$user->id] ?? 0);
            $user->pengembalian_count = (int) ($pengembalianUserCounts[$user->id] ?? 0) + (int) ($pengembalianPetugasCounts[$user->id] ?? 0);
            $user->disetujui_count = (int) ($disetujuiCounts[$user->id] ?? 0);
            $user->has_relations = ($user->peminjaman_count + $user->pengembalian_count + $user->disetujui_count) > 0;
            return $user;
        });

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
     * - Data identitas (nama lengkap, nomor HP, alamat, NISN).
     *
     * Perlindungan:
     * - Email tidak boleh sama dengan email pengguna lain.
     * - NISN tidak boleh sama dengan NISN pengguna lain.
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
        // Menentukan apakah identitas wajib diisi berdasarkan role
        // yang akan dimiliki pengguna setelah perubahan disimpan.
        $resultingRole = $request->input('role', $user->role);
        $identityRequired = $resultingRole === 'user';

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

            // Data identitas dapat dikelola admin melalui Manajemen Pengguna.
            // Untuk role user, data ini wajib lengkap.
            'nama_lengkap' => [$identityRequired ? 'required' : 'nullable', 'string', 'max:255'],
            'nomor_hp' => [
                $identityRequired ? 'required' : 'nullable',
                'string',
                'max:30',
                new IndonesianPhoneNumber(),
            ],
            'alamat' => [$identityRequired ? 'required' : 'nullable', 'string', 'max:1000'],
            'nisn' => [
                $identityRequired ? 'required' : 'nullable',
                'string',
                'digits:10',
                Rule::unique('users', 'nisn')->ignore($user->id),
            ],

            // Koordinat lokasi bersifat opsional untuk semua role.
            // Jika salah satu diisi, pasangannya wajib diisi.
            'latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
                'required_with:longitude',
            ],
            'longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
                'required_with:latitude',
            ],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi untuk pengguna dengan role user.',
            'nomor_hp.required' => 'Nomor HP wajib diisi untuk pengguna dengan role user.',
            'alamat.required' => 'Alamat rumah wajib diisi untuk pengguna dengan role user.',
            'nisn.required' => 'NISN wajib diisi untuk pengguna dengan role user.',
            'nisn.digits' => 'NISN harus terdiri dari tepat 10 digit angka.',
            'nisn.unique' => 'NISN sudah digunakan oleh akun lain.',
            'latitude.numeric' => 'Latitude harus berupa angka.',
            'latitude.between' => 'Latitude harus berada di antara -90 dan 90.',
            'latitude.required_with' => 'Isi latitude dan longitude secara bersamaan.',
            'longitude.numeric' => 'Longitude harus berupa angka.',
            'longitude.between' => 'Longitude harus berada di antara -180 dan 180.',
            'longitude.required_with' => 'Isi latitude dan longitude secara bersamaan.',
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

            // Memperbarui data identitas pengguna. Field yang tidak dikirim
            // pada request tidak akan menghapus data identitas yang sudah ada.
            if (array_key_exists('nama_lengkap', $validated)) {
                $user->nama_lengkap = filled($validated['nama_lengkap'])
                    ? trim($validated['nama_lengkap'])
                    : null;
            }

            if (array_key_exists('nomor_hp', $validated)) {
                $user->nomor_hp = filled($validated['nomor_hp'])
                    ? trim($validated['nomor_hp'])
                    : null;
            }

            if (array_key_exists('alamat', $validated)) {
                $user->alamat = filled($validated['alamat'])
                    ? trim($validated['alamat'])
                    : null;
            }

            if (array_key_exists('nisn', $validated)) {
                $user->nisn = filled($validated['nisn'])
                    ? $validated['nisn']
                    : null;
            }

            if (array_key_exists('latitude', $validated)) {
                $user->latitude = $validated['latitude'] !== null
                    ? round((float) $validated['latitude'], 7)
                    : null;
            }

            if (array_key_exists('longitude', $validated)) {
                $user->longitude = $validated['longitude'] !== null
                    ? round((float) $validated['longitude'], 7)
                    : null;
            }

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
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $result = DB::transaction(function () use ($user) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->role === 'admin') {
                $jumlahAdmin = User::where('role', 'admin')->lockForUpdate()->count();
                if ($jumlahAdmin <= 1) {
                    return 'last_admin';
                }
            }

            $memilikiPeminjaman = DB::table('peminjamans')
                ->where('peminjam_id', $lockedUser->id)
                ->exists();

            $memilikiRiwayatPengembalian = DB::table('pengembalians')
                ->where(function ($query) use ($lockedUser) {
                    $query->where('petugas_id', $lockedUser->id)
                        ->orWhere('user_id', $lockedUser->id);
                })
                ->exists();

            $memilikiPersetujuan = DB::table('peminjamans')
                ->where('disetujui_oleh', $lockedUser->id)
                ->exists();

            if ($memilikiPeminjaman || $memilikiRiwayatPengembalian || $memilikiPersetujuan) {
                return 'has_history';
            }

            ActivityLogger::log(
                'Hapus Pengguna',
                'Admin menghapus pengguna dengan ID #' . $lockedUser->id .
                ', nama: ' . $lockedUser->name .
                ', email: ' . $lockedUser->email .
                ', role: ' . $lockedUser->role . '.',
                $lockedUser
            );

            // Model User memakai SoftDeletes untuk fitur hapus akun mandiri.
            // Admin tetap menghapus permanen sesuai perilaku sebelumnya.
            $lockedUser->forceDelete();

            return 'deleted';
        });

        if ($result === 'last_admin') {
            return back()->with('error', 'Admin terakhir tidak dapat dihapus.');
        }

        if ($result === 'has_history') {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena masih memiliki riwayat atau relasi transaksi. Gunakan "Hapus Paksa" jika Anda yakin ingin menghapus data beserta seluruh riwayat terkait.');
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * Mengambil dampak penghapusan paksa pengguna (untuk modal konfirmasi).
     */
    public function deleteImpact(User $user)
    {
        $impact = ForceDeleteService::userImpact($user);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'impact' => $impact,
        ]);
    }

    /**
     * Menghapus paksa pengguna beserta data turunannya.
     */
    public function forceDestroy(Request $request, User $user)
    {
        try {
            $impact = ForceDeleteService::forceDeleteUser($user, $request->user());
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Pengguna tidak dapat dihapus paksa.';
            return back()->with('error', $message);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus paksa. Data terkait yang ikut dihapus: ' .
                $impact['peminjaman_count'] . ' peminjaman, ' .
                $impact['pengembalian_count'] . ' pengembalian, ' .
                $impact['detail_peminjaman_count'] . ' detail peminjaman, ' .
                $impact['detail_pengembalian_count'] . ' detail pengembalian.');
    }
}
