<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\IdentitySubmission;
use App\Rules\IndonesianPhoneNumber;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Controller pengajuan identitas user.
 *
 * User mengajukan perubahan/penambahan identitas.
 * Data tidak langsung ditulis ke tabel users;
 * petugas harus menyetujui terlebih dahulu.
 */
class IdentityController extends Controller
{
    public function edit(Request $request): View
    {
        $returnTo = (string) old('redirect_to', $request->query('from', 'catalog'));

        if (! in_array($returnTo, ['profile', 'catalog'], true)) {
            $returnTo = 'catalog';
        }

        $user = $request->user();

        // Ambil pengajuan terakhir untuk ditampilkan status/alasan
        $latestSubmission = $user->identitySubmissions()->latest()->first();
        $pendingSubmission = $user->identitySubmissions()
            ->where('status', IdentitySubmission::STATUS_PENDING)
            ->latest()
            ->first();

        return view('user.identity.edit', [
            'user' => $user,
            'returnTo' => $returnTo,
            'latestSubmission' => $latestSubmission,
            'pendingSubmission' => $pendingSubmission,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Cegah pengajuan baru jika masih ada yang Menunggu
        if ($user->hasPendingIdentitySubmission()) {
            return redirect()
                ->route('user.identity.edit')
                ->with('error', 'Masih ada pengajuan identitas yang menunggu persetujuan petugas.');
        }

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nomor_hp' => ['required', 'string', 'max:30', new IndonesianPhoneNumber()],
            'alamat' => ['required', 'string', 'max:1000'],
            'nisn' => [
                'required',
                'string',
                'digits:10',
                // NISN harus unik di tabel users (tidak boleh dipakai akun lain).
                // Untuk akun sendiri yang sudah disetujui sebelumnya, tetap boleh sama.
                Rule::unique('users', 'nisn')->ignore($user->getKey()),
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
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 255 karakter.',
            'nomor_hp.required' => 'Nomor HP aktif wajib diisi.',
            'nomor_hp.max' => 'Nomor HP maksimal 30 karakter.',
            'alamat.required' => 'Alamat rumah wajib diisi.',
            'alamat.max' => 'Alamat rumah maksimal 1000 karakter.',
            'nisn.required' => 'NISN wajib diisi.',
            'nisn.string' => 'NISN harus berupa teks angka.',
            'nisn.digits' => 'NISN harus terdiri dari tepat 10 digit angka.',
            'nisn.unique' => 'NISN sudah digunakan oleh akun lain.',
            'latitude.numeric' => 'Latitude harus berupa angka.',
            'latitude.between' => 'Latitude harus berada di antara -90 dan 90.',
            'latitude.required_with' => 'Isi latitude dan longitude secara bersamaan.',
            'longitude.numeric' => 'Longitude harus berupa angka.',
            'longitude.between' => 'Longitude harus berada di antara -180 dan 180.',
            'longitude.required_with' => 'Isi latitude dan longitude secara bersamaan.',
        ]);

        $nama = trim($validated['nama_lengkap']);
        $nomorHp = trim($validated['nomor_hp']);
        $alamat = trim($validated['alamat']);
        $nisn = $validated['nisn'];
        $lat = array_key_exists('latitude', $validated) && $validated['latitude'] !== null
            ? round((float) $validated['latitude'], 7)
            : null;
        $lng = array_key_exists('longitude', $validated) && $validated['longitude'] !== null
            ? round((float) $validated['longitude'], 7)
            : null;

        DB::transaction(function () use ($user, $nama, $nomorHp, $alamat, $nisn, $lat, $lng) {
            IdentitySubmission::create([
                'user_id' => $user->getKey(),
                'nama_lengkap' => $nama,
                'nomor_hp' => $nomorHp,
                'alamat' => $alamat,
                'nisn' => $nisn,
                'latitude' => $lat,
                'longitude' => $lng,
                'status' => IdentitySubmission::STATUS_PENDING,
            ]);
        });

        ActivityLogger::log(
            'Ajukan Identitas',
            'User mengajukan perubahan/penambahan data identitas (menunggu persetujuan petugas).',
            $user
        );

        $returnTo = (string) $request->input('redirect_to', 'catalog');

        return redirect()
            ->route('user.identity.edit', $returnTo === 'profile' ? ['from' => 'profile'] : [])
            ->with('success', 'Pengajuan identitas berhasil dikirim. Menunggu persetujuan petugas.');
    }
}
