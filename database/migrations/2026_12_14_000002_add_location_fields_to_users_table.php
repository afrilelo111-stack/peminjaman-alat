<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan koordinat lokasi rumah pengguna.
     *
     * Kolom dibuat nullable agar akun lama tetap aman dan lokasi
     * tidak menjadi pengganti alamat rumah.
     *
     * Presisi 7 angka di belakang koma cukup untuk kebutuhan
     * penandaan titik rumah (sekitar 1 cm).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('nisn');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
    }

    /**
     * Menghapus kolom lokasi rumah pengguna.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
