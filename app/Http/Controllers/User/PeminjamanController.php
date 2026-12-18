<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanController extends Controller
{
    /**
     * Menampilkan halaman pengajuan peminjaman untuk alat yang dipilih.
     *
     * Sebelum halaman ditampilkan, sistem memeriksa apakah alat
     * masih memiliki stok dan berada dalam kondisi Baik.
     *
     * Jika alat tidak tersedia, pengguna akan diarahkan kembali
     * ke halaman detail alat dan menerima pesan pemberitahuan.
     *
     * @param Alat $alat Data alat yang ingin dipinjam.
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function create(Alat $alat)
    {
        // Mengambil informasi kategori yang berhubungan dengan alat.
        $alat->load('kategori');

        /*
         * MEMERIKSA KETERSEDIAAN ALAT
         *
         * Alat hanya dapat diajukan untuk dipinjam jika:
         * 1. Stok alat masih tersedia.
         * 2. Kondisi alat adalah Baik.
         *
         * Jika salah satu syarat tidak terpenuhi, proses pengajuan
         * tidak dapat dilanjutkan.
         */
        if ($alat->stok < 1 || $alat->kondisi !== 'Baik') {
            return redirect()
                ->route('user.alats.show', $alat->id)
                ->with('error', 'Alat ini sedang tidak tersedia untuk dipinjam.');
        }

        // Menampilkan halaman formulir pengajuan peminjaman.
        return view('user.peminjamans.index', compact('alat'));
    }


    /**
     * Menyimpan pengajuan peminjaman alat ke dalam database.
     *
     * Proses yang dilakukan:
     * - Memeriksa data pengajuan yang dikirim pengguna.
     * - Memastikan stok alat mencukupi.
     * - Membuat data peminjaman dengan status Menunggu.
     * - Menyimpan detail alat dan jumlah yang dipinjam.
     * - Mengurangi stok alat sesuai jumlah pengajuan.
     * - Mencatat aktivitas pengguna.
     *
     * Pengajuan yang berhasil disimpan belum berarti sudah disetujui.
     * Petugas masih harus memeriksa dan memberikan keputusan.
     *
     * @param Request $request Data formulir pengajuan peminjaman.
     * @param Alat $alat Data alat yang ingin dipinjam.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request, Alat $alat)
    {
        /*
         * 1. VALIDASI DATA PENGAJUAN
         *
         * Memeriksa apakah data yang dikirim pengguna sudah sesuai
         * dengan aturan sebelum disimpan ke database.
         */
        $validated = $request->validate([
            // Jumlah alat wajib diisi, berupa angka bulat, dan minimal satu.
            'jumlah' => ['required', 'integer', 'min:1'],

            // Tanggal peminjaman wajib diisi dan tidak boleh sebelum hari ini.
            'tanggal_pinjam' => ['required', 'date', 'after_or_equal:today'],

            // Tanggal rencana pengembalian wajib diisi dan tidak boleh
            // lebih awal daripada tanggal peminjaman.
            'tanggal_rencana_kembali' => [
                'required',
                'date',
                'after_or_equal:tanggal_pinjam',
            ],

            // Keterangan bersifat opsional dan maksimal 1.000 karakter.
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);


        /*
         * 2. MENJALANKAN TRANSAKSI DATABASE
         *
         * Seluruh proses penyimpanan dilakukan dalam satu transaksi.
         *
         * Jika terjadi kesalahan pada salah satu proses, perubahan
         * yang sudah dilakukan akan dibatalkan agar data tetap konsisten.
         */
        DB::transaction(function () use ($validated, $alat) {

            /*
             * Mengambil dan mengunci data alat yang akan dipinjam.
             *
             * lockForUpdate() mencegah stok alat diubah oleh transaksi
             * lain secara bersamaan selama proses pengajuan berlangsung.
             */
            $alat = Alat::whereKey($alat->id)
                ->lockForUpdate()
                ->firstOrFail();


            /*
             * 3. MEMERIKSA ULANG STOK DAN KONDISI ALAT
             *
             * Pemeriksaan dilakukan kembali di dalam transaksi
             * untuk memastikan stok masih mencukupi saat pengajuan disimpan.
             *
             * Hal ini penting karena stok mungkin sudah berubah
             * setelah pengguna membuka halaman pengajuan.
             */
            if ($alat->kondisi !== 'Baik' || $alat->stok < $validated['jumlah']) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok alat tidak mencukupi atau alat tidak tersedia.',
                ]);
            }


            /*
             * 4. MENYIMPAN DATA PEMINJAMAN
             *
             * Membuat data utama peminjaman di database.
             *
             * peminjam_id berisi ID pengguna yang sedang login.
             * disetujui_oleh masih kosong karena belum diperiksa petugas.
             * status menggunakan Menunggu karena pengajuan belum disetujui.
             */
            $peminjaman = Peminjaman::create([
                'peminjam_id' => Auth::id(),
                'disetujui_oleh' => null,
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'tanggal_rencana_kembali' => $validated['tanggal_rencana_kembali'],
                'status' => 'Menunggu',
                'keterangan' => $validated['keterangan'] ?? null,
            ]);


            /*
             * 5. MENYIMPAN DETAIL PEMINJAMAN
             *
             * Setelah data utama peminjaman dibuat, sistem menyimpan
             * informasi alat yang diajukan beserta jumlahnya.
             *
             * Data ini terhubung dengan peminjaman yang baru dibuat.
             */
            $peminjaman->detailPeminjaman()->create([
                'alat_id' => $alat->id,
                'jumlah' => $validated['jumlah'],
            ]);


            /*
             * 6. MENGURANGI STOK ALAT
             *
             * Stok dikurangi sesuai jumlah alat yang diajukan.
             *
             * Pengurangan dilakukan agar jumlah stok yang tersedia
             * tidak digunakan oleh pengajuan lainnya secara bersamaan.
             *
             * Jika pengajuan ditolak oleh petugas, stok akan dikembalikan
             * melalui proses penolakan pada controller petugas.
             */
            $alat->decrement('stok', $validated['jumlah']);


            /*
             * 7. MENCATAT AKTIVITAS PENGGUNA
             *
             * ActivityLogger digunakan untuk menyimpan riwayat aktivitas
             * pengguna ketika mengajukan peminjaman alat.
             *
             * Informasi yang dicatat meliputi nama alat dan jumlah
             * unit yang diajukan.
             */
            ActivityLogger::log(
                'Ajukan Peminjaman',
                'Pengguna mengajukan peminjaman alat ' . $alat->nama_alat .
                    ' sebanyak ' . $validated['jumlah'] . ' unit.',
                $peminjaman
            );
        });


        /*
         * 8. MENGARAHKAN PENGGUNA SETELAH PENGAJUAN BERHASIL
         *
         * Jika seluruh proses berhasil, pengguna diarahkan kembali
         * ke halaman daftar alat dan mendapatkan pesan pemberitahuan.
         *
         * Pesan menjelaskan bahwa pengajuan sudah dikirim
         * dan masih menunggu persetujuan petugas.
         */
        return redirect()
            ->route('user.alats.index')
            ->with('success', 'Pengajuan peminjaman berhasil dikirim dan menunggu persetujuan petugas.');
    }
}
