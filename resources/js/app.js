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

window.Alpine = Alpine;

Alpine.start();
