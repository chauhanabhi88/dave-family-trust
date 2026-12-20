/**
 * Home slider. Autoplay is off for visitors who prefer reduced motion, and it pauses on
 * hover and keyboard focus so it never moves under someone reading it.
 */
export default function slider({ count = 0, interval = 6000 } = {}) {
    return {
        count,
        current: 0,
        paused: false,
        timer: null,
        reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,

        init() {
            if (this.count > 1 && !this.reduced) {
                this.timer = setInterval(() => {
                    if (!this.paused && document.visibilityState === 'visible') {
                        this.next();
                    }
                }, interval);
            }
        },

        destroy() {
            clearInterval(this.timer);
        },

        next() {
            this.current = (this.current + 1) % this.count;
        },

        prev() {
            this.current = (this.current - 1 + this.count) % this.count;
        },

        goTo(index) {
            this.current = index;
        },
    };
}
