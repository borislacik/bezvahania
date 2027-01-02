/**
 * Phone admin: installation, notifications and fresh data after coming back (docs/features/mobile-app.md).
 */
const { serviceWorker, scope } = window.mobileApp;
const registration = 'serviceWorker' in navigator ? navigator.serviceWorker.register(serviceWorker, { scope }) : null;
registration?.catch(() => {});

// Chrome offers the installation once, possibly before the dashboard is ready.
let installPrompt = null;
window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installPrompt = event;
    window.dispatchEvent(new CustomEvent('app-installable'));
});

// The app stays open in the background for days: reload it after a while, but never throw away a form being filled in.
const STALE_AFTER = 10 * 60 * 1000;
let hiddenAt = null;
document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        hiddenAt = Date.now();
    } else if (hiddenAt && Date.now() - hiddenAt > STALE_AFTER && !/\/(create|edit|login)$/.test(location.pathname)) {
        location.reload();
    }
});

const decodeKey = (key) =>
    Uint8Array.from(atob(key.replace(/-/g, '+').replace(/_/g, '/')), (character) => character.charCodeAt(0));

document.addEventListener('alpine:init', () => {
    window.Alpine.data('phoneSetup', (publicKey) => ({
        ready: false,
        installed: window.matchMedia('(display-mode: standalone)').matches,
        canInstall: installPrompt !== null,
        state: 'unsupported',
        busy: false,
        failed: false,

        get done() {
            return this.installed && this.state !== 'off';
        },

        async init() {
            window.addEventListener('app-installable', () => (this.canInstall = true));
            window.addEventListener('appinstalled', () => (this.canInstall = false));

            if (registration && publicKey && 'PushManager' in window && 'Notification' in window) {
                try {
                    await this.readState();
                } catch {
                    this.state = 'unsupported';
                }
            }

            this.ready = !this.installed || this.state !== 'unsupported';
        },

        async readState() {
            const subscription = await this.subscription();
            if (Notification.permission === 'denied') {
                this.state = 'denied';
            } else if (subscription) {
                this.state = 'on';
                await this.$wire.subscribe(subscription.toJSON());
            } else {
                this.state = 'off';
            }
        },

        async subscription() {
            return (await registration).pushManager.getSubscription();
        },

        async install() {
            await installPrompt?.prompt();
            installPrompt = null;
            this.canInstall = false;
        },

        async enable() {
            this.busy = true;
            this.failed = false;
            try {
                if ((await Notification.requestPermission()) === 'granted') {
                    await navigator.serviceWorker.ready;
                    await (
                        await registration
                    ).pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: decodeKey(publicKey) });
                }
                await this.readState();
            } catch {
                this.failed = true;
            }
            this.busy = false;
        },

        async disable() {
            const subscription = await this.subscription();
            if (subscription) {
                await this.$wire.unsubscribe(subscription.endpoint);
                await subscription.unsubscribe();
            }
            this.state = 'off';
        },

        async test() {
            await this.$wire.sendTest((await this.subscription()).endpoint);
        },
    }));
});
