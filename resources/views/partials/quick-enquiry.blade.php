{{-- Quick enquiry: floating button (bottom-left) + accessible popup. Hidden until opened; tiny inline Alpine component, no extra library. --}}
@php
    $qeCfg = [
        'url' => route('quick-enquiry.store'),
        'csrf' => csrf_token(),
        'auto' => $qeAuto,
        'delay' => $site->qeDelay(),
        'sound' => $site->qeSound(),
        'page' => url()->current(),
        'wa' => $site->whatsappUrl('Hi AA Events! I just sent a quick enquiry on your website.'),
    ];
    $qeInput = 'mt-1.5 block min-h-12 w-full rounded-[14px] border border-coffee/30 bg-white px-4 py-3 text-base text-coffee placeholder:text-coffee/40 focus:border-maroon aria-[invalid=true]:border-red-700 aria-[invalid=true]:bg-red-50';
@endphp
<div x-data="quickEnquiry(@js($qeCfg))" @keydown.escape.window="open && close()">
    <button type="button" x-ref="btn" @click="openByUser()" aria-haspopup="dialog" :aria-expanded="open.toString()" data-no-transition
        class="fixed bottom-[max(1.25rem,env(safe-area-inset-bottom))] left-[max(1.25rem,env(safe-area-inset-left))] z-40 inline-flex h-14 items-center gap-2 rounded-full border border-gold bg-maroon pl-4 pr-5 text-base font-semibold text-cream shadow-xl shadow-black/25 transition hover:bg-maroon-dark focus-visible:outline-gold">
        <svg viewBox="0 0 24 24" class="size-5 shrink-0 text-gold" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <span>Quick enquiry</span>
    </button>

    <div x-show="open" x-cloak style="display:none;height:100vh;height:100dvh" :style="vv" class="fixed inset-x-0 top-0 z-[80] flex items-end justify-center sm:items-center sm:p-6" @click.self="close()">
        <div x-show="open" class="absolute inset-0 bg-coffee/60 motion-reduce:transition-opacity" aria-hidden="true" @click="close()"
             x-transition:enter="transition-opacity duration-300 ease-out" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>
        <div x-show="open" x-trap.noscroll="open" id="qe-dialog" role="dialog" aria-modal="true" aria-labelledby="qe-title" aria-describedby="qe-intro"
             class="relative flex max-h-[calc(100%-1rem)] w-full flex-col overflow-hidden rounded-t-[20px] bg-cream shadow-2xl sm:max-w-md sm:rounded-[14px]"
             x-transition:enter="transition duration-300 ease-out motion-reduce:!transform-none" x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-6 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition duration-200 ease-in motion-reduce:!transform-none" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-6 sm:scale-95">
            <div class="flex shrink-0 items-start justify-between gap-3 border-b border-coffee/10 px-5 pb-3 pt-4 sm:px-7 sm:pt-5">
                <h2 id="qe-title" class="pt-1.5 font-serif text-2xl leading-tight text-maroon">{{ $site->qeTitle() }}</h2>
                <button type="button" @click="close()" aria-label="Close" class="-mr-2 grid size-12 shrink-0 place-items-center rounded-full text-3xl leading-none text-coffee hover:bg-coffee/10"><span aria-hidden="true">&times;</span></button>
            </div>
            <div x-ref="body" data-lenis-prevent class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] pt-3 sm:px-7 sm:pb-7" style="-webkit-overflow-scrolling:touch;overscroll-behavior:contain">

            <div x-show="!done">
                <p id="qe-intro" class="text-coffee-soft">{{ $site->qeIntro() }}</p>
                <form class="mt-4 space-y-4" method="post" action="{{ route('quick-enquiry.store') }}" novalidate @submit.prevent="send()" @focusin="setTimeout(() => $event.target.scrollIntoView?.({ block: 'center' }), 300)">
                    @csrf
                    <input type="hidden" name="page_url" value="{{ url()->current() }}">
                    <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true"><label>Leave this empty <input type="text" name="website" x-model="f.website" tabindex="-1" autocomplete="off"></label></div>
                    <div>
                        <label for="qe-name" class="block font-semibold">Full name <span class="text-maroon" aria-hidden="true">*</span></label>
                        <input id="qe-name" name="name" value="{{ old('name') }}" type="text" x-model="f.name" required maxlength="60" data-filter="name" autocomplete="name" class="{{ $qeInput }}" :aria-invalid="!!err.name" :aria-describedby="err.name ? 'qe-name-err' : null">
                        <p id="qe-name-err" x-show="err.name" x-text="err.name" class="mt-1 text-sm text-red-700"></p>
                    </div>
                    <div>
                        <label for="qe-phone" class="block font-semibold">Phone / WhatsApp <span class="text-maroon" aria-hidden="true">*</span></label>
                        <input id="qe-phone" name="phone" value="{{ old('phone') }}" x-model="f.phone" required type="tel" inputmode="numeric" maxlength="13" data-filter="phone" data-check="phone" placeholder="03011234567" autocomplete="tel" class="{{ $qeInput }}" :aria-invalid="!!err.phone" :aria-describedby="err.phone ? 'qe-phone-err' : null">
                        <p id="qe-phone-err" x-show="err.phone" x-text="err.phone" class="mt-1 text-sm text-red-700"></p>
                    </div>
                    <div>
                        <label for="qe-email" class="block font-semibold">Email <span class="font-normal text-coffee-soft">(optional)</span></label>
                        <input id="qe-email" name="email" value="{{ old('email') }}" type="email" inputmode="email" x-model="f.email" maxlength="100" data-check="email" autocomplete="email" class="{{ $qeInput }}" :aria-invalid="!!err.email" :aria-describedby="err.email ? 'qe-email-err' : null">
                        <p id="qe-email-err" x-show="err.email" x-text="err.email" class="mt-1 text-sm text-red-700"></p>
                    </div>
                    <div>
                        <label for="qe-type" class="block font-semibold">Event type <span class="font-normal text-coffee-soft">(optional)</span></label>
                        <select id="qe-type" name="event_type" x-model="f.event_type" class="{{ $qeInput }}">
                            <option value="">Choose…</option>
                            @foreach (\App\Enums\EventType::options() as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                        </select>
                        <div x-show="f.event_type === 'other'" style="display:none" x-cloak class="mt-3">
                            <label for="qe-type-other" class="block font-semibold">What kind of event?</label>
                            <input id="qe-type-other" name="event_type_other" type="text" x-model="f.event_type_other" maxlength="60" class="{{ $qeInput }}">
                        </div>
                    </div>
                    @if (\App\Rules\Turnstile::enabled())
                        <div class="cf-turnstile" data-sitekey="{{ config('aa.turnstile.site_key') }}"></div><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                    @endif
                    <p role="alert" x-show="err.form" x-text="err.form" class="border-l-4 border-red-700 bg-red-50 px-3 py-2 text-sm text-red-900"></p>
                    <button type="submit" :disabled="sending" class="btn btn-maroon w-full disabled:cursor-wait disabled:opacity-60"><span x-text="sending ? 'Sending…' : 'Send enquiry'">Send enquiry</span></button>
                </form>
            </div>

            <div x-show="done" style="display:none" x-cloak class="py-6 text-center" role="status">
                <p class="font-serif text-2xl text-maroon">Thank you! We will contact you soon.</p>
                <a :href="cfg.wa" target="_blank" rel="noopener" class="btn btn-gold mt-5 w-full">Chat on WhatsApp</a>
            </div>
            </div>{{-- /scroll body --}}
        </div>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('quickEnquiry', (cfg) => ({
        cfg, open: false, done: false, sending: false, err: {}, vv: '',
        f: { name: '', phone: '', email: '', event_type: '', event_type_other: '', website: '' },
        ctx: null, closeTimer: null,
        syncVv() {
            const v = window.visualViewport;
            this.vv = this.open && v ? `height:${Math.round(v.height)}px;top:${Math.round(v.offsetTop)}px` : '';
        },
        init() {
            if (window.visualViewport) {
                ['resize', 'scroll'].forEach((ev) => window.visualViewport.addEventListener(ev, () => this.open && this.syncVv()));
            }
            if (!cfg.auto || this.seen()) return;
            let left = cfg.delay * 1000, started = 0, t = null, tries = 0;
            const fire = () => {
                const a = document.activeElement;
                const typing = a && (/^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) || a.isContentEditable);
                const busy = document.documentElement.classList.contains('overflow-hidden') || document.querySelector('[aria-modal="true"]:not(#qe-dialog)') || this.open;
                if ((typing || busy) && tries++ < 6) { t = setTimeout(fire, 5000); return; }
                if (!typing && !busy) this.show();
            };
            const run = () => { started = Date.now(); t = setTimeout(fire, left); };
            const stop = () => { clearTimeout(t); left = Math.max(0, left - (Date.now() - started)); };
            document.addEventListener('visibilitychange', () => { if (this.shown) return; document.hidden ? stop() : run(); });
            if (!document.hidden) run();
        },
        seen() {
            try { const v = parseInt(localStorage.getItem('aa_qe_seen'), 10); if (v && Date.now() - v < 2592000000) return true; } catch (e) {}
            return !!window.__aaQeShown;
        },
        mark() {
            window.__aaQeShown = true; this.shown = true;
            try { localStorage.setItem('aa_qe_seen', String(Date.now())); } catch (e) {}
        },
        show() { this.mark(); this.reset(); this.open = true; this.syncVv(); window.dispatchEvent(new Event('lenis:stop')); },
        openByUser() { if (this.open) return; this.sound('pop'); this.show(); },
        close() {
            clearTimeout(this.closeTimer); this.mark(); this.open = false; this.vv = ''; window.dispatchEvent(new Event('lenis:start'));
            this.$nextTick(() => this.$refs.btn.focus());
        },
        reset() { clearTimeout(this.closeTimer); this.done = false; this.sending = false; this.err = {}; },
        sound(kind) {
            if (!cfg.sound) return;
            try {
                const AC = window.AudioContext || window.webkitAudioContext; if (!AC) return;
                this.ctx = this.ctx || new AC(); const c = this.ctx; if (c.state === 'suspended') c.resume();
                const notes = kind === 'pop' ? [[520, 0, 0.09]] : [[660, 0, 0.35], [880, 0.14, 0.5]];
                notes.forEach(([hz, at, len]) => {
                    const o = c.createOscillator(), g = c.createGain(), t = c.currentTime + at;
                    o.type = 'sine'; o.frequency.setValueAtTime(hz, t);
                    if (kind === 'pop') o.frequency.exponentialRampToValueAtTime(hz * 1.6, t + len);
                    g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.05, t + 0.015); g.gain.exponentialRampToValueAtTime(0.0001, t + len);
                    o.connect(g); g.connect(c.destination); o.start(t); o.stop(t + len + 0.02);
                });
            } catch (e) {}
        },
        async send() {
            if (this.sending) return;
            this.err = {};
            if (this.f.name.trim().length < 2) this.err.name = 'Please enter your full name (at least 2 letters).';
            else if (!/^[\p{L}\s.'\-]+$/u.test(this.f.name)) this.err.name = 'The name can only have letters, spaces, dots, apostrophes and hyphens.';
            if (!this.f.phone.trim()) this.err.phone = 'Please enter your phone number.';
            else if (!/^(03\d{9}|\+?923\d{9})$/.test(this.f.phone.trim())) this.err.phone = 'Enter a mobile number like 03011234567.';
            if (Object.keys(this.err).length) return;
            this.sending = true;
            try {
                const body = { ...this.f, page_url: cfg.page };
                const ts = this.$root.querySelector('[name="cf-turnstile-response"]'); if (ts) body['cf-turnstile-response'] = ts.value;
                const r = await fetch(cfg.url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(body) });
                if (r.ok) {
                    this.done = true; this.sound('chime'); this.mark();
                    this.f = { name: '', phone: '', email: '', event_type: '', event_type_other: '', website: '' };
                    this.closeTimer = setTimeout(() => this.open && this.close(), 6000);
                } else if (r.status === 422) {
                    const j = await r.json(); const e = j.errors || {};
                    Object.keys(e).forEach((k) => (this.err[k === 'cf-turnstile-response' ? 'form' : k] = e[k][0]));
                } else if (r.status === 429) {
                    this.err.form = 'Too many requests. Please wait a little, or message us on WhatsApp.';
                } else {
                    this.err.form = 'Something went wrong. Please try again, or message us on WhatsApp.';
                }
            } catch (e) {
                this.err.form = 'Could not send. Please check your internet and try again.';
            }
            this.sending = false;
        },
    }));
});
</script>

{{-- No-JavaScript result: shown after a plain form post and redirect --}}
@if (session('qe_success'))
    <p role="status" class="fixed inset-x-4 top-20 z-[90] mx-auto max-w-md rounded-[14px] border border-gold bg-maroon px-5 py-3 text-center text-cream shadow-xl">{{ session('qe_success') }}</p>
@elseif ($errors->hasAny(['name', 'phone', 'email', 'event_type', 'cf-turnstile-response']) && old('phone') !== null)
    <div role="alert" class="fixed inset-x-4 top-20 z-[90] mx-auto max-w-md rounded-[14px] border border-red-700 bg-red-50 px-5 py-3 text-sm text-red-900 shadow-xl">
        <p class="font-semibold">We could not send your enquiry:</p>
        <ul class="mt-1 list-disc pl-5">@foreach (['name', 'phone', 'email', 'event_type', 'cf-turnstile-response'] as $k)@if ($errors->has($k))<li>{{ $errors->first($k) }}</li>@endif @endforeach</ul>
    </div>
@endif
