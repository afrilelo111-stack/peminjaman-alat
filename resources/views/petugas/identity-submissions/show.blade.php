@extends('layouts.petugas')

@section('title', 'Detail Pengajuan Identitas')
@section('header', 'Detail Pengajuan Identitas')

@section('content')
<style>
    /* Map-specific tweaks untuk halaman detail (base style ada di app.css). */
    .id-map-shell .leaflet-container { min-height: 100%; }
</style>

@php
    $u = $identitySubmission->user;

    $hasOldCoords = is_numeric($u?->latitude) && is_numeric($u?->longitude);
    $oldLat = $hasOldCoords ? (float) $u->latitude : null;
    $oldLng = $hasOldCoords ? (float) $u->longitude : null;

    $hasNewCoords = is_numeric($identitySubmission->latitude) && is_numeric($identitySubmission->longitude);
    $newLat = $hasNewCoords ? (float) $identitySubmission->latitude : null;
    $newLng = $hasNewCoords ? (float) $identitySubmission->longitude : null;

    $distanceLabel = null;
    $coordsChanged = false;
    if ($hasOldCoords && $hasNewCoords) {
        $coordsChanged = round($oldLat, 6) !== round($newLat, 6) || round($oldLng, 6) !== round($newLng, 6);
        $earthRadius = 6371000;
        $dLat = deg2rad($newLat - $oldLat);
        $dLng = deg2rad($newLng - $oldLng);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($oldLat)) * cos(deg2rad($newLat))
            * sin($dLng / 2) * sin($dLng / 2);
        $meters = $earthRadius * (2 * atan2(sqrt($a), sqrt(max(0, 1 - $a))));
        $distanceLabel = $meters >= 1000
            ? number_format($meters / 1000, 2) . ' km'
            : round($meters) . ' m';
    } elseif ($hasOldCoords !== $hasNewCoords) {
        $coordsChanged = true;
    }

    $nameChanged = ($u->nama_lengkap ?? '') !== ($identitySubmission->nama_lengkap ?? '');
    $phoneChanged = ($u->nomor_hp ?? '') !== ($identitySubmission->nomor_hp ?? '');
    $addressChanged = ($u->alamat ?? '') !== ($identitySubmission->alamat ?? '');
    $nisnChanged = ($u->nisn ?? '') !== ($identitySubmission->nisn ?? '');
@endphp

<div class="space-y-6 max-w-6xl mx-auto">
    <div>
        <a href="{{ route('petugas.identity-submissions.index') }}"
           class="tactile-btn inline-flex items-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-white px-3.5 py-2 font-mono-tech text-[12px] font-bold text-[#1A1D2B] hard-shadow-sm hover:bg-[#F2E7C9]">
            <span>←</span><span>Kembali</span>
        </a>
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

    {{-- INFORMASI PENGAJUAN --}}
    <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden">
        <div class="border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/60 px-6 py-4">
            <h3 class="font-mono-tech text-[12px] font-bold uppercase tracking-widest text-[#1A1D2B]">// Informasi Pengajuan</h3>
        </div>
        <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2">
            <div>
                <p class="font-mono-tech text-[11px] font-bold uppercase text-[#5C6475] mb-1">Pengguna</p>
                <p class="text-[15px] font-extrabold text-[#1A1D2B]">{{ $u->name ?? '-' }}</p>
                <p class="text-[12px] text-[#5C6475]">{{ $u->email ?? '-' }}</p>
            </div>
            <div>
                <p class="font-mono-tech text-[11px] font-bold uppercase text-[#5C6475] mb-1">Status</p>
                @php
                    $cfg = [
                        'Menunggu' => 'bg-[#F2E7C9] text-[#1A1D2B]',
                        'Disetujui' => 'bg-emerald-300 text-emerald-950',
                        'Ditolak' => 'bg-rose-300 text-rose-950',
                    ];
                    $st = $cfg[$identitySubmission->status] ?? 'bg-gray-200 text-gray-800';
                @endphp
                <span class="inline-block rounded-md border-2 border-[#1A1D2B] {{ $st }} px-3 py-1 font-mono-tech text-[11px] font-bold uppercase tracking-wider hard-shadow-sm">
                    {{ $identitySubmission->status }}
                </span>
            </div>
            @if($identitySubmission->status !== 'Menunggu')
                <div class="sm:col-span-2 border-t-2 border-dashed border-[#1A1D2B]/20 pt-4">
                    <p class="font-mono-tech text-[11px] font-bold uppercase text-[#5C6475] mb-1">Diproses Oleh</p>
                    <p class="text-[13.5px] font-medium text-[#1A1D2B]">{{ $identitySubmission->reviewer->name ?? '-' }} ({{ $identitySubmission->reviewed_at?->format('d/m/Y H:i') ?? '-' }})</p>
                    @if($identitySubmission->status === 'Ditolak' && $identitySubmission->alasan_penolakan)
                        <p class="mt-2 font-mono-tech text-[11px] font-bold uppercase text-[#5C6475]">Alasan Penolakan</p>
                        <p class="text-[13.5px] text-[#1A1D2B] bg-rose-50 p-3 rounded-xl border-2 border-[#1A1D2B]">{{ $identitySubmission->alasan_penolakan }}</p>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- PETA PERBANDINGAN GABUNGAN (JIKA ADA KOORDINAT) --}}
    @if($hasOldCoords || $hasNewCoords)
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/60 px-6 py-4">
                <div class="flex items-center gap-2.5">
                    <h3 class="font-mono-tech text-[12px] font-bold uppercase tracking-widest text-[#1A1D2B]">// Perbandingan Visual Lokasi</h3>
                    @if($coordsChanged)
                        <span class="rounded border border-[#1A1D2B] bg-[#EC5928] px-2 py-0.5 font-mono-tech text-[10px] font-bold text-white">KOORDINAT BERUBAH</span>
                    @else
                        <span class="rounded border border-[#1A1D2B] bg-emerald-200 px-2 py-0.5 font-mono-tech text-[10px] font-bold text-emerald-950">KOORDINAT SAMA</span>
                    @endif
                </div>
                @if($distanceLabel)
                    <span class="rounded-lg border border-[#1A1D2B] bg-white px-3 py-1 font-mono-tech text-[11px] font-bold text-[#1A1D2B]">
                        Selisih Jarak: <span class="text-[#EC5928]">{{ $distanceLabel }}</span>
                    </span>
                @endif
            </div>
            <div class="p-6 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3 text-[12px] font-mono-tech">
                    <div class="flex flex-wrap items-center gap-4">
                        @if($hasOldCoords)
                            <span class="inline-flex items-center gap-2 font-bold text-[#1A1D2B]">
                                <span class="inline-block h-3.5 w-3.5 rounded-full border-2 border-[#1A1D2B] bg-[#237DE1]"></span>
                                Lama ({{ number_format($oldLat, 6) }}, {{ number_format($oldLng, 6) }})
                            </span>
                        @endif
                        @if($hasNewCoords)
                            <span class="inline-flex items-center gap-2 font-bold text-[#1A1D2B]">
                                <span class="inline-block h-3.5 w-3.5 rounded-full border-2 border-[#1A1D2B] bg-[#EC5928]"></span>
                                Baru ({{ number_format($newLat, 6) }}, {{ number_format($newLng, 6) }})
                            </span>
                        @endif
                    </div>
                    <button type="button"
                            id="btn-fit-compare"
                            class="tactile-btn rounded-lg border-2 border-[#1A1D2B] bg-[#F8F5EE] px-3 py-2 font-mono-tech text-[11px] font-bold text-[#1A1D2B] hover:bg-[#F2E7C9] hard-shadow-sm">
                        Tampilkan Semua Pin
                    </button>
                </div>
                <div class="app-map-shell id-map-shell">
                    <div id="map-compare-status" class="app-map-status app-map-status--loading">
                        <span class="app-map-status__dot"></span>
                        <span data-map-status-text>MEMUAT</span>
                        <span class="hidden sm:inline" data-map-status-extra>· Memuat peta</span>
                    </div>
                    <div id="map-compare" class="app-map-frame app-map-frame--compare"></div>
                </div>
                <p id="map-compare-meta" class="app-map-meta">Memuat peta perbandingan...</p>
            </div>
        </div>
    @endif

    {{-- DATA LAMA VS DATA BARU --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- DATA LAMA --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden">
            <div class="flex items-center justify-between border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/60 px-6 py-4">
                <h3 class="font-mono-tech text-[12px] font-bold uppercase tracking-widest text-[#1A1D2B]">// Data Lama (Saat Ini)</h3>
                <span class="rounded border border-[#1A1D2B] bg-white px-2 py-0.5 font-mono-tech text-[10px] font-bold text-[#1A1D2B]">SAAT INI</span>
            </div>
            <div class="p-6 space-y-3 text-[13.5px]">
                <p><span class="font-mono-tech text-[11px] text-[#5C6475] uppercase">Nama Lengkap:</span> <span class="font-bold text-[#1A1D2B]">{{ $u->nama_lengkap ?? '-' }}</span></p>
                <p><span class="font-mono-tech text-[11px] text-[#5C6475] uppercase">No. HP:</span> <span class="font-bold text-[#1A1D2B]">{{ $u->nomor_hp ?? '-' }}</span></p>
                <p><span class="font-mono-tech text-[11px] text-[#5C6475] uppercase">Alamat:</span> <span class="font-bold text-[#1A1D2B]">{{ $u->alamat ?? '-' }}</span></p>
                <p><span class="font-mono-tech text-[11px] text-[#5C6475] uppercase">NISN:</span> <span class="font-bold text-[#1A1D2B]">{{ $u->nisn ?? '-' }}</span></p>

                <div class="pt-3 border-t-2 border-dashed border-[#1A1D2B]/15 space-y-2">
                    <p class="font-mono-tech text-[10.5px] font-bold uppercase tracking-wider text-[#5C6475]">Lokasi Saat Ini</p>
                    @if($hasOldCoords)
                        <div class="app-map-shell app-map-shell--sm id-map-shell">
                            <div id="map-old-status" class="app-map-status app-map-status--loading">
                                <span class="app-map-status__dot"></span>
                                <span data-map-status-text>MEMUAT</span>
                                <span class="hidden sm:inline" data-map-status-extra>· Memuat peta</span>
                            </div>
                            <div id="map-old" class="app-map-frame"></div>
                        </div>
                        <p id="map-old-meta" class="app-map-meta">Memuat peta lokasi lama...</p>
                        <div class="flex flex-col gap-2 pt-0.5 sm:flex-row sm:items-center sm:justify-between">
                            <p class="font-mono-tech text-[11px] font-medium text-[#1A1D2B] break-all">
                                Lintang: {{ $oldLat }}, Bujur: {{ $oldLng }}
                            </p>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        data-copy-coord="{{ $oldLat }}, {{ $oldLng }}"
                                        class="tactile-btn rounded-lg border border-[#1A1D2B] bg-white px-3 py-2 font-mono-tech text-[10.5px] font-bold text-[#1A1D2B] hover:bg-[#F2E7C9] min-h-[40px]">
                                    Salin
                                </button>
                                <button type="button"
                                        id="btn-center-old"
                                        class="tactile-btn rounded-lg border border-[#1A1D2B] bg-[#F2E7C9] px-3 py-2 font-mono-tech text-[10.5px] font-bold text-[#1A1D2B] hover:bg-[#e5d7b0] min-h-[40px]">
                                    Ke Pin
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="rounded-xl border-2 border-dashed border-[#1A1D2B]/25 bg-[#F8F5EE] px-4 py-5 text-center font-mono-tech text-[11px] text-[#5C6475]">
                            Belum ada koordinat lokasi tersimpan
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- DATA BARU --}}
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-emerald-50/40 hard-shadow overflow-hidden">
            <div class="flex items-center justify-between border-b-2 border-[#1A1D2B] bg-emerald-200/60 px-6 py-4">
                <h3 class="font-mono-tech text-[12px] font-bold uppercase tracking-widest text-[#1A1D2B]">// Data Baru (Pengajuan)</h3>
                <span class="rounded border border-[#1A1D2B] bg-emerald-300 px-2 py-0.5 font-mono-tech text-[10px] font-bold text-emerald-950">PENGAJUAN</span>
            </div>
            <div class="p-6 space-y-3 text-[13.5px]">
                <p class="flex flex-wrap items-center gap-2">
                    <span class="font-mono-tech text-[11px] text-[#5C6475] uppercase">Nama Lengkap:</span>
                    <span class="font-bold text-[#1A1D2B]">{{ $identitySubmission->nama_lengkap }}</span>
                    @if($nameChanged)
                        <span class="rounded border border-[#1A1D2B] bg-amber-200 px-1.5 py-0.2 font-mono-tech text-[9.5px] font-bold text-[#1A1D2B]">DIUBAH</span>
                    @endif
                </p>
                <p class="flex flex-wrap items-center gap-2">
                    <span class="font-mono-tech text-[11px] text-[#5C6475] uppercase">No. HP:</span>
                    <span class="font-bold text-[#1A1D2B]">{{ $identitySubmission->nomor_hp }}</span>
                    @if($phoneChanged)
                        <span class="rounded border border-[#1A1D2B] bg-amber-200 px-1.5 py-0.2 font-mono-tech text-[9.5px] font-bold text-[#1A1D2B]">DIUBAH</span>
                    @endif
                </p>
                <p class="flex flex-wrap items-center gap-2">
                    <span class="font-mono-tech text-[11px] text-[#5C6475] uppercase">Alamat:</span>
                    <span class="font-bold text-[#1A1D2B]">{{ $identitySubmission->alamat }}</span>
                    @if($addressChanged)
                        <span class="rounded border border-[#1A1D2B] bg-amber-200 px-1.5 py-0.2 font-mono-tech text-[9.5px] font-bold text-[#1A1D2B]">DIUBAH</span>
                    @endif
                </p>
                <p class="flex flex-wrap items-center gap-2">
                    <span class="font-mono-tech text-[11px] text-[#5C6475] uppercase">NISN:</span>
                    <span class="font-bold text-[#1A1D2B]">{{ $identitySubmission->nisn }}</span>
                    @if($nisnChanged)
                        <span class="rounded border border-[#1A1D2B] bg-amber-200 px-1.5 py-0.2 font-mono-tech text-[9.5px] font-bold text-[#1A1D2B]">DIUBAH</span>
                    @endif
                </p>

                <div class="pt-3 border-t-2 border-dashed border-[#1A1D2B]/15 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-mono-tech text-[10.5px] font-bold uppercase tracking-wider text-[#5C6475]">Lokasi Pengajuan</p>
                        @if($coordsChanged)
                            <span class="rounded border border-[#1A1D2B] bg-amber-200 px-1.5 py-0.2 font-mono-tech text-[9.5px] font-bold text-[#1A1D2B]">DIUBAH</span>
                        @endif
                    </div>
                    @if($hasNewCoords)
                        <div class="app-map-shell app-map-shell--sm id-map-shell">
                            <div id="map-new-status" class="app-map-status app-map-status--loading">
                                <span class="app-map-status__dot"></span>
                                <span data-map-status-text>MEMUAT</span>
                                <span class="hidden sm:inline" data-map-status-extra>· Memuat peta</span>
                            </div>
                            <div id="map-new" class="app-map-frame"></div>
                        </div>
                        <p id="map-new-meta" class="app-map-meta">Memuat peta lokasi baru...</p>
                        <div class="flex flex-col gap-2 pt-0.5 sm:flex-row sm:items-center sm:justify-between">
                            <p class="font-mono-tech text-[11px] font-medium text-[#1A1D2B] break-all">
                                Lintang: {{ $newLat }}, Bujur: {{ $newLng }}
                            </p>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        data-copy-coord="{{ $newLat }}, {{ $newLng }}"
                                        class="tactile-btn rounded-lg border border-[#1A1D2B] bg-white px-3 py-2 font-mono-tech text-[10.5px] font-bold text-[#1A1D2B] hover:bg-[#F2E7C9] min-h-[40px]">
                                    Salin
                                </button>
                                <button type="button"
                                        id="btn-center-new"
                                        class="tactile-btn rounded-lg border border-[#1A1D2B] bg-[#F2E7C9] px-3 py-2 font-mono-tech text-[10.5px] font-bold text-[#1A1D2B] hover:bg-[#e5d7b0] min-h-[40px]">
                                    Ke Pin
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="rounded-xl border-2 border-dashed border-[#1A1D2B]/25 bg-[#F8F5EE] px-4 py-5 text-center font-mono-tech text-[11px] text-[#5C6475]">
                            Belum ada koordinat lokasi pada pengajuan ini
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- TINDAKAN PETUGAS --}}
    @if($identitySubmission->status === 'Menunggu')
        <div class="rounded-2xl border-2 border-[#1A1D2B] bg-white hard-shadow overflow-hidden">
            <div class="border-b-2 border-[#1A1D2B] bg-[#F2E7C9]/60 px-6 py-4">
                <h3 class="font-mono-tech text-[12px] font-bold uppercase tracking-widest text-[#1A1D2B]">// Tindakan Petugas</h3>
            </div>
            <div class="p-6 flex flex-col sm:flex-row gap-4 sm:items-start sm:justify-between">
                <form action="{{ route('petugas.identity-submissions.approve', $identitySubmission) }}" method="POST" onsubmit="return confirm('Setujui pengajuan ini dan terapkan ke data pengguna?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-emerald-500 px-5 py-2.5 text-[13px] font-bold text-white hard-shadow-sm hover:bg-emerald-600">
                        Setujui
                    </button>
                </form>
                <form action="{{ route('petugas.identity-submissions.reject', $identitySubmission) }}" method="POST" class="w-full sm:max-w-xl space-y-2" onsubmit="return confirm('Tolak pengajuan ini?');">
                    @csrf
                    @method('PATCH')
                    <label class="font-mono-tech text-[11px] font-bold uppercase text-[#5C6475]">Alasan Penolakan (wajib)</label>
                    <textarea name="alasan_penolakan" rows="3" required class="w-full rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] px-4 py-3 font-mono-tech text-sm font-medium text-[#1A1D2B] focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#237DE1]">{{ old('alasan_penolakan') }}</textarea>
                    @error('alasan_penolakan')
                        <p class="font-mono-tech text-[11px] font-bold text-[#EC5928]">✕ {{ $message }}</p>
                    @enderror
                    <button type="submit" class="tactile-btn rounded-xl border-2 border-[#1A1D2B] bg-[#EC5928] px-5 py-2.5 text-[13px] font-bold text-white hard-shadow-sm hover:bg-[#d94f22]">
                        Tolak
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
    (function () {
        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function attachResizeWatch(el, map) {
            if (typeof ResizeObserver !== 'undefined') {
                const ro = new ResizeObserver(() => map.invalidateSize());
                ro.observe(el);
            }
            setTimeout(() => map.invalidateSize(), 150);
            setTimeout(() => map.invalidateSize(), 450);
        }

        function setStatus(idBase, payload) {
            const badge = document.getElementById(idBase + '-status');
            const meta = document.getElementById(idBase + '-meta');
            if (!badge) return;
            const state = payload.state || 'loading';
            badge.className = 'app-map-status app-map-status--' + state;
            const text = badge.querySelector('[data-map-status-text]');
            const extra = badge.querySelector('[data-map-status-extra]');
            const labels = { loading: 'MEMUAT', online: 'DARING', offline: 'LURING', error: 'GALAT' };
            if (text) text.textContent = labels[state] || 'MEMUAT';
            if (extra) {
                extra.textContent = state === 'online' ? '· OpenStreetMap' : (state === 'offline' ? '· Tile lokal' : (state === 'error' ? '· Tidak tersedia' : '· Memuat peta'));
            }
            if (meta) meta.textContent = payload.detail || '';
        }

        function popupHtml(label, address, lat, lng) {
            return `
                <div class="app-map-popup">
                    <div class="app-map-popup__title">${escapeHtml(label)}</div>
                    <div class="app-map-popup__addr">${escapeHtml(address || '-')}</div>
                    <div class="app-map-popup__coord">${lat.toFixed(6)}, ${lng.toFixed(6)}</div>
                </div>
            `;
        }

        function renderSingleMap(id, lat, lng, centerBtnId, isOld, label, address) {
            if (typeof L === 'undefined' || !window.AppMap) return;
            const el = document.getElementById(id);
            if (!el || el.dataset.mapInitialized === '1') return;
            el.dataset.mapInitialized = '1';

            const map = L.map(id, {
                scrollWheelZoom: false,
                zoomControl: false,
            }).setView([lat, lng], 16);
            L.control.zoom({ position: 'bottomright' }).addTo(map);

            window.AppMap.attachTileFallback(map, {
                onStatus: (s) => setStatus(id, s),
            });

            const marker = L.marker([lat, lng], {
                icon: window.AppMap.createPinIcon({
                    color: isOld ? '#237DE1' : '#EC5928',
                    label: label,
                    pulse: !isOld,
                }),
            }).addTo(map);
            marker.bindPopup(popupHtml(label, address, lat, lng), { maxWidth: 280, minWidth: 160, autoPanPadding: [20, 20] });

            document.getElementById(centerBtnId)?.addEventListener('click', function () {
                map.setView([lat, lng], 16, { animate: true });
                marker.openPopup();
            });

            attachResizeWatch(el, map);
        }

        function renderCompareMap() {
            if (typeof L === 'undefined' || !window.AppMap) return;
            const el = document.getElementById('map-compare');
            if (!el || el.dataset.mapInitialized === '1') return;
            el.dataset.mapInitialized = '1';

            const points = [];
            @if($hasOldCoords)
                points.push({ lat: {{ $oldLat }}, lng: {{ $oldLng }}, isOld: true, label: 'Lokasi Lama', address: @json($u->alamat ?? '-') });
            @endif
            @if($hasNewCoords)
                points.push({ lat: {{ $newLat }}, lng: {{ $newLng }}, isOld: false, label: 'Lokasi Baru', address: @json($identitySubmission->alamat ?? '-') });
            @endif

            if (!points.length) return;

            const map = L.map('map-compare', {
                scrollWheelZoom: false,
                zoomControl: false,
            });
            L.control.zoom({ position: 'bottomright' }).addTo(map);

            window.AppMap.attachTileFallback(map, {
                onStatus: (s) => setStatus('map-compare', s),
            });

            const bounds = [];
            points.forEach((pt) => {
                const latLng = [pt.lat, pt.lng];
                bounds.push(latLng);
                L.marker(latLng, {
                    icon: window.AppMap.createPinIcon({
                        color: pt.isOld ? '#237DE1' : '#EC5928',
                        label: pt.label,
                        pulse: !pt.isOld,
                    }),
                })
                    .addTo(map)
                    .bindPopup(popupHtml(pt.label, pt.address, pt.lat, pt.lng), { maxWidth: 280, minWidth: 160, autoPanPadding: [20, 20] });
            });

            if (points.length >= 2) {
                L.polyline(
                    [[points[0].lat, points[0].lng], [points[1].lat, points[1].lng]],
                    { color: '#1A1D2B', weight: 3, dashArray: '8, 8', opacity: 0.85 }
                ).addTo(map);
            }

            function fitAll() {
                if (bounds.length === 1) {
                    map.setView(bounds[0], 16);
                } else {
                    map.fitBounds(bounds, { padding: [36, 36], maxZoom: 17 });
                }
            }

            fitAll();

            document.getElementById('btn-fit-compare')?.addEventListener('click', fitAll);
            attachResizeWatch(el, map);
        }

        document.querySelectorAll('[data-copy-coord]').forEach((btn) => {
            btn.addEventListener('click', function () {
                const value = this.getAttribute('data-copy-coord');
                if (!value || !navigator.clipboard) return;
                navigator.clipboard.writeText(value).then(() => {
                    const original = this.textContent;
                    this.textContent = 'Tersalin';
                    setTimeout(() => {
                        this.textContent = original;
                    }, 1400);
                });
            });
        });

        function initAll() {
            if (typeof L === 'undefined' || !window.AppMap) {
                // app.js (module) mengekspos window.L/AppMap; tunggu sebentar bila belum siap.
                setTimeout(initAll, 50);
                return;
            }

            renderCompareMap();

            @if($hasOldCoords)
                renderSingleMap('map-old', {{ $oldLat }}, {{ $oldLng }}, 'btn-center-old', true, 'Lokasi Lama (Saat Ini)', @json($u->alamat ?? '-'));
            @endif

            @if($hasNewCoords)
                renderSingleMap('map-new', {{ $newLat }}, {{ $newLng }}, 'btn-center-new', false, 'Lokasi Baru (Pengajuan)', @json($identitySubmission->alamat ?? '-'));
            @endif
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAll);
        } else {
            initAll();
        }
    })();
</script>
@endsection
