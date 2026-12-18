<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\IdentitySubmission;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IdentitySubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => [
                'nullable',
                'in:' . implode(',', [
                    IdentitySubmission::STATUS_PENDING,
                    IdentitySubmission::STATUS_APPROVED,
                    IdentitySubmission::STATUS_REJECTED,
                ]),
            ],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $status = $validated['status'] ?? null;
        $search = trim((string) ($validated['search'] ?? ''));

        $submissions = IdentitySubmission::query()
            ->with(['user', 'reviewer'])
            ->when($status, function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($subQuery) use ($search) {
                    $subQuery->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('petugas.identity-submissions.index', compact('submissions', 'status', 'search'));
    }

    public function show(IdentitySubmission $identitySubmission): View
    {
        $identitySubmission->load(['user', 'reviewer']);

        return view('petugas.identity-submissions.show', compact('identitySubmission'));
    }

    public function approve(Request $request, IdentitySubmission $identitySubmission): RedirectResponse
    {
        if ($identitySubmission->status !== IdentitySubmission::STATUS_PENDING) {
            return redirect()
                ->route('petugas.identity-submissions.show', $identitySubmission)
                ->with('error', 'Pengajuan sudah diproses sebelumnya.');
        }

        $outcome = DB::transaction(function () use ($request, $identitySubmission) {
            $submission = IdentitySubmission::whereKey($identitySubmission->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($submission->status !== IdentitySubmission::STATUS_PENDING) {
                return [
                    'ok' => false,
                    'redirect_show' => true,
                    'message' => 'Pengajuan sudah diproses oleh petugas lain.',
                ];
            }

            $user = User::withTrashed()
                ->whereKey($submission->user_id)
                ->lockForUpdate()
                ->first();

            if (! $user || $user->trashed()) {
                return [
                    'ok' => false,
                    'redirect_show' => true,
                    'message' => 'Akun pengguna tidak ditemukan atau sudah dinonaktifkan.',
                ];
            }

            // Pastikan NISN unik di antara akun aktif lain
            $nisnExists = User::query()
                ->whereNull('deleted_at')
                ->where('nisn', $submission->nisn)
                ->whereKeyNot($user->getKey())
                ->exists();

            if ($nisnExists) {
                return [
                    'ok' => false,
                    'redirect_show' => true,
                    'message' => 'NISN sudah digunakan oleh akun aktif lain. Tidak dapat menyetujui pengajuan ini.',
                ];
            }

            $user->forceFill([
                'nama_lengkap' => $submission->nama_lengkap,
                'nomor_hp' => $submission->nomor_hp,
                'alamat' => $submission->alamat,
                'nisn' => $submission->nisn,
                'latitude' => $submission->latitude,
                'longitude' => $submission->longitude,
            ])->save();

            $submission->forceFill([
                'status' => IdentitySubmission::STATUS_APPROVED,
                'alasan_penolakan' => null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            return [
                'ok' => true,
                'submission' => $submission->fresh(['user', 'reviewer']),
            ];
        });

        if (! $outcome['ok']) {
            if (! empty($outcome['redirect_show'])) {
                return redirect()
                    ->route('petugas.identity-submissions.show', $identitySubmission)
                    ->with('error', $outcome['message']);
            }

            return back()->with('error', $outcome['message']);
        }

        $processedSubmission = $outcome['submission'];

        ActivityLogger::log(
            'Setujui Pengajuan Identitas',
            'Petugas menyetujui pengajuan identitas #' . $processedSubmission->id .
            ' milik ID pengguna #' . $processedSubmission->user_id . '.',
            $processedSubmission
        );

        return redirect()
            ->route('petugas.identity-submissions.index')
            ->with('success', 'Pengajuan identitas disetujui dan data pengguna diperbarui.');
    }

    public function reject(Request $request, IdentitySubmission $identitySubmission): RedirectResponse
    {
        if ($identitySubmission->status !== IdentitySubmission::STATUS_PENDING) {
            return redirect()
                ->route('petugas.identity-submissions.show', $identitySubmission)
                ->with('error', 'Pengajuan sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:1000'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        $reason = trim($validated['alasan_penolakan']);
        if ($reason === '') {
            return back()
                ->withErrors(['alasan_penolakan' => 'Alasan penolakan tidak boleh hanya berisi spasi.'])
                ->withInput();
        }

        $outcome = DB::transaction(function () use ($request, $identitySubmission, $reason) {
            $submission = IdentitySubmission::whereKey($identitySubmission->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($submission->status !== IdentitySubmission::STATUS_PENDING) {
                return [
                    'ok' => false,
                    'message' => 'Pengajuan sudah diproses oleh petugas lain.',
                ];
            }

            $submission->forceFill([
                'status' => IdentitySubmission::STATUS_REJECTED,
                'alasan_penolakan' => $reason,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            return [
                'ok' => true,
                'submission' => $submission->fresh(['user', 'reviewer']),
            ];
        });

        if (! $outcome['ok']) {
            return redirect()
                ->route('petugas.identity-submissions.show', $identitySubmission)
                ->with('error', $outcome['message']);
        }

        $processedSubmission = $outcome['submission'];

        ActivityLogger::log(
            'Tolak Pengajuan Identitas',
            'Petugas menolak pengajuan identitas #' . $processedSubmission->id .
            ' milik ID pengguna #' . $processedSubmission->user_id . '.',
            $processedSubmission
        );

        return redirect()
            ->route('petugas.identity-submissions.index')
            ->with('success', 'Pengajuan identitas ditolak.');
    }
}
