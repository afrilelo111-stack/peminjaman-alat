<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Models\DetailPengembalian;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;
use Carbon\Carbon;
use App\Models\Kategori;

class PengembalianController extends Controller
{
    /**
     * Menampilkan riwayat peminjaman milik pengguna yang sedang login.
     *
     * Pengguna dapat:
     * - Melihat seluruh riwayat peminjaman.
     * - Mencari alat berdasarkan nama atau kode alat.
     * - Memfilter berdasarkan kategori alat.
     * - Memfilter berdasarkan tanggal peminjaman.
     * - Memfilter berdasarkan status peminjaman.
     * - Melihat informasi keterlambatan pengembalian.
     *
     * Data ditampilkan sebanyak 10 transaksi pada setiap halaman.
     *
     * @param Request $request Data pencarian dan filter dari halaman.
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        /*
         * 1. VALIDASI FILTER
         *
         * Memeriksa data pencarian dan filter yang dikirim pengguna.
         * Validasi memastikan data yang diterima sesuai dengan aturan
         * sebelum digunakan untuk mengambil informasi dari database.
         */
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategoris,id'],
            'tanggal' => ['nullable', 'date'],
            'status' => [
                'nullable',
                'in:semua,Menunggu,Disetujui,Ditolak,Dikembalikan',
            ],
        ]);


        /*
         * 2. MENGAMBIL DATA PEMINJAMAN
         *
         * Mengambil data peminjaman beserta daftar alat dan riwayat
         * pengembaliannya.
         *
         * where('peminjam_id', Auth::id()) memastikan bahwa pengguna
         * hanya dapat melihat riwayat peminjamannya sendiri.
         */
        $query = Peminjaman::with([
            'detailPeminjaman.alat',
            'pengembalians',
        ])->where('peminjam_id', Auth::id());


        /*
         * 3. PENCARIAN BERDASARKAN NAMA ATAU KODE ALAT
         *
         * Jika pengguna mengisi kolom pencarian, sistem akan mencari
         * alat berdasarkan nama atau kode alat yang sesuai.
         *
         * whereHas() digunakan untuk mencari data melalui hubungan
         * antara peminjaman, detail peminjaman, dan alat.
         */
        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->whereHas('detailPeminjaman.alat', function ($q) use ($search) {
                $q->where('nama_alat', 'like', "%{$search}%")
                    ->orWhere('kode_alat', 'like', "%{$search}%");
            });
        }


        /*
         * 4. FILTER BERDASARKAN KATEGORI
         *
         * Jika pengguna memilih kategori tertentu, sistem hanya
         * menampilkan peminjaman yang memiliki alat dari kategori tersebut.
         */
        if (!empty($filters['kategori_id'])) {
            $kategoriId = $filters['kategori_id'];

            $query->whereHas('detailPeminjaman.alat', function ($q) use ($kategoriId) {
                $q->where('kategori_id', $kategoriId);
            });
        }


        /*
         * 5. FILTER BERDASARKAN TANGGAL PEMINJAMAN
         *
         * Sistem hanya menampilkan transaksi yang memiliki tanggal
         * peminjaman sesuai dengan tanggal yang dipilih pengguna.
         */
        if (!empty($filters['tanggal'])) {
            $query->whereDate('tanggal_pinjam', $filters['tanggal']);
        }


        /*
         * 6. FILTER BERDASARKAN STATUS
         *
         * Pengguna dapat melihat peminjaman berdasarkan status tertentu,
         * seperti Menunggu, Disetujui, Ditolak, atau Dikembalikan.
         *
         * Jika status yang dipilih adalah semua, filter status tidak diterapkan.
         */
        if (!empty($filters['status']) && $filters['status'] !== 'semua') {
            $query->where('status', $filters['status']);
        }


        /*
         * 7. MENGAMBIL DATA DENGAN PAGINATION
         *
         * latest() mengurutkan transaksi dari yang terbaru.
         * paginate(10) membatasi tampilan menjadi 10 transaksi per halaman.
         * withQueryString() mempertahankan filter ketika pengguna
         * berpindah ke halaman berikutnya.
         */
        $peminjamans = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();


        /*
         * 8. MEMERIKSA KETERLAMBATAN PENGEMBALIAN
         *
         * Setiap data peminjaman diperiksa untuk mengetahui apakah
         * tanggal rencana pengembalian sudah terlewati.
         *
         * Pemeriksaan hanya dilakukan pada peminjaman dengan status
         * Disetujui karena peminjaman tersebut masih berlangsung.
         */
        $peminjamans->getCollection()->transform(function ($peminjaman) {

            // Nilai awal keterlambatan adalah nol hari.
            $peminjaman->hari_terlambat = 0;

            if ($peminjaman->status === 'Disetujui') {

                // Mengubah tanggal rencana pengembalian menjadi objek tanggal.
                $tanggalKembali = Carbon::parse(
                    $peminjaman->tanggal_rencana_kembali
                )->startOfDay();

                // Memeriksa apakah tanggal pengembalian sudah melewati hari ini.
                if ($tanggalKembali->lt(today())) {

                    // Menghitung jumlah hari keterlambatan.
                    $peminjaman->hari_terlambat = (int) $tanggalKembali
                        ->diffInDays(today());
                }
            }

            // Mengembalikan data peminjaman yang sudah dilengkapi
            // informasi jumlah hari keterlambatan.
            return $peminjaman;
        });


        /*
         * 9. MENGAMBIL DATA KATEGORI
         *
         * Mengambil seluruh kategori dan mengurutkannya berdasarkan nama.
         * Data ini digunakan untuk mengisi pilihan kategori pada formulir filter.
         */
        $kategoris = Kategori::orderBy('nama_kategori')->get();


        // Mengirim data peminjaman dan kategori ke halaman riwayat pengguna.
        return view(
            'user.riwayat-peminjamans.index',
            compact('peminjamans', 'kategoris')
        );
    }


    /**
     * Menampilkan detail dari satu transaksi peminjaman.
     *
     * Sistem terlebih dahulu memastikan bahwa peminjaman tersebut
     * benar-benar milik pengguna yang sedang login.
     *
     * Selain menampilkan informasi peminjaman, sistem juga menghitung
     * sisa alat yang masih dapat diajukan untuk dikembalikan.
     *
     * @param Peminjaman $peminjaman Data peminjaman yang dipilih.
     * @return \Illuminate\View\View
     */
    public function show(Peminjaman $peminjaman)
    {
        // Memastikan pengguna hanya dapat mengakses peminjamannya sendiri.
        $this->authorizePeminjaman($peminjaman);

        // Mengambil daftar detail peminjaman beserta informasi alatnya.
        $peminjaman->load('detailPeminjaman.alat');

        // Menyediakan tempat untuk menyimpan sisa jumlah setiap alat.
        $sisaPerDetail = [];


        /*
         * MENGHITUNG SISA ALAT YANG BELUM DIKEMBALIKAN
         *
         * Perhitungan dilakukan untuk setiap jenis alat yang dipinjam.
         * Pengembalian dengan status Menunggu dan Disetujui ikut dihitung
         * agar pengguna tidak mengajukan jumlah pengembalian yang sama
         * secara berulang.
         */
        foreach ($peminjaman->detailPeminjaman as $detail) {

            // Menghitung jumlah alat yang sudah memiliki pengajuan
            // pengembalian berstatus Menunggu atau Disetujui.
            $sudahDikembalikan = DetailPengembalian::where(
                'detail_peminjaman_id',
                $detail->id
            )
                ->whereHas('pengembalian', function ($query) {
                    $query->whereIn('status', ['Menunggu', 'Disetujui']);
                })
                ->sum('jumlah_dikembalikan');


            // Menghitung sisa alat yang masih dapat dikembalikan.
            // max(0, ...) memastikan hasilnya tidak pernah negatif.
            $sisaPerDetail[$detail->id] = max(
                0,
                $detail->jumlah - $sudahDikembalikan
            );
        }


        // Menampilkan halaman detail peminjaman beserta jumlah sisa alat.
        return view(
            'user.riwayat-peminjamans.show',
            compact('peminjaman', 'sisaPerDetail')
        );
    }


    /**
     * Menampilkan formulir pengembalian alat.
     *
     * Sebelum formulir ditampilkan, sistem memastikan:
     * - Peminjaman merupakan milik pengguna yang sedang login.
     * - Status peminjaman adalah Disetujui.
     * - Masih terdapat alat yang belum diajukan pengembaliannya.
     *
     * @param Peminjaman $peminjaman Data peminjaman yang akan dikembalikan.
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function create(Peminjaman $peminjaman)
    {
        // Memastikan pengguna memiliki hak akses terhadap peminjaman ini.
        $this->authorizePeminjaman($peminjaman);


        /*
         * Memeriksa status peminjaman.
         *
         * Pengembalian hanya dapat diajukan jika peminjaman
         * sudah mendapatkan persetujuan dari petugas.
         */
        if ($peminjaman->status !== 'Disetujui') {
            return redirect()
                ->route('user.riwayat-peminjamans.show', $peminjaman->id)
                ->with('error', 'Peminjaman ini belum dapat dikembalikan.');
        }


        // Mengambil daftar alat yang terdapat dalam peminjaman.
        $peminjaman->load('detailPeminjaman.alat');

        // Menyimpan jumlah sisa setiap alat yang dapat dikembalikan.
        $sisaPerDetail = [];


        /*
         * MENGHITUNG JUMLAH ALAT YANG MASIH DAPAT DIKEMBALIKAN
         *
         * Pengembalian yang masih Menunggu atau sudah Disetujui
         * akan dihitung sebagai jumlah yang sudah diajukan.
         */
        foreach ($peminjaman->detailPeminjaman as $detail) {

            // Menghitung jumlah pengembalian yang masih diproses
            // atau sudah disetujui oleh petugas.
            $sudahDikembalikan = DetailPengembalian::where(
                'detail_peminjaman_id',
                $detail->id
            )
                ->whereHas('pengembalian', function ($query) {
                    $query->whereIn('status', ['Menunggu', 'Disetujui']);
                })
                ->sum('jumlah_dikembalikan');


            // Menghitung sisa jumlah alat yang belum diajukan pengembaliannya.
            $sisaPerDetail[$detail->id] = max(
                0,
                $detail->jumlah - $sudahDikembalikan
            );
        }


        /*
         * Memeriksa apakah masih ada alat yang dapat dikembalikan.
         *
         * Jika seluruh alat sudah diajukan untuk dikembalikan,
         * pengguna tidak perlu mengisi formulir pengembalian lagi.
         */
        if (array_sum($sisaPerDetail) < 1) {
            return redirect()
                ->route('user.riwayat-peminjamans.show', $peminjaman->id)
                ->with('error', 'Semua alat sudah dikembalikan.');
        }


        // Menampilkan formulir pengembalian beserta data peminjaman
        // dan jumlah maksimal alat yang masih dapat dikembalikan.
        return view(
            'user.riwayat-peminjamans.create',
            compact('peminjaman', 'sisaPerDetail')
        );
    }


    /**
     * Menyimpan pengajuan pengembalian alat ke dalam database.
     *
     * Pengguna dapat mengembalikan seluruh alat atau sebagian alat
     * yang dipinjam.
     *
     * Setiap alat yang dipilih wajib memiliki:
     * - Jumlah alat yang dikembalikan.
     * - Kondisi alat setelah digunakan.
     * - Foto sebagai bukti pengembalian.
     *
     * Pengajuan yang berhasil disimpan akan memiliki status Menunggu
     * sampai petugas memeriksa dan memberikan keputusan.
     *
     * @param Request $request Data formulir pengembalian.
     * @param Peminjaman $peminjaman Data peminjaman yang akan dikembalikan.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request, Peminjaman $peminjaman)
    {
        // Memastikan peminjaman benar-benar milik pengguna yang login.
        $this->authorizePeminjaman($peminjaman);


        /*
         * 1. VALIDASI DATA PENGEMBALIAN
         *
         * Memeriksa data formulir sebelum proses penyimpanan dilakukan.
         */
        $validated = $request->validate([
            // Catatan tambahan bersifat opsional.
            'catatan' => ['nullable', 'string', 'max:1000'],

            // Detail alat wajib dikirim dalam bentuk array.
            'details' => ['required', 'array'],

            // Jumlah alat harus berupa angka bulat dan minimal satu
            // jika pengguna mengisi jumlah pengembalian.
            'details.*.jumlah_dikembalikan' => [
                'nullable',
                'integer',
                'min:1',
            ],

            // Kondisi alat hanya boleh menggunakan pilihan yang tersedia.
            'details.*.kondisi_alat' => [
                'nullable',
                'in:Baik,Rusak,Perlu Perbaikan',
            ],

            // Foto bukti harus berupa gambar dengan format yang diizinkan.
            'details.*.gambar_bukti' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);


        // Mengambil seluruh detail alat yang dikirim melalui formulir.
        $detailsInput = $validated['details'];

        // Penanda untuk mengetahui apakah pengguna memilih alat.
        $adaDetailDipilih = false;


        /*
         * 2. MEMERIKSA KELENGKAPAN DATA SETIAP ALAT
         *
         * Jika pengguna mengisi jumlah pengembalian suatu alat,
         * kondisi alat dan foto bukti wajib disertakan.
         */
        foreach ($detailsInput as $detailInput) {

            // Memeriksa apakah pengguna mengisi jumlah pengembalian.
            if (!empty($detailInput['jumlah_dikembalikan'])) {
                $adaDetailDipilih = true;

                // Memastikan kondisi alat dan foto bukti sudah diisi.
                if (
                    empty($detailInput['kondisi_alat']) ||
                    empty($detailInput['gambar_bukti'])
                ) {
                    throw ValidationException::withMessages([
                        'details' => 'Kondisi alat dan foto bukti wajib diisi untuk setiap alat yang dikembalikan.',
                    ]);
                }
            }
        }


        // Pengguna wajib memilih minimal satu alat untuk dikembalikan.
        if (!$adaDetailDipilih) {
            throw ValidationException::withMessages([
                'details' => 'Pilih minimal satu alat yang ingin dikembalikan.',
            ]);
        }


        /*
         * 3. MENJALANKAN TRANSAKSI DATABASE
         *
         * Seluruh proses penyimpanan dilakukan dalam satu transaksi.
         * Jika terjadi kesalahan, perubahan data dalam transaksi
         * akan dibatalkan agar database tetap konsisten.
         */
        $uploadedFiles = [];

        try {
            DB::transaction(function () use (
                $peminjaman,
                $detailsInput,
                $validated,
                &$uploadedFiles
            ) {

            /*
             * Mengunci data peminjaman agar tidak diproses bersamaan
             * oleh transaksi lain selama pengajuan pengembalian berlangsung.
             */
            $peminjaman = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();


            /*
             * Memeriksa kembali kepemilikan dan status peminjaman.
             *
             * Pemeriksaan ulang dilakukan di dalam transaksi
             * untuk memastikan data masih memenuhi syarat.
             */
            if (
                $peminjaman->peminjam_id !== Auth::id() ||
                $peminjaman->status !== 'Disetujui'
            ) {
                throw ValidationException::withMessages([
                    'peminjaman' => 'Peminjaman tidak dapat diproses.',
                ]);
            }


            /*
             * Mengambil seluruh detail peminjaman dan menguncinya.
             *
             * orderBy('id') membuat urutan penguncian konsisten.
             * Data yang dikunci digunakan untuk memeriksa jumlah alat
             * yang benar-benar termasuk dalam peminjaman tersebut.
             */
            $detailPeminjamans = $peminjaman->detailPeminjaman()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();


            // Mengubah kumpulan detail menjadi data yang mudah dicari
            // berdasarkan ID detail peminjaman.
            $detailMap = $detailPeminjamans->keyBy('id');


            /*
             * 4. MEMBUAT DATA UTAMA PENGEMBALIAN
             *
             * Membuat catatan pengembalian baru.
             *
             * user_id berisi ID pengguna yang mengajukan pengembalian.
             * petugas_id masih kosong karena belum ada petugas yang memprosesnya.
             * tanggal_pengembalian menggunakan tanggal saat pengajuan dibuat.
             * status Menunggu berarti pengajuan belum diperiksa petugas.
             */
            $pengembalian = $peminjaman->pengembalians()->create([
                'user_id' => Auth::id(),
                'petugas_id' => null,
                'tanggal_pengembalian' => now()->toDateString(),
                'catatan' => $validated['catatan'] ?? null,
                'status' => 'Menunggu',
            ]);


            /*
             * 5. MENYIMPAN DETAIL ALAT YANG DIKEMBALIKAN
             *
             * Sistem memeriksa setiap alat yang dipilih pengguna.
             * Alat yang tidak diisi jumlah pengembaliannya akan dilewati.
             */
            foreach ($detailsInput as $detailId => $detailInput) {

                // Mengambil jumlah alat yang ingin dikembalikan.
                $jumlah = $detailInput['jumlah_dikembalikan'] ?? null;

                // Melewati alat yang tidak dipilih pengguna.
                if (!$jumlah) {
                    continue;
                }


                /*
                 * Memastikan ID detail alat benar-benar terdapat
                 * dalam peminjaman yang sedang diproses.
                 */
                $detailPeminjaman = $detailMap->get($detailId);

                if (!$detailPeminjaman) {
                    throw ValidationException::withMessages([
                        'details' => 'Data alat yang dikembalikan tidak valid.',
                    ]);
                }


                /*
                 * Menghitung jumlah alat yang sudah diajukan kembali
                 * dan masih Menunggu atau sudah Disetujui.
                 *
                 * Pengembalian yang Ditolak tidak ikut dihitung
                 * karena alat tersebut belum dianggap berhasil dikembalikan.
                 */
                $sudahDikembalikan = DetailPengembalian::where(
                    'detail_peminjaman_id',
                    $detailPeminjaman->id
                )
                    ->whereHas('pengembalian', function ($query) {
                        $query->whereIn('status', ['Menunggu', 'Disetujui']);
                    })
                    ->sum('jumlah_dikembalikan');


                // Menghitung sisa jumlah alat yang masih boleh dikembalikan.
                $sisa = $detailPeminjaman->jumlah - $sudahDikembalikan;


                /*
                 * Memastikan jumlah yang diajukan tidak melebihi
                 * sisa alat yang belum dikembalikan.
                 */
                if ($jumlah > $sisa) {
                    throw ValidationException::withMessages([
                        "details.{$detailId}.jumlah_dikembalikan" =>
                            "Jumlah pengembalian melebihi sisa alat yang belum dikembalikan ({$sisa}).",
                    ]);
                }


                /*
                 * 6. MENYIMPAN FOTO BUKTI PENGEMBALIAN
                 *
                 * Foto disimpan pada folder pengembalian/bukti
                 * menggunakan penyimpanan public.
                 *
                 * Path atau lokasi file hasil penyimpanan kemudian
                 * dicatat pada database.
                 */
                $file = $detailInput['gambar_bukti'];

                $path = $file->store(
                    'pengembalian/bukti',
                    'public'
                );
                $uploadedFiles[] = $path;


                /*
                 * 7. MENYIMPAN DETAIL PENGEMBALIAN
                 *
                 * Menyimpan informasi setiap alat yang dikembalikan,
                 * termasuk jumlah, kondisi, dan lokasi foto bukti.
                 */
                $pengembalian->detailPengembalian()->create([
                    'detail_peminjaman_id' => $detailPeminjaman->id,
                    'jumlah_dikembalikan' => $jumlah,
                    'kondisi_alat' => $detailInput['kondisi_alat'],
                    'gambar_bukti' => $path,
                ]);
            }


            /*
             * 8. MENCATAT AKTIVITAS PENGGUNA
             *
             * ActivityLogger menyimpan informasi bahwa pengguna
             * telah mengajukan pengembalian alat.
             *
             * Catatan aktivitas ini dapat digunakan sebagai riwayat
             * tindakan yang dilakukan pengguna di dalam sistem.
             */
            ActivityLogger::log(
                'Pengembalian Alat',
                'Pengguna mengembalikan alat pada peminjaman #' .
                    $peminjaman->id . '.',
                $peminjaman
            );
            });
        } catch (Throwable $e) {
            if (! empty($uploadedFiles)) {
                Storage::disk('public')->delete($uploadedFiles);
            }

            throw $e;
        }


        /*
         * 9. MENGARAHKAN PENGGUNA SETELAH PENGAJUAN BERHASIL
         *
         * Jika seluruh proses berhasil, pengguna diarahkan kembali
         * ke halaman riwayat peminjaman dan menerima pesan pemberitahuan.
         *
         * Pengembalian masih berstatus Menunggu sampai diperiksa petugas.
         */
        return redirect()
            ->route('user.riwayat-peminjamans.index')
            ->with('success', 'Pengembalian alat berhasil dicatat.');
    }


    /**
     * Memeriksa apakah peminjaman benar-benar milik pengguna yang login.
     *
     * Pemeriksaan ini digunakan untuk mencegah pengguna membuka,
     * melihat, atau mengubah data peminjaman milik pengguna lain.
     *
     * Jika ID pengguna pemilik peminjaman tidak sesuai dengan ID
     * pengguna yang sedang login, sistem akan menolak akses
     * dan menampilkan respons HTTP 403 (Forbidden).
     *
     * @param Peminjaman $peminjaman Data peminjaman yang diperiksa.
     * @return void
     */
    private function authorizePeminjaman(Peminjaman $peminjaman): void
    {
        // Membandingkan pemilik peminjaman dengan pengguna yang login.
        abort_if(
            $peminjaman->peminjam_id !== Auth::id(),
            403,
            'Anda tidak memiliki akses ke peminjaman ini.'
        );
    }
}
