<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Services\ActivityLogger;

class AlatController extends Controller
{
    /**
     * READ: Menampilkan daftar alat.
     *
     * Fungsi ini digunakan untuk menampilkan seluruh data alat
     * yang tersimpan di database.
     *
     * Admin dapat mencari alat berdasarkan nama, kode, atau deskripsi.
     * Admin juga dapat menyaring data berdasarkan kategori tertentu.
     * Data ditampilkan sebanyak 10 alat dalam setiap halaman.
     */
    public function index(Request $request)
    {
        // Mengambil data alat sekaligus kategori yang dimiliki setiap alat.
        $alats = Alat::with('kategori')

            // Memeriksa apakah admin memasukkan kata kunci pencarian.
            ->when($request->search, function ($query, $search) {

                // Mencari alat berdasarkan nama, kode, atau deskripsi.
                $query->where(function ($q) use ($search) {
                    $q->where('nama_alat', 'like', "%{$search}%")
                        ->orWhere('kode_alat', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })

            // Menampilkan alat berdasarkan kategori yang dipilih admin.
            ->when($request->kategori_id, function ($query, $kategoriId) {
                $query->where('kategori_id', $kategoriId);
            })

            // Mengurutkan data berdasarkan waktu terbaru.
            ->latest()

            // Membatasi tampilan menjadi 10 data dalam setiap halaman.
            ->paginate(10)

            // Mempertahankan pencarian dan filter ketika berpindah halaman.
            ->withQueryString();

        // Mengambil seluruh kategori dan mengurutkannya berdasarkan nama.
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('admin.alats.index', compact('alats', 'kategoris'));
    }


    /**
     * CREATE: Menampilkan formulir tambah alat.
     */
    public function create()
    {
        // Mengambil daftar kategori untuk pilihan pada formulir.
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('admin.alats.create', compact('kategoris'));
    }


    /**
     * STORE: Menyimpan data alat baru.
     */
    public function store(Request $request)
    {
        // Memvalidasi data yang dikirim dari formulir.
        $validated = $request->validate([

            'kategori_id' => [
                'required',
                'integer',
                'exists:kategoris,id',
            ],

            'nama_alat' => [
                'required',
                'string',
                'max:255',
            ],

            'deskripsi' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'kode_alat' => [
                'required',
                'string',
                'max:255',
                'unique:alats,kode_alat',
            ],

            'gambar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],

            'stok' => [
                'required',
                'integer',
                'min:0',
            ],

            'kondisi' => [
                'required',
                Rule::in(['Baik', 'Rusak', 'Perlu Perbaikan']),
            ],
        ]);

        // Memeriksa apakah admin mengunggah gambar.
        if ($request->hasFile('gambar')) {

            // Menyimpan gambar ke folder alat pada penyimpanan publik.
            $validated['gambar'] = $request->file('gambar')
                ->store('alat', 'public');
        }

        // Menyimpan data alat dan mengambil hasilnya.
        $alat = Alat::create($validated);

        // Mencatat aktivitas penambahan alat.
        ActivityLogger::log(
            'Tambah Alat',
            'Admin menambahkan alat dengan ID #' . $alat->id .
            ', nama alat: ' . $alat->nama_alat .
            ', kode alat: ' . $alat->kode_alat . '.',
            $alat
        );

        return redirect()
            ->route('admin.alats.index')
            ->with('success', 'Data alat berhasil ditambahkan.');
    }


    /**
     * EDIT: Menampilkan formulir edit alat.
     */
    public function edit(Alat $alat)
    {
        // Mengambil seluruh kategori untuk pilihan pada formulir edit.
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('admin.alats.edit', compact('alat', 'kategoris'));
    }


    /**
     * UPDATE: Memperbarui data alat.
     */
    public function update(Request $request, Alat $alat)
    {
        // Memvalidasi data yang dikirim dari formulir edit.
        $validated = $request->validate([

            'kategori_id' => [
                'required',
                'integer',
                'exists:kategoris,id',
            ],

            'nama_alat' => [
                'required',
                'string',
                'max:255',
            ],

            'deskripsi' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'kode_alat' => [
                'required',
                'string',
                'max:255',
                Rule::unique('alats', 'kode_alat')->ignore($alat->id),
            ],

            'gambar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],

            'stok' => [
                'required',
                'integer',
                'min:0',
            ],

            'kondisi' => [
                'required',
                Rule::in(['Baik', 'Rusak', 'Perlu Perbaikan']),
            ],
        ]);

        // Memeriksa apakah admin mengunggah gambar pengganti.
        if ($request->hasFile('gambar')) {

            // Mengambil lokasi gambar lama.
            $gambarLama = $alat->gambar;

            // Menyimpan gambar baru.
            $validated['gambar'] = $request->file('gambar')
                ->store('alat', 'public');

            // Memperbarui data alat.
            $alat->update($validated);

            // Menghapus gambar lama setelah data diperbarui.
            if ($gambarLama) {
                Storage::disk('public')->delete($gambarLama);
            }

        } else {

            // Jika tidak ada gambar baru, gambar lama tetap digunakan.
            unset($validated['gambar']);

            $alat->update($validated);
        }

        // Mencatat aktivitas perubahan data alat.
        ActivityLogger::log(
            'Ubah Alat',
            'Admin memperbarui data alat dengan ID #' . $alat->id .
            ', nama alat: ' . $alat->nama_alat .
            ', kode alat: ' . $alat->kode_alat . '.',
            $alat
        );

        return redirect()
            ->route('admin.alats.index')
            ->with('success', 'Data alat berhasil diperbarui.');
    }


    /**
     * DELETE: Menghapus data alat.
     *
     * Alat yang sudah memiliki riwayat peminjaman tidak boleh dihapus
     * agar hubungan data transaksi tetap terjaga.
     */
    public function destroy(Alat $alat)
    {
        // Memeriksa apakah alat pernah digunakan dalam transaksi peminjaman.
        if ($alat->detailPeminjamans()->exists()) {

            // Membatalkan penghapusan jika riwayat peminjaman ditemukan.
            return redirect()
                ->route('admin.alats.index')
                ->with(
                    'error',
                    'Alat tidak dapat dihapus karena sudah memiliki riwayat peminjaman.'
                );
        }

        // Mengambil informasi alat sebelum data dihapus.
        $idAlat = $alat->id;
        $namaAlat = $alat->nama_alat;
        $kodeAlat = $alat->kode_alat;
        $gambar = $alat->gambar;

        // Menghapus data alat dari database.
        $alat->delete();

        // Menghapus gambar dari penyimpanan jika tersedia.
        if ($gambar) {
            Storage::disk('public')->delete($gambar);
        }

        // Mencatat aktivitas setelah penghapusan berhasil.
        ActivityLogger::log(
            'Hapus Alat',
            'Admin menghapus alat dengan ID #' . $idAlat .
            ', nama alat: ' . $namaAlat .
            ', kode alat: ' . $kodeAlat . '.'
        );

        return redirect()
            ->route('admin.alats.index')
            ->with('success', 'Data alat berhasil dihapus.');
    }
}
