<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SetUserPassword extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:user-password {email : Email pengguna yang akan diubah}';

    /**
     * @var string
     */
    protected $description = 'Mengatur ulang password pengguna dengan input tersembunyi';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error("Pengguna dengan email {$email} tidak ditemukan.");

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password baru (minimal 8 karakter)');
        $confirmation = (string) $this->secret('Ulangi password baru');

        if (mb_strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');

            return self::FAILURE;
        }

        if (! hash_equals($password, $confirmation)) {
            $this->error('Konfirmasi password tidak sama.');

            return self::FAILURE;
        }

        $user->forceFill([
            'password' => Hash::make($password),
            // Membatalkan cookie "remember me" di perangkat lain.
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
        }

        $this->info("Password untuk {$email} berhasil diubah.");

        return self::SUCCESS;
    }
}
