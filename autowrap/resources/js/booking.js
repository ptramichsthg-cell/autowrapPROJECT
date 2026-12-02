export default (catalog, days, endpoint) => ({
    catalog, days, serviceId: '', size: '', date: '', time: '', consent: false,
    slots: [], suggestions: [], errors: {}, message: '', loading: false, saving: false, sequence: 0,
    get service() { return this.catalog.find(item => item.id == this.serviceId); },
    get price() {
        const price = this.service?.prices.find(item => item.car_size === this.size);
        return price ? new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR', maximumFractionDigits: 0}).format(price.price) : '';
    },
    async refresh(preferred = '') {
        const sequence = ++this.sequence;
        this.time = '';
        this.slots = [];
        this.suggestions = [];
        this.message = '';
        this.errors = {};
        this.loading = false;
        if (!this.date || !this.price) return;
        this.loading = true;
        try {
            const params = new URLSearchParams({service_id: this.serviceId, car_size: this.size, date: this.date});
            const response = await fetch(endpoint + '?' + params, {headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (sequence !== this.sequence) return;
            this.slots = data.slots;
            this.suggestions = data.suggestions;
            this.time = this.slots.some(slot => slot.time === preferred && slot.available) ? preferred : '';
            if (!this.slots.some(slot => slot.available)) this.message = 'Tidak ada jam kosong pada tanggal ini.';
        } catch {
            if (sequence === this.sequence) this.message = 'Jam belum dapat dimuat. Periksa koneksi dan coba lagi.';
        } finally {
            if (sequence === this.sequence) this.loading = false;
        }
    },
    selectDay(date) {
        this.date = date;
        this.refresh();
    },
    selectSuggestion(slot) {
        this.date = slot.date;
        this.refresh(slot.time);
    },
    async submit(form) {
        if (this.saving || !this.time || !this.consent) return;
        const body = new FormData(form);
        this.saving = true;
        this.message = '';
        this.errors = {};
        try {
            const response = await fetch(form.action, {method: 'POST', body, headers: {Accept: 'application/json'}});
            const data = await response.json();
            if (response.status === 409) {
                const taken = this.time;
                this.slots = this.slots.map(slot => slot.time === taken ? {...slot, available: false} : slot);
                this.time = '';
                this.message = 'Jam ' + taken + ' baru saja diambil pelanggan lain. Pilih jam lain. Isian Anda tetap tersimpan.';
                this.suggestions = data.suggestions;
            } else if (response.status === 422) {
                this.errors = data.errors;
                this.message = Object.values(data.errors)[0][0];
                this.$nextTick(() => form.elements.namedItem(Object.keys(data.errors)[0])?.focus?.());
            } else if (response.ok && data.url) {
                window.location.assign(data.url);
                return;
            } else {
                throw new Error();
            }
        } catch {
            this.message = 'Konfirmasi belum diterima. Periksa koneksi sebelum mencoba kembali.';
        }
        this.saving = false;
    },
});
