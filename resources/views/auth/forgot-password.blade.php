<x-guest-layout>

    <div class="space-y-6">

        {{-- Header / Judul Form --}}
        <div class="border-b-2 border-[#1A1D2B] pb-4">
            <span class="font-mono-tech text-[10px] font-extrabold uppercase tracking-widest text-[#237DE1] bg-[#F2E7C9] px-2 py-0.5 rounded border border-[#1A1D2B] inline-block mb-2">
                // PEMULIHAN AKUN
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-[#1A1D2B] uppercase tracking-tight">
                Lupa Kata Sandi?
            </h2>
            <p class="mt-1 text-[13px] font-medium text-[#5C6475] leading-relaxed">
                Tidak masalah. Cukup masukkan alamat email terdaftar Anda, dan kami akan mengirimkan tautan tautan reset kata sandi agar Anda dapat memilih yang baru.
            </p>
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="mb-4" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <!-- Email Address -->
            <div class="space-y-2">
                <label for="email" class="block font-mono-tech text-[11.5px] font-bold text-[#1A1D2B] uppercase">
                    Alamat Email <span class="text-rose-600">*</span>
                </label>
                
                <input id="email" 
                       class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-3.5 py-2.5 font-mono-tech text-xs font-bold text-[#1A1D2B] placeholder:text-gray-400 focus:outline-none hard-shadow-sm" 
                       type="email" 
                       name="email" 
                       value="{{ old('email') }}" 
                       placeholder="nama@email.com"
                       required 
                       autofocus />
                       
                <x-input-error :messages="$errors->get('email')" class="mt-2 font-mono-tech text-xs font-bold text-rose-600" />
            </div>

            <!-- Tombol Aksi: di mobile ditumpuk full-width agar mudah disentuh -->
            <div class="pt-2 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('login') }}" 
                   class="tactile-btn inline-flex w-full items-center justify-center gap-1.5 rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-2.5 min-h-[44px] font-mono-tech text-[11.5px] font-bold text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9] transition sm:w-auto">
                    <span>&larr;</span>
                    <span>Kembali Login</span>
                </a>

                <button type="submit" 
                        class="tactile-btn w-full sm:flex-1 inline-flex items-center justify-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-5 py-2.5 min-h-[44px] font-mono-tech text-[11.5px] font-bold text-white hard-shadow hover:bg-[#1d69bf] transition">
                    <span>Kirim Tautan Reset</span>
                    <span>&rarr;</span>
                </button>
            </div>
        </form>

    </div>

</x-guest-layout>