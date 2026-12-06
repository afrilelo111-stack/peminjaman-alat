<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware CheckRole
 *
 * Middleware ini digunakan untuk membatasi akses halaman
 * berdasarkan role atau peran pengguna.
 *
 * Sebelum pengguna dapat membuka halaman tertentu,
 * sistem akan memeriksa apakah pengguna sudah login
 * dan apakah role yang dimilikinya sesuai dengan izin
 * yang diberikan pada route.
 *
 * Contoh penggunaan pada route:
 *
 * Route::middleware('role:admin')->group(function () {
 *     // Hanya admin yang dapat mengakses route di dalam grup ini.
 * });
 *
 * Route::middleware('role:admin,petugas')->group(function () {
 *     // Admin dan petugas dapat mengakses route di dalam grup ini.
 * });
 */
class CheckRole
{
    /**
     * Memeriksa autentikasi dan hak akses pengguna.
     *
     * Proses pemeriksaan:
     * 1. Memastikan pengguna sudah login.
     * 2. Memeriksa apakah role pengguna sesuai dengan role yang diizinkan.
     * 3. Melanjutkan permintaan jika seluruh pemeriksaan berhasil.
     *
     * @param Request $request Data permintaan HTTP yang sedang diproses.
     * @param Closure $next Fungsi untuk melanjutkan permintaan ke proses berikutnya.
     * @param string ...$roles Daftar role yang diizinkan mengakses halaman.
     *
     * @return Response Mengembalikan respons dari proses berikutnya.
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     * Jika pengguna tidak memiliki hak akses atau belum login.
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {

        /*
         * PEMERIKSAAN AUTENTIKASI
         *
         * $request->user() digunakan untuk mengambil data
         * pengguna yang sedang login.
         *
         * Jika hasilnya null, berarti belum ada pengguna
         * yang terautentikasi.
         *
         * abort(401) menghentikan proses dan mengembalikan
         * HTTP 401 Unauthorized.
         */
        if (!$request->user()) {
            abort(401, 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        }

        /*
         * PEMERIKSAAN ROLE
         *
         * Mengambil role pengguna dari kolom "role"
         * pada tabel users.
         *
         * in_array() digunakan untuk memeriksa apakah
         * role pengguna terdapat dalam daftar role
         * yang diizinkan.
         *
         * Parameter ketiga bernilai true agar perbandingan
         * dilakukan secara ketat (strict comparison).
         *
         * Contoh:
         * Role pengguna: user
         * Role diizinkan: admin, petugas
         *
         * Karena role "user" tidak termasuk daftar tersebut,
         * maka akses akan ditolak.
         *
         * abort(403) mengembalikan HTTP 403 Forbidden.
         */
        if (!in_array($request->user()->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        /*
         * AKSES DIIZINKAN
         *
         * Jika pengguna sudah login dan role-nya sesuai,
         * permintaan diteruskan ke middleware berikutnya
         * atau ke controller yang menangani route tersebut.
         */
        return $next($request);
    }
}
