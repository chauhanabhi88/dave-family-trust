/**
 * Photo lightbox. Items are read from the page: every element inside the root with
 * data-lightbox-src is one photo (data-lightbox-caption is optional).
 */
export default function lightbox() {
    return {
        open: false,
        index: 0,
        items: [],
        opener: null,

        init() {
            this.items = Array.from(this.$root.querySelectorAll('[data-lightbox-src]')).map((el) => ({
                src: el.dataset.lightboxSrc,
                caption: el.dataset.lightboxCaption ?? '',
            }));
        },

        show(index, event = null) {
            this.index = index;
            this.opener = event?.currentTarget ?? document.activeElement;
            this.open = true;
            document.body.classList.add('overflow-hidden');
        },

        close() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
            this.$nextTick(() => this.opener?.focus());
        },

        next() {
            this.index = (this.index + 1) % this.items.length;
        },

        prev() {
            this.index = (this.index - 1 + this.items.length) % this.items.length;
        },

        get current() {
            return this.items[this.index] ?? { src: '', caption: '' };
        },
    };
}
