@extends('layouts.admin')

@section('content')

{{-- ============ PAGE HEADER ============ --}}
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        {{-- Breadcrumb Pill --}}
        <div class="mb-2 inline-flex items-center gap-1.5 rounded-md border-2 border-[#1A1D2B] bg-[#F2E7C9] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B]">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#237DE1] underline decoration-1 underline-offset-2">Dasbor</a>
            <span>/</span>
            <span>Manajemen</span>
            <span>/</span>
            <span class="text-[#EC5928]">Alat</span>
        </div>

        <h1 class="text-[22px] sm:text-[28px] font-extrabold tracking-tight text-[#1A1D2B] leading-tight uppercase">
            Manajemen Data Alat
        </h1>
        <p class="mt-1 font-mono text-[12px] font-medium text-[#5C6475]">
            // kelola inventaris, stok ketersediaan, dan kondisi fisik peralatan secara real-time
        </p>
    </div>

    <a href="{{ route('admin.alats.create') }}"
       class="tactile-btn inline-flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2.5 font-mono text-[13px] font-bold text-white shadow-[3px_3px_0px_#1A1D2B] hover:bg-[#1d69bf]">
        <span class="flex h-5 w-5 items-center justify-center rounded border border-[#1A1D2B] bg-white text-[#237DE1] text-sm font-extrabold">+</span>
        <span>Tambah Alat</span>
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
        <p class="text-[13.5px] font-bold">
            {{ session('error') ?? 'Terjadi kesalahan saat memproses data alat.' }}
        </p>
    </div>
@endif

{{-- ============ MAIN PANEL ============ --}}
<div x-data="{}" class="relative">

    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white shadow-[4px_4px_0px_#1A1D2B] overflow-hidden">

        {{-- ==== TOOLBAR (Search + Filter Kategori ala Pengembalians) ==== --}}
        <div class="border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/40 p-4 sm:p-5">
            <form action="{{ route('admin.alats.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto sm:flex-1">
                    {{-- Input Pencarian Nama atau Kode Alat --}}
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
                            placeholder="Cari nama atau kode alat..."
                            class="w-full bg-transparent px-3 py-2 font-mono text-[13px] font-medium text-[#1A1D2B] placeholder:text-[#5C6475] focus:outline-none"
                        >
                    </div>

                    {{-- Filter Dropdown Kategori --}}
                    <div class="overflow-hidden rounded-xl border-2 border-[#1A1D2B] bg-white shadow-[2px_2px_0px_#1A1D2B]">
                        <select
                            name="kategori_id"
                            onchange="this.form.submit()"
                            class="w-full bg-white px-3.5 py-2 font-mono text-[13px] font-bold text-[#1A1D2B] focus:outline-none cursor-pointer"
                        >
                            <option value="">-- Semua Kategori --</option>
                            @foreach ($kategoris as $kategori)
                                <option value="{{ $kategori->id }}" @selected(request('kategori_id') == $kategori->id)>
                                    {{ $kategori->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit"
                        class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-5 py-2 font-mono text-[12px] font-bold uppercase tracking-wider text-white shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#1d69bf]">
                        Filter
                    </button>
                </div>

                <div class="flex items-center gap-3">
                    @if(request('search') || request('kategori_id'))
                        <a href="{{ route('admin.alats.index') }}"
                           class="font-mono text-[11px] font-bold uppercase tracking-wider text-[#EC5928] underline decoration-2 underline-offset-2">
                            × Atur Ulang Filter
                        </a>
                    @endif
                    <span class="font-mono-tech rounded-lg border-2 border-[#1A1D2B] bg-white px-3.5 py-2 text-[11px] font-extrabold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B]">
                        TOTAL: {{ $alats->total() }} UNIT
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
                        <th class="w-[90px] border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest text-center">
                            Foto
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest">
                            Nama Alat
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest">
                            Kode
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest">
                            Kategori
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest text-center">
                            Stok
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest">
                            Kondisi
                        </th>
                        <th class="px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest text-right">
                            Aksi
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y-2 divide-[#1A1D2B]">
                    @forelse ($alats as $alat)
                        @php
                            $rowNo = $alats->firstItem() + $loop->index;
                            $kondisiLower = strtolower($alat->kondisi);
                            $kondisiStyle = match(true) {
                                str_contains($kondisiLower, 'baik') || str_contains($kondisiLower, 'bagus') => 'bg-[#237DE1] text-white',
                                str_contains($kondisiLower, 'rusak') || str_contains($kondisiLower, 'buruk') => 'bg-[#EC5928] text-white',
                                default => 'bg-[#F2E7C9] text-[#1A1D2B]',
                            };
                        @endphp

                        <tr class="transition hover:bg-[#F2E7C9]/30">

                            {{-- NO --}}
                            <td class="border-r-2 border-[#1A1D2B] px-3.5 py-4 text-center align-middle">
                                <span class="font-mono-tech text-[12.5px] font-extrabold text-[#5C6475]">
                                    {{ str_pad($rowNo, 2, '0', STR_PAD_LEFT) }}
                                </span>
                            </td>

                            {{-- GAMBAR --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-3 text-center align-middle">
                                @if ($alat->gambar)
                                    <img
                                        src="{{ asset('storage/' . $alat->gambar) }}"
                                        alt="{{ $alat->nama_alat }}"
                                        class="mx-auto h-14 w-14 rounded-lg border-2 border-[#1A1D2B] object-cover shadow-[2px_2px_0px_#1A1D2B]"
                                    >
                                @else
                                    <div class="mx-auto flex h-14 w-14 flex-col items-center justify-center rounded-lg border-2 border-dashed border-[#1A1D2B]/40 bg-[#F2E7C9]/50 font-mono text-[9px] font-bold text-[#5C6475]">
                                        <span>TANPA</span>
                                        <span>GAMBAR</span>
                                    </div>
                                @endif
                            </td>

                            {{-- NAMA ALAT --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-middle">
                                <p class="text-[13.5px] font-extrabold text-[#1A1D2B]">
                                    {{ $alat->nama_alat }}
                                </p>
                            </td>

                            {{-- KODE ALAT --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-middle">
                                <span class="font-mono-tech inline-block rounded border border-[#1A1D2B] bg-[#F2E7C9] px-2 py-0.5 text-[11.5px] font-bold text-[#1A1D2B]">
                                    {{ $alat->kode_alat }}
                                </span>
                            </td>

                            {{-- KATEGORI --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-middle">
                                <span class="font-mono text-[12.5px] font-semibold text-[#5C6475]">
                                    {{ $alat->kategori->nama_kategori ?? '-' }}
                                </span>
                            </td>

                            {{-- STOK --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 text-center align-middle">
                                <span class="font-mono-tech inline-flex min-w-[2.25rem] items-center justify-center rounded-md border-2 border-[#1A1D2B] px-2 py-0.5 text-[12px] font-extrabold shadow-[2px_2px_0px_#1A1D2B]
                                             {{ $alat->stok > 0 ? 'bg-white text-[#1A1D2B]' : 'bg-[#EC5928] text-white' }}">
                                    {{ $alat->stok }}
                                </span>
                            </td>

                            {{-- KONDISI --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-middle">
                                <span class="inline-block rounded-md border-2 border-[#1A1D2B] px-2.5 py-1 font-mono text-[10.5px] font-extrabold uppercase tracking-wider shadow-[2px_2px_0px_#1A1D2B] {{ $kondisiStyle }}">
                                    {{ $alat->kondisi }}
                                </span>
                            </td>

                            {{-- AKSI --}}
                            <td class="px-4 py-4 align-middle text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.alats.edit', $alat) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border-2 border-[#1A1D2B] bg-[#F2E7C9] px-3.5 py-1.5 font-mono text-[11px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#237DE1] hover:text-white transition">
                                        Ubah
                                    </a>

                                    <button type="button"
                                        @click="$dispatch('open-delete-modal', {
                                            deleteUrl: '{{ route('admin.alats.destroy', $alat) }}',
                                            forceDeleteUrl: '{{ route('admin.alats.force-destroy', $alat) }}',
                                            impactUrl: '{{ route('admin.alats.delete-impact', $alat) }}',
                                            target: {
                                                name: @js($alat->nama_alat),
                                                badge: @js('Unit Alat'),
                                                fields: [
                                                    { label: 'Kode Alat', value: @js($alat->kode_alat) },
                                                    { label: 'Kategori', value: @js($alat->kategori->nama_kategori ?? '-') },
                                                    { label: 'Stok Tersedia', value: @js($alat->stok.' unit') },
                                                    { label: 'Kondisi', value: @js($alat->kondisi) },
                                                ],
                                            },
                                        })"
                                        class="inline-flex items-center gap-1 rounded-lg border-2 border-[#1A1D2B] bg-white px-3.5 py-1.5 font-mono text-[11px] font-bold text-[#EC5928] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#EC5928] hover:text-white transition">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-16 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center gap-3">
                                    <div class="flex h-14 w-14 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9] font-mono text-xl font-extrabold text-[#EC5928] shadow-[3px_3px_0px_#1A1D2B]">
                                        Ø
                                    </div>
                                    <p class="text-base font-extrabold uppercase text-[#1A1D2B]">
                                        Belum ada data alat
                                    </p>
                                    <p class="font-mono text-[12px] text-[#5C6475]">
                                        @if(request('search') || request('kategori_id'))
                                            Tidak ada peralatan yang cocok dengan kriteria filter Anda.
                                        @else
                                            Inventaris peralatan masih kosong. Tambahkan alat pertama Anda.
                                        @endif
                                    </p>
                                    @if(request('search') || request('kategori_id'))
                                        <a href="{{ route('admin.alats.index') }}"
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
        @if($alats->hasPages())
            <div class="border-t-2 border-[#1A1D2B] bg-[#F2E7C9]/40 px-4 py-3.5">
                <div class="flex flex-col items-center justify-between gap-3 sm:flex-row">

                    <p class="font-mono text-[11px] font-bold text-[#5C6475]">
                        Menampilkan {{ $alats->firstItem() }}–{{ $alats->lastItem() }} dari {{ $alats->total() }} total alat
                    </p>

                    <div class="flex items-center gap-1.5">
                        {{-- Prev --}}
                        @if($alats->onFirstPage())
                            <span class="inline-flex h-8 items-center rounded-lg border-2 border-[#1A1D2B]/30 bg-white/50 px-3 font-mono text-[11px] font-bold text-[#5C6475]/40 cursor-not-allowed">
                                ← Sebelumnya
                            </span>
                        @else
                            <a href="{{ $alats->previousPageUrl() }}"
                               class="inline-flex h-8 items-center rounded-lg border-2 border-[#1A1D2B] bg-white px-3 font-mono text-[11px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#F2E7C9] transition">
                                ← Sebelumnya
                            </a>
                        @endif

                        {{-- Page Numbers --}}
                        @foreach($alats->getUrlRange(max(1, $alats->currentPage()-2), min($alats->lastPage(), $alats->currentPage()+2)) as $page => $url)
                            @if($page == $alats->currentPage())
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
                        @if($alats->hasMorePages())
                            <a href="{{ $alats->nextPageUrl() }}"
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

    {{-- Modal konfirmasi hapus / hapus paksa (reusable) --}}
    <x-admin.delete-modal type="alat" />

</div>

@endsection