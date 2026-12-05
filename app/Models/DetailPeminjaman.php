<?php

namespace App\Models;

// Digunakan sebagai model dasar untuk berinteraksi dengan tabel database.
use Illuminate\Database\Eloquent\Model;

// Digunakan untuk membuat hubungan antara satu data dengan satu data lainnya.
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Digunakan untuk membuat hubungan antara satu data dengan banyak data lainnya.
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model DetailPeminjaman
 *
 * Model ini digunakan untuk mengelola rincian alat yang dipinjam
 * oleh pengguna dalam satu transaksi peminjaman.
 *
 * Jika pengguna meminjam beberapa jenis alat sekaligus,
 * setiap jenis alat akan dicatat sebagai satu baris data
 * dalam tabel detail_peminjamans.
 *
 * Informasi yang disimpan meliputi data peminjaman,
 * alat yang dipinjam, dan jumlah alat yang diminta.
 */
class DetailPeminjaman extends Model
{
    /**
     * Menentukan nama tabel database yang digunakan oleh model ini.
     *
     * Model DetailPeminjaman terhubung dengan tabel
     * detail_peminjamans.
     */
    protected $table = 'detail_peminjamans';

    /**
     * Menentukan kolom database yang boleh diisi secara massal.
     *
     * Pengaturan ini membatasi kolom yang dapat diisi ketika
     * detail peminjaman dibuat atau diperbarui melalui aplikasi.
     *
     * Penjelasan setiap kolom:
     * - peminjaman_id: ID peminjaman utama yang memiliki detail ini.
     * - alat_id: ID alat yang dipinjam oleh pengguna.
     * - jumlah: Jumlah unit alat yang dipinjam.
     */
    protected $fillable = [
        'peminjaman_id',
        'alat_id',
        'jumlah',
    ];

    /**
     * Menghubungkan detail peminjaman dengan data peminjaman utama.
     *
     * Setiap detail peminjaman hanya dimiliki oleh satu
     * data peminjaman utama.
     *
     * Melalui hubungan ini, aplikasi dapat mengetahui informasi
     * peminjaman yang berkaitan dengan detail alat tersebut.
     *
     * Contoh:
     * Aplikasi dapat mengetahui siapa yang meminjam alat,
     * kapan alat dipinjam, dan kapan alat direncanakan kembali.
     *
     * @return BelongsTo
     */
    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class);
    }

    /**
     * Menghubungkan detail peminjaman dengan data alat.
     *
     * Setiap detail peminjaman mengacu pada satu jenis alat
     * yang tersimpan dalam tabel alats.
     *
     * Melalui hubungan ini, aplikasi dapat mengambil informasi
     * seperti nama alat, kode alat, kategori, stok, dan kondisi alat.
     *
     * @return BelongsTo
     */
    public function alat(): BelongsTo
    {
        return $this->belongsTo(Alat::class);
    }

    /**
     * Mengambil seluruh detail pengembalian yang berkaitan
     * dengan detail peminjaman ini.
     *
     * Satu detail peminjaman dapat memiliki beberapa catatan
     * pengembalian apabila alat dikembalikan secara bertahap.
     *
     * Contoh:
     * Pengguna meminjam 5 unit alat, kemudian mengembalikan
     * 2 unit terlebih dahulu dan 3 unit pada kesempatan berikutnya.
     *
     * Melalui hubungan ini, aplikasi dapat mengambil seluruh
     * catatan pengembalian yang berkaitan dengan alat tersebut.
     *
     * @return HasMany
     */
    public function detailPengembalians(): HasMany
    {
        return $this->hasMany(DetailPengembalian::class);
    }
}
