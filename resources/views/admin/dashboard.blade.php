@extends('layouts.admin')

@section('title', 'Dasbor Administrator')
@section('header', 'Dasbor Utama')

@section('content')

<div class="space-y-6">

{{-- ============ 1. KARTU STATISTIK UTAMA (REAL DATA) ============ --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

        {{-- Metrik 1: Total Pengguna --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-mono-tech text-[11px] font-bold uppercase tracking-wider text-[#5C6475]">Total Pengguna</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#237DE1] text-white font-mono-tech text-xs font-bold hard-shadow-sm">
                    01
                </span>
            </div>
            <div class="my-3">
                <h3 class="text-3xl font-extrabold text-[#1A1D2B] tracking-tight">
                    {{ $totalUsers ?? 0 }}
                </h3>
            </div>
            <div class="border-t-2 border-[#1A1D2B]/10 pt-2.5 flex items-center justify-between text-[11.5px] font-medium text-[#5C6475]">
                <span>Akun terdaftar</span>
                <span class="font-mono-tech font-bold text-[#237DE1]">Aktif</span>
            </div>
        </div>

        {{-- Metrik 2: Inventaris Alat --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-mono-tech text-[11px] font-bold uppercase tracking-wider text-[#5C6475]">Inventaris Alat</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-emerald-300 text-emerald-950 font-mono-tech text-xs font-bold hard-shadow-sm">
                    02
                </span>
            </div>
            <div class="my-3">
                <h3 class="text-3xl font-extrabold text-[#1A1D2B] tracking-tight">
                    {{ $totalAlat ?? 0 }}
                </h3>
            </div>
            <div class="border-t-2 border-[#1A1D2B]/10 pt-2.5 flex items-center justify-between text-[11.5px] font-medium text-[#5C6475]">
                <span>Total jenis alat</span>
                <span class="font-mono-tech font-bold text-emerald-700">Tersedia</span>
            </div>
        </div>

        {{-- Metrik 3: Unit Sedang Dipinjam --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-mono-tech text-[11px] font-bold uppercase tracking-wider text-[#5C6475]">Unit Dipinjam</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#F2E7C9] text-[#1A1D2B] font-mono-tech text-xs font-bold hard-shadow-sm">
                    03
                </span>
            </div>
            <div class="my-3">
                <h3 class="text-3xl font-extrabold text-[#1A1D2B] tracking-tight">
                    {{ $peminjamanAktif ?? 0 }} <span class="text-sm font-normal text-[#5C6475]">Unit</span>
                </h3>
            </div>
            <div class="border-t-2 border-[#1A1D2B]/10 pt-2.5 flex items-center justify-between text-[11.5px] font-medium text-[#5C6475]">
                <span>Akumulasi stok keluar</span>
                <span class="font-mono-tech font-bold text-[#1A1D2B]">Sirkulasi</span>
            </div>
        </div>

        {{-- Metrik 4: Kategori Alat --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-mono-tech text-[11px] font-bold uppercase tracking-wider text-[#5C6475]">Kategori Alat</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#EC5928] text-white font-mono-tech text-xs font-bold hard-shadow-sm">
                    04
                </span>
            </div>
            <div class="my-3">
                <h3 class="text-3xl font-extrabold text-[#1A1D2B] tracking-tight">
                    {{ $totalKategori ?? 0 }}
                </h3>
            </div>
            <div class="border-t-2 border-[#1A1D2B]/10 pt-2.5 flex items-center justify-between text-[11.5px] font-medium text-[#5C6475]">
                <span>Klasifikasi lab</span>
                <span class="font-mono-tech font-bold text-[#EC5928]">Kategori</span>
            </div>
        </div>

    </div>
    {{-- NAVIGASI CEPAT MODUL ADMIN --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-6 hard-shadow flex flex-col justify-between">
            <div>
                <span class="font-mono-tech text-[10px] font-extrabold uppercase text-[#237DE1]">// KELOLA PENGGUNA</span>
                <h4 class="text-lg font-extrabold text-[#1A1D2B] mt-1">Manajemen Pengguna</h4>
                <p class="text-xs text-[#5C6475] mt-1">Tambah, ubah hak akses, atau hapus akun pengguna sistem.</p>
            </div>
            <a href="{{ route('admin.users.index') }}"
               class="tactile-btn mt-6 inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2.5 font-mono-tech text-xs font-bold text-white hard-shadow-sm hover:bg-[#1d69bf] transition">
                Kelola Pengguna →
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
                <p class="text-xs text-[#5C6475] mt-1">Pantau transaksi peminjaman alat secara langsung dan transparan.</p>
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

        <div class="table-responsive overflow-x-auto">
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