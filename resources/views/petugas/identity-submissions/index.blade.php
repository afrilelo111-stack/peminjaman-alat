@extends('layouts.petugas')

@section('title', 'Pengajuan Identitas')
@section('header', 'Pengajuan Identitas Pengguna')

@section('content')
<div class="space-y-6">
    {{-- FILTER & PENCARIAN --}}
    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 sm:p-6 hard-shadow">
        <form action="{{ route('petugas.identity-submissions.index') }}" method="GET" class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-col sm:flex-row gap-3 w-full lg:w-auto lg:flex-1">
                <div class="flex-1 min-w-[220px]">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama pengguna, nama lengkap, email, atau NISN..."
                        class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-2 font-mono-tech text-[12.5px] font-medium text-[#1A1D2B] placeholder:text-[#5C6475] shadow-[2px_2px_0px_#1A1D2B] focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1]"
                    >
                </div>

                <div class="overflow-hidden rounded-xl border-2 border-[#1A1D2B] bg-white shadow-[2px_2px_0px_#1A1D2B]">
                    <select name="status" onchange="this.form.submit()" class="w-full bg-white px-3.5 py-2 font-mono-tech text-[12.5px] font-bold text-[#1A1D2B] focus:outline-none cursor-pointer">
                        <option value="">Semua Status</option>
                        <option value="Menunggu" {{ request('status') === 'Menunggu' ? 'selected' : '' }}>Menunggu</option>
                        <option value="Disetujui" {{ request('status') === 'Disetujui' ? 'selected' : '' }}>Disetujui</option>
                        <option value="Ditolak" {{ request('status') === 'Ditolak' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                </div>

                <button type="submit"
                        class="tactile-btn inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2 font-mono-tech text-[12px] font-bold text-white shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#1d69bf]">
                    Filter
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @if(request('status') || request('search'))
                    <a href="{{ route('petugas.identity-submissions.index') }}"
                       class="font-mono-tech text-[11px] font-bold uppercase tracking-wider text-[#EC5928] underline decoration-2 underline-offset-2">
                        × Atur Ulang
                    </a>
                @endif
                <span class="font-mono-tech rounded-lg border-2 border-[#1A1D2B] bg-[#F2E7C9] px-3.5 py-2 text-[11px] font-extrabold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B]">
                    TOTAL: {{ $submissions->total() }} DATA
                </span>
            </div>
        </form>
    </div>

    @if (session('success'))
        <div class="flex items-center gap-3 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-3.5 text-white hard-shadow-sm">
            <p class="text-[13.5px] font-bold">{{ session('success') }}</p>
        </div>
    @endif
    @if (session('error'))
        <div class="flex items-center gap-3 rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-4 py-3.5 text-white hard-shadow-sm">
            <p class="text-[13.5px] font-bold">{{ session('error') }}</p>
        </div>
    @endif

    {{-- TABEL PENGAJUAN --}}
    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden">
        <div class="table-responsive overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[980px]">
                <thead>
                    <tr class="border-b-2 border-[#1A1D2B] bg-[#1A1D2B] text-white">
                        <th class="w-[60px] border-r-2 border-[#1A1D2B] px-3 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest text-center">#</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Pengguna</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Nama Lengkap & NISN</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Titik Peta</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Status</th>
                        <th class="border-r-2 border-[#1A1D2B] px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest">Tanggal</th>
                        <th class="px-4 py-3.5 font-mono-tech text-[11px] font-bold uppercase tracking-widest text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-[#1A1D2B]">
                    @forelse ($submissions as $index => $submission)
                        @php
                            $hasCoords = is_numeric($submission->latitude) && is_numeric($submission->longitude);
                            $cfg = [
                                'Menunggu' => 'bg-[#F2E7C9] text-[#1A1D2B]',
                                'Disetujui' => 'bg-emerald-300 text-emerald-950',
                                'Ditolak' => 'bg-rose-300 text-rose-950',
                            ];
                            $st = $cfg[$submission->status] ?? 'bg-gray-200 text-gray-800';
                        @endphp
                        <tr class="transition hover:bg-[#F2E7C9]/30 {{ $submission->status === 'Menunggu' ? 'bg-amber-50/35' : '' }}">
                            <td class="border-r-2 border-[#1A1D2B] px-3 py-4 text-center font-mono-tech text-[12px] font-bold text-[#5C6475]">
                                {{ str_pad($submissions->firstItem() + $index, 2, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4">
                                <p class="font-extrabold text-[13px] text-[#1A1D2B]">{{ $submission->user->name ?? '-' }}</p>
                                <p class="font-mono-tech text-[10.5px] text-[#5C6475]">{{ $submission->user->email ?? '-' }}</p>
                            </td>
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4">
                                <p class="font-bold text-[12.5px] text-[#1A1D2B]">{{ $submission->nama_lengkap ?? '-' }}</p>
                                <p class="font-mono-tech text-[11px] text-[#5C6475]">NISN: {{ $submission->nisn ?? '-' }}</p>
                            </td>
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 font-mono-tech text-[11px]">
                                @if($hasCoords)
                                    <span class="inline-flex items-center gap-1.5 rounded-md border border-[#1A1D2B] bg-emerald-100 px-2 py-0.5 font-bold text-emerald-950">
                                        <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                                        Ada Lokasi
                                    </span>
                                    <p class="mt-1 text-[10px] text-[#5C6475]">
                                        {{ number_format((float) $submission->latitude, 5) }}, {{ number_format((float) $submission->longitude, 5) }}
                                    </p>
                                @else
                                    <span class="text-[#5C6475]">-</span>
                                @endif
                            </td>
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4">
                                <span class="inline-block rounded-md border-2 border-[#1A1D2B] {{ $st }} px-2.5 py-1 font-mono-tech text-[10px] font-bold uppercase tracking-wider hard-shadow-sm">
                                    {{ $submission->status }}
                                </span>
                            </td>
                            <td class="border-r-2 border-[#1A1D2B] px-4 py-4 font-mono-tech text-[12px] text-[#1A1D2B]">
                                {{ $submission->created_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="px-4 py-4 text-center">
                                <a href="{{ route('petugas.identity-submissions.show', $submission) }}"
                                   class="tactile-btn inline-flex items-center gap-1 rounded-xl border-2 border-[#1A1D2B] bg-white px-3.5 py-1.5 font-mono-tech text-[11px] font-bold text-[#1A1D2B] hard-shadow-sm hover:bg-[#237DE1] hover:text-white transition">
                                    <span>Detail</span>
                                    <span>→</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-16 text-center bg-white">
                                <p class="text-sm font-extrabold uppercase text-[#1A1D2B]">Tidak ada data pengajuan</p>
                                <p class="text-[12.5px] font-medium text-[#5C6475] mt-1">
                                    @if(request('search') || request('status'))
                                        Tidak ditemukan pengajuan yang cocok dengan filter atau kata kunci.
                                    @else
                                        Belum ada pengajuan identitas yang masuk.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($submissions->hasPages())
            <div class="px-4 py-4 border-t-2 border-[#1A1D2B] bg-[#F8F5EE]">
                {{ $submissions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
