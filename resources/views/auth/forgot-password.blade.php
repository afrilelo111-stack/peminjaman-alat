<x-guest-layout>

    <div class="space-y-5">

        {{-- KARTU UTAMA LUPA KATA SANDI --}}
        <div class="overflow-hidden rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow">

            {{-- TOP ACCENT BAR --}}
            <div class="flex items-center justify-between border-b-2 border-[#1A1D2B] bg-[#237DE1] px-6 py-2.5">
                <span class="font-mono-tech text-[10px] font-extrabold uppercase tracking-widest text-white">
                    // PEMULIHAN AKUN
                </span>
                <div class="flex items-center gap-1.5" aria-hidden="true">
                    <span class="h-2.5 w-2.5 rounded-full border border-[#1A1D2B] bg-[#F2E7C9]"></span>
                    <span class="h-2.5 w-2.5 rounded-full border border-[#1A1D2B] bg-[#EC5928]"></span>
                    <span class="h-2.5 w-2.5 rounded-full border border-[#1A1D2B] bg-emerald-300"></span>
                </div>
            </div>

            <div class="p-6 sm:p-8">

                {{-- HEADER --}}
                <div class="mb-6 flex items-start gap-4 border-b-2 border-dashed border-[#1A1D2B]/20 pb-5">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border-2 border-[#1A1D2B] bg-[#F2E7C9] hard-shadow-sm" aria-hidden="true">
                        <svg class="h-5 w-5 text-[#1A1D2B]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="font-mono-tech text-[10px] font-extrabold uppercase tracking-widest text-[#237DE1]">Bantuan masuk</p>
                        <h2 class="mt-1 text-xl font-extrabold uppercase tracking-tight text-[#1A1D2B] sm:text-2xl">
                            Lupa Kata Sandi?
                        </h2>
                        <p class="mt-1.5 text-xs font-medium leading-relaxed text-[#5C6475] sm:text-[13px]">
                            Masukkan alamat email yang terdaftar. Kami akan mengirimkan tautan untuk membuat kata sandi baru.
                        </p>
                    </div>
                </div>

                {{-- STATUS SESI --}}
                @if (session('status'))
                    <div class="mb-5 flex items-start gap-2.5 rounded-xl border-2 border-[#1A1D2B] bg-emerald-50 p-3.5 hard-shadow-sm" role="status">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-emerald-200 font-mono-tech text-xs font-extrabold text-emerald-900" aria-hidden="true">✓</span>
                        <p class="font-mono-tech text-xs font-bold leading-relaxed text-emerald-900">{{ session('status') }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
                    @csrf

                    {{-- ALAMAT EMAIL --}}
                    <div class="space-y-1.5">
                        <label for="email" class="block font-mono-tech text-[11px] font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                            Alamat email <span class="text-[#EC5928]" aria-hidden="true">*</span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6475]" aria-hidden="true">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                                </svg>
                            </span>
                            <input id="email"
                                   class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] py-3 pl-10 pr-3.5 font-mono-tech text-base font-bold text-[#1A1D2B] placeholder:font-medium placeholder:text-gray-400 transition focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] hard-shadow-sm sm:text-xs"
                                   type="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   placeholder="nama@instansi.ac.id"
                                   required
                                   autofocus
                                   autocomplete="username"
                                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror />
                        </div>
                        @error('email')
                            <p id="email-error" class="flex items-start gap-1.5 font-mono-tech text-[12px] font-bold leading-relaxed text-[#EC5928]">
                                <span aria-hidden="true">!</span>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                        <p class="font-mono-tech text-[10px] font-bold leading-relaxed text-[#5C6475]">
                            Gunakan email yang sama dengan saat Anda mendaftar.
                        </p>
                    </div>

                    {{-- TOMBOL AKSI --}}
                    <div class="flex flex-col-reverse gap-3 pt-1 sm:flex-row sm:items-center">
                        <a href="{{ route('login') }}"
                           class="tactile-btn inline-flex min-h-[48px] w-full items-center justify-center gap-1.5 rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-3 font-mono-tech text-[11px] font-extrabold uppercase tracking-wide text-[#1A1D2B] hard-shadow-sm transition hover:bg-[#F2E7C9] sm:w-auto">
                            <span aria-hidden="true">&larr;</span>
                            <span>Kembali</span>
                        </a>

                        <button type="submit"
                                class="tactile-btn inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-5 py-3 font-mono-tech text-[11px] font-extrabold uppercase tracking-wide text-white hard-shadow transition hover:bg-[#d94c20] sm:flex-1">
                            <span>Kirim Tautan Atur Ulang</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- CATATAN KEAMANAN --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-[#F2E7C9] p-4 hard-shadow-sm">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white font-mono-tech text-[11px] font-extrabold text-[#237DE1]" aria-hidden="true">i</span>
                <p class="text-[11px] font-medium leading-relaxed text-[#5C6475]">
                    <span class="font-bold text-[#1A1D2B]">Tips:</span> Jika email tidak masuk dalam beberapa menit, periksa folder spam atau promosi sebelum meminta tautan baru.
                </p>
            </div>
        </div>

    </div>

</x-guest-layout>
