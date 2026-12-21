/**
 * Photo lightbox. Items are read from the page: every element inside the root with
 * data-lightbox-src is one photo (data-lightbox-caption is optional). The open photo is kept in
 * the address as #photo-N, so it can be shared or reopened.
 */
export default function lightbox() {
    return {
        open: false,
        index: 0,
        items: [],
        opener: null,
        touchX: null,

        init() {
            this.items = Array.from(this.$root.querySelectorAll('[data-lightbox-src]')).map((el) => ({
                src: el.dataset.lightboxSrc,
                caption: el.dataset.lightboxCaption ?? '',
            }));

            const linked = /^#photo-(\d+)$/.exec(window.location.hash);
            const index = linked ? Number(linked[1]) - 1 : -1;

            if (index >= 0 && index < this.items.length) {
                this.show(index);
            }
        },

        show(index, event = null) {
            this.index = index;
            this.opener = event?.currentTarget ?? document.activeElement;
            this.open = true;
            document.body.classList.add('overflow-hidden');
            this.sync();
        },

        close() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
            window.history.replaceState(null, '', window.location.pathname + window.location.search);
            this.$nextTick(() => this.opener?.focus());
        },

        next() {
            this.index = (this.index + 1) % this.items.length;
            this.sync();
        },

        prev() {
            this.index = (this.index - 1 + this.items.length) % this.items.length;
            this.sync();
        },

        touchStart(event) {
            this.touchX = event.changedTouches[0].clientX;
        },

        touchEnd(event) {
            if (this.touchX === null) {
                return;
            }

            const moved = event.changedTouches[0].clientX - this.touchX;
            this.touchX = null;

            if (Math.abs(moved) > 50) {
                moved < 0 ? this.next() : this.prev();
            }
        },

        /** Record the open photo in the address and fetch its neighbours ahead of time. */
        sync() {
            window.history.replaceState(null, '', `#photo-${this.index + 1}`);

            for (const step of [1, -1]) {
                const neighbour = this.items[(this.index + step + this.items.length) % this.items.length];

                if (neighbour) {
                    new Image().src = neighbour.src;
                }
            }
        },

        get current() {
            return this.items[this.index] ?? { src: '', caption: '' };
        },
    };
}
