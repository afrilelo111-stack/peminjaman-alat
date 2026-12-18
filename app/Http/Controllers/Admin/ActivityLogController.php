<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /**
     * Menampilkan daftar riwayat aktivitas pengguna.
     *
     * Fungsi ini digunakan oleh admin untuk melihat aktivitas
     * yang tercatat di dalam sistem, seperti menambah, mengubah,
     * atau menghapus data.
     *
     * Admin dapat mencari aktivitas berdasarkan nama pengguna,
     * jenis aktivitas, atau keterangan aktivitas.
     *
     * Admin juga dapat memfilter aktivitas berdasarkan role
     * pengguna dan jenis aktivitas.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:admin,petugas,user'],
            'activity' => ['nullable', 'string', 'max:100'],
        ]);
        $search = $validated['search'] ?? null;
        $role = $validated['role'] ?? null;
        $activity = $validated['activity'] ?? null;

        // Mengambil data riwayat aktivitas dari database.
        // with('user') digunakan untuk mengambil informasi pengguna
        // yang melakukan aktivitas agar tidak perlu mengambilnya satu per satu.
        $logs = ActivityLog::with('user')

            // Memeriksa apakah admin memasukkan kata kunci pencarian.
            // Jika ada, sistem akan mencari aktivitas yang sesuai.
            ->when($search, function ($query, $search) {

                // Mengelompokkan beberapa kondisi pencarian.
                // Sistem akan mencocokkan kata kunci dengan salah satu
                // dari kolom aktivitas, deskripsi, atau nama pengguna.
                $query->where(function ($q) use ($search) {

                    // Mencari berdasarkan jenis atau nama aktivitas.
                    $q->where('activity', 'like', "%{$search}%")

                        // Mencari berdasarkan keterangan atau deskripsi aktivitas.
                        ->orWhere('description', 'like', "%{$search}%")

                        // Mencari berdasarkan nama pengguna yang melakukan aktivitas.
                        ->orWhereHas('user', function ($user) use ($search) {
                            $user->where('name', 'like', "%{$search}%");
                        });
                });
            })

            // Memfilter aktivitas berdasarkan role pengguna.
            // Contohnya: admin, petugas, atau user.
            ->when($role, function ($query, $role) {
                $query->whereHas('user', function ($user) use ($role) {
                    $user->where('role', $role);
                });
            })

            // Memfilter aktivitas berdasarkan jenis aktivitas.
            // Contohnya: Tambah Pengguna, Ubah Alat, atau Hapus Kategori.
            ->when($activity, function ($query, $activity) {
                $query->where('activity', $activity);
            })

            // Mengurutkan data berdasarkan waktu terbaru terlebih dahulu.
            ->latest()

            // Membatasi jumlah data yang ditampilkan menjadi 15 data per halaman.
            ->paginate(15)

            // Mempertahankan pencarian dan filter ketika admin berpindah halaman.
            ->withQueryString();

        // Mengambil daftar jenis aktivitas yang tersedia di database.
        // Data ini digunakan untuk mengisi pilihan filter aktivitas.
        $activities = ActivityLog::query()
            ->select('activity')
            ->distinct()
            ->orderBy('activity')
            ->pluck('activity');

        // Menyediakan pilihan role untuk filter.
        $roles = [
            'admin',
            'petugas',
            'user',
        ];

        // Mengirim data riwayat aktivitas, pilihan filter,
        // dan nilai filter yang sedang digunakan ke halaman admin.
        return view('admin.activity-logs.index', compact(
            'logs',
            'activities',
            'roles'
        ))->with('filters', [
            'search' => $request->search,
            'role' => $request->role,
            'activity' => $request->activity,
        ]);
    }
}
