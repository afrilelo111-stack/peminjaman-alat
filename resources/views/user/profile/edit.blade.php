@extends('layouts.user')

@section('content')
@php
    $isIdentityComplete = $user->hasCompletedIdentity();
    $hasCoords = $user->hasLocation();
    $formattedLat = $hasCoords ? number_format((float) $user->latitude, 7, '.', '') : null;
    $formattedLng = $hasCoords ? number_format((float) $user->longitude, 7, '.', '') : null;
@endphp

<div class="mx-auto max-w-6xl space-y-6 overflow-x-clip px-4 py-6">

    {{-- HEADER HALAMAN --}}
    <div class="overflow-hidden rounded-3xl border-2 border-[#1A1D2B] bg-white hard-shadow">
        <div class="flex items-center justify-between border-b-2 border-[#1A1D2B] bg-[#237DE1] px-5 py-2.5 sm:px-7">
            <span class="font-mono-tech text-[10px] font-extrabold uppercase tracking-widest text-white">
                // PUSAT KONTROL AKUN &amp; IDENTITAS
            </span>
            <div class="flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full border border-[#1A1D2B] bg-[#F2E7C9]"></span>
                <span class="h-2.5 w-2.5 rounded-full border border-[#1A1D2B] bg-[#EC5928]"></span>
                <span class="h-2.5 w-2.5 rounded-full border border-[#1A1D2B] bg-emerald-300"></span>
            </div>
        </div>

        <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-7">
            <div class="min-w-0">
                <span class="inline-block rounded-lg border-2 border-[#1A1D2B] bg-[#EC5928] px-2.5 py-1 font-mono-tech text-[10px] font-extrabold uppercase text-white hard-shadow-sm">
                    Pengaturan Akun
                </span>
                <h1 class="mt-2.5 text-2xl font-extrabold uppercase tracking-tight text-[#1A1D2B] sm:text-3xl">
                    Profil Pengguna
                </h1>
                <p class="mt-1 font-mono-tech text-[11px] font-medium text-[#5C6475]">
                    // kelola informasi dasar, identitas peminjaman, dan keamanan akun Anda
                </p>
            </div>

            <a href="javascript:history.back()"
               class="tactile-btn inline-flex shrink-0 items-center justify-center self-start rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-2.5 font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9] sm:self-auto">
                &larr; Kembali
            </a>
        </div>

        {{-- STRIP RINGKASAN CEPAT --}}
        <div class="grid grid-cols-1 divide-y-2 divide-[#1A1D2B] border-t-2 border-[#1A1D2B] bg-[#F8F5EE] sm:grid-cols-3 sm:divide-x-2 sm:divide-y-0">
            <div class="flex items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                <span class="font-mono-tech text-[10px] font-extrabold uppercase text-[#5C6475]">Status Identitas</span>
                <span class="shrink-0 rounded-md border-2 border-[#1A1D2B] px-2.5 py-0.5 font-mono-tech text-[10px] font-extrabold uppercase {{ $isIdentityComplete ? 'bg-emerald-200 text-emerald-950' : 'bg-[#FFEDD5] text-[#9A3412]' }}">
                    {{ $user->identityStatusLabel() }}
                </span>
            </div>

            <div class="flex items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                <span class="font-mono-tech text-[10px] font-extrabold uppercase text-[#5C6475]">Total Transaksi</span>
                <span class="shrink-0 rounded-md border-2 border-[#1A1D2B] bg-[#F2E7C9] px-2.5 py-0.5 font-mono-tech text-xs font-extrabold text-[#1A1D2B]">
                    {{ number_format($totalTransactionCount) }} ({{ number_format($peminjamanCount) }}P / {{ number_format($pengembalianCount) }}K)
                </span>
            </div>

            <div class="flex items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                <span class="font-mono-tech text-[10px] font-extrabold uppercase text-[#5C6475]">Titik Rumah</span>
                <span class="shrink-0 rounded-md border-2 border-[#1A1D2B] px-2.5 py-0.5 font-mono-tech text-[10px] font-extrabold uppercase {{ $hasCoords ? 'bg-white text-[#1A1D2B]' : 'bg-gray-200 text-[#5C6475]' }}">
                    {{ $hasCoords ? 'Tersimpan' : 'Belum Diatur' }}
                </span>
            </div>
        </div>
    </div>

    {{-- NOTIFIKASI --}}
    @if (session('status') === 'profile-updated' || session('status') === 'password-updated' || session('success') || session('error'))
        <div class="space-y-3">
            @if (session('status') === 'profile-updated')
                <div class="flex items-center gap-3 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-3 font-mono-tech text-xs font-bold text-white hard-shadow-sm">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#237DE1]">✓</span>
                    <span>Informasi profil berhasil diperbarui!</span>
                </div>
            @endif

            @if (session('status') === 'password-updated')
                <div class="flex items-center gap-3 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-3 font-mono-tech text-xs font-bold text-white hard-shadow-sm">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#1A1D2B]">🔒</span>
                    <span>Kata sandi berhasil diperbarui!</span>
                </div>
            @endif

            @if (session('success'))
                <div class="flex items-center gap-3 rounded-xl border-2 border-[#1A1D2B] bg-emerald-200 px-4 py-3 font-mono-tech text-xs font-bold text-emerald-950 hard-shadow-sm">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-emerald-700">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="flex items-start gap-3 rounded-xl border-2 border-[#1A1D2B] bg-[#FFEDD5] px-4 py-3 font-mono-tech text-xs font-bold text-[#9A3412] hard-shadow-sm">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#EC5928]">!</span>
                    <span class="pt-0.5">{{ session('error') }}</span>
                </div>
            @endif
        </div>
    @endif

    {{-- GRID DUA KOLOM SEIMBANG --}}
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">

        {{-- KOLOM KIRI (5 KOLOM): INFORMASI DASAR + PERBARUI KATA SANDI --}}
        <div class="min-w-0 space-y-6 lg:col-span-5">

            {{-- INFORMASI DASAR --}}
            <section class="min-w-0 rounded-3xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-[#1A1D2B] pb-4">
                    <div class="min-w-0">
                        <h2 class="flex items-center gap-2 font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#F2E7C9] text-sm">👤</span>
                            <span>Informasi Dasar</span>
                        </h2>
                        <p class="mt-1 font-mono-tech text-[10.5px] font-medium text-[#5C6475]">
                            // identitas akun dan kontak utama
                        </p>
                    </div>

                    <span class="inline-block shrink-0 rounded-lg border-2 border-[#1A1D2B] bg-[#237DE1] px-2.5 py-1 font-mono-tech text-[10px] font-extrabold uppercase text-white hard-shadow-sm">
                        {{ ['admin' => 'ADMIN', 'petugas' => 'PETUGAS', 'user' => 'PEMINJAM'][$user->role] ?? 'PENGGUNA' }}
                    </span>
                </div>

                {{-- RINGKASAN AKUN --}}
                <div class="mt-4 flex items-center gap-3.5 rounded-2xl border-2 border-[#1A1D2B] bg-[#F2E7C9]/65 p-3.5 hard-shadow-sm">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border-2 border-[#1A1D2B] bg-[#237DE1] text-xl font-extrabold text-white hard-shadow-sm"
                         aria-label="Foto profil pengguna">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-base font-extrabold text-[#1A1D2B]">{{ $user->name }}</p>
                        <p class="truncate font-mono-tech text-xs font-medium text-[#5C6475]">{{ $user->email }}</p>
                        <span class="mt-1 inline-block rounded border border-[#1A1D2B] bg-white px-2 py-0.5 font-mono-tech text-[10px] font-bold text-[#1A1D2B]">
                            Bergabung {{ $user->created_at?->translatedFormat('d M Y') ?? '—' }}
                        </span>
                    </div>
                </div>

                {{-- FORM INFORMASI DASAR --}}
                <form method="post" action="{{ route('user.profile.update') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('patch')

                    <div class="space-y-1.5">
                        <label for="name" class="block font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B]">
                            Nama Lengkap <span class="text-[#EC5928]">*</span>
                        </label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus
                               class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-2.5 font-mono-tech text-sm font-bold text-[#1A1D2B] transition focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1]">
                        @error('name')
                            <span class="block font-mono-tech text-xs font-bold text-[#EC5928]">! {{ $message }}</span>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="email" class="block font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B]">
                            Alamat Email <span class="text-[#EC5928]">*</span>
                        </label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                               class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-2.5 font-mono-tech text-sm font-bold text-[#1A1D2B] transition focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1]">
                        @error('email')
                            <span class="block font-mono-tech text-xs font-bold text-[#EC5928]">! {{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pt-1">
                        <button type="submit"
                                class="tactile-btn w-full rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-5 py-2.5 font-mono-tech text-xs font-extrabold uppercase tracking-wider text-white hard-shadow-sm hover:bg-[#1d69bf] sm:w-auto">
                            Simpan Perubahan &rarr;
                        </button>
                    </div>
                </form>
            </section>

            {{-- PERBARUI KATA SANDI --}}
            <section class="min-w-0 rounded-3xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow sm:p-6">
                <div class="border-b-2 border-[#1A1D2B] pb-4">
                    <h2 class="flex items-center gap-2 font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#F2E7C9] text-sm">🔑</span>
                        <span>Perbarui Kata Sandi</span>
                    </h2>
                    <p class="mt-1 font-mono-tech text-[10.5px] font-medium text-[#5C6475]">
                        // gunakan kata sandi yang kuat dan tidak dipakai di tempat lain
                    </p>
                </div>

                <form method="post" action="{{ route('password.update') }}" class="mt-4 space-y-3.5">
                    @csrf
                    @method('put')

                    <div class="space-y-1.5">
                        <label for="current_password" class="block font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B]">Kata Sandi Saat Ini</label>
                        <div class="relative flex items-center">
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                                   class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] py-2.5 pl-4 pr-11 font-mono-tech text-sm font-bold text-[#1A1D2B] transition focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#EC5928]">
                            <button type="button"
                                    data-toggle-password="current_password"
                                    aria-label="Tampilkan atau sembunyikan kata sandi saat ini"
                                    class="absolute right-1.5 flex h-8 w-8 items-center justify-center rounded-lg border border-transparent font-mono-tech text-xs font-extrabold text-[#5C6475] hover:border-[#1A1D2B] hover:bg-[#F2E7C9] hover:text-[#1A1D2B]">
                                👁
                            </button>
                        </div>
                        @error('current_password', 'updatePassword')
                            <span class="block font-mono-tech text-xs font-bold text-[#EC5928]">! {{ $message }}</span>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="password" class="block font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B]">Kata Sandi Baru</label>
                        <div class="relative flex items-center">
                            <input id="password" name="password" type="password" autocomplete="new-password"
                                   class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] py-2.5 pl-4 pr-11 font-mono-tech text-sm font-bold text-[#1A1D2B] transition focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#EC5928]">
                            <button type="button"
                                    data-toggle-password="password"
                                    aria-label="Tampilkan atau sembunyikan kata sandi baru"
                                    class="absolute right-1.5 flex h-8 w-8 items-center justify-center rounded-lg border border-transparent font-mono-tech text-xs font-extrabold text-[#5C6475] hover:border-[#1A1D2B] hover:bg-[#F2E7C9] hover:text-[#1A1D2B]">
                                👁
                            </button>
                        </div>
                        @error('password', 'updatePassword')
                            <span class="block font-mono-tech text-xs font-bold text-[#EC5928]">! {{ $message }}</span>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="password_confirmation" class="block font-mono-tech text-xs font-extrabold uppercase text-[#1A1D2B]">Konfirmasi Kata Sandi Baru</label>
                        <div class="relative flex items-center">
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                                   class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] py-2.5 pl-4 pr-11 font-mono-tech text-sm font-bold text-[#1A1D2B] transition focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#EC5928]">
                            <button type="button"
                                    data-toggle-password="password_confirmation"
                                    aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi baru"
                                    class="absolute right-1.5 flex h-8 w-8 items-center justify-center rounded-lg border border-transparent font-mono-tech text-xs font-extrabold text-[#5C6475] hover:border-[#1A1D2B] hover:bg-[#F2E7C9] hover:text-[#1A1D2B]">
                                👁
                            </button>
                        </div>
                        @error('password_confirmation', 'updatePassword')
                            <span class="block font-mono-tech text-xs font-bold text-[#EC5928]">! {{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pt-1">
                        <button type="submit"
                                class="tactile-btn w-full rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-5 py-2.5 font-mono-tech text-xs font-extrabold uppercase tracking-wider text-white hard-shadow-sm hover:bg-[#d94c20] sm:w-auto">
                            Perbarui Kata Sandi &rarr;
                        </button>
                    </div>
                </form>
            </section>

        </div>

        {{-- KOLOM KANAN (7 KOLOM): INFORMASI IDENTITAS + HAPUS AKUN --}}
        <div class="min-w-0 space-y-6 lg:col-span-7">

            {{-- INFORMASI IDENTITAS --}}
            <section class="min-w-0 rounded-3xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-[#1A1D2B] pb-4">
                    <div class="min-w-0">
                        <h2 class="flex items-center gap-2 font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#F2E7C9] text-sm">🪪</span>
                            <span>Informasi Identitas</span>
                        </h2>
                        <p class="mt-1 font-mono-tech text-[10.5px] font-medium text-[#5C6475]">
                            // data identitas untuk keperluan peminjaman alat
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-block rounded-md border-2 border-[#1A1D2B] px-2.5 py-1 font-mono-tech text-[9.5px] font-extrabold uppercase shadow-[2px_2px_0px_#1A1D2B] {{ $isIdentityComplete ? 'bg-emerald-200 text-emerald-950' : 'bg-[#FFEDD5] text-[#9A3412]' }}">
                            {{ $user->identityStatusLabel() }}
                        </span>

                        <a href="{{ route('user.identity.edit', ['from' => 'profile']) }}"
                           class="tactile-btn inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-3.5 py-1.5 font-mono-tech text-xs font-extrabold uppercase text-white hard-shadow-sm hover:bg-[#1d69bf]">
                            {{ $isIdentityComplete ? 'Ubah Identitas' : 'Lengkapi Identitas' }} &rarr;
                        </a>
                    </div>
                </div>

                @unless ($isIdentityComplete)
                    <div class="mt-4 flex items-start gap-2.5 rounded-xl border-2 border-[#1A1D2B] bg-[#FFEDD5] px-3.5 py-2.5 font-mono-tech text-[11px] font-bold text-[#9A3412]">
                        <span>!</span>
                        <span>Lengkapi data identitas &amp; lokasi rumah agar proses pengajuan peminjaman berjalan lancar.</span>
                    </div>
                @endunless

                {{-- DATA IDENTITAS --}}
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="min-w-0 rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3 sm:col-span-2">
                        <p class="font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">Nama Lengkap</p>
                        <p class="mt-1 break-words text-[13px] font-bold text-[#1A1D2B]">{{ $user->nama_lengkap ?: '—' }}</p>
                    </div>

                    <div class="min-w-0 rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3">
                        <p class="font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">Nomor HP Aktif</p>
                        <p class="mt-1 break-words font-mono-tech text-[13px] font-bold text-[#1A1D2B]">{{ $user->nomor_hp ?: '—' }}</p>
                    </div>

                    <div class="min-w-0 rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3">
                        <p class="font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">NISN</p>
                        <p class="mt-1 break-words font-mono-tech text-[13px] font-bold tracking-[0.1em] text-[#1A1D2B]">{{ $user->nisn ?: '—' }}</p>
                    </div>

                    <div class="min-w-0 rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3 sm:col-span-2">
                        <p class="font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">Alamat Rumah</p>
                        <p class="mt-1 whitespace-pre-line break-words text-[12.5px] font-medium leading-relaxed text-[#1A1D2B]">{{ $user->alamat ?: '—' }}</p>
                    </div>

                    <div class="min-w-0 rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3">
                        <p class="font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">Lintang</p>
                        <p class="mt-1 break-words font-mono-tech text-[13px] font-bold text-[#1A1D2B]">
                            {{ $formattedLat ?? '—' }}
                        </p>
                    </div>

                    <div class="min-w-0 rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3">
                        <p class="font-mono-tech text-[9.5px] font-extrabold uppercase tracking-wide text-[#5C6475]">Bujur</p>
                        <p class="mt-1 break-words font-mono-tech text-[13px] font-bold text-[#1A1D2B]">
                            {{ $formattedLng ?? '—' }}
                        </p>
                    </div>
                </div>

                {{-- LOKASI RUMAH --}}
                <div class="mt-4 rounded-2xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3.5 sm:p-4">
                    <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                        <p class="font-mono-tech text-[10px] font-extrabold uppercase tracking-wide text-[#5C6475]">
                            Lokasi Rumah <span class="normal-case font-medium">(hanya terlihat oleh Anda dan admin)</span>
                        </p>
                        @if ($hasCoords)
                            <button type="button"
                                    data-copy-coord="{{ $formattedLat }}, {{ $formattedLng }}"
                                    class="rounded-lg border border-[#1A1D2B] bg-[#F2E7C9] px-2.5 py-1 font-mono-tech text-[10px] font-extrabold text-[#1A1D2B] hover:bg-[#e5d7b0] transition">
                                Salin Koordinat
                            </button>
                        @endif
                    </div>
                    <div class="overflow-hidden rounded-xl">
                        <x-location-picker
                            :latitude="$user->latitude"
                            :longitude="$user->longitude"
                            :editable="false"
                        />
                    </div>
                </div>
            </section>

            {{-- HAPUS AKUN --}}
            <section class="min-w-0 rounded-3xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow sm:p-6" x-data>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <h2 class="flex items-center gap-2 font-mono-tech text-sm font-extrabold uppercase tracking-wide text-[#EC5928]">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#FFEDD5] text-sm">⚠️</span>
                            <span>Hapus Akun</span>
                        </h2>
                        <p class="mt-1 font-mono-tech text-[10.5px] font-medium leading-relaxed text-[#5C6475]">
                            // akun dinonaktifkan, riwayat peminjaman &amp; pengembalian tetap tersimpan untuk audit
                        </p>
                    </div>

                    <button type="button"
                            x-on:click="$dispatch('open-modal', 'delete-account')"
                            class="tactile-btn shrink-0 rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-5 py-2.5 font-mono-tech text-xs font-extrabold uppercase tracking-wider text-white hard-shadow-sm hover:bg-[#d94c20]">
                        Hapus Akun
                    </button>
                </div>
            </section>

        </div>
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
                        Penghapusan akun akan membuat Anda tidak dapat masuk kembali menggunakan akun ini. Pastikan Anda sudah memahami konsekuensi penghapusan akun.
                    </p>
                    <p class="mt-2 font-mono-tech text-[11px] font-medium leading-relaxed">
                        Riwayat transaksi peminjaman dan pengembalian akan tetap dipertahankan untuk kebutuhan administrasi dan audit.
                    </p>
                </div>

                {{-- KONFIRMASI PASSWORD --}}
                <div class="space-y-1">
                    <label for="delete_password" class="font-mono-tech text-xs font-bold uppercase text-[#1A1D2B]">
                        Masukkan Kata Sandi untuk Konfirmasi
                    </label>
                    <input id="delete_password" name="password" type="password" placeholder="Kata Sandi Anda" required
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

<script>
    (function () {
        document.querySelectorAll('[data-copy-coord]').forEach((btn) => {
            btn.addEventListener('click', function () {
                const value = this.getAttribute('data-copy-coord');
                if (!value || !navigator.clipboard) return;
                navigator.clipboard.writeText(value).then(() => {
                    const original = this.textContent;
                    this.textContent = 'Tersalin ✓';
                    setTimeout(() => {
                        this.textContent = original;
                    }, 1400);
                });
            });
        });

        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', function () {
                const targetId = this.getAttribute('data-toggle-password');
                const input = targetId ? document.getElementById(targetId) : null;
                if (!input) return;
                const isSecret = input.type === 'password';
                input.type = isSecret ? 'text' : 'password';
                this.classList.toggle('bg-[#F2E7C9]', isSecret);
                this.classList.toggle('text-[#1A1D2B]', isSecret);
            });
        });
    })();
</script>
@endsection
