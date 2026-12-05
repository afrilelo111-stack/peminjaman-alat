@extends('layouts.admin')

@section('title', 'Dashboard Administrator')
@section('header', 'Dashboard Utama')

@section('content')

<div class="space-y-6">

    {{-- KARTU STATISTIK UTAMA (REAL DATA) --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">

        {{-- Box 1: Total Pengguna --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow flex items-center justify-between">
            <div>
                <p class="font-mono-tech text-[11px] font-bold uppercase tracking-widest text-[#5C6475]">
                    // Total Pengguna
                </p>
                <h3 class="text-2xl font-extrabold text-[#1A1D2B] mt-1">
                    {{ $totalUsers ?? 0 }}
                </h3>
                <span class="inline-block mt-2 font-mono-tech text-[10px] font-bold bg-[#F2E7C9] text-[#1A1D2B] px-2 py-0.5 rounded border border-[#1A1D2B]">
                    Aktif Terdaftar
                </span>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] text-white hard-shadow-sm">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
        </div>

        {{-- Box 2: Total Data Alat --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow flex items-center justify-between">
            <div>
                <p class="font-mono-tech text-[11px] font-bold uppercase tracking-widest text-[#5C6475]">
                    // Inventaris Alat
                </p>
                <h3 class="text-2xl font-extrabold text-[#1A1D2B] mt-1">
                    {{ $totalAlat ?? 0 }}
                </h3>
                <span class="inline-block mt-2 font-mono-tech text-[10px] font-bold bg-emerald-200 text-emerald-950 px-2 py-0.5 rounded border border-[#1A1D2B]">
                    Unit Tersedia
                </span>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-emerald-300 text-emerald-950 hard-shadow-sm">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
        </div>

        {{-- Box 3: Peminjaman Aktif (Berdasarkan Stok/Jumlah Unit Barang) --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow flex items-center justify-between">
            <div>
                <p class="font-mono-tech text-[11px] font-bold uppercase tracking-widest text-[#5C6475]">
                    // Unit Sedang Dipinjam
                </p>
                <h3 class="text-2xl font-extrabold text-[#1A1D2B] mt-1">
                    {{ $peminjamanAktif ?? 0 }} <span class="text-xs font-normal text-[#5C6475]">Unit</span>
                </h3>
                <span class="inline-block mt-2 font-mono-tech text-[10px] font-bold bg-[#F2E7C9] text-[#1A1D2B] px-2 py-0.5 rounded border border-[#1A1D2B]">
                    Akumulasi Stok Keluar
                </span>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9] text-[#1A1D2B] hard-shadow-sm">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </div>
        </div>

        {{-- Box 4: Kategori Alat --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow flex items-center justify-between">
            <div>
                <p class="font-mono-tech text-[11px] font-bold uppercase tracking-widest text-[#5C6475]">
                    // Kategori Alat
                </p>
                <h3 class="text-2xl font-extrabold text-[#1A1D2B] mt-1">
                    {{ $totalKategori ?? 0 }}
                </h3>
                <span class="inline-block mt-2 font-mono-tech text-[10px] font-bold bg-amber-200 text-amber-950 px-2 py-0.5 rounded border border-[#1A1D2B]">
                    Klasifikasi
                </span>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] text-white hard-shadow-sm">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                </svg>
            </div>
        </div>

    </div>

    {{-- NAVIGASI CEPAT MODUL ADMIN --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-6 hard-shadow flex flex-col justify-between">
            <div>
                <span class="font-mono-tech text-[10px] font-extrabold uppercase text-[#237DE1]">// KELOLA USER</span>
                <h4 class="text-lg font-extrabold text-[#1A1D2B] mt-1">Manajemen Pengguna</h4>
                <p class="text-xs text-[#5C6475] mt-1">Tambah, edit hak akses, atau hapus akun pengguna sistem.</p>
            </div>
            <a href="{{ route('admin.users.index') }}"
               class="tactile-btn mt-6 inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2.5 font-mono-tech text-xs font-bold text-white hard-shadow-sm hover:bg-[#1d69bf] transition">
                Kelola User →
            </a>
        </div>

        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-6 hard-shadow flex flex-col justify-between">
            <div>
                <span class="font-mono-tech text-[10px] font-extrabold uppercase text-[#EC5928]">// KELOLA INVENTARIS</span>
                <h4 class="text-lg font-extrabold text-[#1A1D2B] mt-1">Data Katalog Alat</h4>
                <p class="text-xs text-[#5C6475] mt-1">Atur ketersediaan unit, kondisi fisik, dan kategori alat laboratorium.</p>
            </div>
            <a href="{{ route('admin.alats.index') }}"
               class="tactile-btn mt-6 inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-4 py-2.5 font-mono-tech text-xs font-bold text-white hard-shadow-sm hover:bg-[#d94b1c] transition">
                Kelola Alat →
            </a>
        </div>

        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-6 hard-shadow flex flex-col justify-between">
            <div>
                <span class="font-mono-tech text-[10px] font-extrabold uppercase text-[#1A1D2B]">// SIRKULASI</span>
                <h4 class="text-lg font-extrabold text-[#1A1D2B] mt-1">Data Peminjaman</h4>
                <p class="text-xs text-[#5C6475] mt-1">Pantau transaksi peminjaman alat secara real-time dan transparan.</p>
            </div>
            <a href="{{ route('admin.peminjamans.index') }}"
               class="tactile-btn mt-6 inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9] px-4 py-2.5 font-mono-tech text-xs font-bold text-[#1A1D2B] hard-shadow-sm hover:bg-[#e6dbbd] transition">
                Pantau Peminjaman →
            </a>
        </div>

    </div>

    {{-- TABEL PEMINJAMAN TERBARU DENGAN RINCIAN DETAIL ITEM --}}
    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden">
        <div class="border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/60 px-5 py-4 flex items-center justify-between">
            <div>
                <h3 class="font-extrabold text-sm uppercase text-[#1A1D2B]">Peminjaman Terbaru & Rincian Unit</h3>
                <p class="font-mono-tech text-[10.5px] text-[#5C6475]">Daftar transaksi terakhir beserta rincian alat dan jumlah unit yang dipinjam</p>
            </div>
            <a href="{{ route('admin.peminjamans.index') }}" class="font-mono-tech text-xs font-bold text-[#237DE1] hover:underline">
                Lihat Semua &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[850px]">
                <thead>
                    <tr class="border-b-2 border-[#1A1D2B] bg-[#1A1D2B] text-white font-mono-tech text-[11px]">
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3">ID</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3">Peminjam</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3">Rincian Alat & Jumlah Unit</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3">Tanggal Pinjam</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3">Rencana Kembali</th>
                        <th class="px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-[#1A1D2B]">
                    @isset($recentPeminjamans)
                        @forelse($recentPeminjamans as $peminjaman)
                            <tr class="hover:bg-[#F2E7C9]/30 transition">
                                <td class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech font-bold text-xs align-top">
                                    #{{ $peminjaman->id }}
                                </td>
                                <td class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-bold text-xs align-top">
                                    {{ $peminjaman->peminjam->name ?? '-' }}
                                    <span class="block font-mono-tech text-[10px] text-[#5C6475] font-normal">
                                        {{ $peminjaman->peminjam->email ?? '' }}
                                    </span>
                                </td>
                                <td class="border-r-2 border-[#1A1D2B] px-4 py-3.5 text-xs align-top">
                                    <ul class="space-y-1">
                                        @foreach($peminjaman->detailPeminjaman as $detail)
                                            <li class="flex items-center justify-between gap-2 font-mono-tech">
                                                <span class="font-bold text-[#1A1D2B]">• {{ $detail->alat->nama_alat ?? 'Alat Dihapus' }}</span>
                                                <span class="rounded bg-[#F2E7C9] px-2 py-0.5 text-[10px] font-extrabold border border-[#1A1D2B]">
                                                    {{ $detail->jumlah }} Unit
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-xs align-top">
                                    {{ optional($peminjaman->tanggal_pinjam)->format('d M Y') ?? '-' }}
                                </td>
                                <td class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-xs text-[#EC5928] align-top">
                                    {{ optional($peminjaman->tanggal_rencana_kembali)->format('d M Y') ?? '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-center align-top">
                                    <span class="inline-block rounded-md border border-[#1A1D2B] bg-[#F2E7C9] px-2.5 py-1 font-mono-tech text-[10px] font-bold uppercase">
                                        Aktif
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center font-mono-tech text-xs text-[#5C6475]">
                                    Belum ada data transaksi peminjaman tercatat.
                                </td>
                            </tr>
                        @endforelse
                    @endisset
                </tbody>
            </table>
        </div>
    </div>

</div>

@endsection