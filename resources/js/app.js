import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

Alpine.plugin(collapse);

// Theme is set before the stylesheet loads to avoid flashing the wrong palette.
const themeToggle = document.querySelector('.theme-toggle');
if (themeToggle) {
    const syncThemeToggle = () => {
        const dark = document.documentElement.dataset.theme === 'dark';
        themeToggle.setAttribute('aria-pressed', String(dark));
        themeToggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    };
    syncThemeToggle();
    themeToggle.addEventListener('click', () => {
        const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = next;
        try { localStorage.setItem('kx-theme', next); } catch (_) { /* The toggle still works without storage. */ }
        syncThemeToggle();
    });
}

// Keep a no-JavaScript link available; hide it until needed when JS is running.
const backToTop = document.querySelector('.back-to-top');
if (backToTop) {
    const updateBackToTop = () => { backToTop.hidden = window.scrollY < 400; };
    updateBackToTop();
    window.addEventListener('scroll', updateBackToTop, { passive: true });
}

// Reveal content as it enters the viewport, without hiding it when JS or motion is unavailable.
if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const sections = document.querySelectorAll('main > section:not(.front-wrap)');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.05 });
    sections.forEach((section) => { section.classList.add('motion-reveal'); observer.observe(section); });
}

// Readers can pause rotation; hovering, keyboard focus, background tabs and reduced motion stop it too.
Alpine.data('heroSlider', (count) => ({
    slide: 0,
    playing: false,
    hovering: false,
    focused: false,
    timer: null,
    motionQuery: null,
    motionHandler: null,
    init() {
        this.motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
        this.playing = !this.motionQuery.matches;
        this.motionHandler = (event) => { if (event.matches) this.playing = false; };
        this.motionQuery.addEventListener?.('change', this.motionHandler);
        this.timer = window.setInterval(() => {
            if (this.playing && !this.motionQuery.matches && !this.hovering && !this.focused && !document.hidden) this.next();
        }, 6000);
    },
    destroy() {
        window.clearInterval(this.timer);
        this.motionQuery?.removeEventListener?.('change', this.motionHandler);
    },
    next() { this.slide = (this.slide + 1) % count; },
    previous() { this.slide = (this.slide + count - 1) % count; },
    select(index) { this.slide = index; },
}));

/** Live market ticker: hydrates from server data, refreshes quietly every 2 minutes. */
Alpine.data('ticker', (initial) => ({
    state: initial, // {assets, updated_at, stale} | null
    loading: false,
    init() { setInterval(() => this.refresh(), 120000); },
    async refresh() {
        this.loading = true;
        try {
            const r = await fetch('/api/market', { headers: { Accept: 'application/json' } });
            if (r.ok) { const d = await r.json(); this.state = d.data; }
        } catch (e) { /* keep last state */ }
        this.loading = false;
    },
    price(p, currency) {
        // Mirrors MarketData::formatPrice().
        const ngn = currency === 'NGN';
        const d = ngn ? (p >= 10000 ? 0 : 2) : (p >= 100 ? 0 : (p >= 1.1 ? 2 : 4));
        return (ngn ? '₦' : '$') + p.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
    },
    pct(c) { return c == null ? '—' : (c >= 0 ? '+' : '') + c.toFixed(2) + '%'; },
    updated() {
        if (!this.state) return '';
        return new Date(this.state.updated_at * 1000).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', timeZone: 'UTC' }) + ' UTC';
    },
}));

/** POSTs JSON with the CSRF token. */
const post = (url, body = {}) => fetch(url, {
    method: 'POST',
    keepalive: true,
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
    body: JSON.stringify(body),
});

/** Reports a share or read on the current article. Failures are silent: analytics never gets in the reader's way. */
const track = (type, extra = {}) => {
    const id = document.querySelector('[data-article-id]')?.dataset.articleId;
    if (id) post('/api/track', { type, article_id: Number(id), ...extra }).catch(() => {});
};

document.addEventListener('click', (e) => {
    const link = e.target.closest('[data-share]');
    if (link) track('share', { channel: link.dataset.share });
});

/** Reading progress bar for articles. A "read" needs 10 seconds on the page and a scroll to the end. */
Alpine.data('readingProgress', () => ({
    pct: 0,
    read: false,
    init() {
        const el = document.getElementById('article-body');
        const opened = Date.now();
        const calc = (e) => {
            if (!el) return;
            const r = el.getBoundingClientRect();
            const total = r.height - window.innerHeight * 0.6;
            this.pct = Math.min(100, Math.max(0, (-r.top / total) * 100));
            if (e && !this.read && this.pct >= 90 && Date.now() - opened >= 10000) {
                this.read = true;
                track('read');
            }
        };
        window.addEventListener('scroll', calc, { passive: true });
        calc();
    },
}));

Alpine.data('likeButton', (liked, count, url) => ({
    liked, count,
    busy: false,
    async toggle() {
        this.busy = true;
        try {
            const r = await post(url);
            if (r.ok) ({ liked: this.liked, count: this.count } = await r.json());
        } catch (e) { /* leave the button as it was */ }
        this.busy = false;
    },
}));

/** Newsletter form with inline feedback (works without JS too). */
Alpine.data('newsletter', (source = 'site') => ({
    email: '', status: 'idle', message: '',
    async submit(e) {
        this.status = 'loading';
        try {
            const r = await fetch('/newsletter', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify({ email: this.email, source }),
            });
            const d = await r.json();
            this.status = r.ok ? 'ok' : 'error';
            this.message = d.message || (d.errors ? Object.values(d.errors)[0][0] : 'Something went wrong.');
            if (r.ok) this.email = '';
        } catch (err) { this.status = 'error'; this.message = 'Network error. Please try again.'; }
    },
}));

Alpine.data('copyLink', () => ({
    done: false,
    async copy(url) {
        try { await navigator.clipboard.writeText(url); } catch (e) { /* ignore */ }
        this.done = true; setTimeout(() => (this.done = false), 1800);
    },
}));

window.Alpine = Alpine;
Alpine.start();
