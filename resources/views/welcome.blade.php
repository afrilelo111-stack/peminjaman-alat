@php
    use Illuminate\Support\Facades\Route;

    if (auth()->check()) {
        redirect()->route('dashboard')->send();
        exit;
    }
@endphp

@extends('layouts.app')

@section('content')

<div class="space-y-6 max-w-7xl mx-auto py-4 px-2 sm:px-0">

    {{-- 1. HERO BANNER ALA TOKOPEDIA (PROMO UTAMA & INFORMASI) --}}
    <div class="relative overflow-hidden rounded-2xl border-2 border-[#1A1D2B] bg-[#237DE1] p-6 sm:p-10 hard-shadow text-white flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="absolute -right-10 -bottom-10 opacity-10 text-9xl font-mono-tech font-extrabold pointer-events-none">
            LAB
        </div>
        <div class="relative z-10 max-w-xl space-y-3">
            <span class="font-mono-tech text-[10px] font-extrabold uppercase tracking-widest bg-[#EC5928] text-white px-2.5 py-1 rounded-md border border-[#1A1D2B] inline-block">
                ⚡ Portal Peminjaman Alat Resmi
            </span>
            <h2 class="text-2xl sm:text-4xl font-extrabold tracking-tight uppercase leading-tight">
                Penuhi Kebutuhan Praktikum & Riset dengan Cepat
            </h2>
            <p class="font-mono-tech text-xs sm:text-sm text-white/90 leading-relaxed">
                Jelajahi ribuan inventaris laboratorium berkualitas. Masuk atau daftar akun untuk mulai mengajukan peminjaman unit secara online.
            </p>
            <div class="pt-2 flex items-center gap-3">
                <a href="{{ route('login') }}" 
                   class="tactile-btn inline-flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-white px-5 py-2.5 font-mono-tech text-xs font-bold text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9]">
                    <span>🔑 Masuk Akun</span>
                </a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" 
                       class="tactile-btn inline-flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-5 py-2.5 font-mono-tech text-xs font-bold text-white hard-shadow-sm hover:bg-[#d94b1c]">
                        <span>Daftar Gratis</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Ilustrasi / Badge Samping Banner --}}
        <div class="relative z-10 hidden md:flex flex-col items-center justify-center rounded-2xl border-2 border-[#1A1D2B] bg-[#F2E7C9] p-6 text-[#1A1D2B] hard-shadow min-w-[220px] text-center">
            <span class="text-3xl mb-1">🛡️</span>
            <span class="font-extrabold text-sm uppercase tracking-tight">100% Terverifikasi</span>
            <span class="font-mono-tech text-[10px] text-[#5C6475] mt-1">Sirkulasi & Kondisi Alat Selalu Dipantau Petugas</span>
        </div>
    </div>

    {{-- 2. KATEGORI PILIHAN (SCROLLABLE PILLS ALA TOKOPEDIA) --}}
    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-sm sm:text-base uppercase tracking-tight text-[#1A1D2B]">
                // Kategori Pilihan
            </h3>
        </div>
        <div class="bg-white rounded-2xl border-2 border-[#1A1D2B] p-3 sm:p-4 hard-shadow-sm overflow-x-auto">
            <div class="flex items-center gap-2.5 min-w-max">
                <a href="{{ url('/') }}" 
                   class="tactile-btn inline-flex items-center gap-1.5 rounded-xl border-2 border-[#1A1D2B] px-4 py-2 font-mono-tech text-xs font-bold transition {{ !request('kategori_id') ? 'bg-[#237DE1] text-white hard-shadow-sm' : 'bg-[#F8F5EE] text-[#1A1D2B] hover:bg-[#F2E7C9]' }}">
                    <span>🔥</span> Semua Kategori
                </a>

                @if(isset($kategoris))
                    @foreach ($kategoris as $kat)
                        <a href="{{ url('/?kategori_id=' . $kat->id) }}" 
                           class="tactile-btn inline-flex items-center gap-1.5 rounded-xl border-2 border-[#1A1D2B] px-4 py-2 font-mono-tech text-xs font-bold transition {{ request('kategori_id') == $kat->id ? 'bg-[#237DE1] text-white hard-shadow-sm' : 'bg-[#F8F5EE] text-[#1A1D2B] hover:bg-[#F2E7C9]' }}">
                            <span>📦</span> {{ $kat->nama_kategori }}
                        </a>
                    @endforeach
                @endif
            </div>
        </div>
    </div>

    {{-- 3. HEADER KATALOG & JUMLAH PRODUK --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b-2 border-[#1A1D2B] pb-3 pt-2">
        <h3 class="font-extrabold text-lg sm:text-xl uppercase tracking-tight text-[#1A1D2B]">
            Daftar Produk & Inventaris Lab
        </h3>
        <span class="font-mono-tech text-xs font-bold text-[#5C6475]">
            Menampilkan {{ isset($alats) ? $alats->total() : 0 }} pilihan alat tersedia
        </span>
    </div>

    {{-- 4. GRID PRODUK ALA MARKETPLACE (E-COMMERCE CARD STYLE) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 sm:gap-4">
        @forelse ($alats ?? [] as $alat)
            @php
                $kondisiLower = strtolower($alat->kondisi);
                $kondisiStyle = match(true) {
                    str_contains($kondisiLower, 'baik') || str_contains($kondisiLower, 'bagus') => 'bg-emerald-200 text-emerald-950',
                    str_contains($kondisiLower, 'rusak') || str_contains($kondisiLower, 'buruk') => 'bg-[#EC5928] text-white',
                    default => 'bg-[#F2E7C9] text-[#1A1D2B]',
                };
            @endphp

            <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow-sm overflow-hidden flex flex-col justify-between transition hover:-translate-y-1">
                
                <div>
                    {{-- Gambar Produk / Thumbnail --}}
                    <div class="relative h-36 sm:h-44 w-full bg-[#F8F5EE] border-b-2 border-[#1A1D2B] overflow-hidden flex items-center justify-center p-2">
                        @if ($alat->gambar)
                            <img src="{{ asset('storage/' . $alat->gambar) }}" 
                                 alt="{{ $alat->nama_alat }}" 
                                 class="h-full w-full object-cover rounded-xl border border-[#1A1D2B]/20">
                        @else
                            <div class="flex flex-col items-center justify-center text-[#5C6475] font-mono-tech text-[10px] font-bold">
                                <span>NO IMAGE</span>
                            </div>
                        @endif

                        {{-- Badge Stok di Pojok Kanan Atas Gambar --}}
                        <div class="absolute top-2 right-2 rounded-lg border-2 border-[#1A1D2B] {{ $alat->stok > 0 ? 'bg-white text-[#1A1D2B]' : 'bg-[#EC5928] text-white' }} px-2 py-0.5 font-mono-tech text-[10px] font-extrabold hard-shadow-sm">
                            Stok: {{ $alat->stok }}
                        </div>
                    </div>

                    {{-- Informasi Detail Produk --}}
                    <div class="p-3 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-mono-tech text-[9px] font-bold uppercase text-[#5C6475] truncate">
                                {{ $alat->kategori->nama_kategori ?? 'Umum' }}
                            </span>
                            <span class="font-mono-tech text-[9px] font-extrabold rounded px-1.5 py-0.5 border border-[#1A1D2B] {{ $kondisiStyle }}">
                                {{ $alat->kondisi }}
                            </span>
                        </div>

                        <h4 class="font-extrabold text-[13px] sm:text-[14px] text-[#1A1D2B] line-clamp-2 leading-tight">
                            {{ $alat->nama_alat }}
                        </h4>

                        <p class="font-mono-tech text-[10px] text-[#5C6475]">
                            Kode: <span class="font-bold text-[#1A1D2B]">{{ $alat->kode_alat }}</span>
                        </p>
                    </div>
                </div>

                {{-- Tombol Aksi Pinjam (Mengarahkan ke Login ala Tombol Beli) --}}
                <div class="p-3 pt-0">
                    <a href="{{ route('login') }}" 
                       title="Masuk untuk meminjam"
                       class="tactile-btn w-full flex items-center justify-center gap-1.5 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] py-2 font-mono-tech text-[11px] font-bold text-white hard-shadow-sm hover:bg-[#1d69bf] text-center">
                        <span>Pinjam Alat</span>
                        <span>&rarr;</span>
                    </a>
                </div>

            </div>
        @empty
            <div class="col-span-full rounded-2xl border-2 border-[#1A1D2B] bg-white p-12 text-center hard-shadow">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border-2 border-[#1A1D2B] bg-[#F2E7C9] font-mono-tech text-xl font-extrabold text-[#1A1D2B] hard-shadow-sm mb-3">
                    ∅
                </div>
                <h3 class="text-base font-extrabold uppercase text-[#1A1D2B]">
                    Tidak ada alat ditemukan
                </h3>
                <p class="font-mono-tech text-xs text-[#5C6475] mt-1 mb-4">
                    Pencarian atau kategori yang Anda pilih tidak cocok dengan data inventaris laboratorium.
                </p>
                <a href="{{ url('/') }}" 
                   class="tactile-btn inline-flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-5 py-2.5 font-mono-tech text-xs font-bold text-white hard-shadow-sm">
                    Reset Pencarian
                </a>
            </div>
        @endforelse
    </div>

    {{-- 5. PAGINATION --}}
    @if(isset($alats) && $alats->hasPages())
        <div class="pt-4 pb-2">
            {{ $alats->appends(request()->only(['search', 'kategori_id']))->links() }}
        </div>
    @endif

</div>

@endsection