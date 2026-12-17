@extends('layouts.petugas')

@section('title', 'Detail Pengajuan Identitas')
@section('header', 'Detail Pengajuan Identitas')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
<style>
    .leaflet-container {
        font-family: inherit;
        z-index: 10;
        background-color: #F2E7C9;
    }

    .leaflet-popup-content-wrapper,
    .leaflet-popup-tip {
        background: #FFFFFF;
        color: #1A1D2B;
        border: 2px solid #1A1D2B;
        box-shadow: 3px 3px 0px #1A1D2B;
        border-radius: 12px;
    }

    .id-map-box {
        height: 250px;
        width: 100%;
        border-radius: 12px;
        border: 2px solid #1A1D2B;
        overflow: hidden;
    }

    .id-map-compare-box {
        height: 290px;
        width: 100%;
        border-radius: 12px;
        border: 2px solid #1A1D2B;
        overflow: hidden;
    }

    .id-map-dot {
        width: 20px;
        height: 20px;
        border-radius: 9999px;
        background: #EC5928;
        border: 3px solid #1A1D2B;
        box-shadow: 0 0 0 4px rgba(236, 89, 40, 0.25);
        transform: translate(-10px, -10px);
    }

    .id-map-dot--old {
        background: #237DE1;
        box-shadow: 0 0 0 4px rgba(35, 125, 225, 0.25);
    }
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
                <p class="font-mono-tech text-[11px] font-bold uppercase text-[#5C6475] mb-1">User</p>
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
                            class="rounded-lg border-2 border-[#1A1D2B] bg-[#F8F5EE] px-3 py-1 font-mono-tech text-[11px] font-bold text-[#1A1D2B] hover:bg-[#F2E7C9]">
                        Tampilkan Semua Pin
                    </button>
                </div>
                <div id="map-compare" class="id-map-compare-box"></div>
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
                        <div id="map-old" class="id-map-box"></div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                            <p class="font-mono-tech text-[11px] font-medium text-[#1A1D2B]">
                                Lat: {{ $oldLat }}, Lng: {{ $oldLng }}
                            </p>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        data-copy-coord="{{ $oldLat }}, {{ $oldLng }}"
                                        class="rounded-lg border border-[#1A1D2B] bg-white px-2 py-0.5 font-mono-tech text-[10.5px] font-bold text-[#1A1D2B] hover:bg-[#F2E7C9]">
                                    Salin
                                </button>
                                <button type="button"
                                        id="btn-center-old"
                                        class="rounded-lg border border-[#1A1D2B] bg-[#F2E7C9] px-2 py-0.5 font-mono-tech text-[10.5px] font-bold text-[#1A1D2B] hover:bg-[#e5d7b0]">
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
                        <div id="map-new" class="id-map-box"></div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                            <p class="font-mono-tech text-[11px] font-medium text-[#1A1D2B]">
                                Lat: {{ $newLat }}, Lng: {{ $newLng }}
                            </p>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        data-copy-coord="{{ $newLat }}, {{ $newLng }}"
                                        class="rounded-lg border border-[#1A1D2B] bg-white px-2 py-0.5 font-mono-tech text-[10.5px] font-bold text-[#1A1D2B] hover:bg-[#F2E7C9]">
                                    Salin
                                </button>
                                <button type="button"
                                        id="btn-center-new"
                                        class="rounded-lg border border-[#1A1D2B] bg-[#F2E7C9] px-2 py-0.5 font-mono-tech text-[10.5px] font-bold text-[#1A1D2B] hover:bg-[#e5d7b0]">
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
                <form action="{{ route('petugas.identity-submissions.approve', $identitySubmission) }}" method="POST" onsubmit="return confirm('Setujui pengajuan ini dan terapkan ke data user?');">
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

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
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

        function createPin(isOld) {
            return L.divIcon({
                className: '',
                html: `<div class="id-map-dot ${isOld ? 'id-map-dot--old' : ''}"></div>`,
                iconSize: [20, 20],
                iconAnchor: [10, 10],
                popupAnchor: [0, -10]
            });
        }

        function renderSingleMap(id, lat, lng, centerBtnId, isOld, label, address) {
            if (typeof L === 'undefined') return;
            const el = document.getElementById(id);
            if (!el || el.dataset.mapInitialized === '1') return;
            el.dataset.mapInitialized = '1';

            const map = L.map(id, {
                scrollWheelZoom: false
            }).setView([lat, lng], 16);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            const marker = L.marker([lat, lng], { icon: createPin(isOld) }).addTo(map);
            marker.bindPopup(
                `<div style="font-size:12px;line-height:1.45;">
                    <div style="font-weight:800;">${escapeHtml(label)}</div>
                    <div style="color:#5C6475;margin:2px 0 4px;">${escapeHtml(address || '-')}</div>
                    <code>${lat.toFixed(6)}, ${lng.toFixed(6)}</code>
                </div>`
            );

            document.getElementById(centerBtnId)?.addEventListener('click', function () {
                map.setView([lat, lng], 16, { animate: true });
                marker.openPopup();
            });

            attachResizeWatch(el, map);
        }

        function renderCompareMap() {
            if (typeof L === 'undefined') return;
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
                scrollWheelZoom: false
            });

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            const bounds = [];
            points.forEach((pt) => {
                const latLng = [pt.lat, pt.lng];
                bounds.push(latLng);
                L.marker(latLng, { icon: createPin(pt.isOld) })
                    .addTo(map)
                    .bindPopup(
                        `<div style="font-size:12px;line-height:1.45;">
                            <div style="font-weight:800;">${escapeHtml(pt.label)}</div>
                            <div style="color:#5C6475;margin:2px 0 4px;">${escapeHtml(pt.address || '-')}</div>
                            <code>${pt.lat.toFixed(6)}, ${pt.lng.toFixed(6)}</code>
                        </div>`
                    );
            });

            if (points.length >= 2) {
                L.polyline(
                    [[points[0].lat, points[0].lng], [points[1].lat, points[1].lng]],
                    { color: '#1A1D2B', weight: 2.5, dashArray: '6, 6' }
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
