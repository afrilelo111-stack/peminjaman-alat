<?php

namespace App\Models;

// Digunakan sebagai model dasar untuk berinteraksi dengan tabel database.
use Illuminate\Database\Eloquent\Model;

// Digunakan untuk membuat hubungan antara satu data dengan banyak data lainnya.
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Kategori
 *
 * Model ini digunakan untuk mengelola data kategori alat
 * yang tersedia dalam aplikasi peminjaman alat.
 *
 * Kategori berfungsi untuk mengelompokkan alat berdasarkan
 * jenis atau kelompok tertentu agar lebih mudah dicari,
 * dikelola, dan ditampilkan kepada pengguna.
 *
 * Contoh kategori:
 * - Elektronik
 * - Peralatan Kantor
 * - Peralatan Jaringan
 */
class Kategori extends Model
{
    /**
     * Menentukan nama tabel database yang digunakan oleh model ini.
     *
     * Model Kategori terhubung dengan tabel kategoris.
     */
    protected $table = 'kategoris';

    /**
     * Menentukan kolom database yang boleh diisi secara massal.
     *
     * Pengaturan ini membatasi kolom yang dapat diisi
     * ketika data kategori dibuat atau diperbarui melalui aplikasi.
     *
     * Penjelasan setiap kolom:
     * - nama_kategori: Nama atau jenis kategori alat.
     * - deskripsi: Penjelasan tambahan mengenai kategori tersebut.
     */
    protected $fillable = [
        'nama_kategori',
        'deskripsi',
    ];

    /**
     * Mengambil seluruh data alat yang termasuk dalam kategori ini.
     *
     * Satu kategori dapat memiliki banyak alat.
     * Hubungan ini digunakan agar aplikasi dapat mengetahui
     * alat apa saja yang termasuk dalam kategori tertentu.
     *
     * Contoh:
     * Jika kategori bernama Elektronik memiliki 5 alat,
     * maka hubungan ini dapat mengambil kelima alat tersebut.
     *
     * @return HasMany
     */
    public function alats(): HasMany
    {
        return $this->hasMany(Alat::class);
    }
}
