<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyimpan pengajuan perubahan/penambahan identitas pengguna.
     *
     * User tidak langsung mengubah data utama di tabel users.
     * Setiap pengajuan disimpan di sini, dan petugas dapat
     * menyetujui atau menolak pengajuan tersebut.
     */
    public function up(): void
    {
        Schema::create('identity_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama_lengkap');
            $table->string('nomor_hp', 30);
            $table->text('alamat');
            $table->string('nisn', 10);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('status', 20)->default('Menunggu'); // Menunggu, Disetujui, Ditolak
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity_submissions');
    }
};
