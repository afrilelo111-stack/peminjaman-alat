<?php

namespace App\Models;

// Digunakan sebagai model dasar untuk berinteraksi dengan tabel database.
use Illuminate\Database\Eloquent\Model;

// Digunakan untuk membuat hubungan antara satu data dengan satu data lainnya.
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Digunakan untuk membuat hubungan antara satu data dengan banyak data lainnya.
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Pengembalian
 *
 * Model ini digunakan untuk mengelola data pengembalian alat
 * yang sebelumnya telah dipinjam oleh pengguna.
 *
 * Data yang dikelola meliputi informasi peminjaman,
 * pengguna yang mengajukan pengembalian, petugas yang memproses,
 * tanggal pengembalian, catatan, dan status pengembalian.
 */
class Pengembalian extends Model
{
    /**
     * Menentukan nama tabel yang digunakan oleh model ini.
     *
     * Secara default, Laravel menentukan nama tabel berdasarkan
     * nama model. Namun, di sini nama tabel ditentukan secara
     * langsung, yaitu pengembalians.
     */
    protected $table = 'pengembalians';

    /**
     * Menentukan kolom database yang boleh diisi secara massal.
     *
     * Pengaturan ini membantu membatasi kolom yang dapat diisi
     * ketika data pengembalian dibuat atau diperbarui.
     *
     * Penjelasan setiap kolom:
     * - peminjaman_id: ID peminjaman alat yang akan dikembalikan.
     * - user_id: ID pengguna yang mengajukan pengembalian.
     * - petugas_id: ID petugas yang memproses pengembalian.
     * - tanggal_pengembalian: Tanggal pengembalian alat.
     * - catatan: Keterangan tambahan mengenai pengembalian.
     * - status: Status proses pengembalian, misalnya Menunggu,
     *   Disetujui, atau Ditolak.
     */
    protected $fillable = [
        'peminjaman_id',
        'user_id',
        'petugas_id',
        'tanggal_pengembalian',
        'catatan',
        'status',
    ];

    /**
     * Mengatur format data kolom tertentu ketika diambil dari database.
     *
     * Kolom tanggal_pengembalian akan diperlakukan sebagai data tanggal
     * sehingga dapat menggunakan fungsi pengolahan tanggal dari Laravel.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pengembalian' => 'date',
        ];
    }

    /**
     * Menghubungkan data pengembalian dengan data peminjaman.
     *
     * Setiap data pengembalian berasal dari satu data peminjaman.
     * Melalui hubungan ini, aplikasi dapat mengetahui informasi
     * peminjaman yang berkaitan dengan pengembalian tersebut.
     *
     * Contoh:
     * Dari sebuah data pengembalian, aplikasi dapat mengambil
     * tanggal peminjaman, nama peminjam, dan daftar alat yang dipinjam.
     *
     * @return BelongsTo
     */
    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class);
    }

    /**
     * Menghubungkan data pengembalian dengan petugas yang memprosesnya.
     *
     * Hubungan ini menggunakan kolom petugas_id sebagai penghubung
     * dengan tabel users.
     *
     * Data petugas dapat digunakan untuk mengetahui siapa yang
     * menyetujui atau menolak proses pengembalian alat.
     *
     * @return BelongsTo
     */
    public function petugas(): BelongsTo
    {
        // Identitas petugas tetap ditampilkan meskipun akunnya sudah
        // dihapus agar catatan pengembalian tetap dapat diaudit.
        return $this->belongsTo(User::class, 'petugas_id')->withTrashed();
    }

    /**
     * Mengambil seluruh detail alat yang tercatat dalam pengembalian.
     *
     * Satu data pengembalian dapat memiliki beberapa detail,
     * karena pengguna mungkin mengembalikan lebih dari satu jenis alat.
     *
     * Detail pengembalian berisi informasi seperti:
     * - Alat yang dikembalikan.
     * - Jumlah alat yang dikembalikan.
     * - Kondisi alat setelah dikembalikan.
     * - Foto bukti kondisi alat.
     *
     * @return HasMany
     */
    public function detailPengembalian(): HasMany
    {
        return $this->hasMany(DetailPengembalian::class);
    }

    /**
     * Menghubungkan data pengembalian dengan pengguna yang mengajukannya.
     *
     * Hubungan ini menggunakan kolom user_id pada tabel pengembalians
     * untuk mengambil data pengguna dari tabel users.
     *
     * Dengan hubungan ini, aplikasi dapat menampilkan informasi
     * pengguna yang mengajukan pengembalian alat.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        // Identitas pengguna tetap ditampilkan meskipun akunnya sudah
        // dihapus agar catatan pengembalian tetap dapat diaudit.
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
