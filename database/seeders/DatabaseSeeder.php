<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Buat akun awal yang belum ada.
     *
     * Password dibaca dari environment (lihat config/seeding.php). Akun yang
     * sudah ada tidak diubah, sehingga aman dijalankan setelah impor data.
     */
    public function run(): void
    {
        foreach (['admin', 'petugas', 'user'] as $role) {
            $settings = config("seeding.accounts.{$role}");

            if (! is_array($settings) || blank($settings['email'] ?? null)) {
                $this->command?->warn("Akun {$role} dilewati: email belum dikonfigurasi.");
                continue;
            }

            $email = (string) $settings['email'];
            $password = $settings['password'] ?? null;

            if (blank($password)) {
                if (app()->environment(['local', 'testing'])) {
                    // Hanya untuk kenyamanan development lokal.
                    $password = 'password';
                } else {
                    $this->command?->warn(
                        "Akun {$email} dilewati: isi SEED_".strtoupper($role).'_PASSWORD (minimal 8 karakter).'
                    );

                    continue;
                }
            }

            if (mb_strlen((string) $password) < 8) {
                throw new RuntimeException(
                    'SEED_'.strtoupper($role).'_PASSWORD minimal 8 karakter.'
                );
            }

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => (string) ($settings['name'] ?? ucfirst($role)),
                    'password' => Hash::make((string) $password),
                    'role' => $role,
                ]
            );

            if ($user->wasRecentlyCreated) {
                $this->command?->info("Akun {$role} dibuat: {$email}");
            } else {
                $this->command?->line("Akun {$email} sudah ada, password tidak diubah.");
            }
        }
    }
}
