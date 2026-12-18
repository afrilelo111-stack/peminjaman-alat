@extends('layouts.user')

@section('title', 'Ajukan Peminjaman')
@section('header', 'Formulir Pengajuan Peminjaman')

@section('content')

<div class="space-y-6 max-w-5xl mx-auto">

    {{-- TOMBOL KEMBALI --}}
    <div>
        <a href="{{ route('user.alats.show', $alat->id) }}"
            class="tactile-btn inline-flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-2 font-mono-tech text-xs font-bold text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9] transition">
            <span>&larr;</span>
            <span>KEMBALI KE DETAIL ALAT</span>
        </a>
    </div>

    <form action="{{ route('user.peminjamans.store', $alat->id) }}"
        method="POST"
        class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        @csrf

        {{-- KOLOM KIRI: DETAIL INPUT & JADWAL (Span 7) --}}
        <div class="lg:col-span-7 space-y-6">

            {{-- KARTU 1: PERIODE WAKTU PEMINJAMAN --}}
            <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-4 sm:p-6 hard-shadow space-y-5">
                <div class="border-b-2 border-[#1A1D2B]/15 pb-3">
                    <span class="font-mono-tech text-xs font-extrabold uppercase text-[#237DE1]">
                        // 01. ATUR JADWAL
                    </span>
                    <h3 class="text-base sm:text-lg font-extrabold text-[#1A1D2B] uppercase tracking-tight">
                        Periode Peminjaman Alat
                    </h3>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-mono-tech text-[11.5px] font-bold text-[#1A1D2B] uppercase mb-2">
                            Tanggal Mulai Pinjam <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="date"
                            name="tanggal_pinjam"
                            min="{{ now()->toDateString() }}"
                            value="{{ old('tanggal_pinjam') }}"
                            required
                            class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-3.5 py-3 font-mono-tech text-base sm:text-xs font-bold text-[#1A1D2B] focus:outline-none hard-shadow-sm cursor-pointer"
                        >
                    </div>

                    <div>
                        <label class="block font-mono-tech text-[11.5px] font-bold text-[#1A1D2B] uppercase mb-2">
                            Rencana Tanggal Kembali <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="date"
                            name="tanggal_rencana_kembali"
                            min="{{ now()->toDateString() }}"
                            value="{{ old('tanggal_rencana_kembali') }}"
                            required
                            class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-3.5 py-3 font-mono-tech text-base sm:text-xs font-bold text-[#1A1D2B] focus:outline-none hard-shadow-sm cursor-pointer"
                        >
                    </div>
                </div>

                <div>
                    <label class="block font-mono-tech text-[11.5px] font-bold text-[#1A1D2B] uppercase mb-2">
                        Keterangan / Keperluan <span class="text-[#5C6475] font-normal">(Opsional)</span>
                    </label>
                    <textarea
                        name="keterangan"
                        rows="3"
                        placeholder="Tuliskan tujuan penggunaan alat (misal: Praktikum Laboratorium / Proyek)..."
                        class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] p-3.5 font-mono-tech text-base sm:text-xs font-medium text-[#1A1D2B] placeholder:text-gray-400 focus:outline-none hard-shadow-sm"
                    >{{ old('keterangan') }}</textarea>
                </div>
            </div>

        </div>

        {{-- KOLOM KANAN: RINGKASAN PRODUK & TOMBOL SUBMIT STICKY (Span 5) --}}
        <div class="lg:col-span-5 space-y-6 lg:sticky lg:top-24">

            <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white p-4 sm:p-6 hard-shadow space-y-5">
                <div class="border-b-2 border-[#1A1D2B]/15 pb-3">
                    <span class="font-mono-tech text-xs font-extrabold uppercase text-[#237DE1]">
                        // 02. RINGKASAN ITEM
                    </span>
                    <h3 class="text-base sm:text-lg font-extrabold text-[#1A1D2B] uppercase tracking-tight">
                        Alat Dipinjam
                    </h3>
                </div>

                {{-- Preview Kartu Produk Kecil --}}
                <div class="flex gap-4 items-center bg-[#F8F5EE] p-3 rounded-xl border-2 border-[#1A1D2B]">
                    <div class="w-20 h-20 rounded-lg border-2 border-[#1A1D2B] bg-white flex items-center justify-center overflow-hidden shrink-0">
                        @if ($alat->gambar)
                            <img src="{{ asset('storage/' . $alat->gambar) }}" alt="{{ $alat->nama_alat }}" loading="lazy" class="w-full h-full object-cover">
                        @else
                            <span class="font-mono-tech text-[9px] font-bold text-[#5C6475]">TANPA GAMBAR</span>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="inline-block rounded px-1.5 py-0.5 border border-[#1A1D2B] bg-[#F2E7C9] font-mono-tech text-[8.5px] font-extrabold uppercase text-[#1A1D2B] mb-1">
                            {{ $alat->kategori->nama_kategori ?? 'Umum' }}
                        </span>
                        <h4 class="font-extrabold text-xs sm:text-sm text-[#1A1D2B] truncate">{{ $alat->nama_alat }}</h4>
                        <p class="font-mono-tech text-[10px] font-bold text-[#5C6475]">Kode: {{ $alat->kode_alat }}</p>
                    </div>
                </div>

                {{-- Input Jumlah Unit --}}
                <div class="space-y-2 pt-1 border-t-2 border-dashed border-[#1A1D2B]/20">
                    <div class="flex items-center justify-between">
                        <label class="font-mono-tech text-xs font-bold text-[#1A1D2B] uppercase">
                            Jumlah Unit:
                        </label>
                        <span class="font-mono-tech text-[10px] font-bold text-[#5C6475]">Stok: {{ $alat->stok }} Unit</span>
                    </div>
                    <input
                        type="number"
                        name="jumlah"
                        min="1"
                        max="{{ $alat->stok }}"
                        value="{{ old('jumlah', 1) }}"
                        required
                        class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-3.5 py-3 font-mono-tech text-base sm:text-xs font-extrabold text-[#1A1D2B] focus:outline-none hard-shadow-sm text-center"
                    >
                </div>

                {{-- Tombol Aksi Submit --}}
                <div class="pt-3 space-y-3 border-t-2 border-[#1A1D2B]/15">
                    <button
                        type="submit"
                        @disabled($alat->stok < 1 || $alat->kondisi !== 'Baik')
                        class="tactile-btn w-full text-center rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] py-3.5 px-6 font-mono-tech text-xs font-bold text-white hard-shadow hover:bg-[#1d69bf] disabled:opacity-50 disabled:cursor-not-allowed">
                        KIRIM PENGAJUAN PEMINJAMAN &rarr;
                    </button>

                    <a href="{{ route('user.alats.show', $alat->id) }}"
                        class="tactile-btn block w-full text-center rounded-xl border-2 border-[#1A1D2B] bg-white py-2.5 px-4 font-mono-tech text-xs font-bold text-[#1A1D2B] hover:bg-[#F2E7C9] transition">
                        BATALKAN
                    </a>
                </div>

            </div>

        </div>

    </form>

</div>

{{-- MODAL POPUP ERROR VALIDASI (OTOMATIS MUNCUL JIKA ADA ERROR) --}}
@if ($errors->any())
<div id="validationErrorModal" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-[#1A1D2B]/60 backdrop-blur-sm p-4 py-8">
    <div class="w-full max-w-md max-h-[calc(100vh-4rem)] overflow-y-auto rounded-2xl border-2 border-[#1A1D2B] bg-white p-5 sm:p-6 pb-[calc(1.25rem+env(safe-area-inset-bottom))] hard-shadow transform transition-all my-auto">
        <div class="flex items-center justify-between border-b-2 border-[#1A1D2B] pb-3 mb-4">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#EC5928] font-mono-tech font-bold text-white text-xs">!</span>
                <h3 class="font-extrabold uppercase text-[#1A1D2B] text-base">Gagal Mengajukan Peminjaman</h3>
            </div>
            <button type="button" onclick="closeValidationErrorModal()" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border-2 border-transparent font-bold text-[#1A1D2B] hover:border-[#1A1D2B] hover:bg-[#F2E7C9] text-lg" aria-label="Tutup">✕</button>
        </div>
        
        <p class="text-[13px] font-medium text-[#5C6475] mb-3">
            Mohon periksa kembali formulir Anda. Ditemukan beberapa kendala validasi:
        </p>

        <div class="max-h-48 overflow-y-auto mb-6 rounded-xl border-2 border-[#1A1D2B] bg-rose-50/50 p-3">
            <ul class="list-disc list-inside font-mono-tech text-[11.5px] font-bold text-rose-900 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>

        <div class="flex items-center justify-end">
            <button type="button"
                    onclick="closeValidationErrorModal()"
                    class="tactile-btn w-full rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-5 py-2.5 font-mono-tech text-[12px] font-bold text-white hard-shadow-sm hover:bg-[#1d69bf]">
                Saya Mengerti
            </button>
        </div>
    </div>
</div>

<script>
    function closeValidationErrorModal() {
        const modal = document.getElementById('validationErrorModal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    window.addEventListener('click', function (e) {
        const modal = document.getElementById('validationErrorModal');
        if (e.target === modal) {
            closeValidationErrorModal();
        }
    });
</script>
@endif

@endsection