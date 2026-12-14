<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Rules\IndonesianPhoneNumber;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Controller Lengkapi Identitas Pengguna.
 *
 * Data identitas selalu diambil dari akun yang sedang login sehingga
 * pengguna tidak dapat mengubah identitas milik pengguna lain melalui
 * manipulasi ID pada request.
 */
class IdentityController extends Controller
{
    /**
     * Menampilkan formulir identitas milik pengguna yang sedang login.
     */
    public function edit(Request $request): View
    {
        // Menentukan halaman tujuan setelah simpan/batal. Nilai dari
        // query string dipakai saat halaman pertama kali dibuka,
        // sedangkan old() menjaga konteks setelah validasi gagal.
        $returnTo = (string) old('redirect_to', $request->query('from', 'catalog'));

        if (! in_array($returnTo, ['profile', 'catalog'], true)) {
            $returnTo = 'catalog';
        }

        return view('user.identity.edit', [
            'user' => $request->user(),
            'returnTo' => $returnTo,
        ]);
    }

    /**
     * Menyimpan identitas milik pengguna yang sedang login.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nomor_hp' => ['required', 'string', 'max:30', new IndonesianPhoneNumber()],
            'alamat' => ['required', 'string', 'max:1000'],
            'nisn' => [
                'required',
                'string',
                'digits:10',
                Rule::unique('users', 'nisn')->ignore($user->getKey()),
            ],

            // Koordinat lokasi bersifat opsional. Jika salah satu diisi,
            // pasangannya wajib diisi dan keduanya harus berada pada
            // rentang koordinat bumi yang valid.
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

        // Nilai NISN tetap disimpan sebagai string agar angka nol di awal
        // tidak hilang.
        $user->nama_lengkap = trim($validated['nama_lengkap']);
        $user->nomor_hp = trim($validated['nomor_hp']);
        $user->alamat = trim($validated['alamat']);
        $user->nisn = $validated['nisn'];

        // Koordinat disimpan dengan presisi 7 angka di belakang koma.
        // Nilai kosong berarti pengguna belum/tidak memilih titik lokasi.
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

        $user->save();

        // Catatan aktivitas tidak memuat nomor HP, alamat, NISN, maupun
        // koordinat rumah agar informasi pribadi tidak tersimpan berlebihan.
        ActivityLogger::log(
            'Lengkapi Identitas',
            'User memperbarui data identitas pribadi.',
            $user
        );

        $returnTo = (string) $request->input('redirect_to', 'catalog');
        $intended = $request->session()->pull('url.intended');

        // Saat edit dilakukan dari halaman Profile, kembali ke Profile
        // agar pengguna langsung melihat data terbaru.
        if ($returnTo === 'profile') {
            return redirect()
                ->route('user.profile.edit')
                ->with('success', 'Identitas berhasil diperbarui.');
        }

        if ($this->isSafeIntendedUrl($intended, $request)) {
            return redirect()
                ->to($intended)
                ->with('success', 'Identitas berhasil disimpan.');
        }

        return redirect()
            ->route('user.alats.index')
            ->with('success', 'Identitas berhasil disimpan.');
    }

    /**
     * Memastikan URL tujuan berasal dari aplikasi ini dan bukan halaman
     * lengkapi identitas itu sendiri (mencegah open redirect & redirect loop).
     */
    private function isSafeIntendedUrl(?string $url, Request $request): bool
    {
        if (!is_string($url) || $url === '') {
            return false;
        }

        $path = parse_url($url, PHP_URL_PATH);
        $host = parse_url($url, PHP_URL_HOST);

        if (!is_string($path) || $path === '' || !str_starts_with($path, '/')) {
            return false;
        }

        if ($host !== null && $host !== '' && $host !== $request->getHost()) {
            return false;
        }

        if ($path === parse_url(route('user.identity.edit'), PHP_URL_PATH)) {
            return false;
        }

        return true;
    }
}
