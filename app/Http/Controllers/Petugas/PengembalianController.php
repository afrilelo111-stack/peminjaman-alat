<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\Alat;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengembalianController extends Controller
{
    /**
     * Menampilkan daftar peminjaman yang memiliki proses pengembalian.
     *
     * Data yang ditampilkan meliputi:
     * - Nama pengguna yang meminjam alat.
     * - Daftar alat yang dipinjam.
     * - Jumlah alat yang dipinjam dan dikembalikan.
     *
     * Petugas dapat mencari data berdasarkan nama peminjam atau ID
     * peminjaman, serta menyaring data berdasarkan tanggal pengembalian.
     *
     * @param Request $request Data pencarian dan filter dari halaman.
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Memeriksa data pencarian dan tanggal yang dikirim melalui halaman.
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'tanggal_selesai' => ['nullable', 'date'],
        ]);

        /*
         * Mengambil data peminjaman beserta informasi yang berhubungan.
         *
         * with() digunakan agar data relasi dapat diambil sekaligus,
         * sehingga mengurangi pengambilan data berulang ke database.
         */
        $peminjamans = Peminjaman::with([
            'peminjam',
            'detailPeminjaman.alat',
            'detailPeminjaman.detailPengembalians.pengembalian',
        ])

            // Hanya menampilkan peminjaman yang sudah disetujui
            // atau yang seluruh proses pengembaliannya telah selesai.
            ->whereIn('status', ['Disetujui', 'Dikembalikan'])

            // Menjalankan pencarian jika pengguna mengisi kolom pencarian.
            ->when($validated['search'] ?? null, function ($query, $search) {

                // Mengelompokkan kondisi pencarian agar hasilnya sesuai.
                $query->where(function ($q) use ($search) {

                    // Mencari berdasarkan nama peminjam.
                    $q->whereHas('peminjam', function ($user) use ($search) {
                        $user->where('name', 'like', "%{$search}%");
                    })

                    // Atau mencari berdasarkan ID peminjaman.
                    ->orWhere('id', 'like', "%{$search}%");
                });
            })

            // Menyaring data berdasarkan tanggal pengembalian.
            ->when($validated['tanggal_selesai'] ?? null, function ($query, $tanggal) {

                // Hanya mengambil peminjaman yang memiliki
                // data pengembalian pada tanggal yang dipilih.
                $query->whereHas('pengembalians', function ($pengembalian) use ($tanggal) {
                    $pengembalian->whereDate('tanggal_pengembalian', $tanggal);
                });
            })

            // Mengurutkan data dari yang terbaru.
            ->latest()

            // Membatasi tampilan menjadi 10 data pada setiap halaman.
            ->paginate(10)

            // Mempertahankan pencarian dan filter saat berpindah halaman.
            ->withQueryString();

        // Mengirim data peminjaman ke halaman daftar pengembalian petugas.
        return view('petugas.pengembalians.index', compact('peminjamans'));
    }


    /**
     * Menampilkan detail peminjaman beserta seluruh riwayat pengembaliannya.
     *
     * Informasi yang ditampilkan meliputi:
     * - Identitas peminjam.
     * - Daftar alat yang dipinjam.
     * - Data petugas yang memproses pengembalian.
     * - Jumlah dan kondisi alat yang dikembalikan.
     *
     * @param Peminjaman $peminjaman Data peminjaman yang dipilih.
     * @return \Illuminate\View\View
     */
    public function show(Peminjaman $peminjaman)
    {
        // Mengambil informasi tambahan yang dibutuhkan halaman detail.
        $peminjaman->load([
            'peminjam',
            'detailPeminjaman.alat',
            'pengembalians.petugas',
            'pengembalians.detailPengembalian.detailPeminjaman.alat',
        ]);

        // Menampilkan halaman detail pengembalian.
        return view('petugas.pengembalians.show', compact('peminjaman'));
    }


    /**
     * Menyetujui atau menolak pengembalian alat oleh petugas.
     *
     * Jika pengembalian disetujui:
     * - Stok alat bertambah jika kondisinya Baik.
     * - Alat dengan kondisi Rusak atau Perlu Perbaikan
     *   tidak dimasukkan kembali ke stok yang tersedia.
     * - Sistem menghitung jumlah alat yang sudah dikembalikan.
     * - Status peminjaman berubah menjadi Dikembalikan
     *   jika seluruh alat sudah dikembalikan.
     *
     * Jika pengembalian ditolak:
     * - Status pengembalian berubah menjadi Ditolak.
     * - Stok alat tidak mengalami perubahan.
     *
     * Seluruh proses dijalankan dalam transaksi database agar
     * perubahan data dapat dibatalkan jika terjadi kesalahan.
     *
     * @param Request $request Status pengembalian yang dipilih petugas.
     * @param Pengembalian $pengembalian Data pengembalian yang diproses.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateStatus(Request $request, Pengembalian $pengembalian)
    {
        // Memastikan status yang dikirim hanya Disetujui atau Ditolak.
        $validated = $request->validate([
            'status' => ['required', 'in:Disetujui,Ditolak'],
        ]);

        // Menyimpan ID sebelum transaksi dimulai.
        // ID ini digunakan untuk mengambil kembali data yang akan diproses.
        $pengembalianId = $pengembalian->id;
        $peminjamanId = $pengembalian->peminjaman_id;

        /*
         * Memulai transaksi database.
         *
         * Transaksi memastikan seluruh perubahan data berhasil dilakukan
         * bersama-sama. Jika salah satu proses mengalami kesalahan,
         * perubahan yang sudah dilakukan dalam transaksi akan dibatalkan.
         */
        DB::transaction(function () use (
            $validated,
            $pengembalianId,
            $peminjamanId
        ) {

            /*
             * 1. MENGUNCI DATA PEMINJAMAN
             *
             * Data peminjaman dikunci sementara agar tidak diubah
             * oleh proses lain selama pengembalian sedang diproses.
             *
             * Penguncian ini juga dibuat dengan urutan yang konsisten
             * dengan controller admin untuk mengurangi risiko deadlock.
             */
            $peminjaman = Peminjaman::whereKey($peminjamanId)
                ->lockForUpdate()
                ->firstOrFail();


            /*
             * 2. MENGUNCI DATA PENGEMBALIAN
             *
             * Mengambil data pengembalian berdasarkan ID dan memastikan
             * data tersebut benar-benar milik peminjaman yang sedang diproses.
             *
             * lockForUpdate() mencegah data yang sama diproses bersamaan
             * oleh beberapa transaksi.
             */
            $pengembalian = Pengembalian::whereKey($pengembalianId)
                ->where('peminjaman_id', $peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();


            // Memastikan pengembalian belum pernah diproses sebelumnya.
            if ($pengembalian->status !== 'Menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Pengembalian ini sudah diproses sebelumnya.',
                ]);
            }

            // Pengembalian hanya dapat diproses jika peminjaman
            // masih memiliki status Disetujui.
            if ($peminjaman->status !== 'Disetujui') {
                throw ValidationException::withMessages([
                    'status' => 'Status peminjaman tidak memungkinkan pengembalian ini diproses.',
                ]);
            }


            /*
             * MENGAMBIL DETAIL PENGEMBALIAN
             *
             * Mengambil daftar alat yang dikembalikan beserta
             * informasi detail peminjaman masing-masing alat.
             */
            $details = $pengembalian->detailPengembalian()
                ->with('detailPeminjaman')
                ->get();


            // Memastikan terdapat detail alat dalam data pengembalian.
            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'status' => 'Data detail pengembalian tidak ditemukan.',
                ]);
            }


            /*
             * MEMERIKSA KESESUAIAN DETAIL
             *
             * Setiap detail pengembalian harus berasal dari peminjaman
             * yang sedang diproses. Jumlah alat yang dikembalikan juga
             * harus lebih dari nol.
             */
            foreach ($details as $detail) {

                // Memastikan detail peminjaman tersedia dan sesuai.
                if (
                    !$detail->detailPeminjaman ||
                    (int) $detail->detailPeminjaman->peminjaman_id
                        !== (int) $peminjaman->id
                ) {
                    throw ValidationException::withMessages([
                        'status' => 'Ditemukan detail pengembalian yang tidak sesuai dengan peminjaman.',
                    ]);
                }

                // Jumlah pengembalian tidak boleh kurang dari satu.
                if ((int) $detail->jumlah_dikembalikan < 1) {
                    throw ValidationException::withMessages([
                        'status' => 'Jumlah pengembalian harus minimal satu.',
                    ]);
                }
            }


            /*
             * 3. PROSES PENAMBAHAN STOK ALAT
             *
             * Penambahan stok hanya dilakukan jika petugas menyetujui
             * pengembalian.
             *
             * Hanya alat dengan kondisi Baik yang dapat menambah stok.
             * Alat Rusak atau Perlu Perbaikan tidak dihitung sebagai
             * stok yang siap dipinjam kembali.
             */
            if ($validated['status'] === 'Disetujui') {

                // Mengambil ID alat yang memiliki kondisi Baik.
                $alatIds = $details
                    ->where('kondisi_alat', 'Baik')
                    ->map(fn ($detail) => $detail->detailPeminjaman->alat_id)
                    ->unique()
                    ->sort()
                    ->values();


                /*
                 * Mengunci data alat berdasarkan ID secara berurutan.
                 *
                 * Penguncian ini membantu mencegah perubahan stok
                 * secara bersamaan oleh proses lain.
                 */
                $alats = Alat::whereIn('id', $alatIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');


                // Memeriksa setiap alat yang terdapat dalam pengembalian.
                foreach ($details as $detail) {

                    // Melewati alat yang kondisinya bukan Baik.
                    if ($detail->kondisi_alat !== 'Baik') {
                        continue;
                    }

                    // Mengambil ID alat dari detail peminjaman.
                    $alatId = $detail->detailPeminjaman->alat_id;

                    // Mengambil data alat yang sudah dikunci sebelumnya.
                    $alat = $alats->get($alatId);

                    // Memastikan data alat masih tersedia di database.
                    if (!$alat) {
                        throw ValidationException::withMessages([
                            'status' => 'Data alat tidak ditemukan.',
                        ]);
                    }

                    // Menambahkan stok sesuai jumlah alat yang dikembalikan.
                    $alat->increment(
                        'stok',
                        $detail->jumlah_dikembalikan
                    );
                }
            }


            /*
             * 4. MEMPERBARUI STATUS PENGEMBALIAN
             *
             * Setelah proses pemeriksaan selesai, sistem menyimpan
             * keputusan petugas dan ID petugas yang melakukan proses.
             *
             * Auth::id() digunakan untuk mengambil ID pengguna
             * yang sedang login.
             */
            $pengembalian->update([
                'status' => $validated['status'],
                'petugas_id' => Auth::id(),
            ]);


            /*
             * 5. MEMERIKSA PENYELESAIAN PEMINJAMAN
             *
             * Pemeriksaan ini hanya dilakukan jika pengembalian disetujui.
             *
             * Sistem menghitung jumlah alat yang pengembaliannya sudah
             * disetujui. Jika seluruh jumlah alat sudah terpenuhi,
             * status peminjaman akan berubah menjadi Dikembalikan.
             */
            if ($validated['status'] === 'Disetujui') {

                // Mengambil seluruh daftar alat dalam peminjaman.
                $detailPeminjamans = $peminjaman->detailPeminjaman()
                    ->get();

                // Menganggap semua alat sudah kembali hanya jika
                // peminjaman memiliki setidaknya satu detail alat.
                $semuaSudahDikembalikan = $detailPeminjamans->isNotEmpty();


                // Memeriksa jumlah pengembalian untuk setiap jenis alat.
                foreach ($detailPeminjamans as $detailPeminjaman) {

                    // Menghitung jumlah alat yang pengembaliannya
                    // sudah mendapatkan persetujuan petugas.
                    $jumlahDisetujui = $detailPeminjaman
                        ->detailPengembalians()
                        ->whereHas('pengembalian', function ($query) {
                            $query->where('status', 'Disetujui');
                        })
                        ->sum('jumlah_dikembalikan');


                    // Jika jumlah yang disetujui masih kurang dari
                    // jumlah yang dipinjam, proses belum selesai.
                    if ($jumlahDisetujui < $detailPeminjaman->jumlah) {
                        $semuaSudahDikembalikan = false;
                        break;
                    }
                }


                // Jika seluruh alat sudah dikembalikan, perbarui
                // status peminjaman menjadi Dikembalikan.
                if ($semuaSudahDikembalikan) {
                    $peminjaman->update([
                        'status' => 'Dikembalikan',
                    ]);
                }
            }


            /*
             * 6. MENCATAT AKTIVITAS PETUGAS
             *
             * ActivityLogger digunakan untuk menyimpan riwayat tindakan
             * petugas, seperti menyetujui atau menolak pengembalian.
             *
             * Catatan ini berguna untuk mengetahui aktivitas yang
             * dilakukan dalam sistem.
             */
            ActivityLogger::log(
                $validated['status'] === 'Disetujui'
                    ? 'Setujui Pengembalian'
                    : 'Tolak Pengembalian',

                'Petugas ' . strtolower($validated['status'])
                    . ' pengembalian #' . $pengembalian->id,

                $pengembalian
            );
        });


        /*
         * 7. MENGARAHKAN KEMBALI KE HALAMAN DETAIL
         *
         * Setelah transaksi berhasil, petugas diarahkan kembali
         * ke halaman detail peminjaman.
         *
         * Pesan yang ditampilkan disesuaikan dengan keputusan petugas.
         */
        return redirect()
            ->route('petugas.pengembalians.show', $peminjamanId)
            ->with(
                'success',
                $validated['status'] === 'Disetujui'
                    ? 'Pengembalian berhasil disetujui dan stok telah diperbarui.'
                    : 'Pengembalian berhasil ditolak.'
            );
    }
}
