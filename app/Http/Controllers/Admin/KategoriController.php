<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Kategori;
use App\Services\ActivityLogger;
use App\Services\ForceDeleteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KategoriController extends Controller
{
    /**
     * READ: Menampilkan daftar kategori.
     *
     * Fungsi ini digunakan untuk menampilkan seluruh kategori
     * alat yang tersimpan di dalam database.
     *
     * Admin dapat mencari kategori berdasarkan nama.
     * Data ditampilkan sebanyak 10 kategori dalam setiap halaman
     * agar daftar kategori lebih mudah dilihat.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $kategoris = Kategori::query()
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where('nama_kategori', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $kategoriIds = $kategoris->getCollection()->pluck('id');
        $alatCounts = Alat::selectRaw('kategori_id, COUNT(*) as total')
            ->whereIn('kategori_id', $kategoriIds)
            ->groupBy('kategori_id')
            ->pluck('total', 'kategori_id');

        $kategoris->getCollection()->transform(function ($kategori) use ($alatCounts) {
            $kategori->alat_count = (int) ($alatCounts[$kategori->id] ?? 0);
            return $kategori;
        });

        return view('admin.kategoris.index', compact('kategoris'));
    }


    /**
     * CREATE: Menampilkan formulir tambah kategori.
     *
     * Fungsi ini digunakan untuk membuka halaman formulir
     * yang nantinya diisi admin ketika ingin menambahkan
     * kategori alat baru.
     */
    public function create()
    {
        // Menampilkan halaman formulir tambah kategori.
        return view('admin.kategoris.create');
    }


    /**
     * STORE: Menyimpan kategori baru.
     *
     * Fungsi ini menerima data kategori yang dikirim dari formulir.
     * Sebelum disimpan ke database, data diperiksa terlebih dahulu
     * untuk memastikan nama dan deskripsi sesuai ketentuan.
     */
    public function store(Request $request)
    {
        // Memeriksa data yang dikirim dari formulir tambah kategori.
        $validated = $request->validate([

            // Nama kategori wajib diisi dan maksimal 255 karakter.
            'nama_kategori' => [
                'required',
                'string',
                'max:255',
            ],

            // Deskripsi boleh dikosongkan.
            // Jika diisi, data harus berupa teks.
            'deskripsi' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        // Menyimpan data kategori yang sudah berhasil divalidasi.
        $kategori = Kategori::create($validated);

        // Mencatat aktivitas penambahan kategori ke ActivityLog.
        ActivityLogger::log(
            'Tambah Kategori',
            'Admin menambahkan kategori dengan ID #' . $kategori->id .
            ', nama kategori: ' . $kategori->nama_kategori . '.',
            $kategori
        );

        // Kembali ke halaman daftar kategori dan menampilkan pesan berhasil.
        return redirect()
            ->route('admin.kategoris.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }


    /**
     * EDIT: Menampilkan formulir edit kategori.
     *
     * Fungsi ini digunakan untuk menampilkan data kategori
     * yang ingin diubah oleh admin.
     *
     * Data kategori dicari berdasarkan ID yang terdapat pada URL,
     * sehingga formulir dapat menampilkan informasi kategori
     * yang sebelumnya sudah tersimpan.
     */
    public function edit(Kategori $kategori)
    {
        // Menampilkan formulir edit dengan membawa data kategori.
        return view('admin.kategoris.edit', compact('kategori'));
    }


    /**
     * UPDATE: Memperbarui data kategori.
     *
     * Fungsi ini menerima perubahan nama atau deskripsi kategori
     * dari formulir edit.
     *
     * Sebelum diperbarui, data diperiksa terlebih dahulu
     * agar sesuai dengan aturan yang telah ditentukan.
     */
    public function update(Request $request, Kategori $kategori)
    {
        // Memvalidasi data yang dikirim dari formulir edit.
        $validated = $request->validate([

            // Nama kategori wajib diisi dan maksimal 255 karakter.
            'nama_kategori' => [
                'required',
                'string',
                'max:255',
            ],

            // Deskripsi boleh dikosongkan atau diisi dengan teks.
            'deskripsi' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        // Memperbarui data kategori dengan informasi terbaru.
        $kategori->update($validated);

        // Mencatat aktivitas perubahan kategori ke ActivityLog.
        ActivityLogger::log(
            'Ubah Kategori',
            'Admin memperbarui kategori dengan ID #' . $kategori->id .
            ', nama kategori terbaru: ' . $kategori->nama_kategori . '.',
            $kategori
        );

        // Kembali ke halaman daftar kategori dan menampilkan pesan berhasil.
        return redirect()
            ->route('admin.kategoris.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }


    /**
     * DELETE: Menghapus kategori.
     *
     * Fungsi ini digunakan untuk menghapus kategori dari database.
     *
     * Sebelum dihapus, sistem memeriksa apakah kategori tersebut
     * masih digunakan oleh data alat.
     *
     * Jika masih digunakan, penghapusan dibatalkan agar hubungan
     * antara kategori dan data alat tidak terganggu.
     */
    public function destroy(Kategori $kategori)
    {
        $jumlahAlat = DB::table('alats')
            ->where('kategori_id', $kategori->id)
            ->count();

        if ($jumlahAlat > 0) {
            return redirect()
                ->route('admin.kategoris.index')
                ->with(
                    'error',
                    "Kategori tidak dapat dihapus karena masih digunakan oleh {$jumlahAlat} alat. Gunakan \"Hapus Paksa\" jika Anda ingin menghapus kategori beserta seluruh alat dan riwayat transaksi terkait."
                );
        }

        $idKategori = $kategori->id;
        $namaKategori = $kategori->nama_kategori;

        ActivityLogger::log(
            'Hapus Kategori',
            'Admin menghapus kategori dengan ID #' . $idKategori .
            ', nama kategori: ' . $namaKategori . '.',
            $kategori
        );

        $kategori->delete();

        return redirect()
            ->route('admin.kategoris.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    /**
     * Mengambil dampak penghapusan paksa kategori.
     */
    public function deleteImpact(Kategori $kategori)
    {
        $impact = ForceDeleteService::kategoriImpact($kategori);

        return response()->json([
            'id' => $kategori->id,
            'nama_kategori' => $kategori->nama_kategori,
            'impact' => $impact,
        ]);
    }

    /**
     * Menghapus paksa kategori beserta alat dan transaksi turunannya.
     */
    public function forceDestroy(Kategori $kategori)
    {
        try {
            $impact = ForceDeleteService::forceDeleteKategori($kategori);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Kategori tidak dapat dihapus paksa.';
            return back()->with('error', $message);
        }

        return redirect()
            ->route('admin.kategoris.index')
            ->with('success', 'Kategori berhasil dihapus paksa. Data terkait yang ikut dihapus: ' .
                $impact['alat_count'] . ' alat, ' .
                $impact['peminjaman_count'] . ' peminjaman, ' .
                $impact['pengembalian_count'] . ' pengembalian, ' .
                $impact['detail_peminjaman_count'] . ' detail peminjaman, ' .
                $impact['detail_pengembalian_count'] . ' detail pengembalian.');
    }
}
