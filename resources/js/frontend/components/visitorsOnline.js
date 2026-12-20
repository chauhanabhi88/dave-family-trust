/** Footer pill: server-rendered count, refreshed every 60 s while the tab is visible. */
export default function visitorsOnline({ url = '', count = 0, interval = 60000 } = {}) {
    return {
        count,
        timer: null,

        init() {
            if (!url) {
                return;
            }
            this.timer = setInterval(() => this.refresh(), interval);
        },

        destroy() {
            clearInterval(this.timer);
        },

        async refresh() {
            if (document.visibilityState !== 'visible') {
                return;
            }
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (response.ok) {
                    this.count = (await response.json()).count ?? this.count;
                }
            } catch (e) {
                /* offline: keep the last number */
            }
        },
    };
}
