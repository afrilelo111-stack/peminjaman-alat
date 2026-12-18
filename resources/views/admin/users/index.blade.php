@extends('layouts.admin')

@section('content')

@php
    $roleStyles = [
        'admin'    => ['bg' => '#EC5928', 'text' => 'white', 'label' => 'ADMIN'],
        'petugas'  => ['bg' => '#237DE1', 'text' => 'white', 'label' => 'PETUGAS'],
        'user'     => ['bg' => '#F2E7C9', 'text' => '#1A1D2B', 'label' => 'PEMINJAM'],
    ];
    $roleClasses = [
        'admin'    => 'bg-[#EC5928] text-white',
        'petugas'  => 'bg-[#237DE1] text-white',
        'user'     => 'bg-[#F2E7C9] text-[#1A1D2B]',
    ];
@endphp

{{-- ============ PAGE HEADER ============ --}}
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">

    <div>
        {{-- Breadcrumb Pill --}}
        <div class="mb-2 inline-flex items-center gap-1.5 rounded-md border-2 border-[#1A1D2B] bg-[#F2E7C9] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#1A1D2B]">
            <a href="{{ route('admin.users.index') }}" class="hover:text-[#237DE1] underline decoration-1 underline-offset-2">Beranda</a>
            <span>/</span>
            <span>manajemen</span>
            <span>/</span>
            <span class="text-[#EC5928]">pengguna</span>
        </div>

        <h1 class="text-[22px] sm:text-[26px] font-extrabold tracking-tight text-[#1A1D2B] leading-tight uppercase">
            Manajemen Pengguna
        </h1>
        <p class="mt-1 font-mono text-[12px] font-medium text-[#5C6475]">
            // kelola akun, peran, dan hak akses sistem peminjaman
        </p>
    </div>

    <a href="{{ route('admin.users.create') }}"
       class="tactile-btn inline-flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2.5 font-mono text-[13px] font-bold text-white shadow-[3px_3px_0px_#1A1D2B] hover:bg-[#1d69bf]">
        <span class="flex h-5 w-5 items-center justify-center rounded border border-[#1A1D2B] bg-white text-[#237DE1] text-sm font-extrabold">+</span>
        <span>Tambah Pengguna</span>
    </a>
</div>

{{-- ============ FLASH MESSAGES ============ --}}
@if(session('success'))
    <div class="mb-6 flex items-center gap-3 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-3.5 text-white shadow-[4px_4px_0px_#1A1D2B]">
        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#237DE1]">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <p class="text-[13.5px] font-bold">{{ session('success') }}</p>
    </div>
@endif

@if(session('error'))
    <div class="mb-6 flex items-center gap-3 rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-4 py-3.5 text-white shadow-[4px_4px_0px_#1A1D2B]">
        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#EC5928]">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </div>
        <p class="text-[13.5px] font-bold">{{ session('error') }}</p>
    </div>
@endif

{{-- ============ MAIN PANEL ============ --}}
<div x-data="{}" class="relative">

    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white shadow-[4px_4px_0px_#1A1D2B] overflow-hidden">

        {{-- ==== TOOLBAR (search + info) ==== --}}
        <div class="border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/40 p-4 sm:p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                <form method="GET" action="{{ route('admin.users.index') }}" class="w-full sm:max-w-md">
                    <div class="flex items-stretch overflow-hidden rounded-xl border-2 border-[#1A1D2B] bg-white shadow-[2px_2px_0px_#1A1D2B]">
                        <span class="flex items-center justify-center border-r-2 border-[#1A1D2B] bg-[#F2E7C9] px-3.5 text-[#1A1D2B]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari nama, email, atau NISN pengguna..."
                            class="w-full bg-transparent px-3 py-2 font-mono text-[13px] font-medium text-[#1A1D2B] placeholder:text-[#5C6475] focus:outline-none"
                        >
                        <button type="submit"
                            class="border-l-2 border-[#1A1D2B] bg-[#237DE1] px-4 font-mono text-[11px] font-bold uppercase tracking-wider text-white transition hover:bg-[#1d69bf]">
                            Cari
                        </button>
                    </div>
                </form>

                <div class="flex items-center gap-3">
                    @if(request('search'))
                        <a href="{{ route('admin.users.index') }}"
                           class="font-mono text-[11px] font-bold uppercase tracking-wider text-[#EC5928] underline decoration-2 underline-offset-2">
                            × Atur Ulang Filter
                        </a>
                    @endif
                    <span class="font-mono-tech rounded-lg border-2 border-[#1A1D2B] bg-white px-3 py-1.5 text-[11px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B]">
                        TOTAL: {{ $users->total() }} PENGGUNA
                    </span>
                </div>
            </div>
        </div>

        {{-- ==== TABLE ==== --}}
        <div class="table-responsive overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[1040px]">

                <thead>
                    <tr class="border-b-2 border-[#1A1D2B] bg-[#1A1D2B] text-white">
                        <th class="w-[70px] border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest text-center">
                            #
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest">
                            Identitas
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest">
                            Email
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest">
                            Data Identitas
                        </th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest">
                            Peran
                        </th>
                        <th class="px-4 py-3.5 font-mono text-[11px] font-bold uppercase tracking-widest text-right">
                            Aksi
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y-2 divide-[#1A1D2B]">
                    @forelse($users as $user)
                        @php
                            $role = $roleStyles[$user->role] ?? ['bg' => '#F2E7C9', 'text' => '#1A1D2B', 'label' => strtoupper($user->role)];
                            $roleLabel = $role['label'];
                            $isSelf = auth()->id() === $user->id;
                            $rowNo = $users->firstItem() + $loop->index;
                        @endphp

                        <tr class="transition hover:bg-[#F2E7C9]/30">

                            {{-- NO --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 text-center align-middle">
                                <span class="font-mono-tech text-[13px] font-bold text-[#5C6475]">
                                    {{ str_pad($rowNo, 2, '0', STR_PAD_LEFT) }}
                                </span>
                            </td>

                            {{-- IDENTITAS --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-middle">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#237DE1] font-mono text-xs font-extrabold text-white shadow-[2px_2px_0px_#1A1D2B]">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate text-[13.5px] font-bold text-[#1A1D2B]">
                                            {{ $user->name }}
                                            @if($isSelf)
                                                <span class="ml-1.5 inline-block rounded border border-[#1A1D2B] bg-[#EC5928] px-1.5 py-0.5 font-mono text-[9px] font-extrabold text-white align-middle">
                                                    ANDA
                                                </span>
                                            @endif
                                        </p>
                                        <p class="font-mono-tech text-[10.5px] text-[#5C6475]">
                                            ID: #{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            {{-- EMAIL --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-middle">
                                <a href="mailto:{{ $user->email }}"
                                   class="font-mono text-[12.5px] font-medium text-[#237DE1] hover:underline">
                                    {{ $user->email }}
                                </a>
                            </td>

                            {{-- DATA IDENTITAS --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-middle">
                                @php
                                    $identityComplete = $user->hasCompletedIdentity();
                                    $identityRequired = $user->requiresIdentity();
                                    $identityBadge = !$identityRequired
                                        ? 'border-[#1A1D2B] bg-[#F2E7C9] text-[#1A1D2B]'
                                        : ($identityComplete
                                            ? 'border-[#1A1D2B] bg-emerald-200 text-emerald-950'
                                            : 'border-[#1A1D2B] bg-[#FFEDD5] text-[#9A3412]');
                                @endphp

                                <div class="max-w-[260px] space-y-1.5">
                                    <span class="inline-block rounded border-2 {{ $identityBadge }} px-2 py-0.5 font-mono text-[9px] font-extrabold uppercase tracking-wide">
                                        {{ $user->identityStatusLabel() }}
                                    </span>

                                    <p class="text-[11.5px] font-bold text-[#1A1D2B] truncate" title="{{ $user->nama_lengkap }}">
                                        {{ $user->nama_lengkap ?: '—' }}
                                    </p>
                                    <p class="font-mono-tech text-[10.5px] font-medium text-[#5C6475]">
                                        HP: {{ $user->nomor_hp ?: '—' }}
                                    </p>
                                    <p class="font-mono-tech text-[10.5px] font-medium text-[#5C6475]">
                                        NISN: {{ $user->nisn ?: '—' }}
                                    </p>
                                    <p class="text-[10.5px] font-medium text-[#5C6475] leading-snug line-clamp-2" title="{{ $user->alamat }}">
                                        {{ $user->alamat ?: '—' }}
                                    </p>
                                    <p class="font-mono-tech text-[10.5px] font-medium text-[#5C6475]">
                                        Lokasi: {{ $user->hasLocation() ? number_format((float) $user->latitude, 7, '.', '').', '.number_format((float) $user->longitude, 7, '.', '') : '—' }}
                                    </p>
                                </div>
                            </td>

                            {{-- ROLE BADGE --}}
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 align-middle">
                                <span class="{{ $roleClasses[$user->role] ?? 'bg-[#F2E7C9] text-[#1A1D2B]' }} inline-block rounded-md border-2 border-[#1A1D2B] px-2.5 py-1 font-mono text-[10px] font-extrabold tracking-wider shadow-[2px_2px_0px_#1A1D2B]">
                                    {{ $role['label'] }}
                                </span>
                            </td>

                            {{-- AKSI --}}
                            <td class="px-4 py-4 align-middle text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.users.edit', $user) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border-2 border-[#1A1D2B] bg-[#F2E7C9] px-3 py-1.5 font-mono text-[11px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#237DE1] hover:text-white transition">
                                        Ubah
                                    </a>

                                    @if($user->role === 'admin')
                                        <span class="inline-flex items-center rounded-lg border-2 border-dashed border-[#5C6475]/40 px-3 py-1.5 font-mono text-[11px] font-bold text-[#5C6475]/50 cursor-not-allowed" title="Akun Admin tidak dapat dihapus melalui aplikasi">
                                            Terkunci
                                        </span>
                                    @elseif(!$isSelf)
                                        <button type="button"
                                            @click="$dispatch('open-delete-modal', {
                                                deleteUrl: '{{ route('admin.users.destroy', $user) }}',
                                                forceDeleteUrl: '{{ route('admin.users.force-destroy', $user) }}',
                                                impactUrl: '{{ route('admin.users.delete-impact', $user) }}',
                                                target: {
                                                    name: @js($user->name),
                                                    badge: @js($roleLabel),
                                                    fields: [
                                                        { label: 'Email', value: @js($user->email) },
                                                        { label: 'Peran', value: @js($role['label']) },
                                                        { label: 'ID Pengguna', value: @js('#'.str_pad($user->id, 4, '0', STR_PAD_LEFT)) },
                                                    ],
                                                },
                                            })"
                                            class="inline-flex items-center gap-1 rounded-lg border-2 border-[#1A1D2B] bg-white px-3 py-1.5 font-mono text-[11px] font-bold text-[#EC5928] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#EC5928] hover:text-white transition">
                                            Hapus
                                        </button>
                                    @else
                                        <span class="inline-flex items-center rounded-lg border-2 border-dashed border-[#5C6475]/40 px-3 py-1.5 font-mono text-[11px] font-bold text-[#5C6475]/50 cursor-not-allowed">
                                            Terkunci
                                        </span>
                                    @endif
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
                                        Tidak ada data pengguna
                                    </p>
                                    <p class="font-mono text-[12px] text-[#5C6475]">
                                        @if(request('search'))
                                            Pencarian untuk "{{ request('search') }}" tidak ditemukan.
                                        @else
                                            Belum ada data pengguna yang terdaftar di database.
                                        @endif
                                    </p>
                                    @if(request('search'))
                                        <a href="{{ route('admin.users.index') }}"
                                           class="mt-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2 font-mono text-[11px] font-bold text-white shadow-[2px_2px_0px_#1A1D2B]">
                                            Atur Ulang Pencarian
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
        @if($users->hasPages())
            <div class="border-t-2 border-[#1A1D2B] bg-[#F2E7C9]/40 px-4 py-3.5">
                <div class="flex flex-col items-center justify-between gap-3 sm:flex-row">

                    <p class="font-mono text-[11px] font-bold text-[#5C6475]">
                        Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }} total data
                    </p>

                    <div class="flex items-center gap-1.5">
                        @if($users->onFirstPage())
                            <span class="inline-flex h-8 items-center rounded-lg border-2 border-[#1A1D2B]/30 bg-white/50 px-3 font-mono text-[11px] font-bold text-[#5C6475]/40 cursor-not-allowed">
                                ← Sebelumnya
                            </span>
                        @else
                            <a href="{{ $users->previousPageUrl() }}"
                               class="inline-flex h-8 items-center rounded-lg border-2 border-[#1A1D2B] bg-white px-3 font-mono text-[11px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#F2E7C9] transition">
                                ← Sebelumnya
                            </a>
                        @endif

                        @foreach($users->getUrlRange(max(1, $users->currentPage()-2), min($users->lastPage(), $users->currentPage()+2)) as $page => $url)
                            @if($page == $users->currentPage())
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

                        @if($users->hasMorePages())
                            <a href="{{ $users->nextPageUrl() }}"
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
    <x-admin.delete-modal type="user" />

</div>

@endsection