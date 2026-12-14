<!DOCTYPE html>
<html lang="id">
<head>
    {{-- =========================================================================
1. META CONFIG & TITLE DINAMIS (TERHUBUNG KE APP_NAME)
       ========================================================================= --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Judul halaman membaca variabel $title dari controller/view, fallback ke 'Admin', 
         dan digabungkan dengan config('app.name') agar otomatis mengikuti .env --}}
    <title>{{ $title ?? 'Admin' }} — {{ config('app.name', 'Peminjaman Alat') }}</title>

    {{-- =========================================================================
2. ASSETS, FONTS, & TAILWIND STYLING (NEO-BRUTALIST THEME)
       ========================================================================= --}}
    <!-- Google Fonts: Plus Jakarta Sans & Space Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Aset tambahan per halaman (misalnya CSS peta Leaflet) --}}
    @stack('styles')

    <style>
        :root {
            --blue: #237DE1;
            --orange: #EC5928;
            --cream: #F2E7C9;
            --ink: #1A1D2B;
            --muted: #5C6475;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--cream);
            color: var(--ink);
        }

        .font-mono-tech {
            font-family: 'Space Mono', monospace;
        }

        /* Latar belakang dot-grid halus khas estetika Neo-Brutalist */
        .bg-dot-pattern {
            background-image: radial-gradient(rgba(26, 29, 43, 0.14) 1px, transparent 1px);
            background-size: 20px 20px;
        }

        /* Efek tombol taktil (interaktif saat ditekan/hover) */
        .tactile-btn {
            transition: transform 0.12s cubic-bezier(0.2, 0, 0, 1), box-shadow 0.12s cubic-bezier(0.2, 0, 0, 1);
        }
        .tactile-btn:hover {
            transform: translate(-1px, -1px);
            box-shadow: 3px 3px 0px var(--ink);
        }
        .tactile-btn:active {
            transform: translate(1px, 1px);
            box-shadow: 0px 0px 0px var(--ink);
        }

        /* Styling bayangan keras (Hard Shadow) */
        .hard-shadow {
            box-shadow: 4px 4px 0px var(--ink);
        }
        .hard-shadow-sm {
            box-shadow: 2px 2px 0px var(--ink);
        }

        /* Custom Scrollbar */
        nav::-webkit-scrollbar { width: 5px; }
        nav::-webkit-scrollbar-track { background: transparent; }
        nav::-webkit-scrollbar-thumb { background: var(--ink); border-radius: 99px; }

        /* Animasi Accordion / Submenu Sidebar */
        .submenu { max-height: 0; overflow: hidden; transition: max-height 0.25s ease-out; }
        .submenu.open { max-height: 300px; }
        .arrow { transition: transform 0.2s ease; }
        .arrow.open { transform: rotate(90deg); }
    </style>
</head>

<body class="min-h-screen antialiased selection:bg-[#EC5928] selection:text-white">

    {{-- =========================================================================
3. STRUKTUR MENU NAVIGASI SIDEBAR (ARRAY DATA)
       ========================================================================= --}}
    @php
        $navGroups = [
            [
                'label' => 'Manajemen Data',
                'icon'  => 'folder',
                'items' => [
                    ['name' => 'Pengguna',      'route' => 'admin.users.index',          'active' => 'admin.users.*'],
                    ['name' => 'Kategori Alat', 'route' => 'admin.kategoris.index',      'active' => 'admin.kategoris.*'],
                    ['name' => 'Data Alat',     'route' => 'admin.alats.index',          'active' => 'admin.alats.*'],
                ],
            ],
            [
                'label' => 'Sirkulasi & Transaksi',
                'icon'  => 'chart',
                'items' => [
                    ['name' => 'Peminjaman',   'route' => 'admin.peminjamans.index',    'active' => 'admin.peminjamans.*'],
                    ['name' => 'Pengembalian', 'route' => 'admin.pengembalians.index',  'active' => 'admin.pengembalians.*'],
                ],
            ],
            [
                'label' => 'Sistem',
                'icon'  => 'settings',
                'items' => [
                    ['name' => 'Log Aktivitas','route' => 'admin.activity-logs.index',  'active' => 'admin.activity-logs.*'],
                ],
            ],
        ];
    @endphp

    {{-- Overlay Gelap untuk Tampilan Mobile saat Sidebar Terbuka --}}
    <div id="sidebar-overlay"
         class="fixed inset-0 z-40 hidden bg-[#1A1D2B]/50 backdrop-blur-[2px] lg:hidden"></div>

    {{-- =========================================================================
4. KOMPONEN SIDEBAR UTAMA
       ========================================================================= --}}
    <aside id="admin-sidebar"
        class="fixed inset-y-0 left-0 z-50 flex w-[264px] -translate-x-full flex-col
               bg-white border-r-2 border-[#1A1D2B] transition-transform duration-300 ease-out
               lg:translate-x-0">

        {{-- Brand / Logo & Nama Aplikasi dari config('app.name') --}}
        <div class="flex h-[72px] items-center justify-between border-b-2 border-[#1A1D2B] bg-[#F2E7C9] px-4">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 group">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-white overflow-hidden hard-shadow-sm group-hover:bg-[#F2E7C9] transition-colors p-1">
                    <img src="{{ asset('images/Logo_Peminjaman.png') }}" alt="Logo Peminjaman" class="h-full w-full object-contain">
                </div>
                <div class="leading-tight">
                    <span class="block text-[14px] font-extrabold tracking-tight text-[#1A1D2B] uppercase">{{ config('app.name', 'Peminjaman Alat') }}</span>
                    <span class="font-mono-tech inline-block mt-0.5 rounded bg-[#1A1D2B] px-1.5 py-0.5 text-[9.5px] font-bold text-[#F2E7C9]">
                        ADMIN PANEL
                    </span>
                </div>
            </a>

            {{-- Tombol Tutup Sidebar (Khusus Layar HP/Mobile) --}}
            <button id="close-sidebar"
                class="flex h-11 w-11 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#1A1D2B] hover:bg-[#EC5928] hover:text-white lg:hidden"
                aria-label="Tutup menu">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Menu Navigasi Samping (Sidebar Links & Dropdown) --}}
        <nav class="flex-1 overflow-y-auto px-3.5 py-5 space-y-2">

            <div class="px-2 pb-1">
                <span class="font-mono-tech text-[10px] font-bold uppercase tracking-widest text-[#5C6475]">Menu Utama</span>
            </div>

            {{-- Tautan Ringkasan / Dashboard --}}
            @php $isDashboard = request()->routeIs('admin.dashboard'); @endphp
            <a href="{{ route('admin.dashboard') }}"
               class="tactile-btn flex items-center gap-3 rounded-xl border-2 px-3.5 py-2.5 min-h-[44px] text-[13.5px] font-bold
                      {{ $isDashboard 
                            ? 'border-[#1A1D2B] bg-[#237DE1] text-white hard-shadow-sm' 
                            : 'border-transparent text-[#1A1D2B] hover:border-[#1A1D2B] hover:bg-[#F2E7C9]' }}">
                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                </svg>
                <span class="flex-1">Ringkasan</span>
            </a>

            {{-- Tautan Menu Profil Admin di Sidebar --}}
            @php $isProfile = request()->routeIs('admin.profile.*'); @endphp
            <a href="{{ route('admin.profile.edit') }}"
               class="tactile-btn flex items-center gap-3 rounded-xl border-2 px-3.5 py-2.5 min-h-[44px] text-[13.5px] font-bold
                      {{ $isProfile 
                            ? 'border-[#1A1D2B] bg-[#EC5928] text-white hard-shadow-sm' 
                            : 'border-transparent text-[#1A1D2B] hover:border-[#1A1D2B] hover:bg-[#F2E7C9]' }}">
                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <span class="flex-1">Profil Admin</span>
            </a>

            <div class="pt-3 px-2 pb-1">
                <span class="font-mono-tech text-[10px] font-bold uppercase tracking-widest text-[#5C6475]">Modul Sistem</span>
            </div>

            {{-- Looping Grup Menu Berdasarkan Array $navGroups --}}
            @foreach ($navGroups as $group)
                @php
                    $groupActive = collect($group['items'])->contains(fn($i) => request()->routeIs($i['active']));
                    $groupId = 'group-' . $loop->index;
                @endphp

                <div class="space-y-1">
                    <button type="button"
                        onclick="toggleGroup('{{ $groupId }}')"
                        class="flex w-full items-center gap-3 rounded-xl border-2 px-3.5 py-2.5 min-h-[44px] text-[13.5px] font-bold transition-colors
                               {{ $groupActive 
                                    ? 'border-[#1A1D2B] bg-[#F2E7C9] text-[#1A1D2B]' 
                                    : 'border-transparent text-[#1A1D2B] hover:bg-[#F2E7C9]/60' }}">
                        <span class="flex h-6 w-6 items-center justify-center rounded-md border border-[#1A1D2B] {{ $groupActive ? 'bg-[#237DE1] text-white' : 'bg-white text-[#1A1D2B]' }}">
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                @if($group['icon'] === 'folder')
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                                @elseif($group['icon'] === 'chart')
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                @else
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                                @endif
                            </svg>
                        </span>
                        <span class="flex-1 text-left">{{ $group['label'] }}</span>
                        <svg class="arrow h-3.5 w-3.5 shrink-0 {{ $groupActive ? 'open' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>

                    <div id="{{ $groupId }}" class="submenu {{ $groupActive ? 'open' : '' }}">
                        <div class="space-y-1 border-l-2 border-[#1A1D2B] pl-3 ml-6 py-1">
                            @foreach ($group['items'] as $item)
                                @php $active = request()->routeIs($item['active']); @endphp
                                <a href="{{ route($item['route']) }}"
                                   class="flex items-center justify-between rounded-lg border-2 px-3 py-2 min-h-[44px] text-[13px] transition-all
                                          {{ $active
                                                ? 'border-[#1A1D2B] bg-[#EC5928] text-white font-bold hard-shadow-sm'
                                                : 'border-transparent text-[#5C6475] font-semibold hover:border-[#1A1D2B] hover:bg-white hover:text-[#1A1D2B]' }}">
                                    <span>{{ $item['name'] }}</span>
                                    @if($active)
                                        <span class="h-2 w-2 rounded-full bg-[#F2E7C9]"></span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach

        </nav>

        {{-- Profil Singkat Admin di Bagian Bawah Sidebar (Dibuat Klikable ke Halaman Profil) --}}
        <div class="border-t-2 border-[#1A1D2B] bg-[#F2E7C9]/50 p-3.5">
            <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-3 rounded-xl border-2 border-[#1A1D2B] bg-white p-2.5 hard-shadow-sm hover:bg-[#F8F5EE] transition-colors">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#237DE1] text-[13px] font-extrabold text-white">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-[13px] font-bold text-[#1A1D2B]">
                        {{ auth()->user()->name }}
                    </p>
                    <p class="font-mono-tech truncate text-[10px] font-bold uppercase text-[#237DE1]">
                        ● Edit Profil
                    </p>
                </div>
            </a>
        </div>
    </aside>

    {{-- =========================================================================
5. KONTEN UTAMA (MAIN WRAPPER & TOPBAR)
       ========================================================================= --}}
    <div class="min-h-screen flex flex-col lg:pl-[264px]">

        {{-- Topbar / Header Atas --}}
        <header class="sticky top-0 z-30 border-b-2 border-[#1A1D2B] bg-white">
            <div class="flex h-[72px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">

                {{-- Sisi Kiri: Tombol Menu Hamburger (Khusus Layar HP/Mobile) --}}
                <div class="flex flex-1 items-center gap-3 max-w-xl">
                    <button id="open-sidebar"
                        class="tactile-btn -ml-1 flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9] text-[#1A1D2B] lg:hidden"
                        aria-label="Buka menu">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
                        </svg>
                    </button>
                </div>

                {{-- Sisi Kanan: Tombol Profil & Keluar / Logout --}}
                <div class="flex shrink-0 items-center gap-2.5">
                    
                    {{-- Tombol Profil di Topbar Desktop --}}
                    <a href="{{ route('admin.profile.edit') }}" 
                       class="tactile-btn hidden sm:flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#F2E7C9] px-3.5 h-11 lg:h-10 text-[13px] font-bold text-[#1A1D2B]"
                       title="Pengaturan Profil">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <span>Profil</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="tactile-btn flex h-11 lg:h-10 items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-3.5 text-[13px] font-bold text-white hover:bg-[#d94b1c]"
                            title="Keluar dari sistem">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span class="hidden sm:inline">Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- Area Konten Dinamis (Main Content) --}}
        <main class="flex-1 bg-dot-pattern px-4 py-6 sm:px-6 sm:py-8 lg:px-8">

            {{-- Pesan Notifikasi Sukses / Gagal (Flash Messages) --}}
            @if (session('success'))
                <div class="mb-6 flex items-center gap-3 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-3.5 text-white hard-shadow-sm">
                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#237DE1]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <p class="text-[13.5px] font-bold">{{ session('success') }}</p>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-6 flex items-center gap-3 rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-4 py-3.5 text-white hard-shadow-sm">
                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#EC5928]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </div>
                    <p class="text-[13.5px] font-bold">{{ session('error') }}</p>
                </div>
            @endif

            {{-- Tempat Konten Utama Tiap Halaman Ditampilkan --}}
            @yield('content')

        </main>

        {{-- =========================================================================
6. FOOTER HALAMAN ADMIN (TERHUBUNG KE APP_NAME)
           ========================================================================= --}}
        <footer class="border-t-2 border-[#1A1D2B] bg-white px-4 py-4 sm:px-6 lg:px-8">
            <div class="flex flex-col items-center justify-between gap-2 sm:flex-row">
                <p class="text-[12.5px] font-semibold text-[#1A1D2B]">
                    © {{ date('Y') }} {{ config('app.name', 'Sistem Peminjaman Alat') }}.
                </p>
                <div class="flex items-center gap-2">
                    <span class="font-mono-tech rounded border border-[#1A1D2B] bg-[#F2E7C9] px-2 py-0.5 text-[11px] font-bold text-[#1A1D2B]">
                        BUILD v3.0
                    </span>
                </div>
            </div>
        </footer>

    </div>

    {{-- =========================================================================
7. JAVASCRIPT / SKRIP INTERAKTIF (SIDEBAR & ACCORDION)
       ========================================================================= --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const openBtn = document.getElementById('open-sidebar');
            const closeBtn = document.getElementById('close-sidebar');

            // Fungsi untuk membuka sidebar (tampilan mobile)
            const openSidebar = () => {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            };

            // Fungsi untuk menutup sidebar (tampilan mobile)
            const closeSidebar = () => {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            };

            openBtn?.addEventListener('click', openSidebar);
            closeBtn?.addEventListener('click', closeSidebar);
            overlay?.addEventListener('click', closeSidebar);
            
            // Tutup sidebar saat tombol ESC ditekan
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') closeSidebar();
            });

            // Otomatis tutup sidebar jika ukuran layar diubah ke mode desktop
            window.addEventListener('resize', () => {
                if (window.innerWidth >= 1024) closeSidebar();
            });
        });

        // Fungsi untuk membuka/menutup submenu dropdown di sidebar (Accordion)
        function toggleGroup(id) {
            const submenu = document.getElementById(id);
            const btn = submenu.previousElementSibling;
            const arrow = btn.querySelector('.arrow');
            submenu.classList.toggle('open');
            arrow.classList.toggle('open');
        }
    </script>

    {{-- Skrip tambahan per halaman (misalnya library peta Leaflet) --}}
    @stack('scripts')

</body>
</html>