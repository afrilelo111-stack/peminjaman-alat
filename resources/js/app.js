import Alpine from 'alpinejs';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon2xUrl from 'leaflet/dist/images/marker-icon-2x.png';
import markerIconUrl from 'leaflet/dist/images/marker-icon.png';
import markerShadowUrl from 'leaflet/dist/images/marker-shadow.png';

// Pastikan Leaflet memakai aset marker lokal hasil bundling Vite,
// bukan path default yang bisa salah saat dibundle.
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2xUrl,
    iconUrl: markerIconUrl,
    shadowUrl: markerShadowUrl,
});

// Ekspos ke window untuk kompatibilitas kode peta yang memakai window.L.
window.L = L;

// Konfigurasi peta: ONLINE (OSM) prioritas utama, OFFLINE (tile lokal) fallback.
// Aset Leaflet tetap lokal (bundel Vite); yang "online" hanya tile peta.
window.__APP_MAP__ = {
    onlineTileUrl: import.meta.env.VITE_MAP_ONLINE_TILE_URL || 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
    onlineAttribution: import.meta.env.VITE_MAP_ONLINE_ATTRIBUTION || '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    offlineTileUrl: import.meta.env.VITE_MAP_TILE_URL || '/maps/{z}/{x}/{y}.png',
    offlineAttribution: import.meta.env.VITE_MAP_ATTRIBUTION || 'Peta lokal (offline)',
    minZoom: Number(import.meta.env.VITE_MAP_MIN_ZOOM || 0),
    maxZoom: Number(import.meta.env.VITE_MAP_MAX_ZOOM || 19),
};

/**
 * Pasang tile layer dengan strategi online-first + offline-fallback.
 * - Coba OSM dulu.
 * - Jika tile online error/gagal dimuat, pindah ke tile lokal (sekali, tanpa loop).
 * - Saat koneksi kembali (event online), coba pulihkan ke OSM secara terkendali.
 * - Status aktual dikirim via callback untuk ditampilkan di UI.
 */
window.AppMap = {
    config() {
        return window.__APP_MAP__ || {};
    },

    createPinIcon({ color = '#EC5928', label = 'Lokasi', pulse = false } = {}) {
        const safeColor = ['#EC5928', '#237DE1', '#1A1D2B'].includes(color) ? color : '#EC5928';
        const pulseClass = pulse ? ' app-map-pin__pulse--on' : '';
        return L.divIcon({
            className: 'app-map-pin-wrap',
            html: `
                <div class="app-map-pin" style="--pin-color:${safeColor}" aria-label="${label}" role="img">
                    <span class="app-map-pin__pulse${pulseClass}"></span>
                    <span class="app-map-pin__dot"></span>
                </div>
            `,
            iconSize: [28, 28],
            iconAnchor: [14, 14],
            popupAnchor: [0, -14],
        });
    },

    attachTileFallback(map, options = {}) {
        const cfg = this.config();
        const onStatus = typeof options.onStatus === 'function' ? options.onStatus : () => {};
        const onlineUrl = options.onlineTileUrl || cfg.onlineTileUrl;
        const offlineUrl = options.offlineTileUrl || cfg.offlineTileUrl;
        const common = {
            minZoom: Number.isFinite(cfg.minZoom) ? cfg.minZoom : 0,
            maxZoom: Number.isFinite(cfg.maxZoom) ? cfg.maxZoom : 19,
        };

        const onlineLayer = L.tileLayer(onlineUrl, {
            ...common,
            attribution: cfg.onlineAttribution || '&copy; OpenStreetMap contributors',
            subdomains: 'abc',
        });
        const offlineLayer = L.tileLayer(offlineUrl, {
            ...common,
            attribution: cfg.offlineAttribution || 'Peta lokal (luring)',
        });

        let active = 'online';
        let switching = false;
        let onlineErrorCount = 0;
        let offlineErrorCount = 0;
        let recoveredProbe = null;
        let lastOfflineAt = 0;

        const setStatus = (state, detail) => onStatus({ state, detail, active });

        const checkConnectivity = () => {
            if (typeof navigator !== 'undefined' && navigator.onLine === false) return false;
            return true;
        };

        const useOffline = (reason) => {
            if (active === 'offline' || switching) return;
            switching = true;
            if (map.hasLayer(onlineLayer)) map.removeLayer(onlineLayer);
            if (!map.hasLayer(offlineLayer)) offlineLayer.addTo(map);
            active = 'offline';
            lastOfflineAt = Date.now();
            switching = false;
            setStatus('offline', reason || 'Menggunakan tile lokal.');
        };

        const useOnline = (reason) => {
            if (active === 'online' || switching) return;
            switching = true;
            if (map.hasLayer(offlineLayer)) map.removeLayer(offlineLayer);
            if (!map.hasLayer(onlineLayer)) onlineLayer.addTo(map);
            active = 'online';
            onlineErrorCount = 0;
            switching = false;
            setStatus('online', reason || 'Menggunakan OpenStreetMap.');
        };

        onlineLayer.on('loading', () => {
            if (active === 'online') setStatus('loading', 'Memuat peta daring...');
        });
        onlineLayer.on('load', () => {
            if (active === 'online') {
                onlineErrorCount = 0;
                setStatus('online', 'Peta daring aktif (OpenStreetMap).');
            }
        });
        onlineLayer.on('tileerror', (event) => {
            if (active !== 'online' || switching) return;
            onlineErrorCount += 1;
            const status = event?.tile?.status;
            const offline = !checkConnectivity() || (status >= 500) || status === 0;
            // Fallback lebih cepat saat offline nyata/error server; tetap hindari
            // pergantian berulang karena satu tile yang gagal.
            if (offline || onlineErrorCount >= 2) {
                useOffline(offline
                    ? 'Koneksi/tile daring tidak tersedia, beralih ke peta lokal.'
                    : 'Tile daring gagal dimuat, beralih ke peta lokal.');
            } else {
                setStatus('loading', 'Mencoba memuat tile daring...');
            }
        });

        offlineLayer.on('loading', () => {
            if (active === 'offline') setStatus('loading', 'Memuat peta lokal...');
        });
        offlineLayer.on('load', () => {
            if (active === 'offline') {
                offlineErrorCount = 0;
                setStatus('offline', 'Peta lokal aktif (cadangan luring).');
            }
        });
        offlineLayer.on('tileerror', () => {
            if (active !== 'offline' || switching) return;
            offlineErrorCount += 1;
            if (offlineErrorCount >= 2) {
                setStatus('error', 'Tile lokal tidak tersedia. Sediakan tile di /maps/{z}/{x}/{y}.png.');
            }
        });

        // Mulai dengan mode online (online-first).
        setStatus('loading', 'Memuat peta daring...');
        onlineLayer.addTo(map);

        const tryRecoverOnline = () => {
            if (active === 'online' || switching) return;
            if (Date.now() - lastOfflineAt < 15000) {
                // Beri jeda sebelum mencoba lagi agar tidak terjadi flip-flop layer.
                setStatus('offline', 'Koneksi kembali; menunggu sebelum mencoba peta daring.');
                window.clearTimeout(recoveredProbe);
                recoveredProbe = window.setTimeout(tryRecoverOnline, 15000 - (Date.now() - lastOfflineAt));
                return;
            }
            // Coba aktifkan kembali OSM secara terkendali; jika gagal tileerror akan fallback lagi.
            onlineErrorCount = 0;
            setStatus('loading', 'Koneksi terdeteksi, mencoba kembali ke peta daring...');
            useOnline('Mencoba kembali ke OpenStreetMap.');
        };

        window.addEventListener('online', tryRecoverOnline);

        return {
            getActive: () => active,
            destroy() {
                window.removeEventListener('online', tryRecoverOnline);
                if (recoveredProbe) window.clearTimeout(recoveredProbe);
                if (map.hasLayer(onlineLayer)) map.removeLayer(onlineLayer);
                if (map.hasLayer(offlineLayer)) map.removeLayer(offlineLayer);
            },
        };
    },
};

/**
 * State dan perilaku modal konfirmasi hapus / hapus paksa.
 * Dipakai oleh komponen Blade <x-admin.delete-modal>.
 */
Alpine.data('adminDeleteModal', (config) => ({
    config,
    open: false,
    mode: 'normal',
    busy: false,
    loadingImpact: false,
    impact: null,
    impactError: '',
    acknowledged: false,
    deleteUrl: '',
    forceDeleteUrl: '',
    impactUrl: '',
    target: { name: '', badge: '', fields: [] },
    lastFocused: null,

    init() {
        this.$watch('open', (value) => {
            document.body.classList.toggle('overflow-hidden', value);

            if (!value) {
                this.$nextTick(() => this.lastFocused?.focus?.());
            }
        });
    },

    show(detail = {}) {
        this.deleteUrl = detail.deleteUrl ?? '';
        this.forceDeleteUrl = detail.forceDeleteUrl ?? '';
        this.impactUrl = detail.impactUrl ?? '';
        this.target = detail.target ?? { name: '', badge: '', fields: [] };
        this.target.fields = this.target.fields ?? [];

        this.mode = 'normal';
        this.busy = false;
        this.loadingImpact = false;
        this.impact = null;
        this.impactError = '';
        this.acknowledged = false;
        this.lastFocused = document.activeElement;

        this.open = true;
        this.$nextTick(() => this.$refs.dialog?.focus());
    },

    close() {
        if (this.busy) {
            return;
        }

        this.open = false;
    },

    showForce() {
        this.mode = 'force';
        this.acknowledged = false;
        this.loadImpact();

        this.$nextTick(() => this.$refs.dialog?.focus());
    },

    async loadImpact() {
        if (!this.impactUrl) {
            return;
        }

        this.loadingImpact = true;
        this.impactError = '';
        this.impact = null;

        try {
            const response = await fetch(this.impactUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (!data || typeof data.impact !== 'object' || data.impact === null) {
                throw new Error('Payload dampak tidak valid.');
            }

            this.impact = data.impact;
        } catch (error) {
            this.impactError = 'Rincian dampak gagal dimuat. Periksa koneksi Anda, lalu coba lagi sebelum melanjutkan.';
        } finally {
            this.loadingImpact = false;
        }
    },

    onSubmit(event) {
        if (this.busy) {
            event.preventDefault();
            return;
        }

        if (
            this.mode === 'force' &&
            (!this.acknowledged || this.loadingImpact || this.impactError || !this.impact)
        ) {
            event.preventDefault();
            return;
        }

        this.busy = true;
    },

    focusableElements() {
        const dialog = this.$refs.dialog;

        if (!dialog) {
            return [];
        }

        return Array.from(
            dialog.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
            )
        ).filter((element) => element.offsetParent !== null && element.getAttribute('aria-hidden') !== 'true');
    },

    trapTab(event) {
        const focusable = this.focusableElements();

        if (focusable.length === 0) {
            event.preventDefault();
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (!focusable.includes(document.activeElement)) {
            event.preventDefault();
            (event.shiftKey ? last : first).focus();
            return;
        }

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
            return;
        }

        if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    },
}));

/**
 * State dan perilaku pemilih lokasi rumah pada peta Leaflet.
 * Dipakai oleh komponen Blade <x-location-picker>.
 *
 * Koordinat hanya dikirim ke endpoint reverse geocoding milik aplikasi
 * (opsional, bila tersedia). Tile peta: online-first OSM, fallback tile lokal.
 * Permintaan lokasi perangkat hanya terjadi setelah tombol ditekan.
 */
Alpine.data('locationPicker', () => ({
    map: null,
    marker: null,
    tileController: null,
    editable: false,
    lat: null,
    lng: null,
    addressId: 'alamat',
    reverseUrl: '',
    loadingGeo: false,
    loadingAddress: false,
    status: '',
    error: '',
    mapStatus: 'loading',
    mapStatusDetail: 'Memuat peta...',
    coordLabel: '',
    reverseTimer: null,
    reverseRequestId: 0,

    init() {
        const element = this.$root;

        this.editable = element.dataset.editable === '1';
        this.addressId = element.dataset.addressId || 'alamat';
        this.reverseUrl = element.dataset.reverseUrl || '';

        const lat = Number.parseFloat(element.dataset.lat);
        const lng = Number.parseFloat(element.dataset.lng);
        const hasPoint = Number.isFinite(lat) && Number.isFinite(lng);

        this.coordLabel = hasPoint
            ? this.formatCoordinate(lat, lng)
            : (this.editable ? 'Belum ada titik lokasi dipilih.' : 'Lokasi rumah belum diatur.');

        if (!window.L || !window.AppMap) {
            this.error = 'Peta tidak dapat dimuat. Pastikan aset aplikasi sudah dimuat dengan benar.';
            this.mapStatus = 'error';
            this.mapStatusDetail = 'Leaflet tidak tersedia.';
            return;
        }

        // Tanpa titik tersimpan, peta diarahkan ke Indonesia agar pengguna
        // dapat mencari lokasinya sendiri.
        const start = hasPoint ? [lat, lng] : [-2.5489, 118.0149];

        this.map = window.L.map(this.$refs.map, {
            center: start,
            zoom: hasPoint ? 16 : 5,
            zoomControl: false,
            dragging: this.editable,
            scrollWheelZoom: this.editable,
            doubleClickZoom: this.editable,
            boxZoom: this.editable,
            keyboard: this.editable,
            tap: this.editable,
        });

        window.L.control.zoom({ position: 'bottomright' }).addTo(this.map);

        this.tileController = window.AppMap.attachTileFallback(this.map, {
            onStatus: ({ state, detail }) => {
                this.mapStatus = state;
                this.mapStatusDetail = detail;
                if (state === 'error') {
                    this.error = detail;
                } else if (state === 'offline') {
                    // jangan timpa error validasi/geocode; tampilkan info via status detail saja
                }
            },
        });

        if (hasPoint) {
            this.renderMarker(lat, lng);
            this.coordLabel = this.formatCoordinate(lat, lng);
        }

        if (this.editable) {
            this.map.on('click', (event) => {
                this.setPoint(event.latlng.lat, event.latlng.lng);
            });
        }

        // Peta berada di dalam kartu yang baru selesai dirender, sehingga
        // ukurannya perlu disegarkan agar tidak terpotong.
        window.setTimeout(() => this.map?.invalidateSize(), 250);
    },

    /**
     * Memformat koordinat dengan presisi 7 angka di belakang koma.
     */
    formatCoordinate(lat, lng) {
        return `Lintang: ${Number(lat).toFixed(7)}, Bujur: ${Number(lng).toFixed(7)}`;
    },

    /**
     * Menyimpan koordinat ke state, label, dan input tersembunyi.
     */
    setCoordinates(lat, lng) {
        const latitude = Number(lat);
        const longitude = Number(lng);

        this.lat = latitude;
        this.lng = longitude;
        this.coordLabel = this.formatCoordinate(latitude, longitude);

        if (this.$refs.latitudeInput) {
            this.$refs.latitudeInput.value = latitude.toFixed(7);
        }

        if (this.$refs.longitudeInput) {
            this.$refs.longitudeInput.value = longitude.toFixed(7);
        }
    },

    /**
     * Membuat atau memindahkan marker pada koordinat tertentu.
     * Marker hanya dapat digeser ketika komponen berada pada mode edit.
     */
    renderMarker(lat, lng) {
        const icon = window.AppMap.createPinIcon({ color: '#EC5928', label: 'Lokasi rumah', pulse: this.editable });

        if (!this.marker) {
            this.marker = window.L.marker([lat, lng], {
                draggable: this.editable,
                keyboard: false,
                icon,
            }).addTo(this.map);

            this.marker.on('dragend', () => {
                const point = this.marker.getLatLng();
                this.setPoint(point.lat, point.lng);
            });

            return;
        }

        this.marker.setLatLng([lat, lng]);
        this.marker.setIcon(icon);

        if (this.editable && this.marker.dragging && !this.marker.dragging.enabled()) {
            this.marker.dragging.enable();
        }
    },

    statusLabel() {
        const labels = {
            loading: 'MEMUAT',
            online: 'DARING',
            offline: 'LURING',
            error: 'GALAT',
        };
        return labels[this.mapStatus] || 'MEMUAT';
    },

    /**
     * Menetapkan titik pilihan pengguna lalu memperbarui alamat.
     */
    setPoint(lat, lng, reverse = true) {
        this.setCoordinates(lat, lng);
        this.renderMarker(lat, lng);
        this.status = '';
        this.error = '';

        if (reverse) {
            this.scheduleReverseGeocode(lat, lng);
        }
    },

    /**
     * Menunda reverse geocoding agar tidak membanjiri layanan saat
     * marker digeser berkali-kali.
     */
    scheduleReverseGeocode(lat, lng) {
        if (!this.reverseUrl) {
            return;
        }

        window.clearTimeout(this.reverseTimer);
        this.reverseTimer = window.setTimeout(() => {
            this.reverseGeocode(lat, lng);
        }, 450);
    },

    /**
     * Mengambil alamat dari endpoint reverse geocoding aplikasi.
     * Jika gagal, pengguna tetap dapat mengisi alamat secara manual.
     */
    async reverseGeocode(lat, lng) {
        if (!this.reverseUrl) {
            return;
        }

        const requestId = ++this.reverseRequestId;
        this.loadingAddress = true;

        try {
            const url = new URL(this.reverseUrl, window.location.origin);
            url.searchParams.set('lat', Number(lat).toFixed(7));
            url.searchParams.set('lng', Number(lng).toFixed(7));

            const response = await fetch(url.toString(), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            const payload = await response.json().catch(() => ({}));

            if (requestId !== this.reverseRequestId) {
                return;
            }

            if (!response.ok) {
                this.error = payload.message
                    || 'Alamat untuk titik ini belum tersedia. Silakan isi alamat secara manual.';

                return;
            }

            const address = typeof payload.address === 'string' ? payload.address.trim() : '';

            if (address === '') {
                this.error = 'Alamat untuk titik ini tidak ditemukan. Silakan isi alamat secara manual.';

                return;
            }

            const addressField = document.getElementById(this.addressId);

            if (addressField) {
                addressField.value = address;
            }

            this.status = 'Alamat diperbarui otomatis dari titik peta. Periksa dan koreksi bila perlu.';
        } catch (error) {
            if (requestId !== this.reverseRequestId) {
                return;
            }

            this.error = 'Alamat otomatis tidak dapat diambil. Silakan isi alamat secara manual.';
        } finally {
            if (requestId === this.reverseRequestId) {
                this.loadingAddress = false;
            }
        }
    },

    /**
     * Meminta lokasi perangkat hanya setelah pengguna menekan tombol.
     */
    useCurrentLocation() {
        if (!('geolocation' in navigator)) {
            this.error = 'Perangkat atau browser Anda tidak mendukung fitur lokasi. Silakan pilih titik pada peta.';

            return;
        }

        this.loadingGeo = true;
        this.status = '';
        this.error = '';

        navigator.geolocation.getCurrentPosition(
            (position) => {
                const { latitude, longitude } = position.coords;

                this.loadingGeo = false;
                this.setPoint(latitude, longitude);

                if (this.map) {
                    this.map.setView([latitude, longitude], 16, { animate: true });
                }
            },
            (error) => {
                this.loadingGeo = false;

                if (error.code === error.PERMISSION_DENIED) {
                    this.error = 'Izin lokasi ditolak. Anda tetap dapat memilih titik lokasi secara manual pada peta.';
                } else if (error.code === error.POSITION_UNAVAILABLE) {
                    this.error = 'Lokasi perangkat tidak tersedia saat ini. Silakan pilih titik secara manual pada peta.';
                } else if (error.code === error.TIMEOUT) {
                    this.error = 'Pengambilan lokasi terlalu lama. Silakan coba lagi atau pilih titik secara manual pada peta.';
                } else {
                    this.error = 'Lokasi tidak berhasil diambil. Silakan pilih titik secara manual pada peta.';
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 12000,
                maximumAge: 0,
            }
        );
    },
}));

window.Alpine = Alpine;

Alpine.start();
