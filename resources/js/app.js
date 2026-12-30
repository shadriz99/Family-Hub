import './bootstrap';
import { moneyInput } from './money-input';

const LIGHT_THEME_COLOR = '#28543e';
const DARK_THEME_COLOR = '#1f2c25';

function syncThemeColorMeta(isDark) {
    if (typeof document === 'undefined') return;
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) {
        meta.setAttribute('content', isDark ? DARK_THEME_COLOR : LIGHT_THEME_COLOR);
    }
}

// Dark mode management (system preference + localStorage override)
function initTheme() {
    const stored = typeof localStorage !== 'undefined' ? localStorage.getItem('theme') : null;
    const isDark = stored === 'dark' || (!stored && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    if (isDark) {
        document.documentElement.classList.add('dark');
        document.documentElement.setAttribute('data-theme', 'dark');
    } else {
        document.documentElement.classList.remove('dark');
        document.documentElement.setAttribute('data-theme', 'light');
    }
    syncThemeColorMeta(isDark);
}

window.toggleDarkMode = function () {
    const isDark = document.documentElement.classList.contains('dark');
    if (isDark) {
        document.documentElement.classList.remove('dark');
        document.documentElement.setAttribute('data-theme', 'light');
        if (typeof localStorage !== 'undefined') localStorage.setItem('theme', 'light');
        syncThemeColorMeta(false);
    } else {
        document.documentElement.classList.add('dark');
        document.documentElement.setAttribute('data-theme', 'dark');
        if (typeof localStorage !== 'undefined') localStorage.setItem('theme', 'dark');
        syncThemeColorMeta(true);
    }
};

initTheme();

// Re-sync theme & close open dialogs after Livewire SPA navigation
if (typeof document !== 'undefined') {
    document.addEventListener('livewire:navigated', () => {
        initTheme();
        ['quick-add-sheet', 'more-sheet'].forEach((id) => {
            const dlg = document.getElementById(id);
            if (dlg && typeof dlg.close === 'function' && dlg.open) {
                dlg.close();
            }
        });
    });
}

// Track deferred install prompt & waiting service worker globally
let deferredInstallPrompt = null;
let waitingServiceWorker = null;

function isStandaloneDisplayMode() {
    if (typeof window === 'undefined') return false;
    return window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true
        || document.referrer.startsWith('android-app://');
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('moneyInput', moneyInput);

    window.Alpine.store('theme', {
        dark: document.documentElement.classList.contains('dark'),
        toggle() {
            window.toggleDarkMode();
            this.dark = document.documentElement.classList.contains('dark');
        },
    });

    window.Alpine.store('network', {
        isOffline: typeof navigator !== 'undefined' ? !navigator.onLine : false,
        needsReconnectRefresh: false,
        init() {
            if (typeof window !== 'undefined') {
                window.addEventListener('online', () => {
                    const wasOffline = this.isOffline;
                    this.isOffline = false;
                    if (wasOffline) {
                        this.needsReconnectRefresh = true;
                    }
                });
                window.addEventListener('offline', () => {
                    this.isOffline = true;
                });
            }
        },
        refreshNow() {
            window.location.reload();
        },
    });

    window.Alpine.store('pwa', {
        canInstall: deferredInstallPrompt !== null,
        isInstalled: isStandaloneDisplayMode(),
        updateAvailable: waitingServiceWorker !== null,
        async install() {
            if (!deferredInstallPrompt) return;
            deferredInstallPrompt.prompt();
            const { outcome } = await deferredInstallPrompt.userChoice;
            if (outcome === 'accepted') {
                this.canInstall = false;
                this.isInstalled = true;
            }
            deferredInstallPrompt = null;
        },
        applyUpdate() {
            if (waitingServiceWorker) {
                waitingServiceWorker.postMessage({ type: 'SKIP_WAITING' });
            } else {
                window.location.reload();
            }
        },
        dismissUpdate() {
            this.updateAvailable = false;
        },
    });
});

if (typeof window !== 'undefined') {
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredInstallPrompt = e;
        if (window.Alpine?.store('pwa')) {
            window.Alpine.store('pwa').canInstall = true;
        }
    });

    window.addEventListener('appinstalled', () => {
        deferredInstallPrompt = null;
        if (window.Alpine?.store('pwa')) {
            window.Alpine.store('pwa').canInstall = false;
            window.Alpine.store('pwa').isInstalled = true;
        }
    });
}

// Universal Clipboard Copy with HTTP / non-secure context fallback
window.copyToClipboard = async function (text) {
    if (typeof navigator !== 'undefined' && navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch (_) {
            // Fall through to legacy command
        }
    }

    try {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.left = '-9999px';
        textarea.style.top = '0';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();
        const success = document.execCommand('copy');
        document.body.removeChild(textarea);
        return Boolean(success);
    } catch (_) {
        return false;
    }
};

// Web Push Subscription Helper (VAPID / PushManager)
function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

window.fhPush = {
    isSupported() {
        return typeof window !== 'undefined'
            && 'serviceWorker' in navigator
            && 'PushManager' in window
            && 'Notification' in window;
    },
    async getStatus() {
        if (!this.isSupported()) {
            return { supported: false, subscribed: false, permission: 'unsupported' };
        }
        const reg = await navigator.serviceWorker.ready;
        const sub = await reg.pushManager.getSubscription();
        return {
            supported: true,
            subscribed: Boolean(sub),
            permission: Notification.permission,
        };
    },
    async subscribe(vapidPublicKey) {
        if (!this.isSupported()) {
            throw new Error('Browser ini tidak mendukung Web Push.');
        }
        if (!vapidPublicKey) {
            throw new Error('Kunci VAPID server belum dikonfigurasi.');
        }
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            throw new Error('Izin notifikasi tidak diberikan.');
        }
        const reg = await navigator.serviceWorker.ready;
        const existing = await reg.pushManager.getSubscription();
        const subscription = existing || await reg.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
        });

        const payload = subscription.toJSON();
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/push-subscriptions', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({
                endpoint: payload.endpoint,
                keys: payload.keys,
                contentEncoding: (PushManager.supportedContentEncodings || ['aesgcm'])[0],
            }),
        });

        if (!res.ok) {
            throw new Error('Gagal menyimpan langganan push ke server.');
        }

        return res.json();
    },
    async unsubscribe() {
        if (!this.isSupported()) {
            return { ok: true, count: 0 };
        }
        const reg = await navigator.serviceWorker.ready;
        const subscription = await reg.pushManager.getSubscription();
        if (!subscription) {
            return { ok: true, count: 0 };
        }
        const endpoint = subscription.endpoint;
        await subscription.unsubscribe();

        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/push-subscriptions', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ endpoint }),
        });

        return res.ok ? res.json() : { ok: true };
    },
};

// PWA Service Worker Registration, Controlled Update & Auth Cache Purge
window.clearPwaCache = function () {
    if (typeof navigator !== 'undefined' && 'serviceWorker' in navigator && navigator.serviceWorker.controller) {
        navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_CACHE' });
    }
};

if (typeof window !== 'undefined' && 'serviceWorker' in navigator) {
    let refreshingOnSwChange = false;
    navigator.serviceWorker.addEventListener('controllerchange', () => {
        if (refreshingOnSwChange) return;
        refreshingOnSwChange = true;
        window.location.reload();
    });

    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' }).then((reg) => {
            if (reg.waiting && navigator.serviceWorker.controller) {
                waitingServiceWorker = reg.waiting;
                if (window.Alpine?.store('pwa')) {
                    window.Alpine.store('pwa').updateAvailable = true;
                }
            }

            reg.addEventListener('updatefound', () => {
                const installing = reg.installing;
                if (installing) {
                    installing.addEventListener('statechange', () => {
                        if (installing.state === 'installed' && navigator.serviceWorker.controller) {
                            waitingServiceWorker = installing;
                            if (window.Alpine?.store('pwa')) {
                                window.Alpine.store('pwa').updateAvailable = true;
                            }
                            window.dispatchEvent(new CustomEvent('pwa:update-available'));
                        }
                    });
                }
            });
        }).catch((err) => {
            console.warn('SW registration skipped:', err);
        });
    });

    document.addEventListener('submit', (e) => {
        if (e.target && e.target.action && e.target.action.includes('/logout')) {
            window.clearPwaCache();
        }
    });
}
