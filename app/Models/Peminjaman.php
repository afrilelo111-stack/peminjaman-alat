<?php

namespace App\Models;

// Digunakan sebagai model dasar untuk berinteraksi dengan tabel database.
use Illuminate\Database\Eloquent\Model;

// Digunakan untuk membuat hubungan antara satu data dengan satu data lainnya.
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Digunakan untuk membuat hubungan antara satu data dengan banyak data lainnya.
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Peminjaman
 *
 * Model ini digunakan untuk mengelola data peminjaman alat
 * yang dilakukan oleh pengguna dalam aplikasi.
 *
 * Data yang dikelola meliputi informasi peminjam, petugas yang
 * menyetujui peminjaman, tanggal peminjaman, tanggal rencana
 * pengembalian, status, dan keterangan peminjaman.
 */
class Peminjaman extends Model
{
    /**
     * Menentukan nama tabel database yang digunakan oleh model ini.
     *
     * Model Peminjaman terhubung dengan tabel peminjamans.
     */
    protected $table = 'peminjamans';

    /**
     * Menentukan kolom database yang boleh diisi secara massal.
     *
     * Pengaturan ini membatasi kolom yang dapat diisi ketika
     * data peminjaman dibuat atau diperbarui melalui aplikasi.
     *
     * Penjelasan setiap kolom:
     * - peminjam_id: ID pengguna yang mengajukan peminjaman.
     * - disetujui_oleh: ID petugas yang menyetujui atau memproses
     *   peminjaman.
     * - tanggal_pinjam: Tanggal pengajuan atau peminjaman alat.
     * - tanggal_rencana_kembali: Tanggal rencana pengembalian alat.
     * - status: Status peminjaman, misalnya Menunggu, Disetujui,
     *   Ditolak, atau Dikembalikan.
     * - keterangan: Catatan tambahan mengenai peminjaman.
     */
    protected $fillable = [
        'peminjam_id',
        'disetujui_oleh',
        'tanggal_pinjam',
        'tanggal_rencana_kembali',
        'status',
        'keterangan',
    ];

    /**
     * Mengatur format data pada kolom tanggal.
     *
     * Kedua kolom akan diperlakukan sebagai data tanggal
     * sehingga dapat menggunakan fungsi pengolahan tanggal Laravel.
     *
     * - tanggal_pinjam: Menyimpan tanggal peminjaman.
     * - tanggal_rencana_kembali: Menyimpan tanggal rencana
     *   pengembalian alat.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'tanggal_rencana_kembali' => 'date',
        ];
    }

    /**
     * Menghubungkan data peminjaman dengan pengguna yang mengajukannya.
     *
     * Hubungan ini menggunakan kolom peminjam_id pada tabel peminjamans
     * untuk mengambil informasi pengguna dari tabel users.
     *
     * Contoh:
     * Aplikasi dapat menampilkan nama pengguna yang mengajukan
     * peminjaman alat.
     *
     * @return BelongsTo
     */
    public function peminjam(): BelongsTo
    {
        // withTrashed() tetap menampilkan identitas peminjam yang akunnya
        // sudah dihapus (soft delete) agar riwayat transaksi dapat diaudit.
        return $this->belongsTo(User::class, 'peminjam_id')->withTrashed();
    }

    /**
     * Menghubungkan data peminjaman dengan petugas yang menyetujuinya.
     *
     * Hubungan ini menggunakan kolom disetujui_oleh pada tabel
     * peminjamans untuk mengambil informasi petugas dari tabel users.
     *
     * Contoh:
     * Aplikasi dapat mengetahui siapa petugas yang menyetujui
     * atau memproses permohonan peminjaman.
     *
     * @return BelongsTo
     */
    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh')->withTrashed();
    }

    /**
     * Mengambil seluruh detail alat yang terdapat dalam peminjaman.
     *
     * Satu data peminjaman dapat memiliki beberapa detail alat,
     * karena pengguna bisa meminjam lebih dari satu jenis alat
     * dalam satu pengajuan.
     *
     * Informasi detail peminjaman meliputi:
     * - Alat yang dipinjam.
     * - Jumlah setiap alat yang dipinjam.
     *
     * @return HasMany
     */
    public function detailPeminjaman(): HasMany
    {
        return $this->hasMany(DetailPeminjaman::class);
    }

    /**
     * Mengambil seluruh data pengembalian yang berkaitan
     * dengan peminjaman ini.
     *
     * Satu peminjaman dapat memiliki beberapa data pengembalian,
     * terutama jika alat dikembalikan secara bertahap.
     *
     * Melalui hubungan ini, aplikasi dapat memeriksa riwayat
     * pengembalian, status pengembalian, dan jumlah alat
     * yang sudah dikembalikan.
     *
     * @return HasMany
     */
    public function pengembalians(): HasMany
    {
        return $this->hasMany(Pengembalian::class);
    }
}
