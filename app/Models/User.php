<?php

namespace App\Models;

// Mengatur atribut yang boleh diisi secara massal.
use Illuminate\Database\Eloquent\Attributes\Fillable;

// Menyembunyikan atribut tertentu agar tidak ditampilkan saat data pengguna diubah menjadi JSON.
use Illuminate\Database\Eloquent\Attributes\Hidden;

// Digunakan untuk mendukung pembuatan data pengguna melalui Factory.
use Illuminate\Database\Eloquent\Factories\HasFactory;

// Kelas dasar Laravel untuk mengelola autentikasi atau proses login pengguna.
use Illuminate\Foundation\Auth\User as Authenticatable;

// Digunakan untuk mengirim notifikasi kepada pengguna.
use Illuminate\Notifications\Notifiable;

// Digunakan untuk mendefinisikan hubungan antara tabel pengguna dan tabel lain.
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model User
 *
 * Model ini digunakan untuk mengelola data pengguna dalam aplikasi,
 * termasuk informasi akun, autentikasi, dan hubungan pengguna
 * dengan data peminjaman serta pengembalian alat.
 */
#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /**
     * Mengaktifkan fitur Factory dan Notifikasi dari Laravel.
     *
     * HasFactory:
     * Memungkinkan pembuatan data pengguna secara otomatis,
     * biasanya untuk kebutuhan pengujian atau pengembangan.
     *
     * Notifiable:
     * Memungkinkan pengguna menerima notifikasi dari aplikasi.
     */
    use HasFactory, Notifiable;

    /**
     * Mengatur format data tertentu ketika dibaca dari database.
     *
     * email_verified_at:
     * Diubah menjadi format tanggal dan waktu agar mudah digunakan.
     *
     * password:
     * Password akan diproses menggunakan hashing secara otomatis
     * ketika nilainya disimpan atau diperbarui.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Mengambil semua data peminjaman yang dibuat oleh pengguna.
     *
     * Hubungan ini menggunakan kolom peminjam_id pada tabel peminjamans
     * untuk mengetahui siapa yang mengajukan peminjaman alat.
     *
     * Contoh:
     * Jika seorang pengguna mengajukan 3 peminjaman,
     * maka hubungan ini dapat mengambil ketiga data tersebut.
     *
     * @return HasMany
     */
    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'peminjam_id');
    }

    /**
     * Mengambil semua data peminjaman yang disetujui oleh pengguna.
     *
     * Hubungan ini menggunakan kolom disetujui_oleh pada tabel peminjamans
     * untuk mengetahui petugas yang menyetujui atau memproses peminjaman.
     *
     * Contoh:
     * Jika seorang petugas menyetujui beberapa peminjaman,
     * maka data peminjaman tersebut dapat diambil melalui hubungan ini.
     *
     * @return HasMany
     */
    public function peminjamanDisetujui(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'disetujui_oleh');
    }

    /**
     * Mengambil semua data pengembalian yang ditangani oleh pengguna
     * sebagai petugas.
     *
     * Hubungan ini menggunakan kolom petugas_id pada tabel pengembalians
     * untuk mengetahui petugas yang memproses pengembalian alat.
     *
     * Contoh:
     * Jika seorang petugas memproses beberapa pengembalian,
     * maka seluruh data pengembalian tersebut dapat diambil
     * melalui hubungan ini.
     *
     * @return HasMany
     */
    public function pengembalianSebagaiPetugas(): HasMany
    {
        return $this->hasMany(Pengembalian::class, 'petugas_id');
    }
}
