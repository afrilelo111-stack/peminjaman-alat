@extends('layouts.admin')

@section('content')

{{-- ============ PAGE HEADER ============ --}}
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        {{-- Breadcrumb Pill --}}
        <div class="mb-2 inline-flex items-center gap-1.5 rounded-md border-2 border-[#1A1D2B] bg-[#F2E7C9] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B]">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#237DE1] underline decoration-1 underline-offset-2">Dasbor</a>
            <span>/</span>
            <span>Transaksi</span>
            <span>/</span>
            <span class="text-[#EC5928]">Peminjaman</span>
        </div>

        <h1 class="text-[22px] sm:text-[28px] font-extrabold tracking-tight text-[#1A1D2B] leading-tight uppercase">
            Manajemen Peminjaman Alat
        </h1>
        <p class="mt-1 font-mono text-[12px] font-medium text-[#5C6475]">
            // pantau daftar transaksi, status persetujuan, dan sirkulasi peminjaman alat secara real-time
        </p>
    </div>

    <a href="{{ route('admin.peminjamans.create') }}"
       class="tactile-btn inline-flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2.5 font-mono text-[13px] font-bold text-white shadow-[3px_3px_0px_#1A1D2B] hover:bg-[#1d69bf]">
        <span class="flex h-5 w-5 items-center justify-center rounded border border-[#1A1D2B] bg-white text-[#237DE1] text-sm font-extrabold">+</span>
        <span>Tambah Peminjaman</span>
    </a>
</div>

{{-- ============ FLASH MESSAGES ============ --}}
@if (session('success'))
    <div class="mb-6 flex items-center gap-3 rounded-xl border-2 border-[#1A1D2B] bg-emerald-300 px-4 py-3.5 text-emerald-950 shadow-[4px_4px_0px_#1A1D2B]">
        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-emerald-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <p class="text-[13.5px] font-bold">{{ session('success') }}</p>
    </div>
@endif

@if (session('error') || $errors->any())
    <div class="mb-6 flex items-center gap-3 rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-4 py-3.5 text-white shadow-[4px_4px_0px_#1A1D2B]">
        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#EC5928]">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </div>
        <div>
            <p class="font-extrabold tracking-wider text-[13px] uppercase">Terjadi kesalahan pada transaksi:</p>
            @if(session('error'))
                <p class="font-mono text-[11px] font-bold mt-0.5">{{ session('error') }}</p>
            @endif
            @if($errors->any())
                <ul class="mt-1 list-inside list-disc font-mono text-[11px] font-bold opacity-90">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif

{{-- ============ MAIN PANEL (Bungkus dengan Alpine Data untuk Modal) ============ --}}
<div x-data="{ 
    showDeleteModal: false, 
    deleteUrl: '', 
    peminjamName: '', 
    tanggalPinjam: '' 
}" class="relative">

    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white shadow-[4px_4px_0px_#1A1D2B] overflow-hidden">

        {{-- ==== TOOLBAR (Search + Filter Status + Info ala Pengembalians) ==== --}}
        <div class="border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/40 p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.peminjamans.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto sm:flex-1">
                    {{-- Input Pencarian Nama Peminjam --}}
                    <div class="flex items-stretch overflow-hidden rounded-xl border-2 border-[#1A1D2B] bg-white shadow-[2px_2px_0px_#1A1D2B] sm:max-w-xs flex-1">
                        <span class="flex items-center justify-center border-r-2 border-[#1A1D2B] bg-[#F2E7C9] px-3.5 text-[#1A1D2B]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari nama peminjam..."
                            class="w-full bg-transparent px-3 py-2 font-mono text-[13px] font-medium text-[#1A1D2B] placeholder:text-[#5C6475] focus:outline-none"
                        >
                    </div>

                    {{-- Filter Dropdown Status --}}
                    <div class="overflow-hidden rounded-xl border-2 border-[#1A1D2B] bg-white shadow-[2px_2px_0px_#1A1D2B]">
                        <select
                            name="status"
                            onchange="this.form.submit()"
                            class="w-full bg-white px-3.5 py-2 font-mono text-[13px] font-bold text-[#1A1D2B] focus:outline-none cursor-pointer"
                        >
                            <option value="">-- Semua Status --</option>
                            <option value="Menunggu" @selected(request('status') === 'Menunggu')>Menunggu</option>
                            <option value="Disetujui" @selected(request('status') === 'Disetujui')>Disetujui</option>
                            <option value="Ditolak" @selected(request('status') === 'Ditolak')>Ditolak</option>
                            <option value="Dikembalikan" @selected(request('status') === 'Dikembalikan')>Dikembalikan</option>
                        </select>
                    </div>

                    <button type="submit"
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-5 py-2 font-mono text-[12px] font-bold uppercase tracking-wider text-white shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#1d69bf]">
                        Filter
                    </button>
                </div>

                <div class="flex items-center gap-3">
                    @if(request('search') || request('status'))
                        <a href="{{ route('admin.peminjamans.index') }}"
                           class="font-mono text-[11px] font-bold uppercase tracking-wider text-[#EC5928] underline decoration-2 underline-offset-2">
                            × Atur Ulang Filter
                        </a>
                    @endif
                    <span class="font-mono-tech rounded-lg border-2 border-[#1A1D2B] bg-white px-3.5 py-2 text-[11px] font-extrabold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B]">
                        TOTAL: {{ $peminjamans->total() }} TRANSAKSI
                    </span>
                </div>
            </form>
        </div>

        {{-- ==== TABLE ==== --}}
        <div class="table-responsive overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[950px]">

                <thead>
                    <tr class="border-b-2 border-[#1A1D2B] bg-[#1A1D2B] text-white">
                        <th class="w-[64px] border-r-2 border-[#1A1D2B] px-3.5 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest text-center">
                            #
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest">
                            Peminjam
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest">
                            Tanggal Pinjam / Tempo
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest">
                            Rincian Alat Dipinjam
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest text-center">
                            Status
                        </th>
                        <th class="px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest text-center">
                            Aksi
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y-2 divide-[#1A1D2B]">
                    @forelse ($peminjamans as $index => $peminjaman)
                        @php
                            $rowNo = $peminjamans->firstItem() + $index;
                            $statusStyle = match ($peminjaman->status) {
                                'Menunggu' => 'bg-amber-300 text-amber-950',
                                'Disetujui' => 'bg-[#237DE1] text-white',
                                'Ditolak' => 'bg-[#EC5928] text-white',
                                'Dikembalikan' => 'bg-emerald-300 text-emerald-950',
                                default => 'bg-gray-200 text-[#1A1D2B]',
                            };
                        @endphp

                        <tr class="transition hover:bg-[#F2E7C9]/30">

                            {{-- NO --}}
                            <td class="border-r-2 border-[#1A1D2B] px-3.5 py-4 text-center align-top">
                                <span class="font-mono-tech text-[12.5px] font-extrabold text-[#5C6475]">
                                    {{ str_pad($rowNo, 2, '0', STR_PAD_LEFT) }}
                                </span>
                            </td>

                            {{-- PEMINJAM --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-top">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#237DE1] text-xs font-extrabold text-white shadow-[2px_2px_0px_#1A1D2B]">
                                        {{ strtoupper(substr($peminjaman->peminjam->name ?? 'P', 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[13.5px] font-extrabold text-[#1A1D2B] truncate">
                                            {{ $peminjaman->peminjam->name ?? 'Pengguna Dihapus' }}
                                        </p>
                                        <p class="font-mono text-[11px] text-[#5C6475] truncate mt-0.5">
                                            {{ $peminjaman->peminjam->email ?? '-' }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            {{-- TANGGAL --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-top font-mono text-[12px]">
                                <div class="space-y-1">
                                    <div class="inline-flex items-center gap-1.5 font-bold text-[#1A1D2B]">
                                        <span class="text-[10px] uppercase bg-[#237DE1] text-white px-1.5 py-0.5 rounded border border-[#1A1D2B]">Pinjam</span>
                                        {{ optional($peminjaman->tanggal_pinjam)->format('d M Y') ?? '-' }}
                                    </div>
                                    <div class="inline-flex items-center gap-1.5 font-bold text-[#1A1D2B]">
                                        <span class="text-[10px] uppercase bg-[#EC5928] text-white px-1.5 py-0.5 rounded border border-[#1A1D2B]">Tempo</span>
                                        {{ optional($peminjaman->tanggal_rencana_kembali)->format('d M Y') ?? '-' }}
                                    </div>
                                </div>
                            </td>

                            {{-- RINCIAN ALAT --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-top">
                                <div class="space-y-2">
                                    @foreach ($peminjaman->detailPeminjaman as $detail)
                                        <div class="rounded-lg border border-[#1A1D2B]/30 bg-white p-2 shadow-[1px_1px_0px_#1A1D2B] flex items-center justify-between gap-3 text-xs">
                                            <span class="font-extrabold text-[#1A1D2B]">
                                                • {{ $detail->alat->nama_alat ?? 'Alat tidak tersedia' }}
                                            </span>
                                            <span class="font-mono rounded border border-[#1A1D2B] bg-[#F2E7C9] px-2 py-0.5 text-[10.5px] font-extrabold text-[#1A1D2B]">
                                                {{ $detail->jumlah }} Unit
                                            </span>
                                        </div>
                                    @endforeach

                                    <div class="font-mono text-[10.5px] font-bold text-[#5C6475] px-1">
                                        // Total: <strong class="text-[#1A1D2B]">{{ $peminjaman->detailPeminjaman->sum('jumlah') }}</strong> unit dari {{ $peminjaman->detailPeminjaman->count() }} jenis alat
                                    </div>
                                </div>
                            </td>

                            {{-- STATUS --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-top text-center">
                                <span class="inline-block rounded-md border-2 border-[#1A1D2B] px-3 py-1 font-mono text-[10.5px] font-extrabold uppercase tracking-wider shadow-[2px_2px_0px_#1A1D2B] {{ $statusStyle }}">
                                    {{ $peminjaman->status }}
                                </span>
                            </td>

                            {{-- AKSI --}}
                            <td class="px-4 py-4 align-top text-center">
                                <div class="flex items-center justify-center gap-2">
                                    @if ($peminjaman->status === 'Menunggu')
                                        <a href="{{ route('admin.peminjamans.edit', $peminjaman->id) }}"
                                           class="inline-flex items-center gap-1 rounded-lg border-2 border-[#1A1D2B] bg-[#F2E7C9] px-3.5 py-1.5 font-mono text-[11px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#237DE1] hover:text-white transition">
                                            Ubah
                                        </a>
                                    @endif

                                    {{-- Tombol Hapus memicu Modal Alpine.js --}}
                                    <button type="button"
                                        @click="showDeleteModal = true; deleteUrl = '{{ route('admin.peminjamans.destroy', $peminjaman->id) }}'; peminjamName = '{{ $peminjaman->peminjam->name ?? 'Pengguna' }}'; tanggalPinjam = '{{ optional($peminjaman->tanggal_pinjam)->format('d/m/Y') }}'"
                                        class="inline-flex items-center gap-1 rounded-lg border-2 border-[#1A1D2B] bg-white px-3.5 py-1.5 font-mono text-[11px] font-bold text-[#EC5928] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#EC5928] hover:text-white transition">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-16 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center gap-3">
                                    <div class="flex h-14 w-14 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9] font-mono text-xl font-extrabold text-[#EC5928] shadow-[3px_3px_0px_#1A1D2B]">
                                        Ø
                                    </div>
                                    <p class="text-base font-extrabold uppercase text-[#1A1D2B]">
                                        Belum ada data peminjaman
                                    </p>
                                    <p class="font-mono text-[12px] text-[#5C6475]">
                                        @if(request('search') || request('status'))
                                            Tidak ada data transaksi yang cocok dengan kriteria filter Anda.
                                        @else
                                            Belum ada riwayat transaksi peminjaman alat yang tercatat di sistem.
                                        @endif
                                    </p>
                                    @if(request('search') || request('status'))
                                        <a href="{{ route('admin.peminjamans.index') }}"
                                           class="mt-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2 font-mono text-[11px] font-bold text-white shadow-[2px_2px_0px_#1A1D2B]">
                                            Atur Ulang Filter
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ==== PAGINATION ==== --}}
        @if($peminjamans->hasPages())
            <div class="border-t-2 border-[#1A1D2B] bg-[#F2E7C9]/40 px-4 py-3.5">
                <div class="flex flex-col items-center justify-between gap-3 sm:flex-row">

                    <p class="font-mono text-[11px] font-bold text-[#5C6475]">
                        Menampilkan {{ $peminjamans->firstItem() }}–{{ $peminjamans->lastItem() }} dari {{ $peminjamans->total() }} total transaksi
                    </p>

                    <div class="flex items-center gap-1.5">
                        {{-- Prev --}}
                        @if($peminjamans->onFirstPage())
                            <span class="inline-flex h-8 items-center rounded-lg border-2 border-[#1A1D2B]/30 bg-white/50 px-3 font-mono text-[11px] font-bold text-[#5C6475]/40 cursor-not-allowed">
                                ← Sebelumnya
                            </span>
                        @else
                            <a href="{{ $peminjamans->previousPageUrl() }}"
                               class="inline-flex h-8 items-center rounded-lg border-2 border-[#1A1D2B] bg-white px-3 font-mono text-[11px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#F2E7C9] transition">
                                ← Sebelumnya
                            </a>
                        @endif

                        {{-- Page Numbers --}}
                        @foreach($peminjamans->getUrlRange(max(1, $peminjamans->currentPage()-2), min($peminjamans->lastPage(), $peminjamans->currentPage()+2)) as $page => $url)
                            @if($page == $peminjamans->currentPage())
                                <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#EC5928] px-2 font-mono text-[11px] font-extrabold text-white shadow-[2px_2px_0px_#1A1D2B]">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}"
                                   class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white px-2 font-mono text-[11px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#F2E7C9] transition">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach

                        {{-- Next --}}
                        @if($peminjamans->hasMorePages())
                            <a href="{{ $peminjamans->nextPageUrl() }}"
                               class="inline-flex h-8 items-center rounded-lg border-2 border-[#1A1D2B] bg-white px-3 font-mono text-[11px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#F2E7C9] transition">
                                Berikutnya →
                            </a>
                        @else
                            <span class="inline-flex h-8 items-center rounded-lg border-2 border-[#1A1D2B]/30 bg-white/50 px-3 font-mono text-[11px] font-bold text-[#5C6475]/40 cursor-not-allowed">
                                Berikutnya →
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        @endif

    </div>

    {{-- ============ MODAL POPUP KONFIRMASI HAPUS ============ --}}
    <div 
        x-cloak
        x-show="showDeleteModal" 
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-[#1A1D2B]/60 p-4 py-6 backdrop-blur-sm"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    >
        <div 
            @click.outside="showDeleteModal = false"
            class="w-full max-w-md max-h-[calc(100vh-3rem)] overflow-y-auto rounded-2xl border-2 border-[#1A1D2B] bg-white p-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))] shadow-[6px_6px_0px_#1A1D2B] my-auto"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="scale-95 opacity-0"
            x-transition:enter-end="scale-100 opacity-100"
        >
            {{-- Header Modal --}}
            <div class="flex items-center gap-3 border-b-2 border-[#1A1D2B] pb-4">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] text-white shadow-[2px_2px_0px_#1A1D2B]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-extrabold uppercase text-[#1A1D2B]">Konfirmasi Hapus Transaksi</h3>
                    <p class="font-mono text-[11px] text-[#5C6475]">Penghapusan data sirkulasi permanen</p>
                </div>
            </div>

            {{-- Pesan Peringatan --}}
            <div class="py-5">
                <p class="text-[13.5px] font-medium text-[#1A1D2B]">
                    Apakah Anda yakin ingin menghapus data peminjaman atas nama <strong class="text-[#EC5928] underline decoration-2 underline-offset-2" x-text="peminjamName"></strong> (Tanggal: <span class="font-mono font-bold" x-text="tanggalPinjam"></span>)?
                </p>
                <div class="mt-3 rounded-xl border border-[#1A1D2B] bg-[#F2E7C9]/50 p-3 font-mono text-[11px] text-[#1A1D2B]">
                    ⚠️ Peringatan: Tindakan ini akan menghapus transaksi beserta seluruh riwayat detail alat dan pengembalian yang terikat di dalamnya secara permanen.
                </div>
            </div>

            {{-- Tombol Aksi Modal --}}
            <div class="flex items-center justify-end gap-3 border-t-2 border-[#1A1D2B] pt-4">
                <button type="button"
                    @click="showDeleteModal = false"
                    class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-2 font-mono text-[12px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#F2E7C9]">
                    Batal
                </button>

                <form :action="deleteUrl" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-4 py-2 font-mono text-[12px] font-extrabold uppercase tracking-wider text-white shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#d94b1c]">
                        Ya, Hapus Transaksi
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>

@endsection