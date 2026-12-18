<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\DetailPeminjaman;
use App\Models\DetailPengembalian;
use App\Models\Pengembalian;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Controller Pengembalian
 *
 * Mengelola data pengembalian alat dari sisi admin.
 * Meliputi menampilkan data, membuat pengajuan pengembalian,
 * dan menghapus data pengembalian.
 *
 * Pengembalian yang baru dibuat memiliki status Menunggu.
 * Stok hanya ditambahkan setelah petugas menyetujui pengembalian
 * dan kondisi alat dinyatakan Baik.
 */
class PengembalianController extends Controller
{
    /**
     * Menampilkan daftar seluruh data pengembalian.
     */
    /**
     * Menampilkan daftar seluruh data pengembalian.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'kondisi_alat' => ['nullable', 'in:Baik,Rusak,Perlu Perbaikan'],
        ]);

        $pengembalians = Pengembalian::with([
            'peminjaman.peminjam',
            'petugas',
            'detailPengembalian.detailPeminjaman.alat',
        ])
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->whereHas('peminjaman.peminjam', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
            })
            // Menambahkan filter berdasarkan kondisi alat pada detail pengembalian
            ->when($validated['kondisi_alat'] ?? null, function ($query, $kondisi) {
                $query->whereHas('detailPengembalian', function ($q) use ($kondisi) {
                    $q->where('kondisi_alat', $kondisi);
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.pengembalians.index', compact('pengembalians'));
    }

    /**
     * Menampilkan formulir untuk menambahkan pengembalian.
     */
    public function create()
    {
        $peminjamans = Peminjaman::with([
            'peminjam',
            'detailPeminjaman.alat',
            'pengembalians.detailPengembalian',
        ])
            ->where('status', 'Disetujui')
            ->get()
            ->filter(function ($peminjaman) {

                foreach ($peminjaman->detailPeminjaman as $detail) {

                    $jumlahTerpakai = $peminjaman->pengembalians
                        ->whereIn('status', ['Disetujui', 'Menunggu'])
                        ->flatMap->detailPengembalian
                        ->where('detail_peminjaman_id', $detail->id)
                        ->sum('jumlah_dikembalikan');

                    if ($jumlahTerpakai < $detail->jumlah) {
                        return true;
                    }
                }

                return false;
            });

        $petugas = User::where('role', 'petugas')
            ->orderBy('name')
            ->get();

        return view('admin.pengembalians.create', compact(
            'peminjamans',
            'petugas'
        ));
    }

    /**
     * Menyimpan pengajuan pengembalian baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'peminjaman_id' => [
                'required',
                'exists:peminjamans,id',
            ],

            'petugas_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', 'petugas'),
            ],

            'tanggal_pengembalian' => [
                'required',
                'date',
            ],

            'catatan' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'details' => [
                'required',
                'array',
                'min:1',
            ],

            'details.*.detail_peminjaman_id' => [
                'required',
                'distinct',
                'exists:detail_peminjamans,id',
            ],

            'details.*.jumlah_dikembalikan' => [
                'required',
                'integer',
                'min:1',
            ],

            'details.*.kondisi_alat' => [
                'required',
                Rule::in(['Baik', 'Rusak', 'Perlu Perbaikan']),
            ],

            'details.*.gambar_bukti' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,gif,webp',
                'max:2048',
            ],
        ]);

        $uploadedFiles = [];

        try {

            $pengembalian = DB::transaction(function () use (
                $validated,
                &$uploadedFiles
            ) {

                // Mengambil data peminjaman sekaligus nama peminjam.
                $peminjaman = Peminjaman::with([
                    'detailPeminjaman',
                    'peminjam',
                ])
                    ->lockForUpdate()
                    ->findOrFail($validated['peminjaman_id']);

                if ($peminjaman->status !== 'Disetujui') {
                    throw ValidationException::withMessages([
                        'peminjaman_id' =>
                            'Peminjaman ini tidak dapat diproses untuk pengembalian.',
                    ]);
                }

                $detailIds = collect($validated['details'])
                    ->pluck('detail_peminjaman_id')
                    ->sort()
                    ->values();

                $detailPeminjamans = DetailPeminjaman::whereIn('id', $detailIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($validated['details'] as $index => $detail) {

                    $detailPinjam = $detailPeminjamans->get(
                        $detail['detail_peminjaman_id']
                    );

                    if (
                        !$detailPinjam ||
                        (int) $detailPinjam->peminjaman_id !== (int) $peminjaman->id
                    ) {
                        throw ValidationException::withMessages([
                            "details.$index.detail_peminjaman_id" =>
                                'Detail alat tidak sesuai dengan data peminjaman.',
                        ]);
                    }

                    $jumlahTerpakai = DB::table('detail_pengembalians')
                        ->join(
                            'pengembalians',
                            'detail_pengembalians.pengembalian_id',
                            '=',
                            'pengembalians.id'
                        )
                        ->where('pengembalians.peminjaman_id', $peminjaman->id)
                        ->whereIn('pengembalians.status', [
                            'Disetujui',
                            'Menunggu',
                        ])
                        ->where(
                            'detail_pengembalians.detail_peminjaman_id',
                            $detailPinjam->id
                        )
                        ->sum('detail_pengembalians.jumlah_dikembalikan');

                    $sisa = (int) $detailPinjam->jumlah - (int) $jumlahTerpakai;

                    if ((int) $detail['jumlah_dikembalikan'] > $sisa) {
                        throw ValidationException::withMessages([
                            "details.$index.jumlah_dikembalikan" =>
                                "Jumlah pengembalian melebihi sisa yang tersedia. Sisa: {$sisa} unit.",
                        ]);
                    }
                }

                // Membuat data utama pengembalian.
                $pengembalian = Pengembalian::create([
                    'peminjaman_id' => $peminjaman->id,
                    'petugas_id' => $validated['petugas_id'] ?? null,
                    'tanggal_pengembalian' => $validated['tanggal_pengembalian'],
                    'catatan' => $validated['catatan'] ?? null,
                    'status' => 'Menunggu',
                ]);

                foreach ($validated['details'] as $detail) {

                    $detailPinjam = $detailPeminjamans->get(
                        $detail['detail_peminjaman_id']
                    );

                    $file = $detail['gambar_bukti'] ?? null;

                    $gambar = $file
                        ? $file->store('pengembalian', 'public')
                        : null;

                    if ($gambar) {
                        $uploadedFiles[] = $gambar;
                    }

                    $pengembalian->detailPengembalian()->create([
                        'detail_peminjaman_id' => $detailPinjam->id,
                        'jumlah_dikembalikan' => $detail['jumlah_dikembalikan'],
                        'kondisi_alat' => $detail['kondisi_alat'],
                        'gambar_bukti' => $gambar,
                    ]);
                }

                // Menyimpan relasi peminjaman agar informasi peminjam
                // dapat digunakan saat mencatat ActivityLog.
                $pengembalian->setRelation('peminjaman', $peminjaman);

                return $pengembalian;
            });

        } catch (Throwable $e) {

            if (!empty($uploadedFiles)) {
                Storage::disk('public')->delete($uploadedFiles);
            }

            throw $e;
        }

        // Mengambil identitas peminjam yang terkait.
        $peminjam = $pengembalian->peminjaman->peminjam;

        $namaPeminjam = $peminjam?->name ?? 'Tidak diketahui';
        $idPeminjam = $peminjam?->id ?? '-';

        // Mencatat aktivitas admin beserta identitas peminjam.
        ActivityLogger::log(
            'Tambah Pengembalian',
            'Admin menambahkan pengajuan pengembalian dengan ID #' .
            $pengembalian->id .
            ' untuk peminjam ' . $namaPeminjam .
            ' (ID Pengguna #' . $idPeminjam . ').',
            $pengembalian
        );

        return redirect()
            ->route('admin.pengembalians.index')
            ->with('success', 'Pengajuan pengembalian berhasil ditambahkan dan menunggu pemeriksaan petugas.');
    }

    /**
     * Menghapus data pengembalian.
     */
    public function destroy(Pengembalian $pengembalian)
    {
        $pengembalianId = $pengembalian->id;
        $peminjamanId = $pengembalian->peminjaman_id;

        $gambarBukti = DB::transaction(function () use (
            $pengembalianId,
            $peminjamanId
        ) {

            // Mengambil data peminjaman beserta identitas peminjam.
            $peminjaman = Peminjaman::with('peminjam')
                ->whereKey($peminjamanId)
                ->lockForUpdate()
                ->firstOrFail();

            $pengembalian = Pengembalian::whereKey($pengembalianId)
                ->where('peminjaman_id', $peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            $details = DetailPengembalian::with('detailPeminjaman')
                ->where('pengembalian_id', $pengembalian->id)
                ->lockForUpdate()
                ->get();

            $gambarBukti = $details
                ->pluck('gambar_bukti')
                ->filter()
                ->values()
                ->all();

            if ($pengembalian->status === 'Disetujui') {

                $alatIds = $details
                    ->where('kondisi_alat', 'Baik')
                    ->map(fn ($detail) => $detail->detailPeminjaman->alat_id)
                    ->unique()
                    ->sort()
                    ->values();

                $alats = Alat::whereIn('id', $alatIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($details as $detail) {

                    if ($detail->kondisi_alat !== 'Baik') {
                        continue;
                    }

                    $alatId = $detail->detailPeminjaman->alat_id;

                    /** @var Alat $alat */
                    $alat = $alats->get($alatId);

                    if (
                        !$alat ||
                        $alat->stok < $detail->jumlah_dikembalikan
                    ) {
                        throw ValidationException::withMessages([
                            'pengembalian' =>
                                'Pengembalian tidak dapat dihapus karena stok alat tidak mencukupi untuk penyesuaian.',
                        ]);
                    }

                    $alat->decrement(
                        'stok',
                        $detail->jumlah_dikembalikan
                    );
                }
            }

            // Menyimpan identitas peminjam sebelum data dihapus.
            $namaPeminjam = $peminjaman->peminjam?->name ?? 'Tidak diketahui';
            $idPeminjam = $peminjaman->peminjam?->id ?? '-';

            // Menghapus seluruh detail pengembalian.
            DetailPengembalian::where('pengembalian_id', $pengembalian->id)
                ->delete();

            // Mencatat penghapusan beserta identitas peminjam.
            ActivityLogger::log(
                'Hapus Pengembalian',
                'Admin menghapus data pengembalian dengan ID #' .
                $pengembalian->id .
                ' milik peminjam ' . $namaPeminjam .
                ' (ID Pengguna #' . $idPeminjam . ').',
                $pengembalian
            );

            // Menghapus data utama pengembalian.
            $pengembalian->delete();

            $peminjaman->load('detailPeminjaman');

            $semuaDikembalikan = $peminjaman->detailPeminjaman->isNotEmpty()
                && $peminjaman->detailPeminjaman->every(function ($detail) {

                    $totalDikembalikan = DB::table('detail_pengembalians')
                        ->join(
                            'pengembalians',
                            'detail_pengembalians.pengembalian_id',
                            '=',
                            'pengembalians.id'
                        )
                        ->where('pengembalians.status', 'Disetujui')
                        ->where(
                            'detail_pengembalians.detail_peminjaman_id',
                            $detail->id
                        )
                        ->sum('detail_pengembalians.jumlah_dikembalikan');

                    return $totalDikembalikan >= $detail->jumlah;
                });

            if (in_array($peminjaman->status, ['Disetujui', 'Dikembalikan'], true)) {

                $peminjaman->status = $semuaDikembalikan
                    ? 'Dikembalikan'
                    : 'Disetujui';

                $peminjaman->save();
            }

            return $gambarBukti;
        });

        // Menghapus foto setelah transaksi database berhasil.
        if (!empty($gambarBukti)) {
            Storage::disk('public')->delete($gambarBukti);
        }

        return redirect()
            ->route('admin.pengembalians.index')
            ->with('success', 'Data pengembalian berhasil dihapus.');
    }
}
