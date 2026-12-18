@extends('layouts.admin')

@section('content')

{{-- ============ PAGE HEADER ============ --}}
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        {{-- Breadcrumb Pill --}}
        <div class="mb-2 inline-flex items-center gap-1.5 rounded-md border-2 border-[#1A1D2B] bg-[#F2E7C9] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#1A1D2B]">
            <a href="{{ route('admin.alats.index') }}" class="hover:text-[#237DE1] underline decoration-1 underline-offset-2">Alat</a>
            <span>/</span>
            <span class="text-[#EC5928]">tambah</span>
        </div>

        <h1 class="text-[22px] sm:text-[26px] font-extrabold tracking-tight text-[#1A1D2B] leading-tight uppercase">
            Tambah Unit Alat Baru
        </h1>
        <p class="mt-1 font-mono text-[12px] font-medium text-[#5C6475]">
            // daftarkan peralatan baru ke dalam database inventaris sistem
        </p>
    </div>

    <a href="{{ route('admin.alats.index') }}"
       class="tactile-btn inline-flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-2 font-mono text-[12px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#F2E7C9] self-start sm:self-auto">
        <span>&larr; Kembali</span>
    </a>
</div>

{{-- ============ ERROR GLOBAL ============ --}}
@if($errors->any())
    <div class="mb-6 flex items-start gap-3 rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-4 py-3.5 text-white shadow-[4px_4px_0px_#1A1D2B]">
        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#EC5928]">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </div>
        <div>
            <p class="font-extrabold tracking-wider text-[13px] uppercase">Terjadi {{ $errors->count() }} kesalahan input:</p>
            <ul class="mt-1 list-inside list-disc font-mono text-[11px] font-bold opacity-90">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

{{-- ============ MAIN GRID ============ --}}
<div class="grid gap-6 lg:grid-cols-[1fr_320px]">

    {{-- ===== FORM CARD ===== --}}
    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white shadow-[4px_4px_0px_#1A1D2B] overflow-hidden">

        {{-- Card Header --}}
        <div class="flex items-center justify-between border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/60 px-5 py-3.5">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full border border-[#1A1D2B] bg-[#EC5928]"></span>
                <p class="font-mono text-[11px] font-bold uppercase tracking-widest text-[#1A1D2B]">
                    Formulir Inventaris Alat
                </p>
            </div>
            <span class="font-mono-tech rounded border border-[#1A1D2B] bg-white px-2.5 py-0.5 text-[10px] font-extrabold text-[#1A1D2B]">
                POST · MULTIPART
            </span>
        </div>

        <form id="alatForm" action="{{ route('admin.alats.store') }}" method="POST" enctype="multipart/form-data" class="p-5 sm:p-7">
            @csrf

            <div class="space-y-6">

                {{-- 01. KATEGORI --}}
                <div>
                    <label for="kategori_id" class="mb-2 flex items-center gap-2 font-mono text-[11px] font-extrabold uppercase tracking-wider text-[#1A1D2B]">
                        <span class="rounded border border-[#1A1D2B] bg-[#EC5928] px-1.5 py-0.5 text-[9px] text-white">01</span>
                        Kategori Alat
                        <span class="text-[#EC5928]">*</span>
                    </label>

                    <select
                        id="kategori_id"
                        name="kategori_id"
                        required
                        class="w-full rounded-xl border-2 px-4 py-3 font-mono text-[13px] font-bold text-[#1A1D2B] focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-shadow cursor-pointer {{ $errors->has('kategori_id') ? 'border-[#EC5928] bg-[#EC5928]/5' : 'border-[#1A1D2B] bg-white' }}"
                    >
                        <option value="">-- Pilih Kategori Alat --</option>
                        @foreach ($kategoris as $kategori)
                            <option value="{{ $kategori->id }}" @selected(old('kategori_id') == $kategori->id)>
                                {{ $kategori->nama_kategori }}
                            </option>
                        @endforeach
                    </select>

                    @error('kategori_id')
                        <p class="mt-1.5 font-mono text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                    @enderror
                </div>

                {{-- 02 & 03. NAMA ALAT & KODE ALAT --}}
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="nama_alat" class="mb-2 flex items-center gap-2 font-mono text-[11px] font-extrabold uppercase tracking-wider text-[#1A1D2B]">
                            <span class="rounded border border-[#1A1D2B] bg-[#EC5928] px-1.5 py-0.5 text-[9px] text-white">02</span>
                            Nama Alat
                            <span class="text-[#EC5928]">*</span>
                        </label>

                        <input
                            type="text"
                            id="nama_alat"
                            name="nama_alat"
                            value="{{ old('nama_alat') }}"
                            required
                            maxlength="255"
                            placeholder="Contoh: Bor Listrik Makita"
                            class="w-full rounded-xl border-2 px-4 py-3 font-mono text-[13.5px] font-medium text-[#1A1D2B] placeholder:text-[#5C6475] focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-shadow {{ $errors->has('nama_alat') ? 'border-[#EC5928] bg-[#EC5928]/5' : 'border-[#1A1D2B] bg-white' }}"
                        >

                        @error('nama_alat')
                            <p class="mt-1.5 font-mono text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="kode_alat" class="mb-2 flex items-center gap-2 font-mono text-[11px] font-extrabold uppercase tracking-wider text-[#1A1D2B]">
                            <span class="rounded border border-[#1A1D2B] bg-[#EC5928] px-1.5 py-0.5 text-[9px] text-white">03</span>
                            Kode Alat / SKU
                            <span class="text-[#EC5928]">*</span>
                        </label>

                        <input
                            type="text"
                            id="kode_alat"
                            name="kode_alat"
                            value="{{ old('kode_alat') }}"
                            required
                            maxlength="255"
                            placeholder="Contoh: ALT-MKT-01"
                            class="w-full rounded-xl border-2 px-4 py-3 font-mono text-[13px] font-bold uppercase text-[#1A1D2B] placeholder:normal-case placeholder:text-[#5C6475] focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-shadow {{ $errors->has('kode_alat') ? 'border-[#EC5928] bg-[#EC5928]/5' : 'border-[#1A1D2B] bg-white' }}"
                        >

                        @error('kode_alat')
                            <p class="mt-1.5 font-mono text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- 04 & 05. STOK & KONDISI --}}
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="stok" class="mb-2 flex items-center gap-2 font-mono text-[11px] font-extrabold uppercase tracking-wider text-[#1A1D2B]">
                            <span class="rounded border border-[#1A1D2B] bg-[#237DE1] px-1.5 py-0.5 text-[9px] text-white">04</span>
                            Jumlah Stok Unit
                            <span class="text-[#EC5928]">*</span>
                        </label>

                        <input
                            type="number"
                            id="stok"
                            name="stok"
                            value="{{ old('stok', 1) }}"
                            min="0"
                            required
                            class="w-full rounded-xl border-2 px-4 py-3 font-mono text-[13.5px] font-bold text-[#1A1D2B] focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-shadow {{ $errors->has('stok') ? 'border-[#EC5928] bg-[#EC5928]/5' : 'border-[#1A1D2B] bg-white' }}"
                        >

                        @error('stok')
                            <p class="mt-1.5 font-mono text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="kondisi" class="mb-2 flex items-center gap-2 font-mono text-[11px] font-extrabold uppercase tracking-wider text-[#1A1D2B]">
                            <span class="rounded border border-[#1A1D2B] bg-[#237DE1] px-1.5 py-0.5 text-[9px] text-white">05</span>
                            Kondisi Fisik
                            <span class="text-[#EC5928]">*</span>
                        </label>

                        <select
                            id="kondisi"
                            name="kondisi"
                            required
                            class="w-full rounded-xl border-2 px-4 py-3 font-mono text-[13px] font-bold text-[#1A1D2B] focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-shadow cursor-pointer {{ $errors->has('kondisi') ? 'border-[#EC5928] bg-[#EC5928]/5' : 'border-[#1A1D2B] bg-white' }}"
                        >
                            <option value="">-- Pilih Kondisi Alat --</option>
                            <option value="Baik" @selected(old('kondisi', 'Baik') == 'Baik')>Baik (Normal)</option>
                            <option value="Rusak" @selected(old('kondisi') == 'Rusak')>Rusak (Tidak Berfungsi)</option>
                            <option value="Perlu Perbaikan" @selected(old('kondisi') == 'Perlu Perbaikan')>Perlu Perbaikan (Maintenance)</option>
                        </select>

                        @error('kondisi')
                            <p class="mt-1.5 font-mono text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- 06. DESKRIPSI ALAT (AREA LEBIH BESAR) --}}
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label for="deskripsi" class="flex items-center gap-2 font-mono text-[11px] font-extrabold uppercase tracking-wider text-[#1A1D2B]">
                            <span class="rounded border border-[#1A1D2B] bg-[#237DE1] px-1.5 py-0.5 text-[9px] text-white">06</span>
                            Deskripsi & Spesifikasi Alat
                        </label>
                        <span class="rounded border border-[#1A1D2B] bg-[#F8F5EE] px-2 py-0.5 font-mono text-[10px] font-bold text-[#5C6475]">
                            Opsional
                        </span>
                    </div>

                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="6"
                        maxlength="5000"
                        placeholder="Tuliskan deskripsi lengkap alat: fungsi utama, spesifikasi teknis, daya/kapasitas, merek, kelengkapan aksesoris, atau catatan penggunaan khusus..."
                        class="w-full min-h-[160px] rounded-xl border-2 px-4 py-3.5 font-mono text-[13.5px] leading-relaxed font-medium text-[#1A1D2B] placeholder:text-[#5C6475] focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-shadow resize-y {{ $errors->has('deskripsi') ? 'border-[#EC5928] bg-[#EC5928]/5' : 'border-[#1A1D2B] bg-white' }}"
                    >{{ old('deskripsi') }}</textarea>

                    <div class="mt-1.5 flex items-center justify-between">
                        <p class="font-mono text-[10.5px] text-[#5C6475]">
                            Tarik sudut kanan bawah kotak untuk memperluas area ketik.
                        </p>
                        <p class="font-mono text-[10.5px] font-bold text-[#1A1D2B]">
                            <span id="charCount">0</span> / 5.000 karakter
                        </p>
                    </div>

                    @error('deskripsi')
                        <p class="mt-1.5 font-mono text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                    @enderror
                </div>

                {{-- 07. UPLOAD & PREVIEW GAMBAR (DI AREA UNGGAH SAJA) --}}
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label for="gambar" class="flex items-center gap-2 font-mono text-[11px] font-extrabold uppercase tracking-wider text-[#1A1D2B]">
                            <span class="rounded border border-[#1A1D2B] bg-[#237DE1] px-1.5 py-0.5 text-[9px] text-white">07</span>
                            Foto Dokumentasi Alat
                        </label>
                        <button type="button" id="removeImageBtn" class="hidden rounded-lg border border-[#1A1D2B] bg-[#EC5928] px-2.5 py-0.5 font-mono text-[10.5px] font-bold text-white hover:bg-[#d94b1c] transition">
                            ✕ Hapus Foto
                        </button>
                    </div>

                    <label for="gambar" id="uploadDropzone"
                           class="group relative flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-[#1A1D2B] bg-[#F8F5EE] p-6 text-center cursor-pointer hover:bg-[#F2E7C9]/60 transition-colors">
                        
                        {{-- Placeholder Sebelum Upload --}}
                        <div id="uploadPlaceholder" class="flex flex-col items-center py-2">
                            <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-white text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] group-hover:bg-[#237DE1] group-hover:text-white transition-colors">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <p class="font-mono text-[12.5px] font-bold text-[#1A1D2B]">
                                Klik untuk memilih foto alat
                            </p>
                            <p class="mt-1 font-mono text-[10.5px] text-[#5C6475]">
                                Format: JPG, JPEG, PNG, WEBP (Maks. 2 MB)
                            </p>
                        </div>

                        {{-- Container Preview Gambar Setelah Dipilih --}}
                        <div id="imagePreviewContainer" class="hidden w-full flex-col items-center">
                            <div class="relative overflow-hidden rounded-xl border-2 border-[#1A1D2B] bg-white p-1.5 shadow-[3px_3px_0px_#1A1D2B]">
                                <img id="imagePreview" src="#" alt="Pratinjau Alat" class="max-h-64 w-auto rounded-lg object-contain">
                            </div>
                            <div class="mt-3 flex items-center gap-2 rounded-lg border border-[#1A1D2B] bg-white px-3 py-1 font-mono text-[11px] font-bold text-[#1A1D2B]">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                <span id="fileNameDisplay" class="max-w-[220px] truncate">nama-berkas.jpg</span>
                                <span id="fileSizeDisplay" class="text-[#5C6475]">(0 KB)</span>
                            </div>
                            <span class="mt-1.5 font-mono text-[10.5px] font-bold text-[#237DE1] underline">
                                Klik area ini untuk mengganti foto
                            </span>
                        </div>

                        <input
                            type="file"
                            id="gambar"
                            name="gambar"
                            accept=".jpg,.jpeg,.png,.webp"
                            class="sr-only"
                        >
                    </label>

                    @error('gambar')
                        <p class="mt-1.5 font-mono text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                    @enderror
                </div>

            </div>

            {{-- ==== ACTIONS ==== --}}
            <div class="mt-8 flex flex-col-reverse items-stretch gap-3 border-t-2 border-[#1A1D2B] pt-5 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('admin.alats.index') }}"
                   class="tactile-btn inline-flex items-center justify-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-2.5 font-mono text-[12px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] hover:bg-[#F2E7C9]">
                    &larr; Batal
                </a>

                <div class="flex items-center gap-3">
                    <span class="hidden font-mono text-[10px] font-bold text-[#5C6475] sm:inline">
                        Pintasan: <kbd class="rounded border border-[#1A1D2B] bg-[#F2E7C9] px-1.5 py-0.5 text-[9.5px]">Ctrl + Enter</kbd>
                    </span>
                    <button type="submit"
                        class="tactile-btn inline-flex items-center justify-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-6 py-2.5 font-mono text-[12px] font-extrabold uppercase tracking-wider text-white shadow-[3px_3px_0px_#1A1D2B] hover:bg-[#1d69bf] w-full sm:w-auto">
                        <span>Simpan Alat Baru</span>
                        <span>&rarr;</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- ===== SIDE PANEL (Panduan & Informasi) ===== --}}
    <aside class="space-y-4">

        {{-- Card: Panduan Input --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-[#F2E7C9] shadow-[4px_4px_0px_#1A1D2B] overflow-hidden sticky top-24">
            <div class="border-b-2 border-[#1A1D2B] bg-[#1A1D2B] px-4 py-3 text-white">
                <p class="font-mono text-[11px] font-extrabold uppercase tracking-widest">
                    // Panduan Inventaris
                </p>
            </div>
            <div class="space-y-3.5 p-4">
                <div class="flex items-start gap-2.5">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded border border-[#1A1D2B] bg-[#237DE1] font-mono text-[10px] font-extrabold text-white">1</span>
                    <p class="font-mono text-[11px] font-medium text-[#1A1D2B] leading-relaxed">
                        Pastikan <strong class="text-[#EC5928]">Kode Alat / SKU</strong> bersifat unik dan belum pernah didaftarkan.
                    </p>
                </div>
                <div class="flex items-start gap-2.5">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded border border-[#1A1D2B] bg-[#237DE1] font-mono text-[10px] font-extrabold text-white">2</span>
                    <p class="font-mono text-[11px] font-medium text-[#1A1D2B] leading-relaxed">
                        Jumlah stok akan diperbarui otomatis saat transaksi peminjaman atau pengembalian divalidasi.
                    </p>
                </div>
                <div class="flex items-start gap-2.5">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded border border-[#1A1D2B] bg-[#237DE1] font-mono text-[10px] font-extrabold text-white">3</span>
                    <p class="font-mono text-[11px] font-medium text-[#1A1D2B] leading-relaxed">
                        Isi deskripsi dan unggah foto yang jelas agar peminjam mudah mengenali spesifikasi alat.
                    </p>
                </div>
            </div>
        </div>

    </aside>
</div>

{{-- ============ SCRIPT INTERAKTIF (IMAGE PREVIEW DI AREA UNGGAH) ============ --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Shortcut Ctrl + Enter
        document.addEventListener('keydown', function (e) {
            if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('alatForm')?.requestSubmit();
            }
        });

        // Penghitung Karakter Deskripsi
        const deskripsiInput = document.getElementById('deskripsi');
        const charCount = document.getElementById('charCount');
        if (deskripsiInput && charCount) {
            charCount.textContent = deskripsiInput.value.length;
            deskripsiInput.addEventListener('input', () => {
                charCount.textContent = deskripsiInput.value.length;
            });
        }

        // Pratinjau Gambar pada Area Unggah
        const gambarInput = document.getElementById('gambar');
        const uploadDropzone = document.getElementById('uploadDropzone');
        const uploadPlaceholder = document.getElementById('uploadPlaceholder');
        const imagePreviewContainer = document.getElementById('imagePreviewContainer');
        const imagePreview = document.getElementById('imagePreview');
        const fileNameDisplay = document.getElementById('fileNameDisplay');
        const fileSizeDisplay = document.getElementById('fileSizeDisplay');
        const removeImageBtn = document.getElementById('removeImageBtn');

        gambarInput?.addEventListener('change', function () {
            const file = this.files?.[0];
            if (!file) return;

            const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            if (!validTypes.includes(file.type)) {
                alert('Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.');
                this.value = '';
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran file melebihi batas maksimum 2 MB.');
                this.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                imagePreview.src = e.target.result;

                uploadPlaceholder.classList.add('hidden');
                imagePreviewContainer.classList.remove('hidden');
                imagePreviewContainer.classList.add('flex');
                removeImageBtn.classList.remove('hidden');

                uploadDropzone.classList.remove('border-dashed');
                uploadDropzone.classList.add('border-solid', 'bg-white');

                fileNameDisplay.textContent = file.name;
                fileSizeDisplay.textContent = `(${(file.size / 1024).toFixed(0)} KB)`;
            };
            reader.readAsDataURL(file);
        });

        removeImageBtn?.addEventListener('click', function () {
            gambarInput.value = '';
            imagePreview.src = '#';

            imagePreviewContainer.classList.add('hidden');
            imagePreviewContainer.classList.remove('flex');
            uploadPlaceholder.classList.remove('hidden');
            removeImageBtn.classList.add('hidden');

            uploadDropzone.classList.add('border-dashed');
            uploadDropzone.classList.remove('border-solid', 'bg-white');
        });
    });
</script>

@endsection