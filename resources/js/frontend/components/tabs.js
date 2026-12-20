/** Accessible tabs: arrow keys, Home and End move between tabs. */
export default function tabs({ initial = null } = {}) {
    return {
        active: initial,

        select(id) {
            this.active = id;
        },

        isActive(id) {
            return this.active === id;
        },

        move(event, step) {
            const tabs = Array.from(this.$root.querySelectorAll('[role="tab"]'));
            const index = tabs.indexOf(event.target);
            if (index === -1) {
                return;
            }
            const next = tabs[(index + step + tabs.length) % tabs.length];
            next.focus();
            next.click();
        },

        first(event) {
            const tabs = this.$root.querySelectorAll('[role="tab"]');
            tabs[0]?.focus();
            tabs[0]?.click();
            event.preventDefault();
        },

        last(event) {
            const tabs = this.$root.querySelectorAll('[role="tab"]');
            const last = tabs[tabs.length - 1];
            last?.focus();
            last?.click();
            event.preventDefault();
        },
    };
}
