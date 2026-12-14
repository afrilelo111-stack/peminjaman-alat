@props([
    'latitude' => null,
    'longitude' => null,
    'editable' => false,
    'addressId' => 'alamat',
    'reverseUrl' => null,
])

@php
    // Nilai yang tidak valid tidak dipakai sebagai titik awal peta,
    // sehingga peta tidak gagal dirender. Pesan validasi tetap tampil
    // dari form induk.
    $hasPoint = is_numeric($latitude)
        && is_numeric($longitude)
        && (float) $latitude >= -90
        && (float) $latitude <= 90
        && (float) $longitude >= -180
        && (float) $longitude <= 180;

    $latitudeValue = $hasPoint ? (float) $latitude : null;
    $longitudeValue = $hasPoint ? (float) $longitude : null;
    $latitudeString = $hasPoint ? number_format($latitudeValue, 7, '.', '') : '';
    $longitudeString = $hasPoint ? number_format($longitudeValue, 7, '.', '') : '';
    $coordinateLabel = $hasPoint
        ? 'Lat: '.$latitudeString.', Lng: '.$longitudeString
        : ($editable ? 'Belum ada titik lokasi dipilih.' : 'Lokasi rumah belum diatur.');
    $reverseEndpoint = $reverseUrl ?: route('location.reverse');
@endphp

<div
    x-data="locationPicker"
    data-editable="{{ $editable ? '1' : '0' }}"
    data-lat="{{ $latitudeString }}"
    data-lng="{{ $longitudeString }}"
    data-address-id="{{ $addressId }}"
    data-reverse-url="{{ $reverseEndpoint }}"
    class="space-y-3"
>
    <div class="relative z-0 overflow-hidden rounded-xl border-2 border-[#1A1D2B] bg-[#F8F5EE] hard-shadow-sm">
        <div
            x-ref="map"
            class="h-[260px] w-full sm:h-[320px]"
            role="application"
            aria-label="Peta lokasi rumah"
        ></div>
    </div>

    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <p class="font-mono-tech text-[11px] font-bold text-[#1A1D2B]" aria-live="polite">
            <span x-text="coordLabel">{{ $coordinateLabel }}</span>
        </p>

        @if ($editable)
            <button
                type="button"
                x-on:click="useCurrentLocation"
                x-bind:disabled="loadingGeo"
                class="tactile-btn inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border-2 border-[#1A1D2B] bg-[#237DE1] px-4 py-2.5 font-mono-tech text-[11px] font-extrabold uppercase tracking-wide text-white hard-shadow-sm transition hover:bg-[#1d69bf] disabled:cursor-wait disabled:opacity-70"
            >
                <span x-show="!loadingGeo">📍 Gunakan Lokasi Saat Ini</span>
                <span x-show="loadingGeo" x-cloak>⏳ Mengambil lokasi...</span>
            </button>
        @endif
    </div>

    @if ($editable)
        <p class="font-mono-tech text-[10.5px] font-medium leading-relaxed text-[#5C6475]">
            Pilih titik lokasi rumah Anda pada peta atau gunakan tombol lokasi saat ini.
            Geser marker untuk mengoreksi titik. Alamat rumah tetap wajib diisi dan dapat dikoreksi manual.
        </p>

        <input type="hidden" name="latitude" x-ref="latitudeInput" value="{{ $latitudeString }}">
        <input type="hidden" name="longitude" x-ref="longitudeInput" value="{{ $longitudeString }}">
    @else
        <p class="font-mono-tech text-[10.5px] font-medium leading-relaxed text-[#5C6475]">
            Titik lokasi rumah yang tersimpan. Gunakan tombol Edit Identitas untuk mengubahnya.
        </p>
    @endif

    <p
        x-show="loadingAddress"
        x-cloak
        class="font-mono-tech text-[11px] font-bold text-[#237DE1]"
        aria-live="polite"
    >
        Mengambil alamat dari titik yang dipilih...
    </p>

    <p
        x-show="status"
        x-cloak
        x-text="status"
        class="rounded-lg border-2 border-emerald-700/30 bg-emerald-50 px-3 py-2 font-mono-tech text-[11px] font-bold leading-relaxed text-emerald-800"
        aria-live="polite"
    ></p>

    <p
        x-show="error"
        x-cloak
        x-text="error"
        class="rounded-lg border-2 border-[#EC5928]/40 bg-[#EC5928]/10 px-3 py-2 font-mono-tech text-[11px] font-bold leading-relaxed text-[#9A3412]"
        aria-live="assertive"
    ></p>
</div>

@once
    @push('styles')
        <link
            rel="stylesheet"
            href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
            integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
            crossorigin=""
        >
    @endpush

    @push('scripts')
        <script
            src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""
        ></script>
    @endpush
@endonce
