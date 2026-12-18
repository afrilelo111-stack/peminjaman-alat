@extends('layouts.user')

@section('title', $returnTo === 'profile' ? 'Ubah Identitas' : 'Lengkapi Identitas')
@section('header', $returnTo === 'profile' ? 'Ubah Identitas Pengguna' : 'Lengkapi Identitas Pengguna')

@section('content')

<div class="mx-auto max-w-3xl space-y-5 sm:space-y-6">

    {{-- NOTIFIKASI / PERINGATAN --}}
    @if (session('warning'))
        <div class="flex items-start gap-3 rounded-2xl border-2 border-[#1A1D2B] bg-[#FFEDD5] p-4 hard-shadow">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#F97316] font-mono-tech text-sm font-extrabold text-white hard-shadow-sm">
                !
            </div>
            <p class="font-mono-tech text-xs font-bold leading-relaxed text-[#1A1D2B]">
                {{ session('warning') }}
            </p>
        </div>
    @endif

    @if (session('error'))
        <div class="flex items-start gap-3 rounded-2xl border-2 border-[#1A1D2B] bg-[#EC5928]/20 p-4 hard-shadow">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] font-mono-tech text-sm font-extrabold text-white hard-shadow-sm">
                ✕
            </div>
            <p class="font-mono-tech text-xs font-bold leading-relaxed text-[#1A1D2B]">
                {{ session('error') }}
            </p>
        </div>
    @endif

    @if (session('success'))
        <div class="flex items-start gap-3 rounded-2xl border-2 border-[#1A1D2B] bg-emerald-200 p-4 hard-shadow">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-white font-mono-tech text-sm font-extrabold text-emerald-700 hard-shadow-sm">
                ✓
            </div>
            <p class="font-mono-tech text-xs font-bold leading-relaxed text-emerald-950">
                {{ session('success') }}
            </p>
        </div>
    @endif

    {{-- STATUS PENGAJUAN TERAKHIR --}}
    @if(isset($pendingSubmission) && $pendingSubmission)
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-[#F2E7C9]/60 p-4 hard-shadow">
            <p class="font-mono-tech text-[11px] font-bold uppercase tracking-widest text-[#5C6475]">Status Pengajuan</p>
            <p class="mt-1 text-sm font-extrabold text-[#1A1D2B]">Menunggu persetujuan petugas</p>
            <p class="mt-1 text-[12.5px] text-[#5C6475]">Diajukan: {{ $pendingSubmission->created_at?->format('d/m/Y H:i') ?? '-' }}. Anda tidak dapat mengajukan lagi sampai petugas memprosesnya.</p>
        </div>
    @elseif(isset($latestSubmission) && $latestSubmission && $latestSubmission->status === \App\Models\IdentitySubmission::STATUS_REJECTED)
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-rose-50 p-4 hard-shadow">
            <p class="font-mono-tech text-[11px] font-bold uppercase tracking-widest text-[#5C6475]">Pengajuan Terakhir: Ditolak</p>
            <p class="mt-1 text-[12.5px] text-[#1A1D2B]">Alasan: {{ $latestSubmission->alasan_penolakan ?? '-' }}</p>
            <p class="mt-2 text-[12.5px] text-[#5C6475]">Data utama Anda tidak berubah. Silakan ajukan kembali dengan data yang benar.</p>
        </div>
    @elseif(isset($latestSubmission) && $latestSubmission && $latestSubmission->status === \App\Models\IdentitySubmission::STATUS_APPROVED && !$user->hasCompletedIdentity())
        {{-- Fallback (seharusnya jarang terjadi) --}}
    @endif

    {{-- KARTU FORM --}}
    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden">

        <div class="border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/60 px-5 py-4">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <span class="font-mono-tech text-[10px] font-extrabold uppercase tracking-widest text-[#237DE1]">
                        // Data Pribadi Peminjam
                    </span>
                    <h2 class="mt-1 text-lg font-extrabold uppercase tracking-tight text-[#1A1D2B]">
                        Formulir Identitas
                    </h2>
                </div>

                <span class="inline-block w-fit rounded-md border-2 border-[#1A1D2B] px-2.5 py-1 font-mono-tech text-[9.5px] font-extrabold uppercase shadow-[2px_2px_0px_#1A1D2B] {{ $user->hasCompletedIdentity() ? 'bg-emerald-200 text-emerald-950' : ($user->hasPendingIdentitySubmission() ? 'bg-[#F2E7C9] text-[#1A1D2B]' : 'bg-[#FFEDD5] text-[#9A3412]') }}">
                    {{ $user->identityStatusLabel() }}
                </span>
            </div>

            <p class="mt-3 text-[12.5px] leading-relaxed text-[#5C6475]">
                @if ($returnTo === 'profile')
                    Ajukan perubahan data identitas Anda. Perubahan baru akan diterapkan setelah disetujui petugas.
                @else
                    Isi data berikut lalu kirim pengajuan. Petugas akan meninjau dan menyetujui sebelum Anda dapat mengajukan peminjaman.
                @endif
                Seluruh field bertanda <span class="font-bold text-[#EC5928]">*</span> wajib diisi.
            </p>
        </div>

        @php
            $formDisabled = isset($pendingSubmission) && $pendingSubmission;
            $prefill = $formDisabled ? $pendingSubmission : (isset($latestSubmission) && $latestSubmission && $latestSubmission->status === \App\Models\IdentitySubmission::STATUS_REJECTED ? $latestSubmission : null);
            $valName = old('nama_lengkap', $prefill->nama_lengkap ?? $user->nama_lengkap);
            $valHp = old('nomor_hp', $prefill->nomor_hp ?? $user->nomor_hp);
            $valAlamat = old('alamat', $prefill->alamat ?? $user->alamat);
            $valNisn = old('nisn', $prefill->nisn ?? $user->nisn);
            $valLat = old('latitude', $prefill->latitude ?? $user->latitude);
            $valLng = old('longitude', $prefill->longitude ?? $user->longitude);
        @endphp

        <form method="POST" action="{{ route('user.identity.update') }}" class="space-y-5 p-5 sm:p-7">
            @csrf
            @method('PUT')

            <input type="hidden" name="redirect_to" value="{{ $returnTo }}">

            {{-- NAMA LENGKAP --}}
            <div>
                <label for="nama_lengkap" class="mb-2 flex items-center gap-1.5 font-mono-tech text-[11.5px] font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                    Nama Lengkap <span class="text-[#EC5928]">*</span>
                </label>
                <input
                    id="nama_lengkap"
                    name="nama_lengkap"
                    type="text"
                    value="{{ $valName }}"
                    @if($formDisabled) disabled @endif
                    required
                    autocomplete="name"
                    placeholder="Contoh: Budi Santoso"
                    class="w-full rounded-xl border-2 {{ $errors->has('nama_lengkap') ? 'border-[#EC5928] bg-[#EC5928]/5' : 'border-[#1A1D2B] bg-[#F8F5EE]' }} px-4 py-3 font-mono-tech text-sm font-medium text-[#1A1D2B] placeholder:text-[#5C6475] focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-shadow {{ $formDisabled ? 'opacity-70 cursor-not-allowed' : '' }}"
                >
                @error('nama_lengkap')
                    <p class="mt-1.5 font-mono-tech text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                @enderror
            </div>

            {{-- NOMOR HP --}}
            <div>
                <label for="nomor_hp" class="mb-2 flex items-center gap-1.5 font-mono-tech text-[11.5px] font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                    Nomor HP Aktif <span class="text-[#EC5928]">*</span>
                </label>
                <input
                    id="nomor_hp"
                    name="nomor_hp"
                    type="tel"
                    inputmode="tel"
                    value="{{ $valHp }}"
                    @if($formDisabled) disabled @endif
                    required
                    autocomplete="tel"
                    placeholder="Contoh: 081234567890 atau +6281234567890"
                    class="w-full rounded-xl border-2 {{ $errors->has('nomor_hp') ? 'border-[#EC5928] bg-[#EC5928]/5' : 'border-[#1A1D2B] bg-[#F8F5EE]' }} px-4 py-3 font-mono-tech text-sm font-medium text-[#1A1D2B] placeholder:text-[#5C6475] focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-shadow {{ $formDisabled ? 'opacity-70 cursor-not-allowed' : '' }}"
                >
                <p class="mt-1.5 font-mono-tech text-[10.5px] font-medium text-[#5C6475]">Format 08..., 628..., atau +628... didukung.</p>
                @error('nomor_hp')
                    <p class="mt-1.5 font-mono-tech text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                @enderror
            </div>

            {{-- ALAMAT --}}
            <div>
                <label for="alamat" class="mb-2 flex items-center gap-1.5 font-mono-tech text-[11.5px] font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                    Alamat Rumah <span class="text-[#EC5928]">*</span>
                </label>
                <textarea
                    id="alamat"
                    name="alamat"
                    rows="4"
                    @if($formDisabled) disabled @endif
                    required
                    autocomplete="street-address"
                    placeholder="Tuliskan alamat lengkap..."
                    class="w-full rounded-xl border-2 {{ $errors->has('alamat') ? 'border-[#EC5928] bg-[#EC5928]/5' : 'border-[#1A1D2B] bg-[#F8F5EE]' }} px-4 py-3 font-mono-tech text-sm font-medium text-[#1A1D2B] placeholder:text-[#5C6475] focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-shadow {{ $formDisabled ? 'opacity-70 cursor-not-allowed' : '' }}"
                >{{ $valAlamat }}</textarea>
                @error('alamat')
                    <p class="mt-1.5 font-mono-tech text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                @enderror

                <div class="mt-4 rounded-xl border-2 border-dashed border-[#1A1D2B]/40 bg-[#F8F5EE] p-4 sm:p-5">
                    <h3 class="mb-1 font-mono-tech text-[11.5px] font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                        Titik Lokasi Rumah <span class="text-[#5C6475]">(opsional)</span>
                    </h3>
                    <p class="mb-3 font-mono-tech text-[10.5px] font-medium leading-relaxed text-[#5C6475]">
                        Pilih titik lokasi rumah Anda pada peta atau gunakan tombol lokasi saat ini.
                    </p>
                    <x-location-picker
                        :latitude="$valLat"
                        :longitude="$valLng"
                        :editable="!$formDisabled"
                        address-id="alamat"
                    />
                    @error('latitude')
                        <p class="mt-1.5 font-mono-tech text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                    @enderror
                    @error('longitude')
                        <p class="mt-1.5 font-mono-tech text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- NISN --}}
            <div>
                <label for="nisn" class="mb-2 flex items-center gap-1.5 font-mono-tech text-[11.5px] font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                    NISN <span class="text-[#EC5928]">*</span>
                </label>
                <input
                    id="nisn"
                    name="nisn"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]{10}"
                    maxlength="10"
                    value="{{ $valNisn }}"
                    @if($formDisabled) disabled @endif
                    required
                    placeholder="Contoh: 0123456789"
                    class="w-full rounded-xl border-2 {{ $errors->has('nisn') ? 'border-[#EC5928] bg-[#EC5928]/5' : 'border-[#1A1D2B] bg-[#F8F5EE]' }} px-4 py-3 font-mono-tech text-sm font-medium tracking-[0.15em] text-[#1A1D2B] placeholder:tracking-normal placeholder:text-[#5C6475] focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] transition-shadow {{ $formDisabled ? 'opacity-70 cursor-not-allowed' : '' }}"
                >
                <p class="mt-1.5 font-mono-tech text-[10.5px] font-medium text-[#5C6475]">NISN harus tepat 10 digit angka.</p>
                @error('nisn')
                    <p class="mt-1.5 font-mono-tech text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                @enderror
            </div>

            {{-- AKSI --}}
            <div class="flex flex-col-reverse gap-3 border-t-2 border-[#1A1D2B]/15 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ $returnTo === 'profile' ? route('user.profile.edit') : route('user.alats.index') }}"
                   class="tactile-btn inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-2.5 font-mono-tech text-xs font-bold text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9]">
                    @if ($returnTo === 'profile')
                        &larr; Batal
                    @else
                        &larr; Kembali ke Katalog
                    @endif
                </a>

                @if(!$formDisabled)
                    <button type="submit"
                            class="tactile-btn inline-flex items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-5 py-3 font-mono-tech text-xs font-extrabold uppercase tracking-wide text-white hard-shadow-sm hover:bg-[#1d69bf]">
                        Kirim Pengajuan
                    </button>
                @else
                    <span class="font-mono-tech text-xs font-bold text-[#5C6475]">Menunggu persetujuan petugas...</span>
                @endif
            </div>
        </form>
    </div>

    <p class="px-1 font-mono-tech text-[10.5px] font-medium leading-relaxed text-[#5C6475]">
        Data identitas Anda hanya digunakan untuk keperluan administrasi peminjaman alat. Perubahan diterapkan setelah disetujui petugas.
    </p>

</div>

@endsection
