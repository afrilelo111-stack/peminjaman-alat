@extends('layouts.petugas')

@section('title', 'Dashboard Petugas')
@section('header', 'Dashboard Petugas')

@section('content')

<div class="space-y-6">

    {{-- ============ 1. STATISTIK UTAMA (METRIK OPERASIONAL) ============ --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

        {{-- Metrik 1: Peminjaman Aktif --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-mono-tech text-[11px] font-bold uppercase tracking-wider text-[#5C6475]">Peminjaman Aktif</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#237DE1] text-white font-mono-tech text-xs font-bold hard-shadow-sm">
                    01
                </span>
            </div>
            <div class="my-3">
                <h3 class="text-3xl font-extrabold text-[#1A1D2B] tracking-tight">
                    {{ $totalPeminjamanAktif }}
                </h3>
            </div>
            <div class="border-t-2 border-[#1A1D2B]/10 pt-2.5 flex items-center justify-between text-[11.5px] font-medium text-[#5C6475]">
                <span>Dalam proses sirkulasi</span>
                <span class="font-mono-tech font-bold text-[#237DE1]">Aktif</span>
            </div>
        </div>

        {{-- Metrik 2: Menunggu Verifikasi --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-mono-tech text-[11px] font-bold uppercase tracking-wider text-[#5C6475]">Menunggu Verifikasi</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#F2E7C9] text-[#1A1D2B] font-mono-tech text-xs font-bold hard-shadow-sm">
                    02
                </span>
            </div>
            <div class="my-3">
                <h3 class="text-3xl font-extrabold text-[#1A1D2B] tracking-tight">
                    {{ $totalMenunggu }}
                </h3>
            </div>
            <div class="border-t-2 border-[#1A1D2B]/10 pt-2.5 flex items-center justify-between text-[11.5px] font-medium text-[#5C6475]">
                <span>Perlu tindakan petugas</span>
                <span class="font-mono-tech font-bold text-[#EC5928]">Antrean</span>
            </div>
        </div>

        {{-- Metrik 3: Kembali Hari Ini --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-mono-tech text-[11px] font-bold uppercase tracking-wider text-[#5C6475]">Kembali Hari Ini</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#EC5928] text-white font-mono-tech text-xs font-bold hard-shadow-sm">
                    03
                </span>
            </div>
            <div class="my-3">
                <h3 class="text-3xl font-extrabold text-[#1A1D2B] tracking-tight">
                    {{ $totalKembaliHariIni }}
                </h3>
            </div>
            <div class="border-t-2 border-[#1A1D2B]/10 pt-2.5 flex items-center justify-between text-[11.5px] font-medium text-[#5C6475]">
                <span>Jadwal jatuh tempo</span>
                <span class="font-mono-tech font-bold text-[#1A1D2B]">Hari Ini</span>
            </div>
        </div>

        {{-- Metrik 4: Total Stok Unit --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 hard-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-mono-tech text-[11px] font-bold uppercase tracking-wider text-[#5C6475]">Total Stok Unit</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#1A1D2B] text-white font-mono-tech text-xs font-bold hard-shadow-sm">
                    04
                </span>
            </div>
            <div class="my-3">
                <h3 class="text-3xl font-extrabold text-[#1A1D2B] tracking-tight">
                    {{ $totalAlat }}
                </h3>
            </div>
            <div class="border-t-2 border-[#1A1D2B]/10 pt-2.5 flex items-center justify-between text-[11.5px] font-medium text-[#5C6475]">
                <span>Keseluruhan unit alat</span>
                <span class="font-mono-tech font-bold text-emerald-600">Tersedia</span>
            </div>
        </div>

    </div>

    {{-- ============ 2. NAVIGASI CEPAT MODUL PETUGAS ============ --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        
        {{-- Card 1: Kelola Peminjaman --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-6 hard-shadow flex flex-col justify-between">
            <div>
                <span class="font-mono-tech text-[10px] font-extrabold uppercase text-[#237DE1]">// VERIFIKASI</span>
                <h4 class="text-lg font-extrabold text-[#1A1D2B] mt-1">Data Peminjaman</h4>
                <p class="text-xs text-[#5C6475] mt-1">Setujui atau tolak pengajuan peminjaman alat dari pengguna.</p>
            </div>
            <a href="{{ route('petugas.peminjamans.index') }}"
               class="tactile-btn mt-6 inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2.5 font-mono-tech text-xs font-bold text-white hard-shadow-sm hover:bg-[#1d69bf] transition">
                Kelola Peminjaman &rarr;
            </a>
        </div>

        {{-- Card 2: Proses Pengembalian --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-6 hard-shadow flex flex-col justify-between">
            <div>
                <span class="font-mono-tech text-[10px] font-extrabold uppercase text-[#EC5928]">// SIRKULASI KEMBALI</span>
                <h4 class="text-lg font-extrabold text-[#1A1D2B] mt-1">Proses Pengembalian</h4>
                <p class="text-xs text-[#5C6475] mt-1">Periksa kondisi fisik alat dan validasi pengembalian unit.</p>
            </div>
            <a href="{{ route('petugas.pengembalians.index') }}"
               class="tactile-btn mt-6 inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-4 py-2.5 font-mono-tech text-xs font-bold text-white hard-shadow-sm hover:bg-[#d94b1c] transition">
                Proses Pengembalian &rarr;
            </a>
        </div>

    </div>

    {{-- ============ 3. TABEL AKTIVITAS TERBARU ============ --}}
    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden">
        
        {{-- Header Tabel --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b-2 border-[#1A1D2B] bg-[#F8F5EE] px-6 py-4 gap-3">
            <div>
                <h3 class="text-[15px] font-extrabold uppercase tracking-tight text-[#1A1D2B]">
                    Aktivitas Peminjaman Terbaru
                </h3>
                <p class="font-mono-tech text-[11.5px] text-[#5C6475] mt-0.5">
                    Daftar transaksi sirkulasi alat yang masuk ke dalam sistem.
                </p>
            </div>
            <a href="{{ route('petugas.peminjamans.index') }}"
               class="tactile-btn inline-flex items-center justify-center gap-1.5 rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-2 font-mono-tech text-xs font-bold text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9]">
                <span>Kelola Semua Peminjaman</span>
                <span>&rarr;</span>
            </a>
        </div>

        {{-- Tabel Data --}}
        <div class="table-responsive overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[750px]">
                <thead>
                    <tr class="border-b-2 border-[#1A1D2B] bg-[#1A1D2B] text-white">
                        <th class="w-[60px] border-r-2 border-[#1A1D2B] px-4 py-3 font-mono-tech text-[11px] font-bold uppercase tracking-wider text-center">
                            #
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3 font-mono-tech text-[11px] font-bold uppercase tracking-wider">
                            Peminjam
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3 font-mono-tech text-[11px] font-bold uppercase tracking-wider">
                            Jadwal Pinjam & Tempo
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3 font-mono-tech text-[11px] font-bold uppercase tracking-wider">
                            Status Verifikasi
                        </th>
                        <th class="px-4 py-3 font-mono-tech text-[11px] font-bold uppercase tracking-wider text-center">
                            Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-[#1A1D2B]">
                    @forelse ($peminjamanTerbaru as $index => $item)
                        <tr class="transition hover:bg-[#F8F5EE]/80">
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-3.5 text-center font-mono-tech text-[12px] font-bold text-[#5C6475]">
                                {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#F2E7C9] text-xs font-extrabold text-[#1A1D2B]">
                                        {{ strtoupper(substr($item->peminjam->name ?? 'P', 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-[13px] text-[#1A1D2B]">{{ $item->peminjam->name ?? 'Pengguna Dihapus' }}</p>
                                        <p class="font-mono-tech text-[10.5px] text-[#5C6475]">ID Transaksi: #{{ $item->id }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[12px]">
                                <span class="text-[#237DE1] font-bold">Pinjam:</span> {{ $item->tanggal_pinjam?->format('d/m/Y') ?? '-' }}<br>
                                <span class="text-[#EC5928] font-bold">Tempo:</span> {{ $item->tanggal_rencana_kembali?->format('d/m/Y') ?? '-' }}
                            </td>
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-3.5">
                                @php
                                    $statusConfig = [
                                        'Menunggu'     => 'bg-[#F2E7C9] text-[#1A1D2B]',
                                        'Disetujui'    => 'bg-emerald-200 text-emerald-950',
                                        'Ditolak'      => 'bg-rose-200 text-rose-950',
                                        'Dikembalikan' => 'bg-sky-200 text-sky-950',
                                    ];
                                    $badgeStyle = $statusConfig[$item->status] ?? 'bg-gray-200 text-gray-800';
                                @endphp
                                <span class="inline-block rounded-md border-2 border-[#1A1D2B] {{ $badgeStyle }} px-2.5 py-1 font-mono-tech text-[10.5px] font-bold uppercase tracking-wider hard-shadow-sm">
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <a href="{{ route('petugas.peminjamans.show', $item->id) }}"
                                   class="tactile-btn inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-3.5 py-1.5 font-mono-tech text-[11px] font-bold text-white hard-shadow-sm hover:bg-[#1d69bf]">
                                    Periksa
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center bg-white">
                                <div class="mx-auto flex max-w-sm flex-col items-center gap-2">
                                    <p class="text-sm font-extrabold uppercase text-[#1A1D2B]">Belum ada data transaksi</p>
                                    <p class="font-mono-tech text-[11.5px] text-[#5C6475]">Data peminjaman terbaru akan otomatis muncul pada tabel ini.</p>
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