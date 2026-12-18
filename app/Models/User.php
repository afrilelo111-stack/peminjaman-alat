<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'nama_lengkap',
    'nomor_hp',
    'alamat',
    'nisn',
    'latitude',
    'longitude',
])]
#[Hidden([
    'password',
    'remember_token',
    'nama_lengkap',
    'nomor_hp',
    'alamat',
    'nisn',
    'latitude',
    'longitude',
])]
class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function requiresIdentity(): bool
    {
        return $this->role === 'user';
    }

    /**
     * Identitas dianggap lengkap hanya jika data utama pada user
     * sudah terisi valid (telah disetujui petugas/admin sebelumnya).
     */
    public function hasCompletedIdentity(): bool
    {
        return filled($this->nama_lengkap)
            && filled($this->nomor_hp)
            && filled($this->alamat)
            && is_string($this->nisn)
            && preg_match('/^[0-9]{10}$/', $this->nisn) === 1;
    }

    public function hasLocation(): bool
    {
        return is_numeric($this->latitude) && is_numeric($this->longitude);
    }

    public function identityStatusLabel(): string
    {
        if (! $this->requiresIdentity()) {
            return 'Tidak Diperlukan';
        }

        if ($this->hasPendingIdentitySubmission()) {
            return 'Menunggu Persetujuan';
        }

        if ($this->hasLatestIdentitySubmissionRejected()) {
            return 'Ditolak';
        }

        return $this->hasCompletedIdentity()
            ? 'Identitas Lengkap'
            : 'Identitas Belum Lengkap';
    }

    public function identitySubmissions(): HasMany
    {
        return $this->hasMany(IdentitySubmission::class, 'user_id');
    }

    public function latestIdentitySubmission(): ?IdentitySubmission
    {
        return $this->identitySubmissions()->latest()->first();
    }

    public function hasPendingIdentitySubmission(): bool
    {
        return $this->identitySubmissions()
            ->where('status', IdentitySubmission::STATUS_PENDING)
            ->exists();
    }

    public function hasLatestIdentitySubmissionRejected(): bool
    {
        $latest = $this->latestIdentitySubmission();

        return $latest && $latest->status === IdentitySubmission::STATUS_REJECTED;
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'peminjam_id');
    }

    public function peminjamanDisetujui(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'disetujui_oleh');
    }

    public function pengembalianSebagaiPetugas(): HasMany
    {
        return $this->hasMany(Pengembalian::class, 'petugas_id');
    }

    /**
     * Menghapus seluruh sesi database milik pengguna.
     *
     * Sesi saat ini dapat dikecualikan agar pengguna yang sedang login
     * tidak ikut keluar ketika memperbarui password.
     */
    public function invalidateSessions(?string $exceptSessionId = null): void
    {
        $table = (string) config('session.table', 'sessions');

        DB::table($table)
            ->where('user_id', $this->getKey())
            ->when($exceptSessionId !== null, function ($query) use ($exceptSessionId) {
                $query->where('id', '!=', $exceptSessionId);
            })
            ->delete();
    }

    /**
     * Membuat remember token baru untuk membatalkan cookie "remember me" lama.
     */
    public function rotateRememberToken(): void
    {
        $this->forceFill([
            'remember_token' => Str::random(60),
        ])->save();
    }
}
