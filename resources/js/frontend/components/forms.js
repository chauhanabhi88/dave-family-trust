export function passwordToggle() {
    return {
        visible: false,

        toggle() {
            this.visible = !this.visible;
        },

        get type() {
            return this.visible ? 'text' : 'password';
        },
    };
}

/** Shows a thumbnail of the chosen image and refuses files over the size limit. */
export function fileInputPreview({ maxMb = 5 } = {}) {
    return {
        previewUrl: null,
        name: '',
        error: '',

        pick(event) {
            const file = event.target.files?.[0];
            this.error = '';
            this.name = '';
            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
                this.previewUrl = null;
            }
            if (!file) {
                return;
            }
            if (file.size > maxMb * 1024 * 1024) {
                this.error = `The file is larger than ${maxMb} MB.`;
                event.target.value = '';
                return;
            }
            this.name = file.name;
            if (file.type.startsWith('image/')) {
                this.previewUrl = URL.createObjectURL(file);
            }
        },
    };
}

/** A confirm dialog for destructive forms: the form submits only after "Confirm". */
export function confirmDialog() {
    return {
        open: false,
        form: null,

        ask(event) {
            this.form = event.target.closest('form');
            this.open = true;
        },

        confirm() {
            this.open = false;
            this.form?.submit();
        },

        cancel() {
            this.open = false;
        },
    };
}

export function charCounter({ max = 0, text = '' } = {}) {
    return {
        text,
        max,

        get remaining() {
            return this.max - this.text.length;
        },
    };
}

/** Loads the states of a country into a <select> from a JSON endpoint ([{id, name}]). */
export function stateSelect({ url = '', selected = '' } = {}) {
    return {
        states: [],
        selected,
        loading: false,

        async load(countryId) {
            this.states = [];
            if (!countryId || !url) {
                return;
            }
            this.loading = true;
            try {
                const response = await fetch(`${url}?country_id=${encodeURIComponent(countryId)}`, { headers: { Accept: 'application/json' } });
                this.states = response.ok ? await response.json() : [];
            } catch (e) {
                this.states = [];
            } finally {
                this.loading = false;
            }
        },
    };
}
