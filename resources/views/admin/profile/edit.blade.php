@extends('layouts.admin')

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
                        AKUN SISTEM
                    </span>
                    <span class="bg-[#237DE1] text-white font-mono-tech text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-lg border border-[#1A1D2B] hard-shadow-sm">
                        PERAN: ADMIN
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-tight text-[#1A1D2B] mt-2">
                    Profil Administrator
                </h1>
            </div>
            <a href="{{ route('admin.dashboard') }}" 
               class="tactile-btn inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-2 font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B] hard-shadow-sm self-start sm:self-auto">
                &larr; Dasbor
            </a>
        </div>

        {{-- NOTIFIKASI STATUS & ERROR --}}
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

        @if (session('error'))
            <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] text-white p-3.5 font-mono-tech text-xs font-bold hard-shadow-sm flex items-center gap-2">
                <span>✕</span> {{ session('error') }}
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
                <label for="current_password" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Kata Sandi Saat Ini</label>
                <input id="current_password" name="current_password" type="password" 
                       class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:outline-none focus:bg-white">
                @error('current_password', 'updatePassword')
                    <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                @enderror
            </div>

            <div class="space-y-1">
                <label for="password" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Kata Sandi Baru</label>
                <input id="password" name="password" type="password" 
                       class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:outline-none focus:bg-white">
                @error('password', 'updatePassword')
                    <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                @enderror
            </div>

            <div class="space-y-1">
                <label for="password_confirmation" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Konfirmasi Kata Sandi Baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" 
                       class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:outline-none focus:bg-white">
                @error('password_confirmation', 'updatePassword')
                    <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                @enderror
            </div>

            <div class="pt-2">
                <button type="submit" 
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-6 py-3 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm">
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>

        <hr class="border-t-2 border-[#1A1D2B]">

        {{-- SECTION 3: HAPUS AKUN ADMIN --}}
        @php
            $totalAdmin = \App\Models\User::where('role', 'admin')->count();
            $jumlahPersetujuan = \App\Models\Peminjaman::where('disetujui_oleh', $user->id)->count();
            $jumlahPengembalian = \App\Models\Pengembalian::where('petugas_id', $user->id)->count();
            $totalTransaksi = $jumlahPersetujuan + $jumlahPengembalian;
        @endphp

        <div class="space-y-4 bg-[#F8F5EE] p-6 rounded-2xl border-2 border-[#1A1D2B]">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#EC5928] flex items-center gap-2">
                    <span>⚠️</span> Hapus Akun Administrator
                </h2>
                <span class="rounded-md border border-[#1A1D2B] bg-[#F2E7C9] px-2.5 py-0.5 font-mono-tech text-[11px] font-bold text-[#1A1D2B]">
                    Total Admin Aktif: {{ $totalAdmin }} Akun
                </span>
            </div>

            <p class="font-mono-tech text-xs text-[#5C6475] leading-relaxed">
                Menghapus akun administrator akan mencabut akses panel admin Anda secara permanen. Sistem tetap memerlukan minimal 1 akun admin aktif agar pengelolaan laboratorium tidak terputus.
            </p>

            @error('password', 'userDeletion')
                <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-3.5 py-2 font-mono-tech text-xs font-bold text-white">
                    ✕ {{ $message }}
                </div>
            @enderror

            <div>
                <button type="button" onclick="openDeleteAdminModal()"
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#1A1D2B] px-6 py-3 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm hover:bg-[#EC5928] transition-colors">
                    Hapus Akun Admin
                </button>
            </div>
        </div>

    </div>

</div>

{{-- ============ POP-UP MODAL PEMBERITAHUAN HAPUS AKUN ADMIN ============ --}}
<div id="deleteAdminModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#1A1D2B]/60 backdrop-blur-[2px] p-4">
    <div class="w-full max-w-md rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden">
        
        {{-- Header Modal --}}
        <div class="flex items-center justify-between border-b-2 border-[#1A1D2B] bg-[#EC5928] px-5 py-3.5 text-white">
            <span class="font-mono-tech text-xs font-extrabold uppercase tracking-wider">
                ⚠️ Pemberitahuan Hapus Akun Admin
            </span>
            <button type="button" onclick="closeDeleteAdminModal()" class="flex h-7 w-7 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#1A1D2B] font-bold hover:bg-[#F2E7C9]">
                ✕
            </button>
        </div>

        {{-- Isi Modal --}}
        <form method="post" action="{{ route('admin.profile.destroy') }}" class="p-6 space-y-5">
            @csrf
            @method('delete')

            {{-- Kotak Pemberitahuan Status Admin & Transaksi --}}
            <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9] p-4 space-y-3">
                <p class="font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B]">
                    Ringkasan Dampak Penghapusan:
                </p>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="rounded-lg border border-[#1A1D2B] bg-white p-2.5 text-center">
                        <span class="block text-xl font-extrabold text-[#237DE1]">{{ $totalAdmin }}</span>
                        <span class="font-mono-tech text-[10px] font-bold uppercase text-[#5C6475]">Total Admin</span>
                    </div>
                    <div class="rounded-lg border border-[#1A1D2B] bg-white p-2.5 text-center">
                        <span class="block text-xl font-extrabold text-[#EC5928]">{{ $totalTransaksi }}</span>
                        <span class="font-mono-tech text-[10px] font-bold uppercase text-[#5C6475]">Riwayat Transaksi</span>
                    </div>
                </div>

                @if ($totalAdmin <= 1)
                    <div class="rounded-lg border border-[#1A1D2B] bg-[#EC5928] p-2.5 font-mono-tech text-[11px] font-bold text-white leading-relaxed">
                        ⛔ Peringatan: Anda adalah satu-satunya administrator tersisa. Tambahkan admin lain terlebih dahulu sebelum menghapus akun ini.
                    </div>
                @else
                    <p class="font-mono-tech text-[11px] font-medium text-[#1A1D2B] leading-relaxed">
                        Akun admin Anda akan dinonaktifkan secara permanen, sedangkan <strong>{{ $totalTransaksi }} riwayat transaksi</strong> dan data inventaris sistem tetap aman tersimpan.
                    </p>
                @endif
            </div>

            {{-- Input Konfirmasi Password --}}
            <div class="space-y-1.5">
                <label for="admin_delete_password" class="font-mono-tech text-xs font-bold uppercase text-[#1A1D2B]">
                    Konfirmasi Kata Sandi Admin <span class="text-[#EC5928]">*</span>
                </label>
                <input id="admin_delete_password" name="password" type="password" placeholder="Masukkan kata sandi Anda..." required
                       {{ $totalAdmin <= 1 ? 'disabled' : '' }}
                       class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:outline-none focus:bg-white disabled:opacity-50">
                @error('password', 'userDeletion')
                    <span class="block font-mono-tech text-xs font-bold text-[#EC5928]">✕ {{ $message }}</span>
                @enderror
            </div>

            {{-- Tombol Aksi Modal --}}
            <div class="flex items-center justify-end gap-3 pt-2 border-t-2 border-[#1A1D2B]/15">
                <button type="button" onclick="closeDeleteAdminModal()"
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-2.5 font-mono-tech text-xs font-bold uppercase text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9]">
                    Batal
                </button>
                @if ($totalAdmin > 1)
                    <button type="submit"
                            class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-5 py-2.5 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm hover:bg-[#d94b1c]">
                        Ya, Hapus Akun Admin
                    </button>
                @endif
            </div>
        </form>

    </div>
</div>

<script>
    const deleteAdminModal = document.getElementById('deleteAdminModal');
    const adminPasswordInput = document.getElementById('admin_delete_password');

    function openDeleteAdminModal() {
        deleteAdminModal.classList.remove('hidden');
        deleteAdminModal.classList.add('flex');
        setTimeout(() => adminPasswordInput?.focus(), 50);
    }

    function closeDeleteAdminModal() {
        deleteAdminModal.classList.add('hidden');
        deleteAdminModal.classList.remove('flex');
    }

    deleteAdminModal?.addEventListener('click', function(e) {
        if (e.target === deleteAdminModal) closeDeleteAdminModal();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !deleteAdminModal.classList.contains('hidden')) {
            closeDeleteAdminModal();
        }
    });

    @if ($errors->userDeletion->isNotEmpty())
        document.addEventListener('DOMContentLoaded', openDeleteAdminModal);
    @endif
</script>
@endsection