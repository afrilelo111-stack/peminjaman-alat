<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Controller Peminjaman Petugas
 *
 * Controller ini digunakan oleh petugas untuk mengelola
 * dan memeriksa data peminjaman alat.
 *
 * Fitur yang tersedia:
 * 1. Menampilkan daftar seluruh peminjaman.
 * 2. Mencari data peminjaman berdasarkan nama peminjam,
 *    status peminjaman, atau ID peminjaman.
 * 3. Memfilter peminjaman berdasarkan tanggal.
 * 4. Menampilkan detail peminjaman.
 * 5. Menyetujui atau menolak pengajuan peminjaman.
 *
 * Ketentuan sistem:
 * - Peminjaman baru memiliki status Menunggu.
 * - Petugas dapat menyetujui atau menolak peminjaman.
 * - Jika peminjaman ditolak, stok alat dikembalikan
 *   karena sebelumnya sudah dikurangi saat peminjaman dibuat.
 * - Jika peminjaman disetujui, stok tidak dikurangi lagi.
 * - Setiap perubahan status dicatat ke dalam log aktivitas.
 */
class PeminjamanController extends Controller
{
    /**
     * Menampilkan daftar seluruh data peminjaman.
     *
     * Petugas dapat melakukan pencarian berdasarkan:
     * - Nama peminjam.
     * - Status peminjaman.
     * - ID peminjaman.
     *
     * Petugas juga dapat memfilter data berdasarkan tanggal pinjam.
     * Data ditampilkan sebanyak 10 peminjaman pada setiap halaman.
     *
     * @param Request $request Data pencarian dan filter dari halaman.
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Memeriksa data pencarian dan tanggal yang dikirim.
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['nullable', 'date'],
        ]);

        // Mengambil data peminjaman beserta informasi terkait.
        $peminjamans = Peminjaman::with([
            'peminjam',             // Mengambil informasi pengguna yang meminjam.
            'penyetuju',            // Mengambil informasi petugas yang memproses.
            'detailPeminjaman.alat', // Mengambil detail alat yang dipinjam.
        ])

            // Menjalankan pencarian jika kolom pencarian diisi.
            ->when($validated['search'] ?? null, function ($query, $search) {

                // Mencari berdasarkan nama peminjam, status, atau ID.
                $query->where(function ($q) use ($search) {

                    // Mencari nama pengguna yang melakukan peminjaman.
                    $q->whereHas('peminjam', function ($user) use ($search) {
                        $user->where('name', 'like', "%{$search}%");
                    })

                    // Mencari berdasarkan status peminjaman.
                    ->orWhere('status', 'like', "%{$search}%")

                    // Mencari berdasarkan ID peminjaman.
                    ->orWhere('id', 'like', "%{$search}%");
                });
            })

            // Menampilkan peminjaman berdasarkan tanggal yang dipilih.
            ->when($validated['tanggal'] ?? null, function ($query, $tanggal) {
                $query->whereDate('tanggal_pinjam', $tanggal);
            })

            // Menampilkan data terbaru terlebih dahulu.
            ->latest()

            // Membatasi tampilan menjadi 10 data per halaman.
            ->paginate(10)

            // Mempertahankan pencarian dan filter tanggal
            // ketika petugas berpindah halaman.
            ->withQueryString();

        // Mengirim data peminjaman ke halaman daftar petugas.
        return view('petugas.peminjamans.index', compact('peminjamans'));
    }

    /**
     * Menampilkan detail dari satu data peminjaman.
     *
     * Informasi yang ditampilkan meliputi:
     * - Data pengguna yang melakukan peminjaman.
     * - Data petugas yang menyetujui peminjaman.
     * - Daftar alat yang dipinjam beserta jumlahnya.
     *
     * @param Peminjaman $peminjaman Data peminjaman yang dipilih.
     * @return \Illuminate\View\View
     */
    public function show(Peminjaman $peminjaman)
    {
        // Mengambil informasi yang berkaitan dengan peminjaman.
        $peminjaman->load([
            'peminjam',
            'penyetuju',
            'detailPeminjaman.alat',
        ]);

        // Menampilkan halaman detail peminjaman.
        return view('petugas.peminjamans.show', compact('peminjaman'));
    }

    /**
     * Menyetujui atau menolak pengajuan peminjaman.
     *
     * Petugas hanya dapat memilih dua tindakan:
     * - Disetujui: Pengajuan peminjaman diterima.
     * - Ditolak: Pengajuan peminjaman tidak diterima.
     *
     * Jika pengajuan ditolak, stok alat dikembalikan
     * sesuai jumlah yang sebelumnya dikurangi saat peminjaman dibuat.
     *
     * Jika pengajuan disetujui, stok tidak mengalami perubahan
     * karena stok sudah dikurangi ketika data peminjaman dibuat.
     *
     * Setiap perubahan status juga dicatat menggunakan ActivityLogger.
     *
     * @param Request $request Data status yang dikirim dari formulir.
     * @param Peminjaman $peminjaman Data peminjaman yang akan diproses.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateStatus(Request $request, Peminjaman $peminjaman)
    {
        // Memastikan status yang dikirim hanya Disetujui atau Ditolak.
        $validated = $request->validate([
            'status' => ['required', 'in:Disetujui,Ditolak'],
        ]);

        // Menjalankan seluruh proses dalam transaksi database.
        // Jika terjadi kesalahan, perubahan database akan dibatalkan.
        DB::transaction(function () use ($peminjaman, $validated) {

            // Mengambil dan mengunci data peminjaman.
            // Penguncian mencegah data yang sama diproses
            // secara bersamaan oleh transaksi lain.
            $lockedPeminjaman = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Memastikan peminjaman masih berstatus Menunggu.
            // Peminjaman yang sudah diproses tidak boleh diproses ulang.
            if ($lockedPeminjaman->status !== 'Menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman ini sudah diproses.',
                ]);
            }

            // Jika petugas menolak peminjaman,
            // stok alat harus dikembalikan.
            if ($validated['status'] === 'Ditolak') {

                // Memeriksa seluruh detail alat yang terdapat
                // dalam pengajuan peminjaman.
                foreach ($lockedPeminjaman->detailPeminjaman as $detail) {

                    // Mengambil dan mengunci data alat yang dipinjam.
                    // Setelah itu, stok dikembalikan sesuai jumlah pinjaman.
                    $detail->alat()->lockForUpdate()->firstOrFail()
                        ->increment('stok', $detail->jumlah);
                }
            }

            // Memperbarui status peminjaman sesuai keputusan petugas.
            // ID petugas yang sedang login juga disimpan
            // sebagai petugas yang memproses pengajuan.
            $lockedPeminjaman->update([
                'status' => $validated['status'],
                'disetujui_oleh' => Auth::id(),
            ]);

            // Mencatat aktivitas petugas ke dalam log aktivitas.
            // Nama aktivitas disesuaikan dengan tindakan yang dilakukan.
            ActivityLogger::log(
                $validated['status'] === 'Disetujui'
                    ? 'Setujui Peminjaman'
                    : 'Tolak Peminjaman',

                // Menyimpan keterangan mengenai perubahan status.
                'Mengubah status peminjaman ID #' . $lockedPeminjaman->id
                    . ' menjadi ' . $validated['status'],

                // Menghubungkan aktivitas dengan data peminjaman.
                $lockedPeminjaman
            );
        });

        // Setelah proses berhasil, petugas diarahkan kembali
        // ke halaman daftar peminjaman.
        return redirect()
            ->route('petugas.peminjamans.index')
            ->with('success', 'Status peminjaman berhasil diperbarui.');
    }
}
