<?php

namespace App\Services;

use App\Models\Alat;
use App\Models\DetailPeminjaman;
use App\Models\Kategori;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ForceDeleteService
{
    /**
     * Hitung dampak penghapusan paksa untuk pengguna.
     */
    public static function userImpact(User $user): array
    {
        $peminjamanIds = Peminjaman::where('peminjam_id', $user->id)->pluck('id');

        $pengembalianIds = Pengembalian::whereIn('peminjaman_id', $peminjamanIds)
            ->pluck('id');

        $detailPeminjamanCount = DetailPeminjaman::whereIn('peminjaman_id', $peminjamanIds)->count();
        $detailPengembalianCount = DB::table('detail_pengembalians')
            ->whereIn('pengembalian_id', $pengembalianIds)
            ->count();

        // Pengembalian yang diajukan user (user_id) tapi bukan dari peminjamannya sendiri juga akan terpengaruh?
        // pengembalians.user_id references user; force delete user should also handle these.
        $pengembalianDiajukanIds = Pengembalian::where('user_id', $user->id)->pluck('id');
        $allPengembalianIds = $pengembalianIds->merge($pengembalianDiajukanIds)->unique()->values();
        $allDetailPengembalianCount = DB::table('detail_pengembalians')
            ->whereIn('pengembalian_id', $allPengembalianIds)
            ->count();

        return [
            'peminjaman_count' => $peminjamanIds->count(),
            'pengembalian_count' => $allPengembalianIds->count(),
            'detail_pengembalian_count' => $allDetailPengembalianCount,
            'detail_peminjaman_count' => $detailPeminjamanCount,
            'disetujui_peminjaman_count' => Peminjaman::where('disetujui_oleh', $user->id)->count(),
            'diproses_pengembalian_count' => Pengembalian::where('petugas_id', $user->id)->count(),
        ];
    }

    /**
     * Hitung dampak penghapusan paksa untuk alat.
     */
    public static function alatImpact(Alat $alat): array
    {
        $detailPeminjamanIds = DetailPeminjaman::where('alat_id', $alat->id)->pluck('id');
        $peminjamanIds = DetailPeminjaman::where('alat_id', $alat->id)
            ->pluck('peminjaman_id')
            ->unique()
            ->values();

        $pengembalianIds = Pengembalian::whereIn('peminjaman_id', $peminjamanIds)->pluck('id');
        $detailPengembalianCount = DB::table('detail_pengembalians')
            ->whereIn('pengembalian_id', $pengembalianIds)
            ->count();

        return [
            'peminjaman_count' => $peminjamanIds->count(),
            'pengembalian_count' => $pengembalianIds->count(),
            'detail_peminjaman_count' => $detailPeminjamanIds->count(),
            'detail_pengembalian_count' => $detailPengembalianCount,
        ];
    }

    /**
     * Hitung dampak penghapusan paksa untuk kategori.
     */
    public static function kategoriImpact(Kategori $kategori): array
    {
        $alatIds = Alat::where('kategori_id', $kategori->id)->pluck('id');
        $peminjamanIds = DetailPeminjaman::whereIn('alat_id', $alatIds)
            ->pluck('peminjaman_id')
            ->unique()
            ->values();

        $pengembalianIds = Pengembalian::whereIn('peminjaman_id', $peminjamanIds)->pluck('id');
        $detailPeminjamanCount = DetailPeminjaman::whereIn('peminjaman_id', $peminjamanIds)->count();
        $detailPengembalianCount = DB::table('detail_pengembalians')
            ->whereIn('pengembalian_id', $pengembalianIds)
            ->count();

        return [
            'alat_count' => $alatIds->count(),
            'peminjaman_count' => $peminjamanIds->count(),
            'pengembalian_count' => $pengembalianIds->count(),
            'detail_peminjaman_count' => $detailPeminjamanCount,
            'detail_pengembalian_count' => $detailPengembalianCount,
        ];
    }

    /**
     * Hapus paksa pengguna beserta data turunannya.
     */
    public static function forceDeleteUser(User $user, User $actor): array
    {
        if ($actor->is($user)) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat menghapus akun sendiri.',
            ]);
        }

        return DB::transaction(function () use ($user, $actor) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($actor->is($lockedUser)) {
                throw ValidationException::withMessages([
                    'user' => 'Anda tidak dapat menghapus akun sendiri.',
                ]);
            }

            if ($lockedUser->role === 'admin') {
                $jumlahAdmin = User::where('role', 'admin')->lockForUpdate()->count();
                if ($jumlahAdmin <= 1) {
                    throw ValidationException::withMessages([
                        'user' => 'Admin terakhir tidak dapat dihapus.',
                    ]);
                }
            }

            $peminjamanIds = Peminjaman::where('peminjam_id', $lockedUser->id)
                ->lockForUpdate()
                ->pluck('id');

            $impact = self::userImpact($lockedUser);

            // Hapus peminjaman milik user (ini akan menangani detail & pengembalian terkait)
            foreach ($peminjamanIds as $peminjamanId) {
                self::deletePeminjamanById($peminjamanId, true);
            }

            // Hapus pengembalian yang diajukan user tapi peminjamannya bukan miliknya (edge case)
            $orphanPengembalianIds = Pengembalian::where('user_id', $lockedUser->id)
                ->lockForUpdate()
                ->pluck('id');
            foreach ($orphanPengembalianIds as $pengembalianId) {
                self::deletePengembalianById($pengembalianId, true);
            }

            // Lepaskan referensi persetujuan peminjaman oleh user ini (jika dia petugas/admin)
            Peminjaman::where('disetujui_oleh', $lockedUser->id)->update(['disetujui_oleh' => null]);
            // Lepaskan referensi petugas pada pengembalian yang mungkin masih ada
            Pengembalian::where('petugas_id', $lockedUser->id)->update(['petugas_id' => null]);

            $snapshot = [
                'id' => $lockedUser->id,
                'name' => $lockedUser->name,
                'email' => $lockedUser->email,
                'role' => $lockedUser->role,
            ];

            // Hapus paksa harus benar-benar menghilangkan baris users,
            // bukan sekadar mengisi deleted_at dari SoftDeletes.
            $lockedUser->forceDelete();

            ActivityLogger::log(
                'Hapus Paksa Pengguna',
                'Admin menghapus paksa pengguna ID #' . $snapshot['id'] .
                ' (' . $snapshot['name'] . ', ' . $snapshot['email'] . ', role: ' . $snapshot['role'] . '). ' .
                'Data terkait yang ikut dihapus: ' . $impact['peminjaman_count'] . ' peminjaman, ' .
                $impact['pengembalian_count'] . ' pengembalian, ' .
                $impact['detail_peminjaman_count'] . ' detail peminjaman, ' .
                $impact['detail_pengembalian_count'] . ' detail pengembalian. ' .
                'Referensi disetujui/diproses yang dilepas: ' .
                $impact['disetujui_peminjaman_count'] . ' peminjaman, ' .
                $impact['diproses_pengembalian_count'] . ' pengembalian.'
            );

            return $impact;
        });
    }

    /**
     * Hapus paksa alat beserta transaksi terkait.
     */
    public static function forceDeleteAlat(Alat $alat): array
    {
        return DB::transaction(function () use ($alat) {
            $lockedAlat = Alat::whereKey($alat->id)->lockForUpdate()->firstOrFail();
            $impact = self::alatImpact($lockedAlat);

            $peminjamanIds = DetailPeminjaman::where('alat_id', $lockedAlat->id)
                ->pluck('peminjaman_id')
                ->unique()
                ->values();

            foreach ($peminjamanIds as $peminjamanId) {
                self::deletePeminjamanById($peminjamanId, true);
            }

            // Hapus detail peminjaman yang mungkin tersisa (harusnya sudah terhapus oleh cascade peminjaman)
            DetailPeminjaman::where('alat_id', $lockedAlat->id)->delete();

            $snapshot = [
                'id' => $lockedAlat->id,
                'nama_alat' => $lockedAlat->nama_alat,
                'kode_alat' => $lockedAlat->kode_alat,
            ];
            $gambar = $lockedAlat->gambar;

            $lockedAlat->delete();

            if ($gambar) {
                Storage::disk('public')->delete($gambar);
            }

            ActivityLogger::log(
                'Hapus Paksa Alat',
                'Admin menghapus paksa alat ID #' . $snapshot['id'] .
                ' (' . $snapshot['nama_alat'] . ', kode: ' . $snapshot['kode_alat'] . '). ' .
                'Data terkait yang ikut dihapus: ' . $impact['peminjaman_count'] . ' peminjaman, ' .
                $impact['pengembalian_count'] . ' pengembalian, ' .
                $impact['detail_peminjaman_count'] . ' detail peminjaman, ' .
                $impact['detail_pengembalian_count'] . ' detail pengembalian.'
            );

            return $impact;
        });
    }

    /**
     * Hapus paksa kategori beserta alat dan seluruh transaksi turunannya.
     */
    public static function forceDeleteKategori(Kategori $kategori): array
    {
        return DB::transaction(function () use ($kategori) {
            $lockedKategori = Kategori::whereKey($kategori->id)->lockForUpdate()->firstOrFail();
            $impact = self::kategoriImpact($lockedKategori);

            $alatIds = Alat::where('kategori_id', $lockedKategori->id)->lockForUpdate()->pluck('id');

            // Kumpulkan semua peminjaman yang terkait alat-alat ini
            $peminjamanIds = DetailPeminjaman::whereIn('alat_id', $alatIds)
                ->pluck('peminjaman_id')
                ->unique()
                ->values();

            foreach ($peminjamanIds as $peminjamanId) {
                self::deletePeminjamanById($peminjamanId, true);
            }

            // Hapus alat-alat dalam kategori
            $alats = Alat::whereIn('id', $alatIds)->get();
            foreach ($alats as $alat) {
                $gambar = $alat->gambar;
                // detail peminjaman alat ini seharusnya sudah hilang; bersihkan sisa jika ada
                DetailPeminjaman::where('alat_id', $alat->id)->delete();
                $alat->delete();
                if ($gambar) {
                    Storage::disk('public')->delete($gambar);
                }
            }

            // Bersihkan alat yang mungkin tidak tertangkap (defensive)
            $remainingAlats = Alat::where('kategori_id', $lockedKategori->id)->get();
            foreach ($remainingAlats as $alat) {
                $gambar = $alat->gambar;
                $pIds = DetailPeminjaman::where('alat_id', $alat->id)->pluck('peminjaman_id')->unique();
                foreach ($pIds as $pId) {
                    self::deletePeminjamanById($pId, true);
                }
                DetailPeminjaman::where('alat_id', $alat->id)->delete();
                $alat->delete();
                if ($gambar) {
                    Storage::disk('public')->delete($gambar);
                }
            }

            $snapshot = [
                'id' => $lockedKategori->id,
                'nama_kategori' => $lockedKategori->nama_kategori,
            ];

            $lockedKategori->delete();

            ActivityLogger::log(
                'Hapus Paksa Kategori',
                'Admin menghapus paksa kategori ID #' . $snapshot['id'] .
                ' (' . $snapshot['nama_kategori'] . '). ' .
                'Data terkait yang ikut dihapus: ' . $impact['alat_count'] . ' alat, ' .
                $impact['peminjaman_count'] . ' peminjaman, ' .
                $impact['pengembalian_count'] . ' pengembalian, ' .
                $impact['detail_peminjaman_count'] . ' detail peminjaman, ' .
                $impact['detail_pengembalian_count'] . ' detail pengembalian.'
            );

            return $impact;
        });
    }

    /**
     * Hapus peminjaman beserta pengembalian & detailnya.
     * Jika $restoreStock true, kembalikan stok outstanding ke alat yang masih ada (bukan yang sedang dihapus).
     */
    public static function deletePeminjamanById(int $peminjamanId, bool $restoreStock = true): void
    {
        $peminjaman = Peminjaman::whereKey($peminjamanId)->lockForUpdate()->first();
        if (!$peminjaman) {
            return;
        }

        // Kunci detail peminjaman
        $details = DetailPeminjaman::where('peminjaman_id', $peminjaman->id)
            ->lockForUpdate()
            ->get();

        // Hitung outstanding SEBELUM menghapus pengembalian, agar stok bisa dikembalikan dengan benar.
        $outstandingByDetail = [];
        if ($restoreStock && in_array($peminjaman->status, ['Menunggu', 'Disetujui'], true)) {
            foreach ($details as $detail) {
                $approvedReturned = DB::table('detail_pengembalians')
                    ->join('pengembalians', 'detail_pengembalians.pengembalian_id', '=', 'pengembalians.id')
                    ->where('pengembalians.status', 'Disetujui')
                    ->where('detail_pengembalians.detail_peminjaman_id', $detail->id)
                    ->sum('detail_pengembalians.jumlah_dikembalikan');

                $outstandingByDetail[$detail->id] = max(0, (int) $detail->jumlah - (int) $approvedReturned);
            }
        }

        // Hapus pengembalian terkait dulu (karena pengembalians.peminjaman_id restrict)
        $pengembalianIds = Pengembalian::where('peminjaman_id', $peminjaman->id)
            ->lockForUpdate()
            ->pluck('id');

        foreach ($pengembalianIds as $pengembalianId) {
            self::deletePengembalianById($pengembalianId, $restoreStock, true);
        }

        // Restore stok outstanding untuk peminjaman aktif/menunggu yang belum dikembalikan.
        // Saat force delete, kita menganggap transaksi dihapus; stok alat yang masih ada harus disesuaikan
        // agar tidak "terkunci" oleh pinjaman yang dihapus.
        if (!empty($outstandingByDetail)) {
            foreach ($details as $detail) {
                $outstanding = (int) ($outstandingByDetail[$detail->id] ?? 0);
                if ($outstanding <= 0) {
                    continue;
                }

                $alat = Alat::whereKey($detail->alat_id)->lockForUpdate()->first();
                if (!$alat) {
                    continue; // alat sudah dihapus
                }

                $alat->increment('stok', $outstanding);
            }
        }

        // Hapus detail peminjaman (restrict pada detail_pengembalians sudah dibersihkan)
        DB::table('detail_pengembalians')
            ->whereIn('detail_peminjaman_id', $details->pluck('id'))
            ->delete();
        DetailPeminjaman::where('peminjaman_id', $peminjaman->id)->delete();

        $peminjaman->delete();
    }

    /**
     * Hapus pengembalian beserta detailnya.
     * $restoreStock: sesuaikan stok alat yang masih ada bila pengembalian yang dihapus berstatus Disetujui.
     * $partOfPeminjamanDeletion: saat peminjaman juga dihapus, penyesuaian stok ditangani oleh peminjaman.
     */
    public static function deletePengembalianById(int $pengembalianId, bool $restoreStock = true, bool $partOfPeminjamanDeletion = false): void
    {
        $pengembalian = Pengembalian::whereKey($pengembalianId)->lockForUpdate()->first();
        if (!$pengembalian) {
            return;
        }

        $details = DB::table('detail_pengembalians')
            ->where('pengembalian_id', $pengembalian->id)
            ->lockForUpdate()
            ->get();

        // Jika pengembalian disetujui dan kita tidak sedang menghapus peminjaman secara penuh,
        // kita perlu membalik efek stok (seperti destroy admin existing).
        // Jika bagian dari penghapusan peminjaman, stok akan dihitung dari outstanding peminjaman.
        if ($restoreStock && !$partOfPeminjamanDeletion && $pengembalian->status === 'Disetujui') {
            foreach ($details as $detail) {
                if ($detail->kondisi_alat !== 'Baik') {
                    continue;
                }
                $detailPeminjaman = DetailPeminjaman::whereKey($detail->detail_peminjaman_id)->first();
                if (!$detailPeminjaman) {
                    continue;
                }
                $alat = Alat::whereKey($detailPeminjaman->alat_id)->lockForUpdate()->first();
                if (!$alat) {
                    continue;
                }
                // kembalikan seperti logika destroy: hapus pengembalian yang disetujui => stok berkurang
                // tapi jangan sampai negatif; jika tidak cukup, batalkan dengan error agar admin sadar.
                if ($alat->stok < $detail->jumlah_dikembalikan) {
                    throw ValidationException::withMessages([
                        'pengembalian' => 'Stok alat "' . $alat->nama_alat . '" tidak mencukupi untuk membatalkan efek pengembalian yang sudah disetujui. Penghapusan dibatalkan.',
                    ]);
                }
                $alat->decrement('stok', $detail->jumlah_dikembalikan);
            }
        }

        $gambarBukti = $details->pluck('gambar_bukti')->filter()->values()->all();

        DB::table('detail_pengembalians')->where('pengembalian_id', $pengembalian->id)->delete();
        $pengembalian->delete();

        if (!empty($gambarBukti)) {
            Storage::disk('public')->delete($gambarBukti);
        }
    }
}
