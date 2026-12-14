@extends('layouts.user')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 px-4 py-6">

    {{-- HEADER HALAMAN --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <span class="inline-block rounded-lg border border-[#1A1D2B] bg-[#EC5928] px-2.5 py-1 font-mono-tech text-[10px] font-extrabold uppercase text-white hard-shadow-sm">
                Pengaturan Akun
            </span>
            <h1 class="mt-2 text-2xl font-extrabold uppercase tracking-tight text-[#1A1D2B] sm:text-3xl">
                Profil Pengguna
            </h1>
            <p class="mt-1 font-mono-tech text-[11px] font-medium text-[#5C6475]">
                // kelola informasi dasar dan identitas akun Anda
            </p>
        </div>

        <a href="javascript:history.back()"
           class="tactile-btn inline-flex items-center justify-center self-start rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-2 font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B] hard-shadow-sm sm:self-auto">
            &larr; Kembali
        </a>
    </div>

    {{-- NOTIFIKASI --}}
    <div class="space-y-3">
        @if (session('status') === 'profile-updated')
            <div class="flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] p-3 font-mono-tech text-xs text-white hard-shadow-sm">
                <span>✅</span> Informasi profil berhasil diperbarui!
            </div>
        @endif

        @if (session('status') === 'password-updated')
            <div class="flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] p-3 font-mono-tech text-xs text-white hard-shadow-sm">
                <span>🔒</span> Kata sandi berhasil diperbarui!
            </div>
        @endif

        @if (session('success'))
            <div class="flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-emerald-200 p-3 font-mono-tech text-xs text-emerald-950 hard-shadow-sm">
                <span>✅</span> {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-start gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#FFEDD5] p-3 font-mono-tech text-xs text-[#9A3412] hard-shadow-sm">
                <span>⚠️</span>
                <span>{{ session('error') }}</span>
            </div>
        @endif
    </div>

    {{-- DUA CARD BERDAMPINGAN: INFORMASI DASAR & INFORMASI IDENTITAS --}}
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">

        {{-- CARD 1: INFORMASI DASAR --}}
        <section class="flex min-w-0 flex-col rounded-3xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b-2 border-[#1A1D2B] pb-4">
                <div>
                    <h2 class="flex items-center gap-2 font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                        <span>👤</span> Informasi Dasar
                    </h2>
                    <p class="mt-1 font-mono-tech text-[10.5px] font-medium text-[#5C6475]">
                        // identitas akun dan kontak utama
                    </p>
                </div>

                <span class="inline-block rounded-lg border-2 border-[#1A1D2B] bg-[#237DE1] px-2.5 py-1 font-mono-tech text-[10px] font-extrabold uppercase text-white hard-shadow-sm">
                    ROLE: {{ strtoupper($user->role) }}
                </span>
            </div>

            {{-- RINGKASAN AKUN --}}
            <div class="mt-4 flex items-center gap-4 rounded-2xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl border-2 border-[#1A1D2B] bg-[#237DE1] text-2xl font-extrabold text-white hard-shadow-sm"
                     aria-label="Foto profil pengguna">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>

                <div class="min-w-0">
                    <p class="truncate text-lg font-extrabold text-[#1A1D2B]">{{ $user->name }}</p>
                    <p class="truncate font-mono-tech text-xs font-medium text-[#5C6475]">{{ $user->email }}</p>
                    <p class="mt-1 font-mono-tech text-[10px] font-medium text-[#5C6475]">
                        Bergabung sejak {{ $user->created_at?->translatedFormat('d M Y') ?? '—' }}
                    </p>
                </div>
            </div>

            {{-- FORM INFORMASI DASAR --}}
            <form method="post" action="{{ route('user.profile.update') }}" class="mt-5 space-y-4">
                @csrf
                @method('patch')

                <div class="space-y-1">
                    <label for="name" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Nama Lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus
                           class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:bg-white focus:outline-none">
                    @error('name')
                        <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                    @enderror
                </div>

                <div class="space-y-1">
                    <label for="email" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Alamat Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                           class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:bg-white focus:outline-none">
                    @error('email')
                        <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                    @enderror
                </div>

                <div class="pt-1">
                    <button type="submit"
                            class="tactile-btn w-full rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-6 py-3 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm sm:w-auto">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </section>

        {{-- CARD 2: INFORMASI IDENTITAS --}}
        <section class="flex min-w-0 flex-col rounded-3xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow sm:p-7">
            <div class="flex flex-col gap-3 border-b-2 border-[#1A1D2B] pb-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="flex items-center gap-2 font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                        <span>🪪</span> Informasi Identitas
                    </h2>
                    <p class="mt-1 font-mono-tech text-[10.5px] font-medium leading-relaxed text-[#5C6475]">
                        // data identitas untuk keperluan peminjaman alat
                    </p>
                </div>

                <div class="flex flex-col items-start gap-2 sm:items-end">
                    <span class="inline-block rounded-md border-2 border-[#1A1D2B] px-2.5 py-1 font-mono-tech text-[9.5px] font-extrabold uppercase shadow-[2px_2px_0px_#1A1D2B] {{ $user->hasCompletedIdentity() ? 'bg-emerald-200 text-emerald-950' : 'bg-[#FFEDD5] text-[#9A3412]' }}">
                        {{ $user->identityStatusLabel() }}
                    </span>

                    <a href="{{ route('user.identity.edit', ['from' => 'profile']) }}"
                       class="tactile-btn inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm hover:bg-[#1d69bf]">
                        {{ $user->hasCompletedIdentity() ? 'Edit Identitas' : 'Lengkapi Identitas' }}
                    </a>
                </div>
            </div>

            {{-- DATA IDENTITAS --}}
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3 sm:col-span-2">
                    <p class="font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">Nama Lengkap</p>
                    <p class="mt-1 break-words text-[13px] font-bold text-[#1A1D2B]">{{ $user->nama_lengkap ?: '—' }}</p>
                </div>

                <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3">
                    <p class="font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">Nomor HP Aktif</p>
                    <p class="mt-1 break-words font-mono-tech text-[13px] font-bold text-[#1A1D2B]">{{ $user->nomor_hp ?: '—' }}</p>
                </div>

                <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3">
                    <p class="font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">NISN</p>
                    <p class="mt-1 break-words font-mono-tech text-[13px] font-bold tracking-[0.1em] text-[#1A1D2B]">{{ $user->nisn ?: '—' }}</p>
                </div>

                <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3 sm:col-span-2">
                    <p class="font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">Alamat Rumah</p>
                    <p class="mt-1 whitespace-pre-line break-words text-[12.5px] font-medium leading-relaxed text-[#1A1D2B]">{{ $user->alamat ?: '—' }}</p>
                </div>

                <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3">
                    <p class="font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">Latitude</p>
                    <p class="mt-1 break-words font-mono-tech text-[13px] font-bold text-[#1A1D2B]">
                        {{ $user->hasLocation() ? number_format((float) $user->latitude, 7, '.', '') : '—' }}
                    </p>
                </div>

                <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3">
                    <p class="font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">Longitude</p>
                    <p class="mt-1 break-words font-mono-tech text-[13px] font-bold text-[#1A1D2B]">
                        {{ $user->hasLocation() ? number_format((float) $user->longitude, 7, '.', '') : '—' }}
                    </p>
                </div>
            </div>

            {{-- LOKASI RUMAH --}}
            <div class="mt-4">
                <p class="mb-2 font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">
                    Lokasi Rumah <span class="normal-case">(hanya terlihat oleh Anda dan admin)</span>
                </p>
                <x-location-picker
                    :latitude="$user->latitude"
                    :longitude="$user->longitude"
                    :editable="false"
                />
            </div>
        </section>
    </div>

    {{-- CARD KEAMANAN: KATA SANDI & HAPUS AKUN --}}
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">

        {{-- PERBARUI KATA SANDI --}}
        <section class="min-w-0 rounded-3xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow sm:p-7">
            <div class="border-b-2 border-[#1A1D2B] pb-4">
                <h2 class="flex items-center gap-2 font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                    <span>🔑</span> Perbarui Kata Sandi
                </h2>
                <p class="mt-1 font-mono-tech text-[10.5px] font-medium text-[#5C6475]">
                    // gunakan kata sandi yang kuat dan tidak dipakai di tempat lain
                </p>
            </div>

            <form method="post" action="{{ route('password.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('put')

                <div class="space-y-1">
                    <label for="current_password" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Password Saat Ini</label>
                    <input id="current_password" name="current_password" type="password"
                           class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:bg-white focus:outline-none">
                    @error('current_password', 'updatePassword')
                        <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                    @enderror
                </div>

                <div class="space-y-1">
                    <label for="password" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Password Baru</label>
                    <input id="password" name="password" type="password"
                           class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:bg-white focus:outline-none">
                    @error('password', 'updatePassword')
                        <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                    @enderror
                </div>

                <div class="space-y-1">
                    <label for="password_confirmation" class="font-mono-tech text-xs font-bold uppercase text-[#5C6475]">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password"
                           class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:bg-white focus:outline-none">
                    @error('password_confirmation', 'updatePassword')
                        <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                    @enderror
                </div>

                <div class="pt-1">
                    <button type="submit"
                            class="tactile-btn w-full rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-6 py-3 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm sm:w-auto">
                        Perbarui Password
                    </button>
                </div>
            </form>
        </section>

        {{-- HAPUS AKUN --}}
        <section class="min-w-0 rounded-3xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow sm:p-7" x-data>
            <div class="border-b-2 border-[#1A1D2B] pb-4">
                <h2 class="flex items-center gap-2 font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#EC5928]">
                    <span>⚠️</span> Hapus Akun
                </h2>
                <p class="mt-1 font-mono-tech text-[10.5px] font-medium text-[#5C6475]">
                    // akun dinonaktifkan, riwayat transaksi tetap tersimpan
                </p>
            </div>

            <p class="mt-4 font-mono-tech text-xs leading-relaxed text-[#5C6475]">
                Anda tetap dapat menghapus akun meskipun memiliki riwayat peminjaman atau pengembalian. Riwayat transaksi akan dipertahankan untuk kebutuhan administrasi dan audit.
            </p>

            <button type="button"
                    x-on:click="$dispatch('open-modal', 'delete-account')"
                    class="tactile-btn mt-4 w-full rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-6 py-3 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm hover:bg-[#d94c20] sm:w-auto">
                Hapus Akun
            </button>
        </section>
    </div>

    {{-- MODAL KONFIRMASI HAPUS AKUN --}}
    <x-modal name="delete-account" maxWidth="md" :show="$errors->userDeletion->any()" focusable>
        <div class="border-2 border-[#1A1D2B] bg-[#FFFBF0]">
            <div class="border-b-2 border-[#1A1D2B] bg-[#EC5928] px-5 py-4 text-white sm:px-6">
                <p class="font-mono-tech text-[10px] font-bold uppercase tracking-widest text-white/80">
                    // konfirmasi tindakan
                </p>
                <h3 class="mt-1 text-lg font-extrabold uppercase tracking-tight">
                    Konfirmasi Hapus Akun
                </h3>
            </div>

            <form method="post" action="{{ route('user.profile.destroy') }}" class="space-y-4 p-5 sm:p-6">
                @csrf
                @method('delete')

                <p class="text-sm font-bold text-[#1A1D2B]">
                    Apakah Anda yakin ingin menghapus akun ini?
                </p>

                {{-- RINGKASAN AKTIVITAS --}}
                <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-4 hard-shadow-sm">
                    <p class="font-mono-tech text-[10px] font-extrabold uppercase tracking-wide text-[#5C6475]">
                        Ringkasan Aktivitas Akun
                    </p>

                    <dl class="mt-3 space-y-2 font-mono-tech text-xs">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="font-medium text-[#5C6475]">Nama pengguna</dt>
                            <dd class="text-right font-extrabold text-[#1A1D2B]">{{ $user->name }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="font-medium text-[#5C6475]">Total transaksi peminjaman</dt>
                            <dd class="rounded-md border-2 border-[#1A1D2B] bg-[#F2E7C9] px-2 py-0.5 font-extrabold text-[#1A1D2B]">
                                {{ number_format($peminjamanCount) }}
                            </dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="font-medium text-[#5C6475]">Total transaksi pengembalian</dt>
                            <dd class="rounded-md border-2 border-[#1A1D2B] bg-[#F2E7C9] px-2 py-0.5 font-extrabold text-[#1A1D2B]">
                                {{ number_format($pengembalianCount) }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-3 flex items-center justify-between gap-4 border-t-2 border-dashed border-[#1A1D2B]/30 pt-3">
                        <span class="font-mono-tech text-[10px] font-extrabold uppercase tracking-wide text-[#5C6475]">
                            Total keseluruhan transaksi
                        </span>
                        <span class="rounded-lg border-2 border-[#1A1D2B] bg-[#1A1D2B] px-3 py-1 font-mono-tech text-sm font-extrabold text-white">
                            {{ number_format($totalTransactionCount) }}
                        </span>
                    </div>
                </div>

                {{-- PERINGATAN --}}
                <div class="rounded-xl border-2 border-[#1A1D2B] bg-[#FFEDD5] p-3.5 text-[#9A3412] hard-shadow-sm">
                    <p class="font-mono-tech text-[11px] font-bold leading-relaxed">
                        <span class="mr-1">⚠️</span>
                        Penghapusan akun akan membuat Anda tidak dapat login kembali menggunakan akun ini. Pastikan Anda sudah memahami konsekuensi penghapusan akun.
                    </p>
                    <p class="mt-2 font-mono-tech text-[11px] font-medium leading-relaxed">
                        Riwayat transaksi peminjaman dan pengembalian akan tetap dipertahankan untuk kebutuhan administrasi dan audit.
                    </p>
                </div>

                {{-- KONFIRMASI PASSWORD --}}
                <div class="space-y-1">
                    <label for="delete_password" class="font-mono-tech text-xs font-bold uppercase text-[#1A1D2B]">
                        Masukkan Password untuk Konfirmasi
                    </label>
                    <input id="delete_password" name="password" type="password" placeholder="Password Anda" required
                           class="w-full rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-3 font-mono-tech text-sm text-[#1A1D2B] focus:outline-none">
                    @error('password', 'userDeletion')
                        <span class="font-mono-tech text-xs text-[#EC5928]">{{ $message }}</span>
                    @enderror
                </div>

                {{-- TOMBOL AKSI --}}
                <div class="flex flex-col-reverse gap-3 pt-1 sm:flex-row sm:justify-end">
                    <button type="button"
                            x-on:click="$dispatch('close-modal', 'delete-account')"
                            class="tactile-btn w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-5 py-3 font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B] hard-shadow-sm hover:bg-white sm:w-auto">
                        Batal
                    </button>
                    <button type="submit"
                            class="tactile-btn w-full rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-5 py-3 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm hover:bg-[#d94c20] sm:w-auto">
                        Ya, Hapus Akun
                    </button>
                </div>
            </form>
        </div>
    </x-modal>
</div>
@endsection
