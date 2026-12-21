/** Donation form: amount chips, minimum check, payment method, screenshot preview, submit lock. */
export default function donationForm({ minimum = 500, maxFileMb = 5, amount = '', method = 'upi' } = {}) {
    return {
        amount,
        method,
        minimum,
        maxFileBytes: maxFileMb * 1024 * 1024,
        previewUrl: null,
        fileError: '',
        submitting: false,

        get belowMinimum() {
            return this.amount !== '' && Number(this.amount) < this.minimum;
        },

        setAmount(value) {
            this.amount = String(value);
        },

        /** The UPI app link, with the amount once one that can be paid has been entered. */
        upiHref(base) {
            const amount = Number(this.amount);

            return this.amount !== '' && amount >= this.minimum ? `${base}&am=${amount.toFixed(2)}` : base;
        },

        chooseMethod(value) {
            this.method = value;
        },

        pickScreenshot(event) {
            const file = event.target.files?.[0];
            this.fileError = '';
            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
                this.previewUrl = null;
            }
            if (!file) {
                return;
            }
            if (file.size > this.maxFileBytes) {
                this.fileError = `The file is larger than ${maxFileMb} MB.`;
                event.target.value = '';
                return;
            }
            if (file.type.startsWith('image/')) {
                this.previewUrl = URL.createObjectURL(file);
            }
        },

        submit(event) {
            if (this.submitting || this.belowMinimum) {
                event.preventDefault();
                return;
            }
            this.submitting = true;
        },
    };
}
