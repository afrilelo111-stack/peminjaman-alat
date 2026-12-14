import Alpine from 'alpinejs';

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
 * Koordinat tidak pernah dikirim ke layanan lain selain tile peta
 * (OpenStreetMap) dan endpoint reverse geocoding milik aplikasi.
 * Permintaan lokasi perangkat hanya terjadi setelah tombol ditekan.
 */
Alpine.data('locationPicker', () => ({
    map: null,
    marker: null,
    editable: false,
    lat: null,
    lng: null,
    addressId: 'alamat',
    reverseUrl: '',
    loadingGeo: false,
    loadingAddress: false,
    status: '',
    error: '',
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

        if (!window.L) {
            this.error = 'Peta tidak dapat dimuat. Periksa koneksi internet lalu muat ulang halaman.';

            return;
        }

        // Tanpa titik tersimpan, peta diarahkan ke Indonesia agar pengguna
        // dapat mencari lokasinya sendiri.
        const start = hasPoint ? [lat, lng] : [-2.5489, 118.0149];

        this.map = window.L.map(this.$refs.map, {
            center: start,
            zoom: hasPoint ? 16 : 5,
            zoomControl: this.editable,
            dragging: this.editable,
            scrollWheelZoom: this.editable,
            doubleClickZoom: this.editable,
            boxZoom: this.editable,
            keyboard: this.editable,
        });

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(this.map);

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
        return `Lat: ${Number(lat).toFixed(7)}, Lng: ${Number(lng).toFixed(7)}`;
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
        const icon = window.L.divIcon({
            className: 'location-picker-marker',
            html: '<div style="width:22px;height:22px;border-radius:9999px;background:#EC5928;border:3px solid #1A1D2B;box-shadow:2px 2px 0 #1A1D2B;"></div>',
            iconSize: [22, 22],
            iconAnchor: [11, 11],
        });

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

        if (this.editable && this.marker.dragging && !this.marker.dragging.enabled()) {
            this.marker.dragging.enable();
        }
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
