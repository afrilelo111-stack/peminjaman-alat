<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model ActivityLog
 *
 * Model ini digunakan untuk mengelola data riwayat aktivitas
 * yang dilakukan oleh pengguna di dalam sistem.
 *
 * Setiap aktivitas yang dilakukan akan dicatat ke dalam tabel
 * activity_logs, seperti menambahkan, mengubah, atau menghapus data.
 *
 * Informasi yang disimpan meliputi:
 * - ID pengguna yang melakukan aktivitas.
 * - Jenis aktivitas yang dilakukan.
 * - Keterangan atau deskripsi aktivitas.
 * - Jenis data yang berkaitan dengan aktivitas.
 * - ID data yang berkaitan dengan aktivitas.
 * - Alamat IP pengguna ketika melakukan aktivitas.
 *
 * Model ini juga memiliki relasi dengan model User
 * untuk mengetahui siapa yang melakukan aktivitas tersebut.
 */
class ActivityLog extends Model
{
    /**
     * Menentukan kolom yang boleh diisi secara mass assignment.
     *
     * Dengan pengaturan ini, Laravel hanya mengizinkan
     * kolom yang tercantum di bawah untuk diisi secara massal
     * menggunakan metode seperti create() dan update().
     *
     * @var array<int, string>
     */
    protected $fillable = [

        // ID pengguna yang melakukan aktivitas.
        'user_id',

        // Jenis aktivitas yang dilakukan, misalnya Tambah Alat.
        'activity',

        // Penjelasan mengenai aktivitas yang dilakukan.
        'description',

        // Jenis model atau data yang berkaitan dengan aktivitas.
        'subject_type',

        // ID data yang berkaitan dengan aktivitas.
        'subject_id',

        // Alamat IP pengguna ketika melakukan aktivitas.
        'ip_address',
    ];

    /**
     * Relasi antara ActivityLog dengan User.
     *
     * Setiap catatan aktivitas dimiliki oleh satu pengguna
     * yang melakukan aktivitas tersebut.
     *
     * Relasi ini menggunakan kolom user_id pada tabel activity_logs
     * yang mengarah ke kolom id pada tabel users.
     *
     * Melalui relasi ini, sistem dapat mengambil informasi
     * pengguna seperti nama, email, dan role yang tercatat
     * sebagai pelaku aktivitas.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        // Menghubungkan ActivityLog dengan model User.
        return $this->belongsTo(User::class);
    }
}
