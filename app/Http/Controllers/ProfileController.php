<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        // Mengarahkan ke file Blade profil berdasarkan role pengguna
        if ($user->role === 'admin') {
            $counts = $this->petugasTransactionCounts($user);
            $totalAdmin = User::where('role', 'admin')->count();

            return view('admin.profile.edit', [
                'user' => $user,
                'totalAdmin' => $totalAdmin,
                ...$counts,
            ]);
        } elseif ($user->role === 'petugas') {
            $counts = $this->petugasTransactionCounts($user);

            return view('petugas.profile.edit', [
                'user' => $user,
                ...$counts,
            ]);
        }

        // Default untuk user / peminjam biasa.
        // Jumlah transaksi dipakai oleh popup konfirmasi hapus akun.
        $counts = $this->transactionCounts($user);

        return view('user.profile.edit', [
            'user' => $user,
            ...$counts,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route($this->profileRouteName($request))->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account and all associated transaction data permanently.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->role === 'admin') {
            return $this->destroyAdminAccount($request, $user);
        }

        try {
            DB::transaction(function () use ($user) {
                $lockedUser = User::withTrashed()
                    ->whereKey($user->getKey())
                    ->lockForUpdate()
                    ->first();

                if (! $lockedUser) {
                    return;
                }

                $this->deleteUserAssociatedData($lockedUser->getKey());

                // Hapus permanen baris user setelah seluruh data terkait dibersihkan
                $lockedUser->forceDelete();
            });
        } catch (QueryException $exception) {
            report($exception);

            return Redirect::route($this->profileRouteName($request))
                ->with('error', 'Akun dan data terkait gagal dihapus. Silakan coba lagi atau hubungi administrator.');
        }

        $this->logout($request);

        return Redirect::route('login')->with(
            'status',
            'Akun beserta seluruh riwayat transaksi terkait berhasil dihapus.'
        );
    }

    /**
     * Menghapus akun admin beserta data terkaitnya secara permanen,
     * dengan proteksi agar admin terakhir tidak dapat dihapus.
     */
    private function destroyAdminAccount(Request $request, User $user): RedirectResponse
    {
        try {
            $result = DB::transaction(function () use ($user) {
                $admins = User::where('role', 'admin')
                    ->lockForUpdate()
                    ->get();

                if ($admins->count() <= 1) {
                    return 'last_admin';
                }

                $lockedUser = $admins->firstWhere('id', $user->getKey());

                if (! $lockedUser) {
                    return 'error';
                }

                $this->deleteUserAssociatedData($lockedUser->getKey());

                $lockedUser->forceDelete();

                return 'deleted';
            });
        } catch (QueryException $exception) {
            report($exception);
            $result = 'error';
        }

        if ($result === 'last_admin') {
            return Redirect::route($this->profileRouteName($request))
                ->with('error', 'Akun tidak dapat dihapus karena Anda adalah satu-satunya administrator aktif.');
        }

        if ($result !== 'deleted') {
            return Redirect::route($this->profileRouteName($request))
                ->with('error', 'Akun administrator dan data terkait gagal dihapus. Silakan coba lagi.');
        }

        $this->logout($request);

        return Redirect::route('login')->with(
            'status',
            'Akun administrator beserta seluruh data terkait berhasil dihapus.'
        );
    }

    /**
     * Menghapus seluruh data terkait pengguna (pengembalian dan peminjaman)
     * sesuai urutan relasi foreign key.
     */
    private function deleteUserAssociatedData(int|string $userId): void
    {
        // Hapus riwayat pengembalian terlebih dahulu agar tidak melanggar foreign key peminjaman
        Pengembalian::where('user_id', $userId)
            ->orWhere('petugas_id', $userId)
            ->orWhereHas('peminjaman', function ($query) use ($userId) {
                $query->where('peminjam_id', $userId)
                    ->orWhere('disetujui_oleh', $userId);
            })
            ->delete();

        // Hapus riwayat peminjaman yang melibatkan pengguna
        Peminjaman::where('peminjam_id', $userId)
            ->orWhere('disetujui_oleh', $userId)
            ->delete();
    }

    /**
     * Menghitung transaksi peminjaman dan pengembalian milik pengguna (role user).
     *
     * @return array{peminjamanCount: int, pengembalianCount: int, totalTransactionCount: int}
     */
    private function transactionCounts(User $user): array
    {
        $peminjamanCount = Peminjaman::where('peminjam_id', $user->getKey())->count();

        $pengembalianCount = Pengembalian::query()
            ->where(function ($query) use ($user) {
                $query->where('pengembalians.user_id', $user->getKey())
                    ->orWhereHas('peminjaman', function ($peminjamanQuery) use ($user) {
                        $peminjamanQuery->where('peminjam_id', $user->getKey());
                    });
            })
            ->count();

        return [
            'peminjamanCount' => $peminjamanCount,
            'pengembalianCount' => $pengembalianCount,
            'totalTransactionCount' => $peminjamanCount + $pengembalianCount,
        ];
    }

    /**
     * Menghitung transaksi peminjaman dan pengembalian yang ditangani petugas atau admin.
     *
     * @return array{jumlahPersetujuan: int, jumlahPengembalian: int, totalTransaksi: int}
     */
    private function petugasTransactionCounts(User $user): array
    {
        $jumlahPersetujuan = Peminjaman::where('disetujui_oleh', $user->getKey())->count();
        $jumlahPengembalian = Pengembalian::where('petugas_id', $user->getKey())->count();

        return [
            'jumlahPersetujuan' => $jumlahPersetujuan,
            'jumlahPengembalian' => $jumlahPengembalian,
            'totalTransaksi' => $jumlahPersetujuan + $jumlahPengembalian,
        ];
    }

    /**
     * Menentukan nama route halaman profil sesuai role pengguna.
     *
     * Route profil didaftarkan per role dengan prefix nama admin, petugas,
     * atau user, sehingga tidak ada route global bernama "profile.edit".
     */
    private function profileRouteName(Request $request): string
    {
        return match ($request->user()?->role) {
            'admin' => 'admin.profile.edit',
            'petugas' => 'petugas.profile.edit',
            default => 'user.profile.edit',
        };
    }

    /**
     * Logout dan bersihkan sesi setelah akun berhasil dihapus.
     */
    private function logout(Request $request): void
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}