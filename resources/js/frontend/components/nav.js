const prefersHover = () => window.matchMedia('(hover: hover) and (pointer: fine)').matches;

/**
 * One desktop dropdown. Click/Enter/Space toggles it, hover opens it on a mouse,
 * Esc closes it and returns focus to the trigger, arrow keys move between items.
 */
export function dropdownNav() {
    return {
        open: false,
        closeTimer: null,

        toggle() {
            this.open = !this.open;
        },

        show() {
            clearTimeout(this.closeTimer);
            this.open = true;
        },

        hide() {
            this.open = false;
        },

        hoverIn() {
            if (prefersHover()) {
                this.show();
            }
        },

        hoverOut() {
            if (prefersHover()) {
                this.closeTimer = setTimeout(() => this.hide(), 150);
            }
        },

        escape() {
            if (this.open) {
                this.hide();
                this.$refs.trigger?.focus();
            }
        },

        items() {
            return Array.from(this.$refs.menu?.querySelectorAll('a[href]') ?? []);
        },

        focusItem(step) {
            const items = this.items();
            if (!items.length) {
                return;
            }
            const index = items.indexOf(document.activeElement);
            const next = index === -1 ? (step > 0 ? 0 : items.length - 1) : (index + step + items.length) % items.length;
            items[next].focus();
        },

        arrowDown() {
            this.show();
            this.$nextTick(() => this.focusItem(1));
        },

        arrowUp() {
            this.show();
            this.$nextTick(() => this.focusItem(-1));
        },

        focusOut(event) {
            if (!this.$root.contains(event.relatedTarget)) {
                this.hide();
            }
        },
    };
}

/** The off-canvas mobile menu: scroll lock, Esc to close, focus trap via x-trap. */
export function mobileNav() {
    return {
        open: false,

        toggle() {
            this.open ? this.close() : this.openPanel();
        },

        openPanel() {
            this.open = true;
            document.body.classList.add('overflow-hidden');
        },

        close() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
            this.$nextTick(() => this.$refs.opener?.focus());
        },
    };
}
