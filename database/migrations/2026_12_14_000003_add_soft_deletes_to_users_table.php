<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mengaktifkan soft delete pada akun pengguna.
     *
     * Akun yang dihapus tetap tersimpan di database agar foreign key pada
     * riwayat peminjaman dan pengembalian tidak dilanggar. Akun tersebut
     * tidak lagi dapat digunakan untuk login dan tidak muncul pada daftar
     * pengguna aktif.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
