@props([
    'type' => 'user', // user | alat | kategori
])

@php
    $configs = [
        'user' => [
            'title' => 'Hapus Pengguna',
            'forceTitle' => 'Hapus Paksa Pengguna',
            'subtitle' => 'Tinjau data target sebelum menentukan metode penghapusan.',
            'forceSubtitle' => 'Konfirmasi terakhir sebelum data pengguna dan seluruh riwayat transaksinya dihapus permanen.',
            'normalNoticeTitle' => 'Pilih metode penghapusan',
            'normalNotice' => 'Hapus biasa hanya berhasil jika pengguna belum memiliki riwayat transaksi. Jika pengguna sudah memiliki riwayat, gunakan hapus paksa. Backend tetap memvalidasi setiap permintaan.',
            'warningTitle' => 'Data akan dihapus permanen',
            'warning' => 'Seluruh peminjaman, pengembalian, dan detail transaksi milik pengguna ini akan dihapus. Referensi persetujuan dan petugas pada transaksi lain akan dilepas (diisi kosong), bukan dihapus.',
            'acknowledgement' => 'Saya memahami bahwa pengguna beserta seluruh riwayat transaksinya akan dihapus permanen dan tidak dapat dipulihkan.',
            'impactNote' => 'Angka dihitung langsung dari database saat modal dibuka. Tindakan ini tidak dapat dibatalkan.',
            'confirmationHint' => 'Centang pernyataan di atas untuk mengaktifkan tombol hapus paksa.',
            'impactFields' => [
                ['key' => 'peminjaman_count', 'label' => 'Peminjaman', 'tone' => 'danger'],
                ['key' => 'pengembalian_count', 'label' => 'Pengembalian', 'tone' => 'danger'],
                ['key' => 'detail_peminjaman_count', 'label' => 'Detail Peminjaman', 'tone' => 'neutral'],
                ['key' => 'detail_pengembalian_count', 'label' => 'Detail Pengembalian', 'tone' => 'neutral'],
            ],
            'releasedFields' => [
                ['key' => 'disetujui_peminjaman_count', 'label' => 'persetujuan peminjaman dilepas'],
                ['key' => 'diproses_pengembalian_count', 'label' => 'referensi petugas pengembalian dilepas'],
            ],
        ],
        'alat' => [
            'title' => 'Hapus Alat',
            'forceTitle' => 'Hapus Paksa Alat',
            'subtitle' => 'Tinjau data alat sebelum menentukan metode penghapusan.',
            'forceSubtitle' => 'Konfirmasi terakhir sebelum alat dan seluruh riwayat transaksinya dihapus permanen.',
            'normalNoticeTitle' => 'Pilih metode penghapusan',
            'normalNotice' => 'Hapus biasa hanya berhasil jika alat belum pernah masuk ke riwayat peminjaman. Jika alat sudah memiliki riwayat, gunakan hapus paksa. Backend tetap memvalidasi setiap permintaan.',
            'warningTitle' => 'Alat dan riwayatnya akan dihapus',
            'warning' => 'Alat ini beserta seluruh peminjaman, pengembalian, dan detail transaksi yang berkaitan akan dihapus. File gambar alat juga ikut dihapus dari penyimpanan.',
            'acknowledgement' => 'Saya memahami bahwa alat beserta seluruh riwayat transaksinya akan dihapus permanen dan tidak dapat dipulihkan.',
            'impactNote' => 'Angka dihitung langsung dari database saat modal dibuka. Penghapusan juga membersihkan detail transaksi yang tersisa.',
            'confirmationHint' => 'Centang pernyataan di atas untuk mengaktifkan tombol hapus paksa.',
            'impactFields' => [
                ['key' => 'peminjaman_count', 'label' => 'Peminjaman', 'tone' => 'danger'],
                ['key' => 'pengembalian_count', 'label' => 'Pengembalian', 'tone' => 'danger'],
                ['key' => 'detail_peminjaman_count', 'label' => 'Detail Peminjaman', 'tone' => 'neutral'],
                ['key' => 'detail_pengembalian_count', 'label' => 'Detail Pengembalian', 'tone' => 'neutral'],
            ],
            'releasedFields' => [],
        ],
        'kategori' => [
            'title' => 'Hapus Kategori',
            'forceTitle' => 'Hapus Paksa Kategori',
            'subtitle' => 'Tinjau data kategori sebelum menentukan metode penghapusan.',
            'forceSubtitle' => 'Konfirmasi terakhir sebelum kategori, alat di dalamnya, dan seluruh riwayat transaksinya dihapus permanen.',
            'normalNoticeTitle' => 'Pilih metode penghapusan',
            'normalNotice' => 'Hapus biasa hanya berhasil jika kategori tidak memiliki alat. Jika kategori masih berisi alat atau riwayat transaksi, gunakan hapus paksa. Backend tetap memvalidasi setiap permintaan.',
            'warningTitle' => 'Kategori dan isinya akan dihapus',
            'warning' => 'Kategori ini beserta seluruh alat di dalamnya akan dihapus. Semua peminjaman, pengembalian, detail transaksi, dan file gambar alat yang terkait juga ikut terhapus.',
            'acknowledgement' => 'Saya memahami bahwa kategori, seluruh alat di dalamnya, dan semua riwayat transaksinya akan dihapus permanen dan tidak dapat dipulihkan.',
            'impactNote' => 'Angka dihitung langsung dari database saat modal dibuka. Penghapusan juga membersihkan detail transaksi dan gambar alat yang tersisa.',
            'confirmationHint' => 'Centang pernyataan di atas untuk mengaktifkan tombol hapus paksa.',
            'impactFields' => [
                ['key' => 'alat_count', 'label' => 'Alat', 'tone' => 'danger'],
                ['key' => 'peminjaman_count', 'label' => 'Peminjaman', 'tone' => 'danger'],
                ['key' => 'pengembalian_count', 'label' => 'Pengembalian', 'tone' => 'danger'],
                ['key' => 'detail_peminjaman_count', 'label' => 'Detail Peminjaman', 'tone' => 'neutral'],
                ['key' => 'detail_pengembalian_count', 'label' => 'Detail Pengembalian', 'tone' => 'neutral'],
            ],
            'releasedFields' => [],
        ],
    ];

    $config = $configs[$type] ?? $configs['user'];
@endphp

{{-- =========================================================================
     MODAL KONFIRMASI HAPUS / HAPUS PAKSA (REUSABLE)
     Dipakai oleh modul Pengguna, Alat, dan Kategori.
     ========================================================================= --}}
<div
    x-data="adminDeleteModal(@js($config))"
    x-cloak
    x-show="open"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto overflow-x-hidden bg-[#1A1D2B]/70 p-3 py-4 backdrop-blur-sm sm:p-6"
    role="dialog"
    aria-modal="true"
    aria-labelledby="admin-delete-modal-title"
    aria-describedby="admin-delete-modal-description"
    @open-delete-modal.window="show($event.detail)"
    @keydown.escape.window="close()"
    @click.self="close()"
>
    <div
        x-ref="dialog"
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-y-3 scale-95 opacity-0 sm:translate-y-0"
        x-transition:enter-end="translate-y-0 scale-100 opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-y-0 scale-100 opacity-100"
        x-transition:leave-end="translate-y-2 scale-95 opacity-0"
        @keydown.tab="trapTab($event)"
        class="relative flex max-h-[calc(100dvh-2rem)] w-full max-w-xl flex-col overflow-hidden rounded-2xl border-2 border-[#1A1D2B] bg-white shadow-[8px_8px_0px_#1A1D2B] outline-none sm:max-h-[calc(100dvh-3rem)]"
        tabindex="-1"
    >
        {{-- ==================== A. HEADER ==================== --}}
        <div class="relative flex items-start gap-3 border-b-2 border-[#1A1D2B] bg-[#F8FAFC] px-4 py-4 pr-14 sm:gap-4 sm:px-6 sm:py-5">
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border-2 border-[#1A1D2B] text-white shadow-[3px_3px_0px_#1A1D2B]"
                :class="mode === 'force' ? 'bg-[#EC5928]' : 'bg-[#237DE1]'"
            >
                {{-- Ikon peringatan (mode hapus paksa) --}}
                <svg x-show="mode === 'force'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM10.29 3.86L1.82 18a1.5 1.5 0 001.29 2.25h17.78a1.5 1.5 0 001.29-2.25L13.71 3.86a1.5 1.5 0 00-2.58 0z"/>
                </svg>
                {{-- Ikon hapus (mode hapus biasa) --}}
                <svg x-show="mode !== 'force'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 7.5h12M9.75 7.5V5.25A1.5 1.5 0 0111.25 3.75h1.5a1.5 1.5 0 011.5 1.5V7.5m2.25 0v10.5a1.5 1.5 0 01-1.5 1.5H8.25a1.5 1.5 0 01-1.5-1.5V7.5m3 3.75v4.5m3-4.5v4.5"/>
                </svg>
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="admin-delete-modal-title" class="text-[15px] font-extrabold uppercase tracking-tight text-[#1A1D2B] sm:text-base" x-text="mode === 'force' ? config.forceTitle : config.title"></h2>
                    <span
                        x-show="mode === 'force'"
                        class="inline-flex items-center rounded border-2 border-[#EC5928] bg-[#EC5928]/10 px-1.5 py-0.5 font-mono text-[9px] font-extrabold uppercase tracking-widest text-[#B43612]"
                    >Permanen</span>
                </div>
                <p id="admin-delete-modal-description" class="mt-1 text-[12px] font-medium leading-relaxed text-[#5C6475] sm:text-[12.5px]" x-text="mode === 'force' ? config.forceSubtitle : config.subtitle"></p>
            </div>

            <button
                type="button"
                @click="close()"
                :disabled="busy"
                class="absolute right-3 top-3 flex h-9 w-9 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#1A1D2B] transition hover:bg-[#F2E7C9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#237DE1] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:right-4 sm:top-4"
                aria-label="Tutup modal konfirmasi"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- ==================== BODY (SCROLLABLE) ==================== --}}
        <div class="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-6 sm:py-5">
            <div class="space-y-4">

                {{-- ==================== B. INFORMASI TARGET ==================== --}}
                <section class="overflow-hidden rounded-xl border-2 border-[#1A1D2B] bg-white shadow-[3px_3px_0px_#1A1D2B]" aria-label="Data yang akan dihapus">
                    <div class="flex items-center gap-3 border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/60 px-3.5 py-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border-2 border-[#1A1D2B] bg-white text-[#1A1D2B]">
                            @if ($type === 'user')
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a7.5 7.5 0 0115 0"/>
                                </svg>
                            @elseif ($type === 'alat')
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-4.5-9 4.5m18 0l-9 4.5m9-4.5v9l-9 4.5m0-9L3 7.5m9 4.5v9m-9-13.5v9l9 4.5"/>
                                </svg>
                            @else
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75A2.25 2.25 0 016 4.5h3.75l2.25 2.25H18a2.25 2.25 0 012.25 2.25v8.25A2.25 2.25 0 0118 19.5H6a2.25 2.25 0 01-2.25-2.25V6.75z"/>
                                </svg>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-mono text-[9px] font-bold uppercase tracking-[0.16em] text-[#5C6475]">Target penghapusan</p>
                            <p class="truncate text-[14px] font-extrabold leading-tight text-[#1A1D2B]" x-text="target.name"></p>
                        </div>
                        <span
                            x-show="target.badge"
                            class="inline-flex shrink-0 items-center rounded-md border-2 border-[#1A1D2B] bg-[#1A1D2B] px-2 py-0.5 font-mono text-[9px] font-extrabold uppercase tracking-wider text-white"
                            x-text="target.badge"
                        ></span>
                    </div>

                    <div class="grid grid-cols-1 gap-2 p-3 sm:grid-cols-2">
                        <template x-for="field in (target.fields || [])" :key="field.label">
                            <div class="min-w-0 rounded-lg border border-[#1A1D2B]/15 bg-[#F8FAFC] px-3 py-2">
                                <p class="font-mono text-[9px] font-bold uppercase tracking-[0.14em] text-[#5C6475]" x-text="field.label"></p>
                                <p class="break-words text-[12.5px] font-bold leading-snug text-[#1A1D2B]" x-text="field.value"></p>
                            </div>
                        </template>
                    </div>
                </section>

                {{-- ==================== MODE HAPUS BIASA: PENJELASAN ==================== --}}
                <template x-if="mode !== 'force'">
                    <section class="rounded-xl border-2 border-[#237DE1]/30 bg-[#EFF6FF] p-4">
                        <div class="flex items-start gap-3">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border-2 border-[#237DE1] bg-white text-[#237DE1]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-[13px] font-extrabold text-[#1A1D2B]" x-text="config.normalNoticeTitle"></h3>
                                <p class="mt-1 text-[12px] font-medium leading-relaxed text-[#1A1D2B]/80" x-text="config.normalNotice"></p>
                            </div>
                        </div>
                    </section>
                </template>

                {{-- ==================== C. AREA PERINGATAN (MODE PAKSA) ==================== --}}
                <template x-if="mode === 'force'">
                    <section class="relative overflow-hidden rounded-xl border-2 border-[#EC5928] bg-[#FEF0EB] p-4" role="alert">
                        <div class="absolute inset-y-0 left-0 w-1.5 bg-[#EC5928]" aria-hidden="true"></div>
                        <div class="flex items-start gap-3 pl-1.5">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border-2 border-[#EC5928] bg-white text-[#EC5928]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM10.29 3.86L1.82 18a1.5 1.5 0 001.29 2.25h17.78a1.5 1.5 0 001.29-2.25L13.71 3.86a1.5 1.5 0 00-2.58 0z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-[13px] font-extrabold text-[#B43612]" x-text="config.warningTitle"></h3>
                                <p class="mt-1 text-[12px] font-medium leading-relaxed text-[#1A1D2B]" x-text="config.warning"></p>
                                <p class="mt-2 inline-flex items-center gap-1.5 rounded-md border border-[#EC5928]/40 bg-white px-2 py-1 font-mono text-[10px] font-bold uppercase tracking-wider text-[#B43612]">
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#EC5928]"></span>
                                    Tidak dapat dibatalkan
                                </p>
                            </div>
                        </div>
                    </section>
                </template>

                {{-- ==================== D. RINGKASAN DAMPAK ==================== --}}
                <template x-if="mode === 'force'">
                    <section class="rounded-xl border-2 border-[#1A1D2B] bg-[#F8FAFC] p-4" aria-label="Ringkasan dampak penghapusan">
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <h3 class="text-[13px] font-extrabold uppercase tracking-tight text-[#1A1D2B]">Ringkasan dampak</h3>
                                <p class="font-mono text-[9.5px] font-medium text-[#5C6475]">Data aktual yang akan terdampak</p>
                            </div>
                            <span
                                x-show="impact && !loadingImpact"
                                class="inline-flex w-fit items-center gap-1 rounded border border-[#1A1D2B]/25 bg-white px-2 py-0.5 font-mono text-[9px] font-bold uppercase tracking-wider text-[#5C6475]"
                            >
                                <span class="h-1.5 w-1.5 rounded-full bg-[#237DE1]"></span>
                                Terverifikasi dari database
                            </span>
                        </div>

                        {{-- Loading skeleton --}}
                        <div x-show="loadingImpact" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3" role="status" aria-live="polite">
                            <template x-for="i in 4" :key="i">
                                <div class="rounded-lg border-2 border-[#1A1D2B]/15 bg-white p-3">
                                    <div class="h-5 w-10 animate-pulse rounded bg-[#1A1D2B]/10"></div>
                                    <div class="mt-2 h-2.5 w-16 animate-pulse rounded bg-[#1A1D2B]/10"></div>
                                </div>
                            </template>
                            <span class="sr-only">Memuat rincian dampak penghapusan...</span>
                        </div>

                        {{-- Error state --}}
                        <div x-show="impactError && !loadingImpact" class="mt-3 rounded-lg border-2 border-[#EC5928] bg-white p-3" role="alert">
                            <p class="text-[12px] font-semibold leading-relaxed text-[#B43612]" x-text="impactError"></p>
                            <button
                                type="button"
                                @click="loadImpact()"
                                class="mt-2 inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border-2 border-[#1A1D2B] bg-white px-3 py-1.5 font-mono text-[10.5px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] transition hover:bg-[#F2E7C9]"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                Coba lagi
                            </button>
                        </div>

                        {{-- Statistik dampak --}}
                        <template x-if="impact && !loadingImpact">
                            <div class="mt-3">
                                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    <template x-for="field in config.impactFields" :key="field.key">
                                        <div class="flex min-w-0 flex-col justify-between rounded-lg border-2 border-[#1A1D2B] bg-white p-3 shadow-[2px_2px_0px_#1A1D2B]">
                                            <p
                                                class="text-[22px] font-extrabold leading-none tracking-tight"
                                                :class="Number(impact[field.key]) > 0 ? (field.tone === 'danger' ? 'text-[#EC5928]' : 'text-[#1A1D2B]') : 'text-[#94A3B8]'"
                                                x-text="impact[field.key]"
                                            ></p>
                                            <p class="mt-1.5 font-mono text-[9px] font-bold uppercase tracking-wider text-[#5C6475]" x-text="field.label"></p>
                                        </div>
                                    </template>
                                </div>

                                {{-- Referensi yang hanya dilepas (tidak dihapus) --}}
                                <div x-show="config.releasedFields.some((field) => Number(impact[field.key]) > 0)" class="mt-2 rounded-lg border border-dashed border-[#5C6475]/40 bg-white px-3 py-2.5">
                                    <p class="font-mono text-[9px] font-bold uppercase tracking-[0.12em] text-[#5C6475]">Referensi yang dilepas, bukan dihapus</p>
                                    <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1">
                                        <template x-for="field in config.releasedFields" :key="field.key">
                                            <p class="text-[11.5px] leading-snug text-[#1A1D2B]">
                                                <span class="font-extrabold" x-text="impact[field.key]"></span>
                                                <span class="text-[#5C6475]" x-text="field.label"></span>
                                            </p>
                                        </template>
                                    </div>
                                </div>

                                <p class="mt-2 font-mono text-[10px] leading-relaxed text-[#5C6475]" x-text="config.impactNote"></p>
                            </div>
                        </template>
                    </section>
                </template>

                {{-- ==================== KONFIRMASI KESADARAN ==================== --}}
                <template x-if="mode === 'force'">
                    <div class="space-y-1.5">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 border-[#1A1D2B] bg-white p-3 transition hover:bg-[#F2E7C9]/30">
                            <input
                                type="checkbox"
                                x-model="acknowledged"
                                :disabled="busy || loadingImpact || !!impactError"
                                class="mt-0.5 h-5 w-5 shrink-0 cursor-pointer rounded border-2 border-[#1A1D2B] text-[#EC5928] focus:ring-2 focus:ring-[#EC5928] focus:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                            <span class="text-[11.5px] font-semibold leading-relaxed text-[#1A1D2B]" x-text="config.acknowledgement"></span>
                        </label>
                        <p x-show="!acknowledged" class="pl-1 font-mono text-[10px] font-medium text-[#5C6475]" x-text="config.confirmationHint"></p>
                    </div>
                </template>
            </div>
        </div>

        {{-- ==================== E. FOOTER ==================== --}}
        <div class="border-t-2 border-[#1A1D2B] bg-[#F8FAFC] px-4 py-3 sm:px-6 sm:py-4">
            <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:items-center sm:justify-end">
                <button
                    type="button"
                    @click="close()"
                    :disabled="busy"
                    class="tactile-btn inline-flex min-h-[44px] items-center justify-center rounded-xl border-2 border-[#1A1D2B] bg-white px-4 py-2.5 font-mono text-[12px] font-bold text-[#1A1D2B] shadow-[2px_2px_0px_#1A1D2B] transition hover:bg-[#F2E7C9] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Batal
                </button>

                {{-- Tombol mode hapus biasa --}}
                <template x-if="mode !== 'force'">
                    <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:items-center">
                        <button
                            type="button"
                            @click="showForce()"
                            class="tactile-btn inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border-2 border-[#EC5928] bg-[#FEF0EB] px-4 py-2.5 font-mono text-[11px] font-extrabold uppercase tracking-wider text-[#B43612] shadow-[2px_2px_0px_#1A1D2B] transition hover:bg-[#EC5928] hover:text-white"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM10.29 3.86L1.82 18a1.5 1.5 0 001.29 2.25h17.78a1.5 1.5 0 001.29-2.25L13.71 3.86a1.5 1.5 0 00-2.58 0z"/>
                            </svg>
                            Hapus Paksa
                        </button>

                        <form :action="deleteUrl" method="POST" @submit="onSubmit" class="w-full sm:w-auto">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                :disabled="busy"
                                class="tactile-btn inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2.5 font-mono text-[12px] font-extrabold uppercase tracking-wider text-white shadow-[2px_2px_0px_#1A1D2B] transition hover:bg-[#1d69bf] disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <svg x-show="busy" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span x-text="busy ? 'Memproses...' : 'Hapus Biasa'"></span>
                            </button>
                        </form>
                    </div>
                </template>

                {{-- Tombol final mode hapus paksa --}}
                <template x-if="mode === 'force'">
                    <form :action="forceDeleteUrl" method="POST" @submit="onSubmit" class="w-full sm:w-auto">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            :disabled="busy || loadingImpact || !acknowledged || !impact || !!impactError"
                            class="tactile-btn inline-flex min-h-[46px] w-full items-center justify-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-5 py-2.5 font-mono text-[11.5px] font-extrabold uppercase tracking-wider text-white shadow-[3px_3px_0px_#1A1D2B] transition hover:bg-[#d94b1c] disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-[#EC5928]"
                        >
                            <svg x-show="busy" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <svg x-show="!busy" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 7.5h12M9.75 7.5V5.25A1.5 1.5 0 0111.25 3.75h1.5a1.5 1.5 0 011.5 1.5V7.5m2.25 0v10.5a1.5 1.5 0 01-1.5 1.5H8.25a1.5 1.5 0 01-1.5-1.5V7.5m3 3.75v4.5m3-4.5v4.5"/>
                            </svg>
                            <span x-text="busy ? 'Menghapus...' : 'Hapus Paksa Sekarang'"></span>
                        </button>
                    </form>
                </template>
            </div>

            <p x-show="mode === 'force'" class="mt-2 text-center font-mono text-[10px] leading-relaxed text-[#5C6475] sm:text-right" x-text="busy ? 'Mohon tunggu, proses penghapusan sedang berjalan...' : 'Tekan Esc atau tombol Batal untuk membatalkan.'"></p>
        </div>
    </div>
</div>
