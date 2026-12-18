@extends('layouts.admin')

@section('title', 'Riwayat Aktivitas Sistem')
@section('header', 'Riwayat Aktivitas Pengguna')

@section('content')

@php
    $activityLabels = [
        'Login' => 'Masuk',
        'Logout' => 'Keluar',
        'Update Data' => 'Perbarui Data',
    ];
    $roleLabels = [
        'admin' => 'Admin',
        'petugas' => 'Petugas',
        'user' => 'Peminjam',
        'guest' => 'Tamu',
    ];
@endphp

<div class="space-y-6">

    {{-- KONTROL PENCARIAN & FILTER (Pencarian, Peran, Aktivitas) --}}
    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 sm:p-6 hard-shadow">
        <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="space-y-4">
            
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-12">

                {{-- Input Cari Kata Kunci --}}
                <div class="sm:col-span-5">
                    <label for="search" class="block font-mono-tech text-[11px] font-bold uppercase tracking-widest text-[#5C6475] mb-2">
                        // Kata Kunci
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-[#5C6475]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input
                            type="text"
                            name="search"
                            id="search"
                            value="{{ request('search') }}"
                            placeholder="Nama pengguna, keterangan, IP..."
                            class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9]/30 pl-10 pr-3.5 py-2.5 text-[13px] font-medium text-[#1A1D2B] placeholder:text-[#5C6475] focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-all"
                        >
                    </div>
                </div>

                {{-- Filter Dropdown Role --}}
                <div class="sm:col-span-2">
                    <label for="role" class="block font-mono-tech text-[11px] font-bold uppercase tracking-widest text-[#5C6475] mb-2">
                        // Peran
                    </label>
                    <select name="role" id="role"
                            class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9]/30 px-3 py-2.5 font-mono-tech text-[12.5px] font-bold text-[#1A1D2B] focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-all cursor-pointer">
                        <option value="">Semua Peran</option>
                        <option value="admin" @selected(request('role') == 'admin')>Admin</option>
                        <option value="petugas" @selected(request('role') == 'petugas')>Petugas</option>
                        <option value="user" @selected(request('role') == 'user')>Pengguna / Peminjam</option>
                    </select>
                </div>

                {{-- Filter Dropdown Aktivitas --}}
                <div class="sm:col-span-3">
                    <label for="activity" class="block font-mono-tech text-[11px] font-bold uppercase tracking-widest text-[#5C6475] mb-2">
                        // Jenis Aktivitas
                    </label>
                    <select name="activity" id="activity"
                            class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9]/30 px-3 py-2.5 font-mono-tech text-[12.5px] font-bold text-[#1A1D2B] focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-all cursor-pointer">
                        <option value="">Semua Aktivitas</option>
                        @if(isset($activities))
                            @foreach ($activities as $act)
                                <option value="{{ $act }}" @selected(request('activity') == $act)>
                                    {{ $activityLabels[$act] ?? $act }}
                                </option>
                            @endforeach
                        @else
                            {{-- Fallback opsi statis jika variabel $activities belum dikirim dari controller --}}
                            <option value="Login" @selected(request('activity') == 'Login')>{{ $activityLabels['Login'] }}</option>
                            <option value="Logout" @selected(request('activity') == 'Logout')>{{ $activityLabels['Logout'] }}</option>
                            <option value="Tambah Data" @selected(request('activity') == 'Tambah Data')>Tambah Data</option>
                            <option value="Update Data" @selected(request('activity') == 'Update Data')>{{ $activityLabels['Update Data'] }}</option>
                            <option value="Hapus Data" @selected(request('activity') == 'Hapus Data')>Hapus Data</option>
                            <option value="Peminjaman" @selected(request('activity') == 'Peminjaman')>Peminjaman</option>
                            <option value="Pengembalian" @selected(request('activity') == 'Pengembalian')>Pengembalian</option>
                        @endif
                    </select>
                </div>

                {{-- Tombol Aksi Filter & Reset --}}
                <div class="sm:col-span-2 flex items-end gap-2">
                    <button
                        type="submit"
                        class="tactile-btn flex-1 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2.5 text-[13px] font-bold text-white hard-shadow-sm hover:bg-[#1d69bf] transition text-center">
                        Filter
                    </button>

                    @if(request('search') || request('role') || request('activity'))
                        <a href="{{ route('admin.activity-logs.index') }}"
                           class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-3.5 py-2.5 text-[13px] font-bold text-white hard-shadow-sm transition text-center"
                           title="Atur Ulang Semua Filter">
                            ✕
                        </a>
                    @endif
                </div>

            </div>

        </form>
    </div>

    {{-- KARTU TABEL UTAMA --}}
    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden">

        {{-- Header Bar Tabel --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/60 px-5 py-4 gap-2">
            <div>
                <p class="font-mono-tech text-[11px] font-bold uppercase tracking-widest text-[#5C6475]">
                    Total Rekaman Aktivitas: <span class="text-[#1A1D2B] font-extrabold">{{ $logs->total() }}</span> Catatan
                </p>
            </div>
            <span class="font-mono-tech text-[10.5px] font-bold text-[#5C6475]">
                // Pemantauan Keamanan Sistem Secara Langsung
            </span>
        </div>

        {{-- Tabel Data --}}
        <div class="table-responsive overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[900px]">

                <thead>
                    <tr class="border-b-2 border-[#1A1D2B] bg-[#1A1D2B] text-white">
                        <th class="w-[64px] border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest text-center">No</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Pengguna</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Aktivitas</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Keterangan</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Alamat IP</th>
                        <th class="px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest text-right">Waktu</th>
                    </tr>
                </thead>

                <tbody class="divide-y-2 divide-[#1A1D2B]">

                    @forelse ($logs as $log)
                        @php
                            $roleUser = $log->user?->role ?? 'guest';
                            $badgeRoleStyle = match(true) {
                                str_contains(strtolower($roleUser), 'admin') => 'bg-[#EC5928] text-white',
                                str_contains(strtolower($roleUser), 'petugas') => 'bg-[#237DE1] text-white',
                                default => 'bg-[#F2E7C9] text-[#1A1D2B]'
                            };
                        @endphp

                        <tr class="transition hover:bg-[#F2E7C9]/30">

                            {{-- No --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 text-center align-middle">
                                <span class="font-mono-tech text-[12px] font-bold text-[#5C6475]">
                                    {{ str_pad($logs->firstItem() + $loop->index, 2, '0', STR_PAD_LEFT) }}
                                </span>
                            </td>

                            {{-- Pengguna --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-middle">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#237DE1] text-xs font-extrabold text-white">
                                        {{ strtoupper(substr($log->user?->name ?? 'S', 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-extrabold text-[13px] text-[#1A1D2B] truncate">
                                            {{ $log->user?->name ?? 'Pengguna Dihapus / Sistem' }}
                                        </p>
                                        <span class="inline-block mt-0.5 rounded px-1.5 py-0.2 font-mono-tech text-[9.5px] font-bold uppercase border border-[#1A1D2B] {{ $badgeRoleStyle }}">
                                            {{ $roleLabels[$log->user?->role ?? 'guest'] ?? ($log->user?->role ?? 'Sistem') }}
                                        </span>
                                    </div>
                                </div>
                            </td>

                            {{-- Aktivitas --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-middle">
                                <span class="inline-block rounded-lg border-2 border-[#1A1D2B] bg-[#F2E7C9] px-2.5 py-1 font-mono-tech text-[11px] font-extrabold text-[#1A1D2B] hard-shadow-sm">
                                    {{ $activityLabels[$log->activity] ?? $log->activity }}
                                </span>
                            </td>

                            {{-- Keterangan --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 text-[13px] font-medium text-[#1A1D2B] align-middle">
                                {{ $log->description }}
                            </td>

                            {{-- Alamat IP --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 font-mono-tech text-[12px] text-[#5C6475] align-middle whitespace-nowrap">
                                {{ $log->ip_address ?? '-' }}
                            </td>

                            {{-- Waktu --}}
                            <td class="px-4 py-4 font-mono-tech text-[12px] font-bold text-[#1A1D2B] text-right align-middle whitespace-nowrap">
                                {{ $log->created_at->format('d/m/Y H:i:s') }}
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-16 text-center bg-white">
                                <div class="mx-auto flex max-w-sm flex-col items-center gap-2">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9] font-mono-tech font-bold text-[#1A1D2B] hard-shadow-sm">
                                        Ø
                                    </div>
                                    <p class="text-sm font-extrabold uppercase text-[#1A1D2B]">Belum ada aktivitas tercatat</p>
                                    <p class="text-[12.5px] font-medium text-[#5C6475]">
                                        @if(request('search') || request('role') || request('activity'))
                                            Tidak ditemukan catatan aktivitas yang sesuai dengan filter pencarian Anda.
                                        @else
                                            Catatan aktivitas sistem akan tampil di sini secara otomatis.
                                        @endif
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($logs->hasPages())
            <div class="border-t-2 border-[#1A1D2B] bg-[#F2E7C9]/30 p-4">
                {{ $logs->appends(request()->only(['search', 'role', 'activity']))->links() }}
            </div>
        @endif

    </div>

</div>

@endsection