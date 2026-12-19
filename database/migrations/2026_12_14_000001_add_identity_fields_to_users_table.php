<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan data identitas pengguna.
     *
     * Seluruh kolom dibuat nullable agar akun lama tetap dapat digunakan
     * tanpa perlu mengisi identitas terlebih dahulu.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nama_lengkap')->nullable()->after('role');
            $table->string('nomor_hp', 30)->nullable()->after('nama_lengkap');
            $table->text('alamat')->nullable()->after('nomor_hp');
            $table->string('nisn', 10)->nullable()->unique()->after('alamat');
        });
    }

    /**
     * Menghapus kolom identitas pengguna.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_nisn_unique');
            $table->dropColumn(['nama_lengkap', 'nomor_hp', 'alamat', 'nisn']);
        });
    }
};
