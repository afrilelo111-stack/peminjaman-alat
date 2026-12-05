<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        // Mengambil data kategori dari database.
        $kategoris = Kategori::query()

            // Memeriksa apakah admin memasukkan kata kunci pencarian.
            ->when($request->search, function ($query, $search) {

                // Mencari kategori berdasarkan nama kategori.
                // LIKE digunakan agar pencarian dapat mencocokkan
                // sebagian kata, bukan hanya nama yang sama persis.
                $query->where('nama_kategori', 'like', "%{$search}%");
            })

            // Mengurutkan kategori berdasarkan data terbaru.
            ->latest()

            // Membatasi jumlah data menjadi 10 kategori per halaman.
            ->paginate(10)

            // Mempertahankan kata kunci pencarian ketika berpindah halaman.
            ->withQueryString();

        // Mengirim daftar kategori ke halaman daftar kategori admin.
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
        // Menghitung jumlah alat yang menggunakan kategori ini.
        // Pemeriksaan dilakukan pada tabel alats berdasarkan kategori_id.
        $jumlahAlat = DB::table('alats')
            ->where('kategori_id', $kategori->id)
            ->count();

        // Jika masih ada alat yang menggunakan kategori tersebut,
        // sistem membatalkan proses penghapusan.
        if ($jumlahAlat > 0) {

            // Kembali ke halaman daftar kategori dengan pesan kesalahan.
            return redirect()
                ->route('admin.kategoris.index')
                ->with(
                    'error',
                    "Kategori tidak dapat dihapus karena masih digunakan oleh {$jumlahAlat} alat."
                );
        }

        // Mencatat informasi kategori sebelum data dihapus.
        $idKategori = $kategori->id;
        $namaKategori = $kategori->nama_kategori;

        // Mencatat aktivitas penghapusan kategori ke ActivityLog.
        ActivityLogger::log(
            'Hapus Kategori',
            'Admin menghapus kategori dengan ID #' . $idKategori .
            ', nama kategori: ' . $namaKategori . '.',
            $kategori
        );

        // Jika tidak ada alat yang menggunakan kategori tersebut,
        // data kategori dapat dihapus dari database.
        $kategori->delete();

        // Kembali ke halaman daftar kategori dan menampilkan pesan berhasil.
        return redirect()
            ->route('admin.kategoris.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }
}
