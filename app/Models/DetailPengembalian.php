<?php

namespace App\Models;

// Digunakan sebagai model dasar untuk berinteraksi dengan tabel database.
use Illuminate\Database\Eloquent\Model;

// Digunakan untuk membuat hubungan antara satu data dengan satu data lainnya.
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model DetailPengembalian
 *
 * Model ini digunakan untuk mengelola rincian alat yang dikembalikan
 * oleh pengguna dalam aplikasi peminjaman alat.
 *
 * Jika pengguna meminjam beberapa jenis alat, setiap alat yang
 * dikembalikan akan dicatat secara terpisah dalam tabel
 * detail_pengembalians.
 *
 * Informasi yang disimpan meliputi jumlah alat yang dikembalikan,
 * kondisi alat, serta foto sebagai bukti pengembalian.
 */
class DetailPengembalian extends Model
{
    /**
     * Menentukan nama tabel database yang digunakan oleh model ini.
     *
     * Model DetailPengembalian terhubung dengan tabel
     * detail_pengembalians.
     */
    protected $table = 'detail_pengembalians';

    /**
     * Menonaktifkan fitur timestamps otomatis dari Laravel.
     *
     * Secara default, Laravel mengharapkan tabel memiliki
     * kolom created_at dan updated_at.
     *
     * Namun, tabel detail_pengembalians tidak menggunakan
     * kedua kolom tersebut. Oleh karena itu, pengaturan ini
     * dibuat agar Laravel tidak mencoba mengisi atau memperbaruinya.
     */
    public $timestamps = false;

    /**
     * Menentukan kolom database yang boleh diisi secara massal.
     *
     * Pengaturan ini membatasi kolom yang dapat diisi ketika
     * detail pengembalian dibuat atau diperbarui melalui aplikasi.
     *
     * Penjelasan setiap kolom:
     * - pengembalian_id: ID data pengembalian yang menaungi detail ini.
     * - detail_peminjaman_id: ID detail alat yang sebelumnya dipinjam.
     * - jumlah_dikembalikan: Jumlah alat yang dikembalikan oleh pengguna.
     * - kondisi_alat: Kondisi alat setelah dikembalikan, misalnya
     *   Baik, Rusak, atau Perlu Perbaikan.
     * - gambar_bukti: Lokasi penyimpanan foto sebagai bukti kondisi alat.
     */
    protected $fillable = [
        'pengembalian_id',
        'detail_peminjaman_id',
        'jumlah_dikembalikan',
        'kondisi_alat',
        'gambar_bukti',
    ];

    /**
     * Menghubungkan detail pengembalian dengan data pengembalian utama.
     *
     * Setiap detail pengembalian hanya dimiliki oleh satu data
     * pengembalian utama.
     *
     * Melalui hubungan ini, aplikasi dapat mengetahui informasi
     * pengembalian yang menaungi detail alat tersebut.
     *
     * Contoh:
     * Aplikasi dapat mengetahui tanggal pengembalian,
     * pengguna yang mengajukan, dan status pengembaliannya.
     *
     * @return BelongsTo
     */
    public function pengembalian(): BelongsTo
    {
        return $this->belongsTo(Pengembalian::class);
    }

    /**
     * Menghubungkan detail pengembalian dengan detail peminjaman asal.
     *
     * Hubungan ini menggunakan kolom detail_peminjaman_id
     * untuk mengetahui alat yang sebelumnya dipinjam oleh pengguna.
     *
     * Melalui hubungan ini, aplikasi dapat mengetahui:
     * - Nama alat yang dikembalikan.
     * - Jumlah alat yang awalnya dipinjam.
     * - Informasi lain dari detail peminjaman.
     *
     * @return BelongsTo
     */
    public function detailPeminjaman(): BelongsTo
    {
        return $this->belongsTo(DetailPeminjaman::class);
    }
}
