<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Kategori;
use Illuminate\Http\Request;

class AlatController extends Controller
{
    /**
     * Menampilkan daftar alat yang tersedia di dalam sistem.
     *
     * Pengguna dapat:
     * - Melihat daftar alat beserta kategorinya.
     * - Mencari alat berdasarkan nama alat.
     * - Mencari alat berdasarkan kode alat.
     * - Mencari alat berdasarkan nama kategori.
     * - Memfilter alat berdasarkan kategori tertentu.
     *
     * Data alat ditampilkan sebanyak 12 data pada setiap halaman.
     *
     * @param Request $request Data pencarian dan filter dari halaman.
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        /*
         * Memeriksa data yang dikirim melalui formulir pencarian.
         *
         * search digunakan untuk mencari nama, kode, atau kategori alat.
         * kategori_id digunakan untuk menyaring alat berdasarkan kategori.
         *
         * Validasi memastikan data yang diterima sesuai dengan ketentuan.
         */
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategoris,id'],
        ]);


        /*
         * Mengambil seluruh data kategori dari database.
         *
         * orderBy() mengurutkan kategori berdasarkan nama secara alfabetis,
         * sehingga kategori lebih mudah ditemukan pada pilihan filter.
         */
        $kategoris = Kategori::orderBy('nama_kategori')->get();


        /*
         * Mengambil daftar alat beserta informasi kategorinya.
         *
         * with('kategori') digunakan untuk mengambil data kategori
         * yang berhubungan dengan setiap alat.
         */
        $alats = Alat::with('kategori')

            /*
             * PENCARIAN ALAT
             *
             * Bagian ini hanya dijalankan jika pengguna mengisi
             * kolom pencarian.
             */
            ->when($validated['search'] ?? null, function ($query, $search) {

                // Mengelompokkan beberapa kondisi pencarian.
                $query->where(function ($q) use ($search) {

                    // Mencari berdasarkan nama alat.
                    $q->where('nama_alat', 'like', "%{$search}%")

                        // Mencari berdasarkan kode alat.
                        ->orWhere('kode_alat', 'like', "%{$search}%")

                        // Mencari berdasarkan nama kategori alat.
                        ->orWhereHas('kategori', function ($kategori) use ($search) {
                            $kategori->where('nama_kategori', 'like', "%{$search}%");
                        });
                });
            })

            /*
             * FILTER KATEGORI
             *
             * Jika pengguna memilih kategori tertentu,
             * sistem hanya menampilkan alat dari kategori tersebut.
             */
            ->when($validated['kategori_id'] ?? null, function ($query, $kategoriId) {
                $query->where('kategori_id', $kategoriId);
            })

            // Mengurutkan daftar alat dari data yang terbaru.
            ->latest()

            // Menampilkan maksimal 12 alat pada setiap halaman.
            ->paginate(12)

            // Mempertahankan kata pencarian dan filter kategori
            // ketika pengguna berpindah ke halaman berikutnya.
            ->withQueryString();


        /*
         * Mengirim data alat dan kategori ke halaman daftar alat.
         *
         * $alats berisi daftar alat yang sudah dicari atau difilter.
         * $kategoris berisi seluruh kategori untuk pilihan filter.
         */
        return view('user.alats.index', compact('alats', 'kategoris'));
    }


    /**
     * Menampilkan informasi lengkap dari satu alat yang dipilih.
     *
     * Sistem mengambil data alat berdasarkan ID yang terdapat
     * pada alamat halaman, kemudian memuat informasi kategorinya.
     *
     * @param Alat $alat Data alat yang akan ditampilkan.
     * @return \Illuminate\View\View
     */
    public function show(Alat $alat)
    {
        // Mengambil informasi kategori yang berhubungan dengan alat.
        $alat->load('kategori');

        // Mengirim data alat ke halaman detail.
        return view('user.alats.show', compact('alat'));
    }
}
