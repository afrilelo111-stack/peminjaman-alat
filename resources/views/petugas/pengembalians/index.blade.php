@extends('layouts.petugas')

@section('title', 'Pemantauan Pengembalian')
@section('header', 'Pemantauan Pengembalian Alat')

@section('content')

<div class="space-y-6">

    {{-- FLASH MESSAGE / NOTIFIKASI RESPON AKSI --}}
    @if (session('success'))
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-emerald-200 p-4 hard-shadow flex items-center gap-3 animate-in fade-in duration-200">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-white font-mono-tech font-extrabold text-emerald-700 hard-shadow-sm">
                ✓
            </div>
            <p class="font-mono-tech text-xs font-bold text-emerald-950">
                {{ session('success') }}
            </p>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-[#EC5928]/20 p-4 hard-shadow flex items-center gap-3 animate-in fade-in duration-200">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] font-mono-tech font-extrabold text-white hard-shadow-sm">
                !
            </div>
            <p class="font-mono-tech text-xs font-bold text-[#1A1D2B]">
                {{ session('error') }}
            </p>
        </div>
    @endif

    {{-- KONTROL FILTER & PENCARIAN (Ala Modul Pengembalian) --}}
    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 sm:p-6 hard-shadow">
        <form action="{{ route('petugas.pengembalians.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            
            <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto sm:flex-1">
                
                {{-- Input Cari Nama Peminjam --}}
                <div class="flex items-stretch overflow-hidden rounded-xl border-2 border-[#1A1D2B] bg-white shadow-[2px_2px_0px_#1A1D2B] sm:max-w-xs flex-1">
                    <span class="flex items-center justify-center border-r-2 border-[#1A1D2B] bg-[#F2E7C9] px-3.5 text-[#1A1D2B]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama peminjam..."
                           class="w-full bg-transparent px-3 py-2 font-mono-tech text-[13px] font-medium text-[#1A1D2B] placeholder:text-[#5C6475] focus:outline-none">
                </div>

                {{-- Tanggal Pengembalian --}}
                <div class="overflow-hidden rounded-xl border-2 border-[#1A1D2B] bg-white shadow-[2px_2px_0px_#1A1D2B]">
                    <input type="date"
                           name="tanggal_selesai"
                           value="{{ request('tanggal_selesai') }}"
                           onchange="this.form.submit()"
                           class="w-full bg-white px-3.5 py-2 font-mono-tech text-[13px] font-bold text-[#1A1D2B] focus:outline-none cursor-pointer">
                </div>

                {{-- Tombol Filter --}}
                <button type="submit"
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-5 py-2 font-mono-tech text-[12px] font-bold uppercase tracking-wider text-white shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#1d69bf]">
                    Filter
                </button>

            </div>

            {{-- Reset & Total Data Info --}}
            <div class="flex items-center gap-3">
                @if(request('search') || request('tanggal_selesai'))
                    <a href="{{ route('petugas.pengembalians.index') }}"
                       class="font-mono-tech text-[11px] font-bold uppercase tracking-wider text-[#EC5928] underline decoration-2 underline-offset-2">
                        × Atur Ulang Filter
                    </a>
                @endif
                <span class="font-mono-tech rounded-lg border-2 border-[#1A1D2B] bg-white px-3.5 py-2 text-[11px] font-extrabold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B]">
                    TOTAL: {{ $peminjamans->total() }} DATA
                </span>
            </div>

        </form>
    </div>

    {{-- CARD UTAMA TABEL PENGEMBALIAN --}}
    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden">
        
        {{-- HEADER BAR: Info Jumlah Data & Tombol Export Excel --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/60 px-5 py-4 gap-3">
            <div>
                <p class="font-mono-tech text-[11px] font-bold uppercase tracking-widest text-[#5C6475]">
                    Total Data: <span class="text-[#1A1D2B] font-extrabold">{{ $peminjamans->total() }}</span> Peminjaman
                </p>
            </div>

            <a href="{{ route('petugas.laporan.pengembalian', request()->only(['search', 'tanggal_selesai'])) }}"
               class="tactile-btn inline-flex items-center justify-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-white px-3.5 py-2 font-mono-tech text-[11px] font-bold text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M4 7h16M4 7l1-4h14l1 4M5 7v13h14V7"/>
                </svg>
                <span>Ekspor Laporan Excel</span>
            </a>
        </div>

        {{-- TABEL DATA --}}
        <div class="table-responsive overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[950px]">
                <thead>
                    <tr class="border-b-2 border-[#1A1D2B] bg-[#1A1D2B] text-white">
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Peminjaman</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Peminjam</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Tanggal Pinjam</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Progres Pengembalian</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Status</th>
                        <th class="px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest text-center">Aksi Verifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-[#1A1D2B]">
                    @forelse ($peminjamans as $peminjaman)
                        @php
                            $totalDipinjam = $peminjaman->detailPeminjaman->sum('jumlah');

                            $totalDikembalikan = $peminjaman->detailPeminjaman->sum(
                                fn ($detail) => $detail->detailPengembalians->sum('jumlah_dikembalikan')
                            );

                            $sisaPengembalian = $totalDipinjam - $totalDikembalikan;
                            $progressWidth = $totalDipinjam > 0
                                ? min(100, ($totalDikembalikan / $totalDipinjam) * 100)
                                : 0;

                            if ($sisaPengembalian <= 0) {
                                $statusPengembalian = 'Selesai';
                                $badgeStyle = 'bg-emerald-300 text-emerald-950';
                            } elseif ($totalDikembalikan > 0) {
                                $statusPengembalian = 'Sebagian';
                                $badgeStyle = 'bg-amber-300 text-amber-950';
                            } else {
                                $statusPengembalian = 'Belum Dikembalikan';
                                $badgeStyle = 'bg-rose-300 text-rose-950';
                            }

                            $pengembalianMenunggu = $peminjaman->pengembalians->where('status', 'Menunggu')->first();
                        @endphp

                        <tr class="transition hover:bg-[#F2E7C9]/30">
                            
                            {{-- ID & Jenis Alat --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4">
                                <p class="font-mono-tech font-extrabold text-[13px] text-[#1A1D2B]">
                                    #{{ $peminjaman->id }}
                                </p>
                                <p class="font-mono-tech text-[10.5px] text-[#5C6475] mt-0.5">
                                    {{ $peminjaman->detailPeminjaman->count() }} Jenis Alat
                                </p>
                            </td>

                            {{-- Peminjam --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#237DE1] text-xs font-extrabold text-white">
                                        {{ strtoupper(substr($peminjaman->peminjam->name ?? 'P', 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-extrabold text-[13px] text-[#1A1D2B] truncate">
                                            {{ $peminjaman->peminjam->name ?? '-' }}
                                        </p>
                                        <p class="font-mono-tech text-[10.5px] text-[#5C6475] truncate">
                                            {{ $peminjaman->peminjam->email ?? '-' }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            {{-- Tanggal Pinjam & Rencana Kembali --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 font-mono-tech text-[12px] text-[#1A1D2B]">
                                <p>{{ $peminjaman->tanggal_pinjam->format('d M Y') }}</p>
                                <p class="text-[10.5px] text-[#EC5928] mt-0.5">
                                    Rencana: {{ $peminjaman->tanggal_rencana_kembali->format('d M Y') }}
                                </p>
                            </td>

                            {{-- Progres Pengembalian Bar --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-mono-tech text-[12px] font-bold text-[#1A1D2B]">
                                        {{ $totalDikembalikan }} / {{ $totalDipinjam }} Unit
                                    </span>
                                    <span class="font-mono-tech text-[10px] text-[#5C6475]">
                                        Sisa: {{ $sisaPengembalian }}
                                    </span>
                                </div>

                                {{-- Progress bar Neo-Brutalist --}}
                                <div class="w-full h-3 rounded-md border-2 border-[#1A1D2B] bg-white overflow-hidden p-0.5">
                                    <svg class="h-full w-full" viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true">
                                        <rect width="{{ $progressWidth }}" height="10" class="fill-[#237DE1]" />
                                    </svg>
                                </div>
                            </td>

                            {{-- Status Badge --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4">
                                <span class="inline-block rounded-md border-2 border-[#1A1D2B] {{ $badgeStyle }} px-2.5 py-1 font-mono-tech text-[10px] font-bold uppercase tracking-wider hard-shadow-sm">
                                    {{ $statusPengembalian }}
                                </span>
                            </td>

                            {{-- Aksi Verifikasi --}}
                            <td class="px-4 py-4 text-center">
                                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                    @if ($pengembalianMenunggu)
                                        <form method="POST" action="{{ route('petugas.pengembalians.update-status', $pengembalianMenunggu->id) }}" onsubmit="return confirm('Yakin setujui pengembalian ini?')">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="Disetujui">
                                            <button type="submit" class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-emerald-300 px-2.5 py-1.5 font-mono-tech text-[10.5px] font-extrabold text-emerald-950 hard-shadow-sm hover:bg-emerald-400" title="Setujui Pengembalian">
                                                ✓ Setuju
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('petugas.pengembalians.update-status', $pengembalianMenunggu->id) }}" onsubmit="return confirm('Yakin ingin menolak pengembalian ini?')">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="Ditolak">
                                            <button type="submit" class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-2.5 py-1.5 font-mono-tech text-[10.5px] font-extrabold text-white hard-shadow-sm hover:bg-[#d94c20]" title="Tolak Pengembalian">
                                                ✕ Tolak
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('petugas.pengembalians.show', $peminjaman->id) }}"
                                       class="tactile-btn inline-flex items-center gap-1 rounded-xl border-2 border-[#1A1D2B] bg-white px-3 py-1.5 font-mono-tech text-[10.5px] font-bold text-[#1A1D2B] hard-shadow-sm hover:bg-[#237DE1] hover:text-white transition"
                                       title="Lihat Detail Transaksi">
                                        Detail
                                    </a>
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-16 text-center bg-white">
                                <div class="mx-auto flex max-w-sm flex-col items-center gap-2">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9] font-mono-tech font-bold text-[#1A1D2B] hard-shadow-sm">
                                        i
                                    </div>
                                    <p class="text-sm font-extrabold uppercase text-[#1A1D2B]">Tidak ada data pengembalian</p>
                                    <p class="text-[12.5px] font-medium text-[#5C6475]">
                                        Data peminjaman yang sudah disetujui akan muncul di sini untuk dipantau pengembaliannya.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @if ($peminjamans->hasPages())
            <div class="border-t-2 border-[#1A1D2B] bg-[#F2E7C9]/30 p-4">
                {{ $peminjamans->appends(request()->only(['search', 'tanggal_selesai']))->links() }}
            </div>
        @endif

    </div>

</div>

@endsection