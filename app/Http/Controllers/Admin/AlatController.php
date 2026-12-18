<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Kategori;
use App\Services\ActivityLogger;
use App\Services\ForceDeleteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategoris,id'],
        ]);

        $alats = Alat::with('kategori')
            ->withCount('detailPeminjamans')
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_alat', 'like', "%{$search}%")
                        ->orWhere('kode_alat', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->when($validated['kategori_id'] ?? null, function ($query, $kategoriId) {
                $query->where('kategori_id', $kategoriId);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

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
            $gambarBaru = $request->file('gambar')
                ->store('alat', 'public');
            $validated['gambar'] = $gambarBaru;

            try {
                // Memperbarui data alat.
                $alat->update($validated);
            } catch (\Throwable $e) {
                // Hapus gambar baru agar tidak tertinggal jika update gagal.
                Storage::disk('public')->delete($gambarBaru);

                throw $e;
            }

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
        if ($alat->detailPeminjamans()->exists()) {
            return redirect()
                ->route('admin.alats.index')
                ->with(
                    'error',
                    'Alat tidak dapat dihapus karena sudah memiliki riwayat peminjaman. Gunakan "Hapus Paksa" jika Anda ingin menghapus alat beserta seluruh riwayat transaksi terkait.'
                );
        }

        $idAlat = $alat->id;
        $namaAlat = $alat->nama_alat;
        $kodeAlat = $alat->kode_alat;
        $gambar = $alat->gambar;

        $alat->delete();

        if ($gambar) {
            Storage::disk('public')->delete($gambar);
        }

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

    /**
     * Mengambil dampak penghapusan paksa alat.
     */
    public function deleteImpact(Alat $alat)
    {
        $impact = ForceDeleteService::alatImpact($alat);

        return response()->json([
            'id' => $alat->id,
            'nama_alat' => $alat->nama_alat,
            'kode_alat' => $alat->kode_alat,
            'impact' => $impact,
        ]);
    }

    /**
     * Menghapus paksa alat beserta transaksi turunannya.
     */
    public function forceDestroy(Alat $alat)
    {
        try {
            $impact = ForceDeleteService::forceDeleteAlat($alat);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Alat tidak dapat dihapus paksa.';
            return back()->with('error', $message);
        }

        return redirect()
            ->route('admin.alats.index')
            ->with('success', 'Alat berhasil dihapus paksa. Data terkait yang ikut dihapus: ' .
                $impact['peminjaman_count'] . ' peminjaman, ' .
                $impact['pengembalian_count'] . ' pengembalian, ' .
                $impact['detail_peminjaman_count'] . ' detail peminjaman, ' .
                $impact['detail_pengembalian_count'] . ' detail pengembalian.');
    }
}
