@extends('layouts.petugas')

@section('title', 'Dashboard Petugas')
@section('header', 'Dashboard Petugas')

@section('content')

<div class="space-y-8">

    {{-- ============ 1. KARTU STATISTIK UTAMA (REAL DATA) ============ --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">

        {{-- Statistik 1: Peminjaman Aktif --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow relative overflow-hidden group flex flex-col justify-between">
            <div class="absolute -right-3 -bottom-3 text-7xl font-black text-[#F2E7C9]/40 select-none group-hover:scale-110 transition-transform font-mono-tech pointer-events-none">01</div>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="font-mono-tech text-[10.5px] font-extrabold uppercase tracking-widest text-[#5C6475]">Peminjaman Aktif</span>
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] text-white hard-shadow-sm text-lg font-bold">
                        📋
                    </div>
                </div>
                <h3 class="text-3xl font-extrabold text-[#1A1D2B] tracking-tight">
                    {{ $totalPeminjamanAktif }}
                </h3>
            </div>
            <div class="mt-4 pt-3 border-t-2 border-dashed border-[#1A1D2B]/15 flex items-center gap-1.5 font-mono-tech text-[11px] font-bold text-[#237DE1]">
                <span>↑ Dalam proses sirkulasi</span>
            </div>
        </div>

        {{-- Statistik 2: Menunggu Verifikasi --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow relative overflow-hidden group flex flex-col justify-between">
            <div class="absolute -right-3 -bottom-3 text-7xl font-black text-[#F2E7C9]/40 select-none group-hover:scale-110 transition-transform font-mono-tech pointer-events-none">02</div>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="font-mono-tech text-[10.5px] font-extrabold uppercase tracking-widest text-[#5C6475]">Menunggu Verifikasi</span>
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9] text-[#1A1D2B] hard-shadow-sm text-lg font-bold">
                        ⏳
                    </div>
                </div>
                <h3 class="text-3xl font-extrabold text-[#1A1D2B] tracking-tight">
                    {{ $totalMenunggu }}
                </h3>
            </div>
            <div class="mt-4 pt-3 border-t-2 border-dashed border-[#1A1D2B]/15 flex items-center gap-1.5 font-mono-tech text-[11px] font-bold text-[#EC5928]">
                <span>⚡ Perlu tindakan segera</span>
            </div>
        </div>

        {{-- Statistik 3: Kembali Hari Ini --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow relative overflow-hidden group flex flex-col justify-between">
            <div class="absolute -right-3 -bottom-3 text-7xl font-black text-[#F2E7C9]/40 select-none group-hover:scale-110 transition-transform font-mono-tech pointer-events-none">03</div>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="font-mono-tech text-[10.5px] font-extrabold uppercase tracking-widest text-[#5C6475]">Kembali Hari Ini</span>
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] text-white hard-shadow-sm text-lg font-bold">
                        🔄
                    </div>
                </div>
                <h3 class="text-3xl font-extrabold text-[#1A1D2B] tracking-tight">
                    {{ $totalKembaliHariIni }}
                </h3>
            </div>
            <div class="mt-4 pt-3 border-t-2 border-dashed border-[#1A1D2B]/15 flex items-center gap-1.5 font-mono-tech text-[11px] font-bold text-[#5C6475]">
                <span>📅 Sesuai jadwal tempo</span>
            </div>
        </div>

        {{-- Statistik 4: Total Stok Unit Alat --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow relative overflow-hidden group flex flex-col justify-between">
            <div class="absolute -right-3 -bottom-3 text-7xl font-black text-[#F2E7C9]/40 select-none group-hover:scale-110 transition-transform font-mono-tech pointer-events-none">04</div>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="font-mono-tech text-[10.5px] font-extrabold uppercase tracking-widest text-[#5C6475]">Total Stok Unit</span>
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#1A1D2B] text-[#F2E7C9] hard-shadow-sm text-lg font-bold">
                        🛠️
                    </div>
                </div>
                <h3 class="text-3xl font-extrabold text-[#1A1D2B] tracking-tight">
                    {{ $totalAlat }}
                </h3>
            </div>
            <div class="mt-4 pt-3 border-t-2 border-dashed border-[#1A1D2B]/15 flex items-center gap-1.5 font-mono-tech text-[11px] font-bold text-emerald-700">
                <span>✓ Keseluruhan unit terdaftar</span>
            </div>
        </div>

    </div>

    {{-- ============ 2. BANNER SELAMAT DATANG & INFO SISTEM ============ --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- Banner Utama (Span 2) --}}
        <div class="lg:col-span-2 rounded-2xl border-2 border-[#1A1D2B] bg-[#F2E7C9] p-6 sm:p-8 hard-shadow flex flex-col justify-between relative overflow-hidden">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-md border-2 border-[#1A1D2B] bg-white px-3 py-1 font-mono-tech text-[11px] font-extrabold text-[#1A1D2B] mb-4 hard-shadow-sm">
                    <span>⚡ PANEL OPERASIONAL PETUGAS</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold uppercase tracking-tight text-[#1A1D2B]">
                    Selamat Datang, {{ auth()->user()->name }}!
                </h2>
                <p class="mt-2.5 font-mono-tech text-[13px] font-medium text-[#1A1D2B]/85 leading-relaxed max-w-xl">
                    Pastikan pemeriksaan kondisi fisik alat dilakukan secara teliti pada setiap proses pengembalian dan pastikan dokumen foto bukti tersimpan dengan baik di sistem.
                </p>
            </div>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('petugas.pengembalians.index') }}"
                   class="tactile-btn inline-flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-5 py-2.5 font-mono-tech text-[12px] font-extrabold uppercase tracking-wider text-white hard-shadow-sm hover:bg-[#1d69bf]">
                    <span>Proses Pengembalian</span>
                    <span>→</span>
                </a>
                <a href="{{ route('petugas.peminjamans.index') }}"
                   class="tactile-btn inline-flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-white px-5 py-2.5 font-mono-tech text-[12px] font-extrabold uppercase tracking-wider text-[#1A1D2B] hard-shadow-sm hover:bg-[#F8F5EE]">
                    <span>Kelola Peminjaman</span>
                </a>
            </div>
        </div>

        {{-- Status Sistem (Span 1) --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-6 hard-shadow flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b-2 border-[#1A1D2B] pb-3 mb-4">
                    <span class="font-mono-tech text-[11px] font-extrabold uppercase tracking-widest text-[#1A1D2B]">
                        // STATUS SISTEM
                    </span>
                    <span class="h-3 w-3 rounded-full border-2 border-[#1A1D2B] bg-emerald-400 animate-pulse"></span>
                </div>
                <div class="space-y-3.5 font-mono-tech text-[12px]">
                    <div class="flex justify-between items-center">
                        <span class="text-[#5C6475]">Hari Ini:</span>
                        <span class="font-bold text-[#1A1D2B]">{{ now()->translatedFormat('d M Y') }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-[#5C6475]">Sesi Keamanan:</span>
                        <span class="font-bold text-[#237DE1]">Aktif & Aman</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-[#5C6475]">Role Akses:</span>
                        <span class="rounded border border-[#1A1D2B] bg-[#F2E7C9] px-2 py-0.5 font-extrabold text-[#1A1D2B]">Petugas</span>
                    </div>
                </div>
            </div>
            <div class="mt-6 border-t-2 border-dashed border-[#1A1D2B]/30 pt-3 text-center font-mono-tech text-[10.5px] text-[#5C6475]">
                Sistem Peminjaman v2.0
            </div>
        </div>

    </div>

    {{-- ============ 3. TABEL AKTIVITAS TERBARU (REAL DATA) ============ --}}
    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden">
        
        {{-- Header Card Tabel --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/60 px-6 py-4 gap-3">
            <div>
                <h3 class="font-extrabold uppercase tracking-tight text-[#1A1D2B] text-base">
                    Aktivitas Peminjaman Terbaru
                </h3>
                <p class="font-mono-tech text-[11px] text-[#5C6475] mt-0.5">
                    // Daftar transaksi sirkulasi alat terakhir yang masuk ke sistem
                </p>
            </div>
            <a href="{{ route('petugas.peminjamans.index') }}"
               class="tactile-btn inline-flex items-center justify-center gap-1.5 rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-2 font-mono-tech text-[11px] font-extrabold uppercase tracking-wider text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9]">
                <span>Lihat Semua</span>
                <span>→</span>
            </a>
        </div>

        {{-- Tabel Data --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[750px]">
                <thead>
                    <tr class="border-b-2 border-[#1A1D2B] bg-[#1A1D2B] text-white">
                        <th class="w-[60px] border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest text-center">
                            #
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">
                            Peminjam
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">
                            Tanggal Pinjam / Tempo
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">
                            Status
                        </th>
                        <th class="px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest text-center">
                            Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-[#1A1D2B]">
                    @forelse ($peminjamanTerbaru as $index => $item)
                        <tr class="transition hover:bg-[#F2E7C9]/30">
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 text-center font-mono-tech text-[12px] font-bold text-[#5C6475]">
                                {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#237DE1] text-xs font-extrabold text-white">
                                        {{ strtoupper(substr($item->peminjam->name ?? 'P', 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="font-extrabold text-[13px] text-[#1A1D2B]">{{ $item->peminjam->name ?? 'Pengguna Dihapus' }}</p>
                                        <p class="font-mono-tech text-[10.5px] text-[#5C6475]">ID: #{{ $item->id }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 font-mono-tech text-[12px]">
                                <span class="text-[#237DE1] font-bold">Pinjam:</span> {{ $item->tanggal_pinjam?->format('d/m/Y') ?? '-' }}<br>
                                <span class="text-[#EC5928] font-bold">Tempo:</span> {{ $item->tanggal_rencana_kembali?->format('d/m/Y') ?? '-' }}
                            </td>
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4">
                                @php
                                    $statusConfig = [
                                        'Menunggu'     => 'bg-[#F2E7C9] text-[#1A1D2B]',
                                        'Disetujui'    => 'bg-emerald-300 text-emerald-950',
                                        'Ditolak'      => 'bg-rose-300 text-rose-950',
                                        'Dikembalikan' => 'bg-sky-300 text-sky-950',
                                    ];
                                    $badgeStyle = $statusConfig[$item->status] ?? 'bg-gray-200 text-gray-800';
                                @endphp
                                <span class="inline-block rounded-md border-2 border-[#1A1D2B] {{ $badgeStyle }} px-2.5 py-1 font-mono-tech text-[10px] font-bold uppercase tracking-wider hard-shadow-sm">
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <a href="{{ route('petugas.peminjamans.show', $item->id) }}"
                                   class="tactile-btn inline-flex items-center gap-1 rounded-xl border-2 border-[#1A1D2B] bg-white px-3.5 py-1.5 font-mono-tech text-[11px] font-bold text-[#1A1D2B] hard-shadow-sm hover:bg-[#237DE1] hover:text-white transition">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-16 text-center bg-white">
                                <div class="mx-auto flex max-w-sm flex-col items-center gap-2">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9] font-mono-tech font-bold text-[#1A1D2B] hard-shadow-sm">
                                        i
                                    </div>
                                    <p class="text-sm font-extrabold uppercase text-[#1A1D2B]">Belum ada aktivitas sirkulasi</p>
                                    <p class="font-mono-tech text-[11.5px] text-[#5C6475]">Data transaksi peminjaman baru akan muncul di tabel ini secara otomatis.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

</div>

@endsection