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
            const promptOff = !!document.querySelector('meta[name="pwa-install-prompt"][content="off"]');
            if (!pwaEnabled() || promptOff || window.matchMedia('(display-mode: standalone)').matches) {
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
            // A new version that was already waiting when this page opened.
            this.updateReady = !!this.registration.waiting && !!navigator.serviceWorker.controller;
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
            const waiting = this.registration?.waiting;
            if (!waiting) {
                window.location.reload();
                return;
            }
            // Reload only once the new worker has taken over, or the old one serves the page again.
            navigator.serviceWorker.addEventListener('controllerchange', () => window.location.reload(), { once: true });
            waiting.postMessage({ type: 'SKIP_WAITING' });
        },

        dismiss() {
            this.updateReady = false;
        },
    };
}

/** While offline, the forms in the page body can't be sent: say so instead of failing. */
const guardForms = (offline) => {
    document.querySelectorAll('main form[method="post" i]').forEach((form) => {
        form.querySelector('[data-offline-note]')?.remove();
        form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((button) => {
            if (offline && !button.disabled) {
                button.disabled = true;
                button.dataset.offlineDisabled = '';
            } else if (!offline && 'offlineDisabled' in button.dataset) {
                button.disabled = false;
                delete button.dataset.offlineDisabled;
            }
        });
        if (offline) {
            const note = document.createElement('p');
            note.dataset.offlineNote = '';
            note.setAttribute('role', 'status');
            note.className = 'mt-3 text-sm font-semibold text-accent';
            note.textContent = 'You are offline. Connect to send this form.';
            form.append(note);
        }
    });
};

/** The "You are offline" pill. */
export function offlineGuard() {
    return {
        offline: !navigator.onLine,

        init() {
            const change = (offline) => {
                this.offline = offline;
                if (pwaEnabled()) {
                    guardForms(offline);
                }
            };
            window.addEventListener('online', () => change(false));
            window.addEventListener('offline', () => change(true));
            // The page may itself have been opened from the cache.
            if (!navigator.onLine) {
                change(true);
            }
        },
    };
}
