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
            return view('admin.profile.edit', ['user' => $user]);
        } elseif ($user->role === 'petugas') {
            return view('petugas.profile.edit', ['user' => $user]);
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
     * Delete the user's account.
     *
     * Akun role user dihapus menggunakan soft delete. Dengan cara ini akun
     * tidak dapat dipakai login lagi, tetapi foreign key pada riwayat
     * peminjaman dan pengembalian tetap aman dan data historis tidak hilang.
     *
     * Akun admin/petugas tetap memakai perilaku sebelumnya agar fitur
     * penghapusan akun mereka tidak berubah.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->role !== 'user') {
            return $this->destroyNonUserAccount($request, $user);
        }

        try {
            DB::transaction(function () use ($user) {
                $lockedUser = User::whereKey($user->getKey())
                    ->lockForUpdate()
                    ->first();

                // Soft delete hanya mengisi deleted_at. Baris users tidak
                // dihapus sehingga relasi transaksi tetap valid.
                $lockedUser?->delete();
            });
        } catch (QueryException $exception) {
            // Jaring pengaman: jangan tampilkan Internal Server Error jika
            // database menolak proses penghapusan.
            report($exception);

            return Redirect::route($this->profileRouteName($request))
                ->with('error', 'Akun gagal dihapus. Silakan coba lagi atau hubungi administrator.');
        }

        $this->logout($request);

        return Redirect::route('login')->with(
            'status',
            'Akun Anda berhasil dihapus. Riwayat transaksi tetap tersimpan untuk keperluan administrasi dan audit.'
        );
    }

    /**
     * Menghapus akun admin/petugas dengan perilaku lama.
     *
     * Akun yang masih memiliki riwayat transaksi tetap ditolak agar fitur
     * penghapusan akun admin/petugas tidak berubah.
     */
    private function destroyNonUserAccount(Request $request, User $user): RedirectResponse
    {
        if ($this->hasTransactionHistory($user)) {
            return Redirect::route($this->profileRouteName($request))
                ->with('error', $this->deleteBlockedMessage());
        }

        try {
            // Pemeriksaan ulang dilakukan di dalam transaksi dengan
            // mengunci baris pengguna untuk mencegah riwayat baru dibuat
            // tepat saat akun sedang dihapus.
            $deleted = DB::transaction(function () use ($user) {
                $lockedUser = User::whereKey($user->getKey())
                    ->lockForUpdate()
                    ->first();

                if (! $lockedUser || $this->hasTransactionHistory($lockedUser)) {
                    return false;
                }

                // forceDelete() mempertahankan perilaku lama untuk akun
                // non-user, yaitu benar-benar menghapus baris users.
                $lockedUser->forceDelete();

                return true;
            });
        } catch (QueryException $exception) {
            report($exception);
            $deleted = false;
        }

        if (! $deleted) {
            return Redirect::route($this->profileRouteName($request))
                ->with('error', $this->deleteBlockedMessage());
        }

        $this->logout($request);

        return Redirect::to('/');
    }

    /**
     * Menghitung transaksi peminjaman dan pengembalian milik pengguna.
     *
     * Pengembalian dihitung dari dua kemungkinan:
     * 1. Pengembalian yang dibuat langsung oleh user (user_id terisi).
     * 2. Pengembalian yang terhubung ke peminjaman milik user, termasuk
     *    pengembalian yang dibuat admin (user_id boleh kosong).
     *
     * Penggunaan whereHas memastikan satu baris pengembalian hanya
     * dihitung sekali meskipun kedua kondisi terpenuhi.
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
     * Memeriksa apakah pengguna masih dirujuk oleh data transaksi.
     */
    private function hasTransactionHistory(User $user): bool
    {
        $userId = $user->getKey();

        return DB::table('peminjamans')
                ->where('peminjam_id', $userId)
                ->exists()
            || DB::table('peminjamans')
                ->where('disetujui_oleh', $userId)
                ->exists()
            || DB::table('pengembalians')
                ->where('user_id', $userId)
                ->exists()
            || DB::table('pengembalians')
                ->where('petugas_id', $userId)
                ->exists();
    }

    /**
     * Pesan yang ditampilkan ketika akun admin/petugas masih memiliki
     * riwayat transaksi.
     */
    private function deleteBlockedMessage(): string
    {
        return 'Akun tidak dapat dihapus karena masih memiliki riwayat transaksi peminjaman. '
            . 'Silakan hubungi administrator jika membutuhkan bantuan.';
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
