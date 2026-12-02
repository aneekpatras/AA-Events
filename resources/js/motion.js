/**
 * Scroll animations: smooth scroll (Lenis), reveals, split headings, parallax, counters, card tilt, page curtain.
 * Loaded lazily by app.js after the page is idle. Never loaded for visitors who prefer reduced motion.
 */
import Lenis from 'lenis';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);
window.ScrollTrigger = ScrollTrigger;

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

/* ---------- Text reveal: wraps each word so it can slide up ---------- */
function splitText() {
    document.querySelectorAll('[data-split]').forEach((el) => {
        if (el.dataset.splitDone) return;
        const text = el.textContent.trim();
        el.setAttribute('aria-label', text);
        el.textContent = '';
        text.split(/\s+/).forEach((w, i, arr) => {
            const outer = document.createElement('span');
            outer.className = 'word';
            outer.setAttribute('aria-hidden', 'true');
            const inner = document.createElement('span');
            inner.textContent = w;
            outer.appendChild(inner);
            el.appendChild(outer);
            if (i < arr.length - 1) el.appendChild(document.createTextNode(' '));
        });
        el.dataset.splitDone = '1';
    });
}

/* ---------- Scroll-driven effects ---------- */
function scrollEffects() {
    // Fade-up reveals, batched for performance.
    ScrollTrigger.batch('[data-reveal]', {
        start: 'top 88%',
        once: true,
        onEnter: (els) => gsap.to(els, { opacity: 1, y: 0, duration: 0.9, ease: 'power3.out', stagger: 0.1, overwrite: true }),
    });

    // Split-text headings
    document.querySelectorAll('[data-split]').forEach((el) => {
        gsap.to(el.querySelectorAll('.word > span'), {
            y: 0, duration: 0.9, ease: 'power4.out', stagger: 0.06,
            scrollTrigger: { trigger: el, start: 'top 88%', once: true },
        });
    });

    // Parallax images (light transform only)
    document.querySelectorAll('[data-parallax]').forEach((el) => {
        const amount = parseFloat(el.dataset.parallax) || 0.15;
        gsap.fromTo(el, { yPercent: -amount * 100 }, {
            yPercent: amount * 100, ease: 'none',
            scrollTrigger: { trigger: el.parentElement, start: 'top bottom', end: 'bottom top', scrub: true },
        });
    });

    // Animated counters (prices / numbers)
    document.querySelectorAll('[data-counter]').forEach((el) => {
        const target = parseFloat(el.dataset.counter);
        const obj = { v: 0 };
        gsap.to(obj, {
            v: target, duration: 1.6, ease: 'power2.out',
            scrollTrigger: { trigger: el, start: 'top 92%', once: true },
            onUpdate: () => (el.textContent = Math.round(obj.v).toLocaleString('en-PK')),
        });
    });
}

/* ---------- Hover tilt on menu cards (mouse devices only) ---------- */
function tiltCards() {
    if (!finePointer) return;
    document.querySelectorAll('[data-tilt]').forEach((card) => {
        const rx = gsap.quickTo(card, 'rotationX', { duration: 0.5, ease: 'power3.out' });
        const ry = gsap.quickTo(card, 'rotationY', { duration: 0.5, ease: 'power3.out' });
        card.addEventListener('pointermove', (e) => {
            const r = card.getBoundingClientRect();
            ry(((e.clientX - r.left) / r.width - 0.5) * 10);
            rx(-((e.clientY - r.top) / r.height - 0.5) * 10);
        });
        card.addEventListener('pointerleave', () => { rx(0); ry(0); });
        gsap.set(card, { transformPerspective: 800 });
    });
}

/* ---------- Smooth page transitions (curtain). Falls back to normal navigation ---------- */
function pageTransitions() {
    const curtain = document.querySelector('.page-curtain');
    if (!curtain) return;
    // Arrival: the curtain lifts away.
    let arrived = false;
    try { arrived = sessionStorage.getItem('aa_nav') === '1'; sessionStorage.removeItem('aa_nav'); } catch (e) {}
    if (arrived) {
        gsap.fromTo(curtain, { yPercent: 0, visibility: 'visible' }, { yPercent: -100, duration: 0.7, ease: 'power3.inOut', onComplete: () => gsap.set(curtain, { visibility: 'hidden' }) });
    }
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
        if (a.target === '_blank' || a.hasAttribute('download') || a.dataset.noTransition !== undefined) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;
        if (url.pathname.startsWith('/' + (document.body.dataset.adminPath || 'control-panel'))) return;
        e.preventDefault();
        try { sessionStorage.setItem('aa_nav', '1'); } catch (err) {}
        gsap.fromTo(curtain, { yPercent: 100, visibility: 'visible' }, { yPercent: 0, duration: 0.5, ease: 'power3.in', onComplete: () => (location.href = a.href) });
    });
    // Back/forward cache: make sure the curtain is hidden when returning.
    window.addEventListener('pageshow', (e) => e.persisted && gsap.set(curtain, { yPercent: 100, visibility: 'hidden' }));
}

export function initMotion() {
    if (reduceMotion) return;

    // Smooth scroll wired to ScrollTrigger
    const lenis = new Lenis({ duration: 1.1, smoothWheel: true });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((t) => lenis.raf(t * 1000));
    gsap.ticker.lagSmoothing(0);
    window.addEventListener('lenis:stop', () => lenis.stop());
    window.addEventListener('lenis:start', () => lenis.start());

    splitText();
    scrollEffects();
    tiltCards();
    pageTransitions();
    ScrollTrigger.refresh();
}
