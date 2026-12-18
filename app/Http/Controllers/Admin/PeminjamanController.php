<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;
use App\Services\ActivityLogger;

class PeminjamanController extends Controller
{
    /**
     * READ: Menampilkan daftar peminjaman.
     *
     * Fungsi ini digunakan admin untuk melihat seluruh transaksi
     * peminjaman alat yang tercatat di dalam sistem.
     *
     * Informasi yang ditampilkan meliputi:
     * - Nama pengguna yang melakukan peminjaman.
     * - Pegawai yang menyetujui peminjaman.
     * - Daftar alat yang dipinjam.
     * - Status transaksi peminjaman.
     *
     * Admin juga dapat mencari peminjaman berdasarkan nama atau email
     * pengguna serta menyaring data berdasarkan status peminjaman.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:Menunggu,Disetujui,Ditolak,Dikembalikan'],
        ]);

        // Mengambil data peminjaman beserta informasi pengguna,
        // pegawai yang menyetujui, dan daftar alat yang dipinjam.
        $peminjamans = Peminjaman::with([
                'peminjam',
                'penyetuju',
                'detailPeminjaman.alat'
            ])

            // Mencari transaksi berdasarkan nama atau email peminjam.
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->whereHas('peminjam', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })

            // Menyaring data berdasarkan status peminjaman.
            ->when($validated['status'] ?? null, function ($query, $status) {
                $query->where('status', $status);
            })

            // Mengurutkan transaksi berdasarkan waktu terbaru.
            ->latest()

            // Menampilkan 10 transaksi dalam setiap halaman.
            ->paginate(10)

            // Mempertahankan filter saat berpindah halaman.
            ->withQueryString();

        return view('admin.peminjamans.index', compact('peminjamans'));
    }


    /**
     * CREATE: Menampilkan formulir tambah peminjaman.
     */
    public function create()
    {
        // Mengambil pengguna dengan role user.
        $peminjams = User::where('role', 'user')
            ->orderBy('name')
            ->get();

        // Mengambil data alat beserta kategorinya.
        $alats = Alat::with('kategori')
            ->orderBy('nama_alat')
            ->get();

        return view('admin.peminjamans.create', compact('peminjams', 'alats'));
    }


    /**
     * PERIKSA STOK: Memeriksa ketersediaan alat.
     */
    private function periksaStok(array $details): void
    {
        // Mengambil seluruh ID alat yang dipilih.
        $alatIds = collect($details)
            ->pluck('alat_id')
            ->unique()
            ->sort()
            ->values();

        // Mengambil dan mengunci data alat selama transaksi.
        $alats = Alat::whereIn('id', $alatIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        // Memeriksa setiap alat yang dimasukkan.
        foreach ($details as $index => $detail) {

            $alat = $alats->get($detail['alat_id']);

            // Memastikan alat ditemukan.
            if (!$alat) {
                throw ValidationException::withMessages([
                    "details.$index.alat_id" => 'Alat tidak ditemukan.',
                ]);
            }

            // Memastikan stok masih tersedia.
            if ((int) $alat->stok <= 0) {
                throw ValidationException::withMessages([
                    "details.$index.alat_id" =>
                        "Maaf, {$alat->nama_alat} sedang habis dan tidak dapat dipinjam.",
                ]);
            }

            // Memastikan jumlah peminjaman tidak melebihi stok.
            if ((int) $detail['jumlah'] > (int) $alat->stok) {
                throw ValidationException::withMessages([
                    "details.$index.jumlah" =>
                        "Jumlah {$alat->nama_alat} melebihi stok tersedia. Stok saat ini: {$alat->stok}.",
                ]);
            }
        }
    }


    /**
     * STORE: Menyimpan transaksi peminjaman baru.
     */
    public function store(Request $request)
    {
        // Memvalidasi data formulir.
        $validated = $request->validate([

            'peminjam_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', 'user'),
            ],

            'tanggal_pinjam' => ['required', 'date'],

            'tanggal_rencana_kembali' => [
                'required',
                'date',
                'after_or_equal:tanggal_pinjam',
            ],

            'keterangan' => ['nullable', 'string', 'max:1000'],

            'details' => ['required', 'array', 'min:1'],

            'details.*.alat_id' => [
                'required',
                'distinct',
                'exists:alats,id',
            ],

            'details.*.jumlah' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],
        ]);

        // Menjalankan proses penyimpanan dalam transaksi database.
        $peminjaman = DB::transaction(function () use ($validated) {

            // Memeriksa ketersediaan stok alat.
            $this->periksaStok($validated['details']);

            // Membuat data utama peminjaman.
            $peminjaman = Peminjaman::create([
                'peminjam_id' => $validated['peminjam_id'],
                'disetujui_oleh' => null,
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'tanggal_rencana_kembali' => $validated['tanggal_rencana_kembali'],
                'status' => 'Menunggu',
                'keterangan' => $validated['keterangan'] ?? null,
            ]);

            // Menyimpan detail alat dan mengurangi stok.
            foreach ($validated['details'] as $detail) {

                $peminjaman->detailPeminjaman()->create([
                    'alat_id' => $detail['alat_id'],
                    'jumlah' => $detail['jumlah'],
                ]);

                Alat::whereKey($detail['alat_id'])
                    ->decrement('stok', $detail['jumlah']);
            }

            return $peminjaman;
        });

        // Mengambil identitas pengguna yang melakukan peminjaman.
        $peminjaman->load('peminjam');

        $namaPeminjam = $peminjaman->peminjam?->name ?? 'Tidak diketahui';
        $idPeminjam = $peminjaman->peminjam?->id ?? '-';

        // Mencatat aktivitas penambahan peminjaman beserta identitas peminjam.
        ActivityLogger::log(
            'Tambah Peminjaman',
            'Admin menambahkan peminjaman dengan ID #' . $peminjaman->id .
            ' untuk peminjam ' . $namaPeminjam .
            ' (ID Pengguna #' . $idPeminjam . ').',
            $peminjaman
        );

        return redirect()
            ->route('admin.peminjamans.index')
            ->with('success', 'Data peminjaman berhasil ditambahkan dan stok alat otomatis dikurangi.');
    }


    /**
     * SHOW: Mengarahkan halaman detail ke halaman edit.
     */
    public function show(Peminjaman $peminjaman)
    {
        return redirect()->route('admin.peminjamans.edit', $peminjaman);
    }


    /**
     * EDIT: Menampilkan formulir perubahan peminjaman.
     */
    public function edit(Peminjaman $peminjaman)
    {
        // Hanya peminjaman berstatus Menunggu yang dapat diedit.
        if ($peminjaman->status !== 'Menunggu') {
            return redirect()
                ->route('admin.peminjamans.index')
                ->with('error', 'Hanya peminjaman berstatus Menunggu yang dapat diubah.');
        }

        // Mengambil detail peminjaman beserta informasi alatnya.
        $peminjaman->load('detailPeminjaman.alat');

        // Mengambil daftar pengguna dengan role user.
        $peminjams = User::where('role', 'user')
            ->orderBy('name')
            ->get();

        // Mengambil daftar alat beserta kategorinya.
        $alats = Alat::with('kategori')
            ->orderBy('nama_alat')
            ->get();

        return view(
            'admin.peminjamans.edit',
            compact('peminjaman', 'peminjams', 'alats')
        );
    }


    /**
     * UPDATE: Memperbarui data peminjaman.
     */
    public function update(Request $request, Peminjaman $peminjaman)
    {
        // Memvalidasi data yang dikirim dari formulir.
        $validated = $request->validate([

            'peminjam_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', 'user'),
            ],

            'tanggal_pinjam' => ['required', 'date'],

            'tanggal_rencana_kembali' => [
                'required',
                'date',
                'after_or_equal:tanggal_pinjam',
            ],

            'keterangan' => ['nullable', 'string', 'max:1000'],

            'details' => ['required', 'array', 'min:1'],

            'details.*.alat_id' => [
                'required',
                'distinct',
                'exists:alats,id',
            ],

            'details.*.jumlah' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],
        ]);

        // Menjalankan proses perubahan dalam transaksi database.
        $peminjaman = DB::transaction(function () use ($validated, $peminjaman) {

            // Mengambil dan mengunci data peminjaman.
            $lockedPeminjaman = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Memastikan status masih Menunggu.
            if ($lockedPeminjaman->status !== 'Menunggu') {
                abort(403, 'Peminjaman sudah diproses dan tidak dapat diubah.');
            }

            // Mengambil detail alat dari peminjaman sebelumnya.
            $detailLama = DB::table('detail_peminjamans')
                ->where('peminjaman_id', $lockedPeminjaman->id)
                ->lockForUpdate()
                ->get();

            // Mengelompokkan jumlah alat lama.
            $jumlahLama = $detailLama
                ->groupBy('alat_id')
                ->map(fn ($items) => $items->sum('jumlah'));

            // Mengelompokkan jumlah alat baru.
            $jumlahBaru = collect($validated['details'])
                ->groupBy('alat_id')
                ->map(fn ($items) => $items->sum('jumlah'));

            // Menggabungkan ID alat lama dan baru.
            $alatIds = $detailLama->pluck('alat_id')
                ->merge($jumlahBaru->keys())
                ->unique()
                ->sort()
                ->values();

            // Memeriksa dan menyesuaikan stok setiap alat.
            foreach ($alatIds as $alatId) {

                $alat = Alat::whereKey($alatId)
                    ->lockForUpdate()
                    ->first();

                if (!$alat) {
                    throw ValidationException::withMessages([
                        'details' => 'Data alat tidak ditemukan.',
                    ]);
                }

                $stokLama = (int) $jumlahLama->get($alatId, 0);
                $stokBaru = (int) $jumlahBaru->get($alatId, 0);

                // Menghitung stok tersedia dengan mengembalikan
                // jumlah stok yang sebelumnya digunakan transaksi ini.
                $stokTersedia = (int) $alat->stok + $stokLama;

                // Memastikan stok mencukupi untuk jumlah baru.
                if ($stokBaru > $stokTersedia) {
                    throw ValidationException::withMessages([
                        'details' => "Stok {$alat->nama_alat} tidak mencukupi. Stok tersedia: {$stokTersedia}.",
                    ]);
                }

                // Menyimpan jumlah stok setelah perubahan.
                $alat->stok = $stokTersedia - $stokBaru;
                $alat->save();
            }

            // Memperbarui informasi utama peminjaman.
            $lockedPeminjaman->update([
                'peminjam_id' => $validated['peminjam_id'],
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'tanggal_rencana_kembali' => $validated['tanggal_rencana_kembali'],
                'keterangan' => $validated['keterangan'] ?? null,
            ]);

            // Menghapus detail alat lama.
            $lockedPeminjaman->detailPeminjaman()->delete();

            // Menyimpan detail alat yang baru.
            foreach ($validated['details'] as $detail) {
                $lockedPeminjaman->detailPeminjaman()->create([
                    'alat_id' => $detail['alat_id'],
                    'jumlah' => $detail['jumlah'],
                ]);
            }

            return $lockedPeminjaman;
        });

        // Mengambil identitas peminjam setelah perubahan disimpan.
        $peminjaman->load('peminjam');

        $namaPeminjam = $peminjaman->peminjam?->name ?? 'Tidak diketahui';
        $idPeminjam = $peminjaman->peminjam?->id ?? '-';

        // Mencatat aktivitas perubahan beserta identitas peminjam.
        ActivityLogger::log(
            'Ubah Peminjaman',
            'Admin memperbarui data peminjaman dengan ID #' . $peminjaman->id .
            ' milik peminjam ' . $namaPeminjam .
            ' (ID Pengguna #' . $idPeminjam . ').',
            $peminjaman
        );

        return redirect()
            ->route('admin.peminjamans.index')
            ->with('success', 'Data peminjaman berhasil diperbarui dan stok berhasil disesuaikan.');
    }


    /**
     * DELETE: Menghapus transaksi peminjaman.
     */
    public function destroy(Peminjaman $peminjaman)
    {
        // Menjalankan proses penghapusan dalam transaksi database.
        $gambarBukti = DB::transaction(function () use ($peminjaman) {

            // Mengambil dan mengunci data peminjaman.
            $lockedPeminjaman = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Mengambil detail alat dari transaksi peminjaman.
            $details = DB::table('detail_peminjamans')
                ->where('peminjaman_id', $lockedPeminjaman->id)
                ->orderBy('alat_id')
                ->lockForUpdate()
                ->get();

            // Mengambil seluruh ID detail peminjaman.
            $detailIds = $details->pluck('id');

            // Mengambil detail pengembalian yang berhubungan.
            $detailPengembalians = DB::table('detail_pengembalians')
                ->whereIn('detail_peminjaman_id', $detailIds)
                ->lockForUpdate()
                ->get();

            // Mengumpulkan lokasi gambar bukti pengembalian.
            $gambarBukti = $detailPengembalians
                ->pluck('gambar_bukti')
                ->filter()
                ->values()
                ->all();

            // Mengembalikan stok jika status Menunggu atau Disetujui.
            if (in_array($lockedPeminjaman->status, [
                'Menunggu',
                'Disetujui',
            ])) {

                // Mengambil ID seluruh alat yang terlibat.
                $alatIds = $details->pluck('alat_id')
                    ->unique()
                    ->sort()
                    ->values();

                // Mengambil dan mengunci data alat.
                $alats = Alat::whereIn('id', $alatIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($details as $detail) {

                    // Menghitung jumlah alat yang sudah dikembalikan.
                    $jumlahSudahKembali = $detailPengembalians
                        ->where('detail_peminjaman_id', $detail->id)
                        ->sum('jumlah_dikembalikan');

                    // Menghitung jumlah alat yang belum dikembalikan.
                    $jumlahBelumKembali =
                        (int) $detail->jumlah - (int) $jumlahSudahKembali;

                    if ($jumlahBelumKembali < 0) {
                        throw ValidationException::withMessages([
                            'peminjaman' => 'Jumlah pengembalian melebihi jumlah peminjaman.',
                        ]);
                    }

                    $alat = $alats->get($detail->alat_id);

                    if (!$alat) {
                        throw ValidationException::withMessages([
                            'peminjaman' => 'Data alat tidak ditemukan.',
                        ]);
                    }

                    // Mengembalikan stok alat yang belum kembali.
                    if ($jumlahBelumKembali > 0) {
                        DB::table('alats')
                            ->where('id', $alat->id)
                            ->increment('stok', $jumlahBelumKembali);
                    }
                }
            }

            // Mengambil identitas peminjam sebelum data dihapus.
            $lockedPeminjaman->load('peminjam');

            $namaPeminjam = $lockedPeminjaman->peminjam?->name ?? 'Tidak diketahui';
            $idPeminjam = $lockedPeminjaman->peminjam?->id ?? '-';

            // Mencatat aktivitas penghapusan beserta identitas peminjam.
            ActivityLogger::log(
                'Hapus Peminjaman',
                'Admin menghapus peminjaman dengan ID #' . $lockedPeminjaman->id .
                ' milik peminjam ' . $namaPeminjam .
                ' (ID Pengguna #' . $idPeminjam . ').',
                $lockedPeminjaman
            );

            // Menghapus detail pengembalian terlebih dahulu.
            DB::table('detail_pengembalians')
                ->whereIn('detail_peminjaman_id', $detailIds)
                ->delete();

            // Menghapus data utama pengembalian.
            DB::table('pengembalians')
                ->where('peminjaman_id', $lockedPeminjaman->id)
                ->delete();

            // Menghapus detail alat yang dipinjam.
            DB::table('detail_peminjamans')
                ->where('peminjaman_id', $lockedPeminjaman->id)
                ->delete();

            // Menghapus data utama peminjaman.
            $lockedPeminjaman->delete();

            return $gambarBukti;
        });

        // Menghapus file gambar bukti setelah transaksi database berhasil.
        foreach ($gambarBukti as $gambar) {
            Storage::disk('public')->delete($gambar);
        }

        return redirect()
            ->route('admin.peminjamans.index')
            ->with('success', 'Data peminjaman beserta riwayat pengembaliannya berhasil dihapus.');
    }
}
