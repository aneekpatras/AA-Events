import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';

Alpine.plugin(collapse);
Alpine.plugin(focus);
window.Alpine = Alpine;

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- Alpine: header (sticky + scroll state) and mobile menu ---------- */
Alpine.data('siteHeader', () => ({
    scrolled: false,
    open: false,
    init() {
        const onScroll = () => (this.scrolled = window.scrollY > 40);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        this.$watch('open', (v) => { document.documentElement.classList.toggle('overflow-hidden', v); document.body.classList.toggle('overflow-hidden', v); window.dispatchEvent(new Event(v ? 'lenis:stop' : 'lenis:start')); });
    },
}));

/* ---------- Booking form: live price estimate (display only: the server recalculates everything) ---------- */
Alpine.data('bookingForm', (cfg) => ({
    menu: cfg.menu,           // [{id, name, price}]
    tiers: cfg.tiers,         // [{min_cups, discount_percent}] ascending
    minCups: cfg.minCups,
    qty: { ...(cfg.old || {}) },
    eventType: cfg.eventType || '',
    area: cfg.area || '',
    drinksOpen: !!cfg.openDrinks,
    submitting: false,

    n(id) { return Math.max(0, parseInt(this.qty[id], 10) || 0); },
    inc(id) { this.qty[id] = Math.min(2000, this.n(id) + 1); },
    dec(id) { this.qty[id] = Math.max(0, this.n(id) - 1); },
    clean(id) { this.qty[id] = this.n(id) || ''; },

    get lines() { return this.menu.filter((m) => this.n(m.id) > 0).map((m) => ({ ...m, q: this.n(m.id), total: m.price * this.n(m.id) })); },
    get cups() { return this.lines.reduce((s, l) => s + l.q, 0); },
    get subtotal() { return this.lines.reduce((s, l) => s + l.total, 0); },
    get discountPercent() { return this.tiers.filter((t) => this.cups >= t.min_cups).reduce((p, t) => Math.max(p, t.discount_percent), 0); },
    get discount() { return Math.round((this.subtotal * this.discountPercent) / 100); },
    get total() { return this.subtotal - this.discount; },
    get cupsLeft() { return Math.max(0, this.minCups - this.cups); },
    money(v) { return 'Rs. ' + Number(v).toLocaleString('en-PK'); },

    // Block double submission: first submit goes through, later ones are ignored.
    submit(e) {
        if (this.submitting) return e.preventDefault();
        this.submitting = true;
    },
}));

/* ---------- Gallery: event-type filter + keyboard-accessible lightbox ---------- */
Alpine.data('gallery', (photos, tab = 'photos', videoTypes = []) => ({
    photos,
    tab,
    videoTypes,
    filter: 'all',
    current: null, // index into `photos` of the open image, or null
    opener: null,  // element to return focus to on close
    touchX: null,

    // Photos matching the current filter, in order (the lightbox moves through these).
    get visible() {
        return this.photos.map((p, i) => ({ ...p, i })).filter((p) => this.filter === 'all' || p.type === this.filter);
    },
    get videoCount() {
        return this.videoTypes.filter((t) => this.filter === 'all' || t === this.filter).length;
    },
    setTab(t) {
        this.tab = t;
        this.filter = 'all';
        this.$nextTick(() => window.ScrollTrigger?.refresh?.());
    },
    show(type) {
        this.filter = type;
        this.$nextTick(() => window.ScrollTrigger?.refresh?.());
    },
    open(index, el) {
        this.current = index;
        this.opener = el;
        document.documentElement.classList.add('overflow-hidden');
        window.dispatchEvent(new Event('lenis:stop'));
    },
    close() {
        this.current = null;
        document.documentElement.classList.remove('overflow-hidden');
        window.dispatchEvent(new Event('lenis:start'));
        this.$nextTick(() => this.opener?.focus());
    },
    step(dir) {
        const list = this.visible;
        if (!list.length) return;
        const pos = list.findIndex((p) => p.i === this.current);
        this.current = list[(pos + dir + list.length) % list.length].i;
    },
    swipeStart(e) { this.touchX = e.changedTouches[0].clientX; },
    swipeEnd(e) {
        if (this.touchX === null) return;
        const dx = e.changedTouches[0].clientX - this.touchX;
        if (Math.abs(dx) > 50) this.step(dx < 0 ? 1 : -1);
        this.touchX = null;
    },
    get item() { return this.current === null ? null : this.photos[this.current]; },
    get position() {
        const pos = this.visible.findIndex((p) => p.i === this.current);
        return pos + 1 + ' / ' + this.visible.length;
    },
}));

/* ---------- Gallery videos: file attached only near the screen, muted autoplay only while visible, one unmuted at a time ---------- */
const lowData = () => {
    const c = navigator.connection;
    return !!(c && (c.saveData || /(^|-)(2g|3g)$/.test(c.effectiveType || '')));
};
Alpine.data('videoCard', (src, hasPoster) => ({
    attached: false,
    inView: false,
    userPaused: false,
    ours: false, // true while WE pause it (so it is not counted as the visitor pausing)
    vertical: true, // most of our clips are 9:16; corrected from the real size once the metadata is known
    get boxStyle() {
        // portrait: 9:16, never taller than 80vh, centred. landscape: 16:9 at the full card width.
        return this.vertical ? 'width:min(100%,calc(80vh * 9 / 16));aspect-ratio:9/16' : 'width:100%;aspect-ratio:16/9';
    },
    attach() {
        if (this.attached) return;
        this.attached = true;
        this.$refs.v.src = hasPoster ? src : src + '#t=0.1'; // no poster: the first frame is the cover
    },
    play() {
        this.attach();
        this.$refs.v.play().catch(() => {});
    },
    pause() {
        this.ours = true;
        this.$refs.v.pause();
        setTimeout(() => { this.ours = false; }, 0);
    },
    init() {
        const v = this.$refs.v;
        const noAuto = reduceMotion || lowData();
        // 1) attach the file only when the card is near the screen (and its tab is showing)
        const near = new IntersectionObserver((entries) => {
            if (entries.some((e) => e.isIntersecting) && this.$root.offsetParent !== null) { this.attach(); near.disconnect(); }
        }, { rootMargin: '400px 0px' });
        near.observe(this.$root);
        // 2) autoplay muted while mostly visible, pause when not (skipped for reduced motion / Save-Data / 2g-3g)
        if (!noAuto) {
            new IntersectionObserver((entries) => {
                this.inView = entries.some((e) => e.isIntersecting);
                if (this.inView) { if (!this.userPaused) this.play(); } else { this.userPaused = false; this.pause(); }
            }, { threshold: 0.5 }).observe(this.$root);
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) this.pause(); else if (this.inView && !this.userPaused) this.play();
            });
        }
        const fit = () => { if (v.videoWidth && v.videoHeight) this.vertical = v.videoHeight > v.videoWidth; };
        v.addEventListener('loadedmetadata', fit);
        fit();
        // one video at a time: when another one starts, pause this one
        v.addEventListener('play', () => window.dispatchEvent(new CustomEvent('aa-playing', { detail: v })));
        window.addEventListener('aa-playing', (e) => { if (e.detail !== v && !v.paused) this.pause(); });
        v.addEventListener('pause', () => { if (!this.ours && this.inView) this.userPaused = true; });
        // only one video can have sound at a time
        v.addEventListener('volumechange', () => { if (!v.muted) window.dispatchEvent(new CustomEvent('aa-unmuted', { detail: v })); });
        window.addEventListener('aa-unmuted', (e) => { if (e.detail !== v) v.muted = true; });
    },
}));

/* ---------- Preloader: shown once per visit, fades away fast (plain CSS, no animation library) ---------- */
function runPreloader() {
    const el = document.getElementById('preloader');
    if (!el) return;
    let seen = false;
    try { seen = sessionStorage.getItem('aa_seen') === '1'; sessionStorage.setItem('aa_seen', '1'); } catch (e) {}
    if (reduceMotion || seen) return el.remove();
    const hide = () => {
        if (!el.isConnected) return;
        el.style.transition = 'opacity .35s ease';
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 400);
    };
    // Hide once the page has loaded (at least 450 ms so the cup is seen), and never later than 1.2 s.
    const minShow = new Promise((r) => setTimeout(r, 450));
    const loaded = new Promise((r) => (document.readyState === 'complete' ? r() : window.addEventListener('load', r, { once: true })));
    Promise.race([Promise.all([minShow, loaded]), new Promise((r) => setTimeout(r, 1200))]).then(hide);
}

/* ---------- Hero background video (YouTube). Poster first; the video loads only after the page is idle ---------- */
function loadHeroVideo() {
    const box = document.getElementById('hero-video');
    const id = box?.dataset.videoId;
    if (!box || !/^[\w-]{11}$/.test(id || '')) return;
    if (reduceMotion) return; // reduced motion: poster only
    const c = navigator.connection;
    if (c && (c.saveData || /^(slow-2g|2g|3g)$/.test(c.effectiveType || ''))) return; // slow / data saver: poster only

    let frame = null, playing = false;
    const send = (func, arg = '') => frame?.contentWindow?.postMessage(JSON.stringify({ event: 'command', func, args: arg === '' ? '' : [arg] }), '*');

    const start = () => {
        if (frame) return;
        if (document.hidden) return document.addEventListener('visibilitychange', () => !document.hidden && start(), { once: true });

        const params = new URLSearchParams({
            autoplay: 1, mute: 1, loop: 1, playlist: id, controls: 0, playsinline: 1, rel: 0, modestbranding: 1,
            disablekb: 1, iv_load_policy: 3, fs: 0, cc_load_policy: 0, enablejsapi: 1, origin: location.origin,
        });
        frame = document.createElement('iframe');
        frame.src = `https://www.youtube-nocookie.com/embed/${id}?${params}`;
        frame.allow = 'autoplay; encrypted-media';
        frame.referrerPolicy = 'strict-origin-when-cross-origin';
        frame.title = 'Background video';
        frame.tabIndex = -1;
        frame.setAttribute('aria-hidden', 'true');
        frame.style.pointerEvents = 'none';
        const cover = () => {
            const w = box.clientWidth, h = box.clientHeight;
            if (!w || !h) return;
            const fw = Math.ceil(Math.max(w, h * 16 / 9) * 1.04); // 4% overscan hides any edge or player chrome
            frame.style.width = fw + 'px';
            frame.style.height = Math.ceil(fw * 9 / 16) + 'px';
        };
        cover();
        new ResizeObserver(cover).observe(box);
        box.appendChild(frame);

        // Fade the video in only once YouTube says it is really playing; otherwise the poster simply stays.
        const onMessage = (e) => {
            if (e.source !== frame?.contentWindow) return;
            let d; try { d = JSON.parse(e.data); } catch (err) { return; }
            if (d.event === 'onError') { window.removeEventListener('message', onMessage); frame?.remove(); frame = null; return; } // unavailable or embedding blocked: keep the poster
            const state = d.event === 'onStateChange' ? d.info : d.info?.playerState;
            if (state === 1 && !playing) { playing = true; box.classList.add('is-playing'); send('setPlaybackQuality', 'hd1080'); }
        };
        window.addEventListener('message', onMessage);
        frame.addEventListener('load', () => frame?.contentWindow?.postMessage(JSON.stringify({ event: 'listening', id: 1, channel: 'widget' }), '*'));
        setTimeout(() => { if (!playing) { window.removeEventListener('message', onMessage); frame?.remove(); frame = null; } }, 12000); // blocked or too slow: keep the poster

        // Save battery: pause when scrolled away or the tab is hidden.
        new IntersectionObserver(([en]) => playing && send(en.isIntersecting ? 'playVideo' : 'pauseVideo')).observe(box);
        document.addEventListener('visibilitychange', () => playing && send(document.hidden ? 'pauseVideo' : 'playVideo'));
    };

    // Facade: the poster paints first; the heavy YouTube player is requested only after the page has loaded and the browser is idle,
    // so it never competes with the poster, fonts and CSS. (Slow / data-saver / reduced-motion visitors already returned above.)
    const later = () => ('requestIdleCallback' in window ? requestIdleCallback(start, { timeout: 1500 }) : setTimeout(start, 300));
    document.readyState === 'complete' ? later() : window.addEventListener('load', later, { once: true });
}

/* ---------- Self-hosted hero video: it already autoplays from the HTML; just fade it in once it is really playing ---------- */
function watchHeroFile() {
    const v = document.getElementById('hero-video-file');
    if (!v) return;
    const show = () => v.classList.add('is-playing');
    if (!v.paused && v.readyState >= 3) show();
    v.addEventListener('playing', show, { once: true });
    v.play?.().catch(() => {}); // some phones need an explicit play() even when muted
}

/* ---------- Animations (GSAP, ScrollTrigger, Lenis) load AFTER the page is idle, so the first screen paints fast.
   Visitors with "reduce motion" never download them. ---------- */
function loadMotion() {
    if (reduceMotion) return;
    const go = () => import('./motion.js').then((m) => m.initMotion()).catch(() => {});
    const idle = () => ('requestIdleCallback' in window ? requestIdleCallback(go, { timeout: 2000 }) : setTimeout(go, 600));
    document.readyState === 'complete' ? idle() : window.addEventListener('load', idle, { once: true });
}

/* ---------- Boot ---------- */
document.addEventListener('DOMContentLoaded', () => {
    Alpine.start();
    runPreloader();
    loadHeroVideo();
    watchHeroFile();
    loadMotion();
});

/* ---------- Form input rules (client side). The server rules are the source of truth. ---------- */
(() => {
    const cleaners = {
        name: (v) => v.replace(/[^\p{L}\s.'\-]/gu, ''),
        phone: (v) => (v.trimStart().startsWith('+') ? '+' : '') + v.replace(/\D/g, ''),
        int: (v) => v.replace(/\D/g, '').slice(0, 5),
    };
    const PHONE_OK = /^(03\d{9}|\+?923\d{9})$/;

    // One inline message per field, created on demand and linked with aria-describedby.
    const showError = (el, text) => {
        const id = (el.id || el.name) + '-client-error';
        let p = document.getElementById(id);
        if (!text) {
            if (p) p.remove();
            if (el.hasAttribute('data-client-invalid')) {
                el.removeAttribute('data-client-invalid'); el.removeAttribute('aria-invalid');
                if (el.getAttribute('aria-describedby') === id) el.removeAttribute('aria-describedby');
            }
            return;
        }
        if (!p) {
            p = document.createElement('p');
            p.id = id; p.className = 'mt-1.5 text-sm font-medium text-red-700'; p.setAttribute('role', 'alert');
            el.insertAdjacentElement('afterend', p);
        }
        p.textContent = text;
        el.setAttribute('data-client-invalid', '');
        el.setAttribute('aria-invalid', 'true');
        el.setAttribute('aria-describedby', id);
    };

    const refresh = (el) => {
        if (el.dataset.intMax) {
            const max = parseInt(el.dataset.intMax, 10);
            showError(el, el.value !== '' && Number(el.value) > max ? `Guests can be at most ${max.toLocaleString('en-US')}. For a bigger event, message us on WhatsApp.` : '');
        }
    };

    document.addEventListener('input', (e) => {
        const el = e.target;
        const kind = el.dataset && el.dataset.filter;
        if (!kind || !cleaners[kind]) return;
        const clean = cleaners[kind](el.value);
        if (clean !== el.value) {
            el.value = clean;
            el.dispatchEvent(new Event('input', { bubbles: true })); // keeps Alpine x-model in step
        }
        refresh(el);
        if (el.dataset.check === 'phone' && el.hasAttribute('data-client-invalid') && PHONE_OK.test(el.value)) showError(el, '');
    });

    // Guests: no e, E, +, -, . or comma while typing; paste only if it is digits.
    document.addEventListener('keydown', (e) => {
        const el = e.target;
        if (el.dataset && el.dataset.filter === 'int' && /^[eE+\-.,]$/.test(e.key)) e.preventDefault();
    });
    document.addEventListener('paste', (e) => {
        const el = e.target;
        if (el.dataset && el.dataset.filter === 'int' && /\D/.test((e.clipboardData || window.clipboardData).getData('text').trim())) e.preventDefault();
    });

    document.addEventListener('focusout', (e) => {
        const el = e.target;
        if (!el.dataset || !el.dataset.check) return;
        const v = el.value.trim();
        if (el.dataset.check === 'phone') showError(el, v !== '' && !PHONE_OK.test(v) ? 'Enter a mobile number like 03011234567.' : '');
        if (el.dataset.check === 'email') showError(el, v !== '' && (v.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) ? 'That email address does not look right.' : '');
    });
})();
