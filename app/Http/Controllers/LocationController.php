<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Controller Location
 *
 * Menangani reverse geocoding lokasi rumah melalui layanan Nominatim
 * (OpenStreetMap). Endpoint ini hanya mengubah koordinat menjadi teks
 * alamat dan tidak menyimpan data apa pun.
 *
 * Koordinat tidak dimasukkan ke log aplikasi. Hasil alamat di-cache
 * sementara untuk mengurangi permintaan ke layanan eksternal.
 */
class LocationController extends Controller
{
    /**
     * Mengubah koordinat menjadi alamat menggunakan Nominatim.
     */
    public function reverse(Request $request): JsonResponse
    {
        // Volume permintaan ke Nominatim dibatasi sesuai kebijakannya.
        // Endpoint hanya dapat dipakai oleh admin dan user yang login.
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $latitude = round((float) $validated['lat'], 6);
        $longitude = round((float) $validated['lng'], 6);

        $cacheKey = 'location:reverse:'.sha1($latitude.'|'.$longitude);
        $cachedAddress = Cache::get($cacheKey);

        if (is_string($cachedAddress) && $cachedAddress !== '') {
            return response()->json([
                'address' => $cachedAddress,
                'source' => 'cache',
            ]);
        }

        // Kebijakan Nominatim membatasi maksimal satu permintaan per detik
        // untuk seluruh aplikasi. Kunci throttle tidak memuat koordinat
        // agar lokasi rumah pengguna tidak terbaca dari cache key.
        $throttleKey = 'location:reverse:throttle';

        if (! Cache::add($throttleKey, true, now()->addSecond())) {
            return response()->json([
                'message' => 'Permintaan alamat terlalu cepat. Tunggu sebentar lalu coba lagi.',
            ], 429);
        }

        $endpoint = rtrim(
            (string) config('services.nominatim.url', 'https://nominatim.openstreetmap.org'),
            '/'
        ).'/reverse';

        $query = [
            'format' => 'jsonv2',
            'lat' => $latitude,
            'lon' => $longitude,
            'zoom' => 18,
            'addressdetails' => 1,
            'accept-language' => 'id',
        ];

        // Email bersifat opsional, tetapi membantu Nominatim menghubungi
        // pengelola aplikasi jika terjadi penyalahgunaan.
        $contactEmail = config('services.nominatim.email');

        if (filled($contactEmail)) {
            $query['email'] = $contactEmail;
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => config('app.name', 'Peminjaman Alat')
                    .' ('.config('app.url').')',
                'Accept-Language' => 'id',
            ])
                ->timeout(8)
                ->get($endpoint, $query);
        } catch (\Throwable) {
            // Pesan kesalahan tidak memuat koordinat atau detail layanan.
            return response()->json([
                'message' => 'Layanan alamat tidak dapat dihubungi. Silakan isi alamat secara manual.',
            ], 502);
        }

        if (! $response->ok()) {
            return response()->json([
                'message' => 'Alamat untuk titik ini belum tersedia. Silakan isi alamat secara manual.',
            ], 502);
        }

        $address = $response->json('display_name');

        if (! is_string($address) || trim($address) === '') {
            return response()->json([
                'message' => 'Alamat untuk titik ini tidak ditemukan. Silakan isi alamat secara manual.',
            ], 502);
        }

        $address = trim($address);

        Cache::put($cacheKey, $address, now()->addHours(24));

        return response()->json([
            'address' => $address,
            'source' => 'network',
        ]);
    }
}
