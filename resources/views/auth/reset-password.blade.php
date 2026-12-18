<x-guest-layout>

    <div class="space-y-5">

        {{-- KARTU UTAMA ATUR ULANG KATA SANDI --}}
        <div class="overflow-hidden rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow">

            {{-- TOP ACCENT BAR --}}
            <div class="flex items-center justify-between border-b-2 border-[#1A1D2B] bg-[#237DE1] px-6 py-2.5">
                <span class="font-mono-tech text-[10px] font-extrabold uppercase tracking-widest text-white">
                    // PEMULIHAN AKSES AKUN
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
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="font-mono-tech text-[10px] font-extrabold uppercase tracking-widest text-[#237DE1]">Langkah terakhir</p>
                        <h2 class="mt-1 text-xl font-extrabold uppercase tracking-tight text-[#1A1D2B] sm:text-2xl">
                            Atur Ulang Kata Sandi
                        </h2>
                        <p class="mt-1.5 text-xs font-medium leading-relaxed text-[#5C6475] sm:text-[13px]">
                            Buat kata sandi baru untuk akun Anda. Pastikan kata sandi mudah Anda ingat, tetapi sulit ditebak orang lain.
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

                {{-- ERROR TOKEN/TAUTAN --}}
                @if ($errors->has('email') && str_contains(strtolower($errors->first('email')), 'tautan'))
                    <div class="mb-5 rounded-xl border-2 border-[#1A1D2B] bg-[#FFF4ED] p-4 hard-shadow-sm" role="alert">
                        <div class="flex items-start gap-2.5">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-[#F2E7C9] font-mono-tech text-xs font-extrabold text-[#EC5928]" aria-hidden="true">!</span>
                            <div>
                                <p class="font-mono-tech text-xs font-extrabold uppercase tracking-wide text-[#9A3412]">Tautan tidak dapat digunakan</p>
                                <p class="mt-1 text-[12px] font-medium leading-relaxed text-[#7C2D12]">{{ $errors->first('email') }}</p>
                                <a href="{{ route('password.request') }}" class="mt-2 inline-flex items-center gap-1 font-mono-tech text-[11px] font-extrabold uppercase text-[#237DE1] underline decoration-2 underline-offset-2 hover:text-[#EC5928]">
                                    Minta tautan baru
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.store') }}" class="space-y-5" id="reset-password-form">
                    @csrf

                    {{-- TOKEN --}}
                    <input type="hidden" name="token" value="{{ $request->route('token') }}">

                    {{-- EMAIL --}}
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
                                   type="email"
                                   name="email"
                                   value="{{ old('email', $request->email) }}"
                                   required
                                   autofocus
                                   autocomplete="username"
                                   placeholder="nama@instansi.ac.id"
                                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                                   class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] py-3 pl-10 pr-3.5 font-mono-tech text-base font-bold text-[#1A1D2B] placeholder:font-medium placeholder:text-gray-400 transition focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] hard-shadow-sm sm:text-xs" />
                        </div>
                        @error('email')
                            <p id="email-error" class="flex items-start gap-1.5 font-mono-tech text-[12px] font-bold leading-relaxed text-[#EC5928]">
                                <span aria-hidden="true">!</span>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- PEMBATAS --}}
                    <div class="relative py-1" aria-hidden="true">
                        <div class="border-t-2 border-dashed border-[#1A1D2B]/15"></div>
                        <span class="absolute left-0 top-1/2 -translate-y-1/2 bg-white pr-3 font-mono-tech text-[10px] font-extrabold uppercase tracking-widest text-[#5C6475]">Kata sandi baru</span>
                    </div>

                    {{-- PASSWORD BARU --}}
                    <div class="space-y-1.5">
                        <label for="password" class="block font-mono-tech text-[11px] font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                            Kata sandi baru <span class="text-[#EC5928]" aria-hidden="true">*</span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6475]" aria-hidden="true">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </span>
                            <input id="password"
                                   type="password"
                                   name="password"
                                   required
                                   autocomplete="new-password"
                                   placeholder="Minimal 8 karakter"
                                   aria-describedby="password-requirements password-error"
                                   @error('password') aria-invalid="true" @enderror
                                   class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] py-3 pl-10 pr-12 font-mono-tech text-base font-bold text-[#1A1D2B] placeholder:font-medium placeholder:text-gray-400 transition focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] hard-shadow-sm sm:text-xs" />
                            <button type="button"
                                    data-toggle-password="password"
                                    data-eye-open="reset-eye-open-1"
                                    data-eye-closed="reset-eye-closed-1"
                                    title="Tampilkan atau sembunyikan kata sandi baru"
                                    aria-label="Tampilkan atau sembunyikan kata sandi baru"
                                    aria-pressed="false"
                                    class="absolute right-2 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-lg border border-transparent text-[#5C6475] transition hover:border-[#1A1D2B] hover:bg-[#F2E7C9] hover:text-[#1A1D2B] focus:outline-none focus:ring-2 focus:ring-[#237DE1]">
                                <svg id="reset-eye-open-1" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg id="reset-eye-closed-1" class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p id="password-error" class="flex items-start gap-1.5 font-mono-tech text-[12px] font-bold leading-relaxed text-[#EC5928]">
                                <span aria-hidden="true">!</span>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror

                        {{-- INDIKATOR KEKUATAN --}}
                        <div class="mt-2 rounded-xl border border-[#1A1D2B]/15 bg-[#FAFAF8] px-3 py-2.5">
                            <div class="flex items-center justify-between gap-3">
                                <p class="font-mono-tech text-[10px] font-extrabold uppercase tracking-wider text-[#5C6475]">Kekuatan kata sandi</p>
                                <p id="password-strength-label" class="font-mono-tech text-[10px] font-extrabold uppercase tracking-wider text-[#5C6475]">Belum diisi</p>
                            </div>
                            <div class="mt-2 grid grid-cols-4 gap-1.5" aria-hidden="true">
                                <span class="pw-bar h-1.5 rounded-full bg-[#E5E7EB]"></span>
                                <span class="pw-bar h-1.5 rounded-full bg-[#E5E7EB]"></span>
                                <span class="pw-bar h-1.5 rounded-full bg-[#E5E7EB]"></span>
                                <span class="pw-bar h-1.5 rounded-full bg-[#E5E7EB]"></span>
                            </div>
                        </div>
                    </div>

                    {{-- KONFIRMASI PASSWORD --}}
                    <div class="space-y-1.5">
                        <label for="password_confirmation" class="block font-mono-tech text-[11px] font-extrabold uppercase tracking-wide text-[#1A1D2B]">
                            Konfirmasi kata sandi baru <span class="text-[#EC5928]" aria-hidden="true">*</span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6475]" aria-hidden="true">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </span>
                            <input id="password_confirmation"
                                   type="password"
                                   name="password_confirmation"
                                   required
                                   autocomplete="new-password"
                                   placeholder="Ulangi kata sandi baru"
                                   aria-describedby="password-match-hint password-confirmation-error"
                                   @error('password_confirmation') aria-invalid="true" @enderror
                                   class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] py-3 pl-10 pr-12 font-mono-tech text-base font-bold text-[#1A1D2B] placeholder:font-medium placeholder:text-gray-400 transition focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1] hard-shadow-sm sm:text-xs" />
                            <button type="button"
                                    data-toggle-password="password_confirmation"
                                    data-eye-open="reset-eye-open-2"
                                    data-eye-closed="reset-eye-closed-2"
                                    title="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                    aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                    aria-pressed="false"
                                    class="absolute right-2 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-lg border border-transparent text-[#5C6475] transition hover:border-[#1A1D2B] hover:bg-[#F2E7C9] hover:text-[#1A1D2B] focus:outline-none focus:ring-2 focus:ring-[#237DE1]">
                                <svg id="reset-eye-open-2" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg id="reset-eye-closed-2" class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>
                        <p id="password-match-hint" class="min-h-[1rem] font-mono-tech text-[11px] font-bold text-[#5C6475]">Masukkan ulang kata sandi untuk memastikan tidak ada salah ketik.</p>
                        @error('password_confirmation')
                            <p id="password-confirmation-error" class="flex items-start gap-1.5 font-mono-tech text-[12px] font-bold leading-relaxed text-[#EC5928]">
                                <span aria-hidden="true">!</span>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- PANDUAN KATA SANDI --}}
                    <div id="password-requirements" class="rounded-xl border-2 border-dashed border-[#1A1D2B]/25 bg-[#F2E7C9]/50 px-4 py-3.5">
                        <p class="font-mono-tech text-[10px] font-extrabold uppercase tracking-wider text-[#1A1D2B]">
                            Panduan kata sandi aman
                        </p>
                        <ul class="mt-2 grid gap-1.5 font-mono-tech text-[10.5px] font-bold leading-relaxed text-[#5C6475] sm:grid-cols-2">
                            <li id="req-length" class="flex items-start gap-2">
                                <span class="mt-0.5 text-[#237DE1]" aria-hidden="true">●</span>
                                <span>Minimal 8 karakter</span>
                            </li>
                            <li id="req-match" class="flex items-start gap-2">
                                <span class="mt-0.5 text-[#237DE1]" aria-hidden="true">●</span>
                                <span>Kedua kolom harus sama</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="mt-0.5 text-[#237DE1]" aria-hidden="true">●</span>
                                <span>Campur huruf dan angka</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="mt-0.5 text-[#237DE1]" aria-hidden="true">●</span>
                                <span>Hindari kata sandi yang mudah ditebak</span>
                            </li>
                        </ul>
                    </div>

                    {{-- TOMBOL SUBMIT --}}
                    <div class="pt-1">
                        <button type="submit"
                                id="reset-submit-btn"
                                class="tactile-btn flex min-h-[48px] w-full items-center justify-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-6 py-3.5 font-mono-tech text-xs font-extrabold uppercase tracking-wider text-white hard-shadow transition hover:bg-[#d94c20] focus:outline-none focus:ring-2 focus:ring-[#237DE1] focus:ring-offset-2">
                            <span>Simpan Kata Sandi Baru</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </button>
                        <p class="mt-3 text-center font-mono-tech text-[10px] font-bold leading-relaxed text-[#5C6475]">
                            Setelah berhasil, Anda akan diminta masuk dengan kata sandi baru.
                        </p>
                    </div>
                </form>
            </div>
        </div>

        {{-- KEMBALI KE LOGIN --}}
        <div class="flex flex-col gap-3 rounded-2xl border-2 border-[#1A1D2B] bg-[#F2E7C9] p-4 hard-shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-mono-tech text-xs font-extrabold text-[#1A1D2B]">Sudah ingat kata sandi?</p>
                <p class="text-[11px] font-medium text-[#5C6475]">Kembali ke halaman masuk untuk melanjutkan aktivitas.</p>
            </div>
            <a href="{{ route('login') }}"
               class="tactile-btn inline-flex min-h-[44px] w-full shrink-0 items-center justify-center gap-1.5 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2.5 font-mono-tech text-xs font-extrabold text-white hard-shadow-sm transition hover:bg-[#1d69bf] sm:w-auto">
                <span aria-hidden="true">&larr;</span>
                <span>Kembali Masuk</span>
            </a>
        </div>

    </div>

    <script>
        (function () {
            const password = document.getElementById('password');
            const confirmation = document.getElementById('password_confirmation');
            const label = document.getElementById('password-strength-label');
            const bars = Array.from(document.querySelectorAll('.pw-bar'));
            const matchHint = document.getElementById('password-match-hint');
            const reqLength = document.getElementById('req-length');
            const reqMatch = document.getElementById('req-match');
            const form = document.getElementById('reset-password-form');
            const submitBtn = document.getElementById('reset-submit-btn');

            function setReqState(el, ok) {
                if (!el) return;
                const dot = el.querySelector('span');
                const text = el.querySelectorAll('span')[1];
                if (dot) {
                    dot.style.color = ok ? '#059669' : '#237DE1';
                    dot.textContent = ok ? '✔' : '●';
                }
                if (text) text.style.color = ok ? '#166534' : '';
            }

            function updateStrength() {
                if (!password || !label) return;
                const value = password.value || '';
                let score = 0;
                if (value.length >= 8) score++;
                if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score++;
                if (/\d/.test(value)) score++;
                if (/[^A-Za-z0-9]/.test(value) || value.length >= 12) score++;

                const states = [
                    { text: 'Belum diisi', color: '#5C6475', fill: 0, bar: '#E5E7EB' },
                    { text: 'Lemah', color: '#DC2626', fill: 1, bar: '#F87171' },
                    { text: 'Cukup', color: '#D97706', fill: 2, bar: '#FBBF24' },
                    { text: 'Baik', color: '#237DE1', fill: 3, bar: '#60A5FA' },
                    { text: 'Kuat', color: '#059669', fill: 4, bar: '#34D399' },
                ];

                const state = value.length === 0 ? states[0] : states[Math.max(1, score)];
                label.textContent = state.text;
                label.style.color = state.color;
                bars.forEach((bar, index) => {
                    bar.style.backgroundColor = index < state.fill ? state.bar : '#E5E7EB';
                });

                setReqState(reqLength, value.length >= 8);
            }

            function updateMatch() {
                if (!password || !confirmation || !matchHint) return;
                const pass = password.value;
                const conf = confirmation.value;

                if (!conf) {
                    matchHint.textContent = 'Masukkan ulang kata sandi untuk memastikan tidak ada salah ketik.';
                    matchHint.style.color = '#5C6475';
                    confirmation.setCustomValidity('');
                    setReqState(reqMatch, false);
                    return;
                }

                if (pass === conf) {
                    matchHint.textContent = 'Konfirmasi kata sandi sudah cocok.';
                    matchHint.style.color = '#059669';
                    confirmation.setCustomValidity('');
                    setReqState(reqMatch, true);
                } else {
                    matchHint.textContent = 'Konfirmasi kata sandi belum sama.';
                    matchHint.style.color = '#DC2626';
                    confirmation.setCustomValidity('Konfirmasi kata sandi belum sama.');
                    setReqState(reqMatch, false);
                }
            }

            document.querySelectorAll('[data-toggle-password]').forEach((button) => {
                button.addEventListener('click', function () {
                    const field = document.getElementById(this.dataset.togglePassword);
                    const openIcon = document.getElementById(this.dataset.eyeOpen);
                    const closedIcon = document.getElementById(this.dataset.eyeClosed);
                    if (!field || !openIcon || !closedIcon) return;

                    const show = field.type === 'password';
                    field.type = show ? 'text' : 'password';
                    openIcon.classList.toggle('hidden', show);
                    closedIcon.classList.toggle('hidden', !show);
                    this.setAttribute('aria-pressed', show ? 'true' : 'false');
                    this.setAttribute('aria-label', show
                        ? this.getAttribute('aria-label').replace('Tampilkan', 'Sembunyikan')
                        : this.getAttribute('aria-label').replace('Sembunyikan', 'Tampilkan'));
                });
            });

            password?.addEventListener('input', function () { updateStrength(); updateMatch(); });
            confirmation?.addEventListener('input', updateMatch);

            form?.addEventListener('submit', function () {
                updateMatch();
                if (!form.checkValidity()) return;
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-70', 'cursor-not-allowed');
                    submitBtn.innerHTML = '<span>Menyimpan kata sandi...</span>';
                }
            });

            updateStrength();
            updateMatch();
        })();
    </script>

</x-guest-layout>
