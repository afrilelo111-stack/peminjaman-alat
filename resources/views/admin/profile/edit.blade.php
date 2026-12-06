@extends('layouts.admin') <!-- Sesuaikan dengan nama layout master admin Anda, misal: layouts.admin atau admin.layouts.app -->

@section('title', 'Profil Administrator')

@section('header', 'Pengaturan Profil Admin')

@section('content')
<div class="max-w-3xl mx-auto py-2">

    <div class="bg-white rounded-3xl border-2 border-[#1A1D2B] p-6 sm:p-10 hard-shadow space-y-8">
        
        {{-- HEADER KARTU & BADGE ROLE --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b-2 border-[#1A1D2B] pb-6 gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="bg-[#1A1D2B] text-white font-mono-tech text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-lg border border-[#1A1D2B] hard-shadow-sm">
                        SYSTEM ACCOUNT
                    </span>
                    <span class="bg-[#237DE1] text-white font-mono-tech text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-lg border border-[#1A1D2B] hard-shadow-sm">
                        ROLE: ADMIN
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-tight text-[#1A1D2B] mt-2">
                    Profil Administrator
                </h1>
            </div>
            <a href="{{ route('admin.dashboard') }}" 
               class="tactile-btn inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-2 font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B] hard-shadow-sm self-start sm:self-auto">
                &larr; Dashboard
            </a>
        </div>

        {{-- NOTIFIKASI STATUS --}}
        @if (session('status') === 'profile-updated')
            <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] text-white p-3 font-mono-tech text-xs hard-shadow-sm flex items-center gap-2">
                <span>✅</span> Informasi profil admin berhasil diperbarui!
            </div>
        @endif

        @if (session('status') === 'password-updated')
            <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] text-white p-3 font-mono-tech text-xs hard-shadow-sm flex items-center gap-2">
                <span>🔒</span> Kata sandi admin berhasil diperbarui!
            </div>
        @endif

        {{-- FORM 1: INFORMASI DASAR --}}
        <form method="post" action="{{ route('admin.profile.update') }}" class="space-y-4">
            @csrf
            @method('patch')

            <h2 class="font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#1A1D2B] flex items-center gap-2">
                <span>👤</span> Informasi Identitas Admin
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
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-6 py-3 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm hover:bg-[#1d69bf]">
                    Simpan Perubahan
                </button>
            </div>
        </form>

        <hr class="border-t-2 border-[#1A1D2B]">

        {{-- FORM 2: UBAH PASSWORD --}}
        <form method="post" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            @method('put')

            <h2 class="font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#1A1D2B] flex items-center gap-2">
                <span>🔑</span> Keamanan Kata Sandi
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

    </div>

</div>
@endsection