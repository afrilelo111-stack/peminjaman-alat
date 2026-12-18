<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    {{-- viewport-fit=cover agar aman di perangkat berponi (notch) --}}
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dasbor Pengguna') — {{ config('app.name', 'Peminjaman Alat') }}</title>

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    {{-- Tailwind via Vite (bukan CDN) agar utility & plugin konsisten dengan layout lain --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Aset tambahan per halaman (misalnya CSS peta Leaflet) --}}
    @stack('styles')

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8F5EE;
            color: #1A1D2B;
            -webkit-tap-highlight-color: transparent;
        }
        .font-mono-tech {
            font-family: 'JetBrains Mono', monospace;
        }
        .hard-shadow {
            box-shadow: 4px 4px 0px #1A1D2B;
        }
        .hard-shadow-sm {
            box-shadow: 2px 2px 0px #1A1D2B;
        }
        .tactile-btn {
            transition: all 0.08s ease-in-out;
        }
        .tactile-btn:hover {
            transform: translate(-1px, -1px);
            box-shadow: 2px 2px 0px #1A1D2B;
        }
        .tactile-btn:active {
            transform: translate(1px, 1px);
            box-shadow: 0px 0px 0px #1A1D2B;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between selection:bg-[#237DE1] selection:text-white pb-[calc(4rem+env(safe-area-inset-bottom))] md:pb-0">

    <div class="w-full">
        {{-- NAVBAR UTAMA ATAS (E-COMMERCE STYLE) --}}
        <nav class="sticky top-0 z-40 border-b-2 border-[#1A1D2B] bg-white px-3 sm:px-6 py-2.5 sm:py-3.5 w-full">
            {{-- Mobile: brand & search ditumpuk vertikal agar tidak berdesakan; md+: satu baris --}}
            <div class="w-full flex flex-col gap-2.5 md:flex-row md:items-center md:justify-between md:gap-4">
                
                {{-- 1. Logo & Brand (Logo Diperbesar) --}}
                <a href="{{ route('user.alats.index') }}" class="flex items-center gap-3 group shrink-0 min-w-0">
                    <div class="flex h-12 w-12 sm:h-14 sm:w-14 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-white overflow-hidden hard-shadow-sm group-hover:bg-[#F2E7C9] transition-colors p-1">
                        <img src="{{ asset('images/Logo_Peminjaman.png') }}" alt="Logo Peminjaman" class="h-full w-full object-contain">
                    </div>
                    <div class="leading-tight min-w-0">
                        <span class="font-extrabold text-[14px] sm:text-[16px] uppercase tracking-tight text-[#1A1D2B] block truncate max-w-[62vw] md:max-w-none">
                            {{ config('app.name', 'Peminjaman Alat') }}
                        </span>
                        <span class="font-mono-tech text-[9.5px] sm:text-[10.5px] font-bold text-[#5C6475]">
                            Portal Pengguna
                        </span>
                    </div>
                </a>

                {{-- 2. Search Bar & Filter Kategori Panjang di Tengah --}}
                <div class="w-full md:flex-1 md:max-w-3xl md:mx-2">
                    <form action="{{ route('user.alats.index') }}" method="GET" class="relative w-full flex items-stretch rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] overflow-hidden hard-shadow-sm min-h-[44px]">
                        
                        {{-- Dropdown Kategori --}}
                        <div class="border-r-2 border-[#1A1D2B] bg-white shrink-0 hidden sm:block">
                            <select name="kategori_id" 
                                    class="h-full bg-transparent px-3 py-2 font-mono-tech text-[11.5px] font-bold text-[#1A1D2B] focus:outline-none cursor-pointer">
                                <option value="">Kategori</option>
                                @if(isset($kategoris))
                                    @foreach ($kategoris as $kategori)
                                        <option value="{{ $kategori->id }}" @selected(request('kategori_id') == $kategori->id)>
                                            {{ $kategori->nama_kategori }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        {{-- Input Kata Kunci Pencarian --}}
                        <div class="relative flex-1 flex items-center min-w-0">
                            <input type="text" 
                                   name="search" 
                                   value="{{ request('search') }}"
                                   placeholder="Cari nama atau kode alat..." 
                                   class="w-full bg-transparent px-3 py-2 text-[16px] sm:text-[13px] font-medium text-[#1A1D2B] placeholder:text-gray-400 focus:outline-none truncate">
                        </div>
                        
                        {{-- Tombol Cari --}}
                        <button type="submit" class="bg-[#237DE1] px-3.5 sm:px-6 text-white font-mono-tech text-[11px] sm:text-xs font-bold hover:bg-[#1d69bf] border-l-2 border-[#1A1D2B] transition shrink-0 flex items-center justify-center">
                            <span>CARI</span>
                        </button>
                    </form>
                </div>

                {{-- 3. Menu Kanan Versi Desktop (Katalog, Riwayat, Tombol Profil dengan Nama, Keluar) --}}
                <div class="hidden md:flex items-center gap-3 shrink-0">
                    
                    <a href="{{ route('user.alats.index') }}" class="font-mono-tech text-[12px] font-bold text-[#1A1D2B] hover:text-[#237DE1] transition">
                        Katalog
                    </a>

                    {{-- Tombol Ikon Riwayat (Clipboard) --}}
                    <a href="{{ route('user.riwayat-peminjamans.index') }}" 
                       class="tactile-btn flex h-10 w-10 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-white text-[#1A1D2B] hover:bg-[#F8F5EE] hard-shadow-sm transition relative"
                       title="Riwayat Peminjaman Saya">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </a>

                    {{-- Tombol Profil Terintegrasi dengan Nama Pengguna --}}
                    <a href="{{ route('user.profile.edit') }}" 
                       class="tactile-btn flex items-center gap-2.5 rounded-xl border-2 border-[#1A1D2B] bg-white px-3 py-1.5 text-[#1A1D2B] hover:bg-[#F8F5EE] hard-shadow-sm transition"
                       title="Pengaturan Profil">
                        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#F2E7C9] border border-[#1A1D2B] text-[#1A1D2B]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <div class="text-left leading-tight">
                            <p class="font-extrabold text-[12px] text-[#1A1D2B] max-w-[120px] truncate">{{ auth()->user()->name ?? 'Profil' }}</p>
                            <p class="font-mono-tech text-[9.5px] text-[#5C6475]">Ubah Profil</p>
                        </div>
                    </a>

                    <div class="pl-2 border-l-2 border-[#1A1D2B]/20 flex items-center">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" 
                                    class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-3.5 py-2 font-mono-tech text-[11px] font-bold text-white hard-shadow-sm hover:bg-[#d94b1c]">
                                Keluar
                            </button>
                        </form>
                    </div>

                </div>

            </div>
        </nav>
    </div>

    {{-- KONTEN UTAMA --}}
    <main class="flex-grow max-w-7xl w-full mx-auto px-3 sm:px-6 lg:px-8 py-5 sm:py-8">
        
        {{-- Header Halaman --}}
        @hasSection('header')
            <div class="mb-4 sm:mb-6 pb-3 border-b-2 border-[#1A1D2B]/20 flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                <h1 class="text-lg sm:text-2xl font-extrabold text-[#1A1D2B] tracking-tight">
                    @yield('header')
                </h1>
                <span class="font-mono-tech text-[11px] sm:text-xs font-bold text-[#5C6475]">
                    {{ now()->translatedFormat('d F Y') }}
                </span>
            </div>
        @endif

        {{-- Isi Konten --}}
        @yield('content')

    </main>

    {{-- FOOTER DESKTOP --}}
    <footer class="border-t-2 border-[#1A1D2B] bg-white py-5 px-4 sm:px-8 mt-12 w-full hidden md:block">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <p class="font-mono-tech text-[11px] font-bold text-[#5C6475]">
                &copy; {{ date('Y') }} {{ config('app.name', 'Sistem Peminjaman Alat') }}. Hak cipta dilindungi.
            </p>
            <p class="font-mono-tech text-[11px] font-bold text-[#1A1D2B]">
                Portal Pengguna v2.0
            </p>
        </div>
    </footer>

    {{-- BOTTOM NAVIGATION BAR KHUSUS HP (ALA E-COMMERCE) --}}
    {{-- Padding bawah mengikuti safe-area agar tidak tertutup gesture bar iPhone --}}
    <div class="md:hidden fixed bottom-0 left-0 right-0 z-50 border-t-2 border-[#1A1D2B] bg-white px-2 py-2 pb-[calc(0.5rem+env(safe-area-inset-bottom))] flex items-center justify-around shadow-[0_-4px_0px_rgba(26,29,43,0.1)]">
        
        {{-- Tombol Beranda --}}
        <a href="{{ route('user.alats.index') }}" class="flex flex-col items-center justify-center text-[#1A1D2B] hover:text-[#237DE1] w-1/4 py-1.5 min-h-[48px]">
            <svg class="h-5 w-5 mb-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            <span class="font-mono-tech text-[10px] font-bold">Beranda</span>
        </a>

        {{-- Tombol Riwayat (Clipboard) --}}
        <a href="{{ route('user.riwayat-peminjamans.index') }}" class="flex flex-col items-center justify-center text-[#1A1D2B] hover:text-[#237DE1] w-1/4 py-1.5 min-h-[48px]">
            <svg class="h-5 w-5 mb-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
            <span class="font-mono-tech text-[10px] font-bold">Riwayat</span>
        </a>

        {{-- Tombol Profil --}}
        <a href="{{ route('user.profile.edit') }}" class="flex flex-col items-center justify-center text-[#1A1D2B] hover:text-[#237DE1] w-1/4 py-1.5 min-h-[48px]">
            <svg class="h-5 w-5 mb-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            <span class="font-mono-tech text-[10px] font-bold">Profil</span>
        </a>

        {{-- Tombol Keluar --}}
        <form method="POST" action="{{ route('logout') }}" class="w-1/4 flex flex-col items-center justify-center">
            @csrf
            <button type="submit" class="flex flex-col items-center justify-center text-[#EC5928] w-full py-1.5 min-h-[48px]">
                <svg class="h-5 w-5 mb-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span class="font-mono-tech text-[10px] font-bold">Keluar</span>
            </button>
        </form>

    </div>

    {{-- MODAL POPUP INTERAKTIF UNTUK LOGIN WARNING --}}
    @if (session('login_warning'))
    <div id="loginWarningModal" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-[#1A1D2B]/60 backdrop-blur-sm p-4 py-8">
        <div class="w-full max-w-md rounded-2xl border-2 border-[#1A1D2B] bg-[#FFFBF0] p-5 sm:p-6 pb-[calc(1.25rem+env(safe-area-inset-bottom))] hard-shadow text-center relative animate-in fade-in zoom-in duration-150 my-auto">
            
            {{-- Ikon Peringatan / Perhatian --}}
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border-2 border-[#1A1D2B] bg-[#F2E7C9] text-[#1A1D2B] hard-shadow-sm mb-4">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>

            <span class="font-mono-tech text-[10px] font-bold uppercase tracking-widest text-[#EC5928] block mb-1">
                // SYSTEM NOTICE
            </span>
            <h3 class="text-lg font-extrabold text-[#1A1D2B] uppercase tracking-tight mb-2">
                Perhatian
            </h3>
            
            <p class="text-[15px] font-medium text-[#5C6475] leading-relaxed mb-6">
                {{ session('login_warning') }}
            </p>

            <button type="button" 
                    onclick="document.getElementById('loginWarningModal').remove()" 
                    class="tactile-btn w-full min-h-[44px] rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] py-3 font-mono-tech text-xs font-bold text-white hard-shadow-sm hover:bg-[#1d69bf]">
                MENGERTI & LANJUTKAN
            </button>

        </div>
    </div>
    @endif

    {{-- Skrip tambahan per halaman (misalnya library peta Leaflet) --}}
    @stack('scripts')

</body>
</html>