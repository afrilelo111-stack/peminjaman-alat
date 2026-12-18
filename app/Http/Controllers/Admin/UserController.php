<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IdentitySubmission;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use App\Rules\IndonesianPhoneNumber;
use App\Services\ActivityLogger;
use App\Services\ForceDeleteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * Controller Pengelolaan Pengguna
 *
 * Mengelola data pengguna dari sisi administrator:
 * - Daftar & pencarian pengguna (nama, username, email, nama lengkap, NISN).
 * - Tambah pengguna baru.
 * - Edit data akun, identitas, role, dan password.
 * - Hapus pengguna (soft delete) & hapus paksa beserta data turunan.
 */
class UserController extends Controller
{
    /**
     * Menampilkan daftar seluruh pengguna.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = $validated['search'] ?? null;

        $users = User::query()
            ->when($search, function ($query, $search) {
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

        $users->getCollection()->transform(function ($user) use (
            $peminjamanCounts,
            $pengembalianUserCounts,
            $pengembalianPetugasCounts,
            $disetujuiCounts
        ) {
            $user->peminjaman_count = (int) ($peminjamanCounts[$user->id] ?? 0);
            $user->pengembalian_count = (int) ($pengembalianUserCounts[$user->id] ?? 0)
                + (int) ($pengembalianPetugasCounts[$user->id] ?? 0);
            $user->disetujui_count = (int) ($disetujuiCounts[$user->id] ?? 0);
            $user->has_relations = ($user->peminjaman_count + $user->pengembalian_count + $user->disetujui_count) > 0;

            return $user;
        });

        return view('admin.users.index', compact('users'));
    }

    /**
     * Menampilkan formulir untuk menambahkan pengguna baru.
     */
    public function create()
    {
        return view('admin.users.create');
    }

    /**
     * Menyimpan pengguna baru atau memulihkan akun soft-delete dengan email yang sama.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->whereNull('deleted_at'),
            ],
            'password' => [
                'required',
                'string',
                PasswordRule::defaults(),
                'confirmed',
            ],
            'role' => [
                'required',
                Rule::in(['petugas', 'user']),
            ],
        ], [
            'email.unique' => 'Alamat email sudah digunakan oleh akun aktif.',
            'role.in' => 'Akun Admin tidak boleh dibuat melalui aplikasi. Pembuatan akun Admin hanya dapat dilakukan langsung melalui database.',
        ]);

        $user = DB::transaction(function () use ($validated) {
            $trashedUser = User::withTrashed()
                ->where('email', $validated['email'])
                ->lockForUpdate()
                ->first();

            if ($trashedUser) {
                $trashedUser->restore();
                $trashedUser->forceFill([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                    'role' => $validated['role'],
                    'email_verified_at' => null,
                    // Jangan mewarisi identitas, lokasi, token remember,
                    // atau sesi dari akun yang sebelumnya dihapus.
                    'nama_lengkap' => null,
                    'nomor_hp' => null,
                    'alamat' => null,
                    'nisn' => null,
                    'latitude' => null,
                    'longitude' => null,
                    'remember_token' => Str::random(60),
                ])->save();

                $trashedUser->invalidateSessions();
                IdentitySubmission::where('user_id', $trashedUser->getKey())->delete();

                return $trashedUser;
            }

            return User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
            ]);
        });

        ActivityLogger::log(
            'Tambah Pengguna',
            'Admin menambahkan pengguna dengan ID #' . $user->id .
            ', nama: ' . $user->name .
            ', email: ' . $user->email .
            ', peran: ' . $user->role . '.',
            $user
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir untuk mengubah data pengguna.
     */
    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Memperbarui data pengguna yang sudah ada.
     */
    public function update(Request $request, User $user)
    {
        if ($user->role === 'admin') {
            throw ValidationException::withMessages([
                'role' => 'Akun Admin tidak dapat diedit atau diubah melalui aplikasi. Perubahan akun Admin hanya dapat dilakukan langsung melalui database.',
            ]);
        }

        $resultingRole = $request->input('role', $user->role);
        $identityRequired = $resultingRole === 'user';

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')
                    ->ignore($user->id)
                    ->whereNull('deleted_at'),
            ],
            'password' => [
                'nullable',
                'string',
                PasswordRule::defaults(),
                'confirmed',
            ],
            'role' => [
                'required',
                Rule::in(['petugas', 'user']),
            ],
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
                Rule::unique('users', 'nisn')
                    ->ignore($user->id)
                    ->whereNull('deleted_at'),
            ],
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
            'email.unique' => 'Alamat email sudah digunakan oleh akun aktif lain.',
            'role.in' => 'Peran Admin tidak dapat ditetapkan melalui aplikasi. Perubahan ke peran Admin hanya boleh dilakukan langsung melalui database.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi untuk pengguna dengan peran Peminjam.',
            'nomor_hp.required' => 'Nomor HP wajib diisi untuk pengguna dengan peran Peminjam.',
            'alamat.required' => 'Alamat rumah wajib diisi untuk pengguna dengan peran Peminjam.',
            'nisn.required' => 'NISN wajib diisi untuk pengguna dengan peran Peminjam.',
            'nisn.digits' => 'NISN harus terdiri dari tepat 10 digit angka.',
            'nisn.unique' => 'NISN sudah digunakan oleh akun aktif lain.',
            'latitude.numeric' => 'Lintang harus berupa angka.',
            'latitude.between' => 'Lintang harus berada di antara -90 dan 90.',
            'latitude.required_with' => 'Isi lintang dan bujur secara bersamaan.',
            'longitude.numeric' => 'Bujur harus berupa angka.',
            'longitude.between' => 'Bujur harus berada di antara -180 dan 180.',
            'longitude.required_with' => 'Isi lintang dan bujur secara bersamaan.',
        ]);

        $user = DB::transaction(function () use ($user, $validated) {
            $lockedUser = User::whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedUser->role === 'admin') {
                throw ValidationException::withMessages([
                    'role' => 'Akun Admin tidak dapat diedit atau diubah melalui aplikasi. Perubahan akun Admin hanya boleh dilakukan langsung melalui database.',
                ]);
            }

            $roleChanged = $lockedUser->role !== $validated['role'];
            $emailChanged = $lockedUser->email !== $validated['email'];
            $passwordChanged = ! empty($validated['password']);

            $lockedUser->name = $validated['name'];
            $lockedUser->email = $validated['email'];
            $lockedUser->role = $validated['role'];

            if ($emailChanged) {
                $lockedUser->email_verified_at = null;
            }

            if (array_key_exists('nama_lengkap', $validated)) {
                $lockedUser->nama_lengkap = filled($validated['nama_lengkap'])
                    ? trim($validated['nama_lengkap'])
                    : null;
            }

            if (array_key_exists('nomor_hp', $validated)) {
                $lockedUser->nomor_hp = filled($validated['nomor_hp'])
                    ? trim($validated['nomor_hp'])
                    : null;
            }

            if (array_key_exists('alamat', $validated)) {
                $lockedUser->alamat = filled($validated['alamat'])
                    ? trim($validated['alamat'])
                    : null;
            }

            if (array_key_exists('nisn', $validated)) {
                $lockedUser->nisn = filled($validated['nisn'])
                    ? $validated['nisn']
                    : null;
            }

            if (array_key_exists('latitude', $validated)) {
                $lockedUser->latitude = ($validated['latitude'] !== null && $validated['latitude'] !== '')
                    ? round((float) $validated['latitude'], 7)
                    : null;
            }

            if (array_key_exists('longitude', $validated)) {
                $lockedUser->longitude = ($validated['longitude'] !== null && $validated['longitude'] !== '')
                    ? round((float) $validated['longitude'], 7)
                    : null;
            }

            if ($passwordChanged) {
                $lockedUser->password = Hash::make($validated['password']);
            }

            if ($passwordChanged || $roleChanged) {
                $lockedUser->remember_token = Str::random(60);
            }

            $lockedUser->save();

            if ($passwordChanged || $roleChanged) {
                $lockedUser->invalidateSessions();
            }

            return $lockedUser;
        });

        ActivityLogger::log(
            'Ubah Pengguna',
            'Admin memperbarui data pengguna dengan ID #' . $user->id .
            ', nama: ' . $user->name .
            ', email: ' . $user->email .
            ', peran: ' . $user->role . '.',
            $user
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Menghapus pengguna (soft delete) jika tidak memiliki relasi transaksi.
     */
    public function destroy(Request $request, User $user)
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->role === 'admin') {
            return back()->with('error', 'Akun Admin tidak dapat dihapus melalui aplikasi. Penghapusan akun Admin hanya boleh dilakukan langsung melalui database.');
        }

        $deletedUserSnapshot = null;

        $result = DB::transaction(function () use ($user, &$deletedUserSnapshot) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->role === 'admin') {
                return 'admin';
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

            $deletedUserSnapshot = [
                'id' => $lockedUser->id,
                'name' => $lockedUser->name,
                'email' => $lockedUser->email,
                'role' => $lockedUser->role,
            ];

            $lockedUser->invalidateSessions();
            $lockedUser->delete();

            return 'deleted';
        });

        if ($result === 'admin') {
            return back()->with('error', 'Akun Admin tidak dapat dihapus melalui aplikasi. Penghapusan akun Admin hanya boleh dilakukan langsung melalui database.');
        }

        if ($result === 'has_history') {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena masih memiliki riwayat atau relasi transaksi. Gunakan "Hapus Paksa" jika Anda yakin ingin menghapus data beserta seluruh riwayat terkait.');
        }

        if ($deletedUserSnapshot) {
            ActivityLogger::log(
                'Hapus Pengguna',
                'Admin menghapus pengguna dengan ID #' . $deletedUserSnapshot['id'] .
                ', nama: ' . $deletedUserSnapshot['name'] .
                ', email: ' . $deletedUserSnapshot['email'] .
                ', peran: ' . $deletedUserSnapshot['role'] . '.',
                $user
            );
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
