<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware EnsureUserIdentityIsComplete
 *
 * Membatasi akses pengguna dengan role user ke halaman detail alat
 * dan proses pengajuan peminjaman sampai identitasnya lengkap.
 *
 * Katalog alat, halaman lengkapi identitas, profil, riwayat, dan logout
 * tetap dapat diakses tanpa identitas lengkap.
 *
 * Admin dan petugas tidak terpengaruh oleh middleware ini.
 */
class EnsureUserIdentityIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Admin, petugas, dan pengguna yang sudah lengkap boleh melanjutkan.
        if (!$user || !$user->requiresIdentity() || $user->hasCompletedIdentity()) {
            return $next($request);
        }

        $message = 'Lengkapi identitas Anda terlebih dahulu sebelum melihat detail alat dan mengajukan peminjaman.';

        // Request non-HTML (AJAX/API) ditolak dengan JSON agar tidak terjadi
        // redirect yang membingungkan pada klien.
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => $message,
                'redirect' => route('user.identity.edit'),
            ], 403);
        }

        // Simpan tujuan hanya untuk permintaan GET agar pengguna dapat
        // dikembalikan ke halaman detail/peminjaman setelah identitas lengkap.
        if ($request->isMethod('GET')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()
            ->route('user.identity.edit')
            ->with('warning', $message);
    }
}
