<?php

namespace App\Support;

use App\Models\User;

/**
 * Menentukan tujuan redirect berdasarkan role pengguna yang sedang login.
 *
 * Aplikasi tidak memiliki route dashboard global; setiap role memiliki
 * halaman utama masing-masing.
 */
class RoleRedirect
{
    /**
     * Nama route halaman utama sesuai role pengguna.
     */
    public static function routeName(?User $user): string
    {
        return match ($user?->role) {
            'admin' => 'admin.dashboard',
            'petugas' => 'petugas.dashboard',
            'user' => 'user.alats.index',
            default => abort(403, 'Peran pengguna tidak valid.'),
        };
    }

    /**
     * URL halaman utama sesuai role pengguna.
     *
     * @param  array<string, mixed>  $query
     */
    public static function url(?User $user, array $query = []): string
    {
        return route(self::routeName($user), $query);
    }
}
