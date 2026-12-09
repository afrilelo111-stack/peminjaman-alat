<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Akun Awal (Seeder)
    |--------------------------------------------------------------------------
    |
    | Password akun awal dibaca dari environment variable, bukan ditulis di
    | dalam kode. Di produksi, isi SEED_*_PASSWORD (minimal 8 karakter) sebelum
    | menjalankan `php artisan db:seed`. Akun dengan password kosong akan
    | dilewati, sehingga data hasil impor tidak tertimpa.
    |
    */

    'accounts' => [

        'admin' => [
            'email' => env('SEED_ADMIN_EMAIL', 'admin@gmail.com'),
            'name' => env('SEED_ADMIN_NAME', 'Admin'),
            'password' => env('SEED_ADMIN_PASSWORD'),
        ],

        'petugas' => [
            'email' => env('SEED_PETUGAS_EMAIL', 'petugas@gmail.com'),
            'name' => env('SEED_PETUGAS_NAME', 'Petugas'),
            'password' => env('SEED_PETUGAS_PASSWORD'),
        ],

        'user' => [
            'email' => env('SEED_USER_EMAIL', 'user@gmail.com'),
            'name' => env('SEED_USER_NAME', 'User'),
            'password' => env('SEED_USER_PASSWORD'),
        ],

    ],

];
