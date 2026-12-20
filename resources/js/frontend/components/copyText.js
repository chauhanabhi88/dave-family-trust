/** Copy a value to the clipboard, with a select-and-copy fallback and an aria-live "Copied". */
export default function copyText(value = '') {
    return {
        value,
        copied: false,
        timer: null,

        async copy() {
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(this.value);
                } else {
                    this.fallback();
                }
                this.copied = true;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => (this.copied = false), 2000);
            } catch (e) {
                this.fallback();
            }
        },

        fallback() {
            const area = document.createElement('textarea');
            area.value = this.value;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            try {
                document.execCommand('copy');
                this.copied = true;
                this.timer = setTimeout(() => (this.copied = false), 2000);
            } finally {
                document.body.removeChild(area);
            }
        },
    };
}
