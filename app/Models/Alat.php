<?php

namespace App\Models;

// Digunakan sebagai model dasar untuk berinteraksi dengan tabel database.
use Illuminate\Database\Eloquent\Model;

// Digunakan untuk membuat hubungan antara satu data dengan satu data lainnya.
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Digunakan untuk membuat hubungan antara satu data dengan banyak data lainnya.
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Alat
 *
 * Model ini digunakan untuk mengelola seluruh data alat
 * yang tersedia dalam aplikasi peminjaman alat.
 *
 * Data yang dikelola meliputi nama alat, kategori, deskripsi,
 * kode alat, gambar, jumlah stok, dan kondisi alat.
 *
 * Model ini juga menghubungkan data alat dengan kategori
 * serta riwayat peminjaman alat.
 */
class Alat extends Model
{
    /**
     * Menentukan nama tabel database yang digunakan oleh model ini.
     *
     * Model Alat terhubung dengan tabel alats.
     */
    protected $table = 'alats';

    /**
     * Menentukan kolom database yang boleh diisi secara massal.
     *
     * Pengaturan ini membatasi kolom yang dapat diisi ketika
     * data alat ditambahkan atau diperbarui melalui aplikasi.
     *
     * Penjelasan setiap kolom:
     * - kategori_id: ID kategori tempat alat dikelompokkan.
     * - nama_alat: Nama atau identitas alat.
     * - deskripsi: Penjelasan tambahan mengenai alat.
     * - kode_alat: Kode unik yang digunakan untuk membedakan
     *   satu alat dengan alat lainnya.
     * - gambar: Lokasi penyimpanan gambar alat.
     * - stok: Jumlah unit alat yang tersedia dalam inventaris.
     * - kondisi: Kondisi alat, misalnya Baik, Rusak,
     *   atau Perlu Perbaikan.
     */
    protected $fillable = [
        'kategori_id',
        'nama_alat',
        'deskripsi',
        'kode_alat',
        'gambar',
        'stok',
        'kondisi',
    ];

    /**
     * Menghubungkan data alat dengan kategori yang dimilikinya.
     *
     * Setiap alat hanya memiliki satu kategori.
     * Hubungan ini menggunakan kategori_id sebagai penghubung
     * antara tabel alats dan tabel kategoris.
     *
     * Melalui hubungan ini, aplikasi dapat menampilkan
     * nama kategori dari setiap alat.
     *
     * Contoh:
     * Jika sebuah alat bernama Laptop memiliki kategori Elektronik,
     * aplikasi dapat mengambil informasi kategori tersebut
     * melalui hubungan ini.
     *
     * @return BelongsTo
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }


    /**
     * Mengambil seluruh detail peminjaman yang berkaitan
     * dengan alat ini.
     *
     * Satu jenis alat dapat muncul dalam banyak transaksi peminjaman
     * yang dilakukan oleh pengguna berbeda.
     *
     * Melalui hubungan ini, aplikasi dapat mengetahui
     * riwayat peminjaman alat tersebut, termasuk jumlah
     * unit yang dipinjam dalam setiap transaksi.
     *
     * @return HasMany
     */
    public function detailPeminjamans(): HasMany
    {
        return $this->hasMany(DetailPeminjaman::class, 'alat_id');
    }
}
