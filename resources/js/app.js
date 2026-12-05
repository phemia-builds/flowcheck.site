import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

/**
 * Notification bell. Polls for new notifications every 30 seconds while the
 * page is open and, if the user allows it, shows a desktop alert for each new one.
 */
Alpine.data('notificationBell', (config) => ({
    open: false,
    count: config.count,
    items: config.items,
    seen: new Set(config.items.map((i) => i.id)),
    canDesktop: 'Notification' in window,
    permission: 'Notification' in window ? Notification.permission : 'unsupported',

    init() {
        setInterval(() => this.refresh(), 30000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) this.refresh(); });
    },

    async refresh() {
        try {
            const res = await fetch(config.feed, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const data = await res.json();
            const fresh = data.items.filter((i) => !this.seen.has(i.id));
            this.count = data.count;
            this.items = data.items;
            fresh.forEach((i) => { this.seen.add(i.id); this.desktopAlert(i); });
        } catch (e) { /* offline or signed out: try again next time */ }
    },

    desktopAlert(item) {
        if (this.permission !== 'granted') return;
        const n = new Notification(document.title.split('—')[0].trim() || 'Notification', { body: item.message, tag: item.id });
        n.onclick = () => { window.focus(); if (item.url) window.location.href = item.url; };
    },

    async enableDesktop() {
        if (!this.canDesktop) return;
        this.permission = await Notification.requestPermission();
        if (this.permission === 'granted') {
            new Notification('Desktop alerts are on', { body: 'You will see new notifications here while the app is open in a tab.' });
        }
    },

    markRead(item) {
        const token = document.querySelector('meta[name=csrf-token]')?.content;
        navigator.sendBeacon?.(`${config.readBase}/${item.id}/read`, new Blob([`_token=${encodeURIComponent(token || '')}`], { type: 'application/x-www-form-urlencoded' }));
    },
}));

Alpine.start();
