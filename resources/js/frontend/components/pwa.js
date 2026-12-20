/**
 * PWA host pieces. They do nothing unless the page carries the PWA meta include and the
 * browser supports service workers, so they are safe on every page.
 */
const pwaEnabled = () => 'serviceWorker' in navigator && !!document.querySelector('link[rel="manifest"]');

/** "Install app": hidden until the browser offers it, with an iOS "Add to Home Screen" hint. */
export function pwaInstall() {
    const dismissedKey = 'pwa-install-dismissed';
    const dismissed = () => {
        const at = Number(localStorage.getItem(dismissedKey) || 0);
        return at && Date.now() - at < 30 * 24 * 60 * 60 * 1000;
    };

    return {
        deferred: null,
        canInstall: false,
        iosHint: false,

        init() {
            if (!pwaEnabled() || window.matchMedia('(display-mode: standalone)').matches) {
                return;
            }
            const ios = /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.MSStream;
            if (ios && !dismissed()) {
                this.iosHint = true;
            }
            window.addEventListener('beforeinstallprompt', (event) => {
                event.preventDefault();
                this.deferred = event;
                this.canInstall = !dismissed();
            });
            window.addEventListener('appinstalled', () => {
                this.canInstall = false;
            });
        },

        async install() {
            if (!this.deferred) {
                return;
            }
            this.deferred.prompt();
            await this.deferred.userChoice;
            this.deferred = null;
            this.canInstall = false;
        },

        dismiss() {
            localStorage.setItem(dismissedKey, String(Date.now()));
            this.canInstall = false;
            this.iosHint = false;
        },
    };
}

/** Registers the worker, offers "New version available", and clears page caches after logout. */
export function pwaUpdate({ worker = '/serviceworker.js' } = {}) {
    return {
        updateReady: false,
        registration: null,

        async init() {
            if (!pwaEnabled()) {
                return;
            }
            try {
                this.registration = await navigator.serviceWorker.register(worker, { scope: '/' });
            } catch (e) {
                return;
            }
            if (document.querySelector('meta[name="pwa-clear"]')) {
                navigator.serviceWorker.ready.then((reg) => reg.active?.postMessage({ type: 'CLEAR_PAGES' }));
            }
            this.registration.addEventListener('updatefound', () => {
                const installing = this.registration.installing;
                installing?.addEventListener('statechange', () => {
                    if (installing.state === 'installed' && navigator.serviceWorker.controller) {
                        this.updateReady = true;
                    }
                });
            });
        },

        refresh() {
            this.registration?.waiting?.postMessage({ type: 'SKIP_WAITING' });
            window.location.reload();
        },

        dismiss() {
            this.updateReady = false;
        },
    };
}

/** The "You are offline" pill. */
export function offlineGuard() {
    return {
        offline: !navigator.onLine,

        init() {
            window.addEventListener('online', () => (this.offline = false));
            window.addEventListener('offline', () => (this.offline = true));
        },
    };
}
