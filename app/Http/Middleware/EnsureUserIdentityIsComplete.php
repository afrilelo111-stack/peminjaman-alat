<?php

namespace App\Http\Middleware;

use App\Models\IdentitySubmission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware: pastikan identitas user (peminjam) sudah disetujui/berstatus lengkap.
 *
 * Catatan: "Identitas yang masih berstatus Menunggu tidak boleh dianggap lengkap."
 * Artinya user dengan pengajuan pending tidak bisa meminjam sampai disetujui.
 */
class EnsureUserIdentityIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->requiresIdentity()) {
            return $next($request);
        }

        // Jika masih ada pengajuan pending, tolak akses
        if ($user->hasPendingIdentitySubmission()) {
            $message = 'Pengajuan identitas Anda masih menunggu persetujuan petugas. Anda belum dapat mengajukan peminjaman.';

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $message,
                    'redirect' => route('user.identity.edit'),
                ], 403);
            }

            return redirect()
                ->route('user.identity.edit')
                ->with('warning', $message);
        }

        // Jika identitas belum lengkap/approved
        if (! $user->hasCompletedIdentity()) {
            $message = 'Lengkapi identitas Anda terlebih dahulu sebelum melihat detail alat dan mengajukan peminjaman.';

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $message,
                    'redirect' => route('user.identity.edit'),
                ], 403);
            }

            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()
                ->route('user.identity.edit')
                ->with('warning', $message);
        }

        return $next($request);
    }
}
