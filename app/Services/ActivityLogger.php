<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Service ActivityLogger
 *
 * Class ini bertugas menangani proses pencatatan aktivitas
 * pengguna ke dalam tabel activity_logs.
 *
 * Pencatatan aktivitas dilakukan ketika pengguna melakukan
 * tindakan tertentu di dalam sistem, seperti:
 * - Menambahkan data.
 * - Memperbarui data.
 * - Menghapus data.
 *
 * Informasi yang dicatat meliputi:
 * - ID pengguna yang melakukan aktivitas.
 * - Jenis aktivitas yang dilakukan.
 * - Keterangan atau deskripsi aktivitas.
 * - Jenis data yang berkaitan dengan aktivitas.
 * - ID data yang berkaitan dengan aktivitas.
 * - Alamat IP pengguna.
 *
 * Dengan adanya service ini, proses pencatatan aktivitas
 * dapat digunakan kembali oleh berbagai controller
 * tanpa harus menulis kode pencatatan secara berulang.
 */
class ActivityLogger
{
    /**
     * Mencatat aktivitas pengguna ke dalam database.
     *
     * Method ini digunakan untuk menyimpan informasi aktivitas
     * pengguna ke tabel activity_logs.
     *
     * ID pengguna dan alamat IP diambil secara otomatis
     * dari pengguna yang sedang mengakses sistem.
     *
     * Jika aktivitas berkaitan dengan suatu data tertentu,
     * objek data tersebut dapat dikirim melalui parameter $subject.
     *
     * @param string $activity Jenis aktivitas yang dilakukan,
     *                         misalnya Tambah Alat atau Hapus Kategori.
     *
     * @param string $description Keterangan yang menjelaskan
     *                            aktivitas secara lebih terperinci.
     *
     * @param Model|null $subject Model atau data yang berkaitan
     *                            dengan aktivitas. Bersifat opsional.
     *
     * @return void Method ini tidak mengembalikan nilai.
     */
    public static function log(
        string $activity,
        string $description,
        ?Model $subject = null
    ): void {

        // Membuat catatan aktivitas baru ke dalam database.
        ActivityLog::create([

            // Mengambil ID pengguna yang sedang login.
            // Jika tidak ada pengguna yang login, nilainya menjadi null.
            'user_id' => Auth::id(),

            // Menyimpan jenis aktivitas yang dilakukan.
            'activity' => $activity,

            // Menyimpan keterangan atau penjelasan aktivitas.
            'description' => $description,

            // Mengambil nama class model yang berkaitan dengan aktivitas.
            // Jika tidak ada objek subject, nilainya menjadi null.
            'subject_type' => $subject ? get_class($subject) : null,

            // Mengambil ID dari data yang berkaitan dengan aktivitas.
            // Operator null-safe (?->) mencegah error jika subject bernilai null.
            'subject_id' => $subject?->getKey(),

            // Mengambil alamat IP pengguna yang mengakses sistem.
            'ip_address' => request()->ip(),
        ]);
    }
}
