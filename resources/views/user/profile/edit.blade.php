@extends('layouts.user') <!-- Sesuaikan dengan nama layout master user Anda, misal: layouts.user atau user.layouts.app -->

@section('content')
<div class="max-w-3xl mx-auto py-6 px-4">

    <!-- KARTU UTAMA PROFIL -->
    <div class="bg-white rounded-3xl border-2 border-[#1A1D2B] p-6 sm:p-10 hard-shadow space-y-8">
        
        <!-- HEADER KARTU & BADGE ROLE -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b-2 border-[#1A1D2B] pb-6 gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="bg-[#EC5928] text-white font-mono-tech text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-lg border border-[#1A1D2B] hard-shadow-sm">
                        PENGATURAN AKUN
                    </span>
                    <span class="bg-[#237DE1] text-white font-mono-tech text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-lg border border-[#1A1D2B] hard-shadow-sm">
                        ROLE: {{ strtoupper($user->role) }}
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-tight text-[#1A1D2B] mt-2">
                    Profil Pengguna
                </h1>
            </div>
            <a href="javascript:history.back()" 
               class="tactile-btn inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-2 font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B] hard-shadow-sm self-start sm:self-auto">
                &larr; Kembali
            </a>
        </div>

        <!-- NOTIFIKASI BERHASIL -->
        @if (session('status') === 'profile-updated')
            <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] text-white p-3 font-mono-tech text-xs hard-shadow-sm flex items-center gap-2">
                <span>✅</span> Informasi profil berhasil diperbarui!
            </div>
        @endif

        @if (session('status') === 'password-updated')
            <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] text-white p-3 font-mono-tech text-xs hard-shadow-sm flex items-center gap-2">
                <span>🔒</span> Kata sandi berhasil diperbarui!
            </div>
        @endif

        <!-- FORM 1: INFORMASI DASAR (NAMA & EMAIL) -->
        <form method="post" action="{{ route('user.profile.update') }}" class="space-y-4">
            @csrf
            @method('patch')

            <h2 class="font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#1A1D2B] flex items-center gap-2">
                <span>👤</span> Informasi Dasar
            </h2>

            <div class="space-y-1">
                <label for="name" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus
                       class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:outline-none focus:bg-white">
                @error('name')
                    <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                @enderror
            </div>

            <div class="space-y-1">
                <label for="email" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Alamat Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                       class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:outline-none focus:bg-white">
                @error('email')
                    <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                @enderror
            </div>

            <div class="pt-2">
                <button type="submit" 
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-6 py-3 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm">
                    Simpan Perubahan
                </button>
            </div>
        </form>

        <hr class="border-t-2 border-[#1A1D2B]">

        <!-- FORM 2: PERBARUI KATA SANDI -->
        <form method="post" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            @method('put')

            <h2 class="font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#1A1D2B] flex items-center gap-2">
                <span>🔑</span> Perbarui Kata Sandi
            </h2>

            <div class="space-y-1">
                <label for="current_password" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Password Saat Ini</label>
                <input id="current_password" name="current_password" type="password" 
                       class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:outline-none focus:bg-white">
                @error('current_password', 'updatePassword')
                    <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                @enderror
            </div>

            <div class="space-y-1">
                <label for="password" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Password Baru</label>
                <input id="password" name="password" type="password" 
                       class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:outline-none focus:bg-white">
                @error('password', 'updatePassword')
                    <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                @enderror
            </div>

            <div class="space-y-1">
                <label for="password_confirmation" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Konfirmasi Password Baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" 
                       class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:outline-none focus:bg-white">
                @error('password_confirmation', 'updatePassword')
                    <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                @enderror
            </div>

            <div class="pt-2">
                <button type="submit" 
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-6 py-3 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm">
                    Perbarui Password
                </button>
            </div>
        </form>

        <hr class="border-t-2 border-[#1A1D2B]">

        <!-- SECTION 3: HAPUS AKUN -->
        <div class="space-y-4 bg-[#F8F5EE] p-6 rounded-2xl border-2 border-[#1A1D2B]">
            <h2 class="font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#EC5928] flex items-center gap-2">
                <span>⚠️</span> Hapus Akun
            </h2>
            <p class="font-mono-tech text-xs text-[#5C6475] leading-relaxed">
                Setelah akun Anda dihapus, seluruh data peminjaman dan riwayat Anda akan hilang secara permanen dari sistem laboratorium.
            </p>

            <form method="post" action="{{ route('user.profile.destroy') }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun ini secara permanen?');" class="space-y-3">
                @csrf
                @method('delete')

                <div class="space-y-1">
                    <label for="delete_password" class="font-mono-tech text-xs font-bold uppercase text-[#1A1D2B]">Masukkan Password untuk Konfirmasi</label>
                    <input id="delete_password" name="password" type="password" placeholder="Password Anda" required
                           class="w-full rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:outline-none">
                    @error('password', 'userDeletion')
                        <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" 
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#1A1D2B] px-6 py-3 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm hover:bg-red-600">
                    Hapus Akun Permanen
                </button>
            </form>
        </div>

    </div>

</div>
@endsection