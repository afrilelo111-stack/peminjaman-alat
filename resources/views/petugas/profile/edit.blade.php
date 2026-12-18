@extends('layouts.petugas')

@section('title', 'Profil Petugas Lab')

@section('header', 'Pengaturan Profil Petugas')

@section('content')
<div class="max-w-3xl mx-auto py-2">

    <div class="bg-white rounded-3xl border-2 border-[#1A1D2B] p-6 sm:p-10 hard-shadow space-y-8">
        
        <!-- HEADER KARTU & BADGE ROLE -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b-2 border-[#1A1D2B] pb-6 gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="bg-[#1A1D2B] text-white font-mono-tech text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-lg border border-[#1A1D2B] hard-shadow-sm">
                        AKUN PETUGAS
                    </span>
                    <span class="bg-[#EC5928] text-white font-mono-tech text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-lg border border-[#1A1D2B] hard-shadow-sm">
                        PERAN: PETUGAS
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-tight text-[#1A1D2B] mt-2">
                    Profil Petugas Lab
                </h1>
            </div>
            <a href="{{ route('petugas.dashboard') }}" 
               class="tactile-btn inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-2 font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B] hard-shadow-sm self-start sm:self-auto">
                &larr; Dasbor
            </a>
        </div>

        <!-- NOTIFIKASI STATUS -->
        @if (session('status') === 'profile-updated')
            <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] text-white p-3 font-mono-tech text-xs hard-shadow-sm flex items-center gap-2">
                <span>✅</span> Informasi profil petugas berhasil diperbarui!
            </div>
        @endif

        @if (session('status') === 'password-updated')
            <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] text-white p-3 font-mono-tech text-xs hard-shadow-sm flex items-center gap-2">
                <span>🔒</span> Kata sandi petugas berhasil diperbarui!
            </div>
        @endif

        <!-- FORM 1: INFORMASI DASAR -->
        <form method="post" action="{{ route('petugas.profile.update') }}" class="space-y-4">
            @csrf
            @method('patch')

            <h2 class="font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#1A1D2B] flex items-center gap-2">
                <span>👤</span> Informasi Identitas Petugas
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

        <!-- FORM 2: UBAH PASSWORD -->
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

        <!-- SECTION 3: HAPUS AKUN DENGAN POP-UP PEMBERITAHUAN TRANSAKSI -->
        @php
            $jumlahPersetujuan = \App\Models\Peminjaman::where('disetujui_oleh', $user->id)->count();
            $jumlahPengembalian = \App\Models\Pengembalian::where('petugas_id', $user->id)->count();
            $totalTransaksi = $jumlahPersetujuan + $jumlahPengembalian;
        @endphp

        <div class="space-y-4 bg-[#F8F5EE] p-6 rounded-2xl border-2 border-[#1A1D2B]">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#EC5928] flex items-center gap-2">
                    <span>⚠️</span> Hapus Akun Petugas
                </h2>
                <span class="rounded-md border border-[#1A1D2B] bg-[#F2E7C9] px-2.5 py-0.5 font-mono-tech text-[11px] font-bold text-[#1A1D2B]">
                    Tercatat {{ $totalTransaksi }} Transaksi
                </span>
            </div>

            <p class="font-mono-tech text-xs text-[#5C6475] leading-relaxed">
                Menghapus akun akan menonaktifkan akses petugas Anda secara permanen. Riwayat transaksi yang pernah Anda tangani akan tetap tersimpan untuk keperluan audit laboratorium.
            </p>

            @error('password', 'userDeletion')
                <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-3.5 py-2 font-mono-tech text-xs font-bold text-white">
                    ✕ {{ $message }}
                </div>
            @enderror

            <div>
                <button type="button" onclick="openDeleteModal()"
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#1A1D2B] px-6 py-3 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm hover:bg-[#EC5928] transition-colors">
                    Hapus Akun Permanen
                </button>
            </div>
        </div>

    </div>

</div>

<!-- ============ POP-UP MODAL KONFIRMASI HAPUS AKUN ============ -->
<div id="deleteAccountModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#1A1D2B]/60 backdrop-blur-[2px] p-4">
    <div class="w-full max-w-md rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden animate-[fadeIn_0.15s_ease-out]">
        
        <!-- Header Modal -->
        <div class="flex items-center justify-between border-b-2 border-[#1A1D2B] bg-[#EC5928] px-5 py-3.5 text-white">
            <div class="flex items-center gap-2">
                <span class="font-mono-tech text-xs font-extrabold uppercase tracking-wider">
                    ⚠️ Konfirmasi Penghapusan Akun
                </span>
            </div>
            <button type="button" onclick="closeDeleteModal()" class="flex h-7 w-7 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#1A1D2B] font-bold hover:bg-[#F2E7C9]">
                ✕
            </button>
        </div>

        <!-- Isi Modal -->
        <form method="post" action="{{ route('petugas.profile.destroy') }}" class="p-6 space-y-5">
            @csrf
            @method('delete')

            <!-- Kotak Informasi Jumlah Transaksi -->
            <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9] p-4 space-y-2.5">
                <p class="font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B]">
                    Ringkasan Riwayat Transaksi Anda:
                </p>
                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <div class="rounded-lg border border-[#1A1D2B] bg-white p-2.5 text-center">
                        <span class="block text-xl font-extrabold text-[#237DE1]">{{ $jumlahPersetujuan }}</span>
                        <span class="font-mono-tech text-[10px] font-bold uppercase text-[#5C6475]">Verifikasi Pinjam</span>
                    </div>
                    <div class="rounded-lg border border-[#1A1D2B] bg-white p-2.5 text-center">
                        <span class="block text-xl font-extrabold text-[#EC5928]">{{ $jumlahPengembalian }}</span>
                        <span class="font-mono-tech text-[10px] font-bold uppercase text-[#5C6475]">Proses Kembali</span>
                    </div>
                </div>
                <p class="font-mono-tech text-[11px] font-medium text-[#1A1D2B] pt-1 leading-relaxed">
                    Total <strong>{{ $totalTransaksi }} transaksi</strong> tercatat atas nama akun Anda. Akun akan tetap dihapus, namun log transaksi tersebut akan dipertahankan.
                </p>
            </div>

            <!-- Input Konfirmasi Password -->
            <div class="space-y-1.5">
                <label for="modal_delete_password" class="font-mono-tech text-xs font-bold uppercase text-[#1A1D2B]">
                    Masukkan Kata Sandi untuk Melanjutkan <span class="text-[#EC5928]">*</span>
                </label>
                <input id="modal_delete_password" name="password" type="password" placeholder="Masukkan kata sandi Anda..." required
                       class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:outline-none focus:bg-white">
                @error('password', 'userDeletion')
                    <span class="block font-mono-tech text-xs font-bold text-[#EC5928]">✕ {{ $message }}</span>
                @enderror
            </div>

            <!-- Tombol Aksi Modal -->
            <div class="flex items-center justify-end gap-3 pt-2 border-t-2 border-[#1A1D2B]/15">
                <button type="button" onclick="closeDeleteModal()"
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-2.5 font-mono-tech text-xs font-bold uppercase text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9]">
                    Batal
                </button>
                <button type="submit"
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-5 py-2.5 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm hover:bg-[#d94b1c]">
                    Ya, Hapus Akun
                </button>
            </div>
        </form>

    </div>
</div>

<script>
    const deleteModal = document.getElementById('deleteAccountModal');
    const passwordInput = document.getElementById('modal_delete_password');

    function openDeleteModal() {
        deleteModal.classList.remove('hidden');
        deleteModal.classList.add('flex');
        setTimeout(() => passwordInput?.focus(), 50);
    }

    function closeDeleteModal() {
        deleteModal.classList.add('hidden');
        deleteModal.classList.remove('flex');
    }

    // Tutup modal saat klik area luar atau menekan ESC
    deleteModal?.addEventListener('click', function(e) {
        if (e.target === deleteModal) closeDeleteModal();
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !deleteModal.classList.contains('hidden')) {
            closeDeleteModal();
        }
    });

    // Otomatis buka kembali modal jika terjadi error validasi password
    @if ($errors->userDeletion->isNotEmpty())
        document.addEventListener('DOMContentLoaded', openDeleteModal);
    @endif
</script>
@endsection