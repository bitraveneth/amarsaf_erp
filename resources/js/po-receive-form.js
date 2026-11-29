export function registerPoReceiveForm(Alpine) {
    Alpine.data('poReceiveForm', (config = {}) => ({
        warehouseId: config.warehouseId || '',
        locations: config.locations || [],
        receivedAt: config.receivedAt || '',
        fieldClass: config.fieldClass || '',
        picker: null,

        init() {
            this.$nextTick(() => {
                this.mountPicker();
                this.pruneLocations();
            });
            this.$watch('warehouseId', () => this.pruneLocations());
        },

        mountPicker() {
            if (! window.flatpickr || ! this.$refs.receivedAtInput) {
                return;
            }

            this.picker?.destroy();
            this.picker = window.flatpickr(this.$refs.receivedAtInput, {
                enableTime: true,
                time_24hr: true,
                allowInput: false,
                disableMobile: true,
                dateFormat: 'Y-m-d H:i',
                altInput: true,
                altFormat: 'd M Y · H:i',
                defaultDate: this.receivedAt || null,
                maxDate: new Date(Date.now() + 15 * 60 * 1000),
                onReady: (_dates, _str, instance) => {
                    instance.calendarContainer?.classList.add('po-receive-flatpickr');
                    if (instance.altInput) {
                        instance.altInput.className = `${this.fieldClass} cursor-pointer pl-11 pr-28`;
                        instance.altInput.setAttribute('placeholder', 'Pick date & time');
                        instance.altInput.setAttribute('aria-label', 'Received at');
                    }
                },
                onChange: (_dates, value) => {
                    this.receivedAt = value;
                },
            });
        },

        setReceivedAt(date) {
            this.receivedAt = this.formatStamp(date);
            this.picker?.setDate(date, true);
        },

        useNow() {
            this.setReceivedAt(new Date());
        },

        useMorning() {
            const date = new Date();
            date.setHours(9, 0, 0, 0);
            this.setReceivedAt(date);
        },

        formatStamp(date) {
            const pad = (n) => String(n).padStart(2, '0');

            return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}`;
        },

        locationsForWarehouse() {
            if (! this.warehouseId) {
                return this.locations;
            }

            return this.locations.filter((row) => String(row.warehouse_id) === String(this.warehouseId));
        },

        pruneLocations() {
            this.$root.querySelectorAll('select[data-location-select]').forEach((select) => {
                const allowed = new Set(this.locationsForWarehouse().map((row) => String(row.id)));
                if (select.value && ! allowed.has(select.value)) {
                    select.value = '';
                }

                Array.from(select.options).forEach((option) => {
                    if (! option.value) {
                        return;
                    }

                    option.hidden = this.warehouseId !== '' && ! allowed.has(option.value);
                    option.disabled = option.hidden;
                });
            });
        },
    }));
}
