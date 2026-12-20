/** The home story strips: scroll by one card, buttons follow the scroll position. */
export default function storyStrip() {
    return {
        canPrev: false,
        canNext: false,
        overflows: false,

        init() {
            this.$nextTick(() => this.update());
            window.addEventListener('resize', () => this.update(), { passive: true });
        },

        track() {
            return this.$refs.track;
        },

        update() {
            const el = this.track();
            if (!el) {
                return;
            }
            this.overflows = el.scrollWidth - el.clientWidth > 4;
            this.canPrev = el.scrollLeft > 4;
            this.canNext = el.scrollLeft + el.clientWidth < el.scrollWidth - 4;
        },

        scrollByCard(direction) {
            const el = this.track();
            const card = el?.querySelector('li');
            if (!el || !card) {
                return;
            }
            const gap = parseFloat(getComputedStyle(el).columnGap || '0') || 0;
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            el.scrollBy({ left: direction * (card.getBoundingClientRect().width + gap), behavior: reduced ? 'auto' : 'smooth' });
        },

        key(event) {
            if (event.key === 'ArrowRight') {
                this.scrollByCard(1);
                event.preventDefault();
            } else if (event.key === 'ArrowLeft') {
                this.scrollByCard(-1);
                event.preventDefault();
            }
        },
    };
}
