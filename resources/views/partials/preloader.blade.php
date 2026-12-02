{{-- Cup + steam preloader (shown once per visit, fades quickly; removed by app.js). Uses the site colour variables. --}}
<div id="preloader" class="fixed inset-0 z-[100] grid place-items-center bg-maroon" role="status" aria-label="Loading">
    <div class="text-center">
        <svg viewBox="0 0 120 120" class="mx-auto size-24" fill="none" aria-hidden="true">
            <g class="stroke-gold" stroke-width="3" stroke-linecap="round">
                <path class="steam-line" d="M44 40c-6-8 6-12 0-22"/>
                <path class="steam-line" d="M60 40c-6-8 6-12 0-22"/>
                <path class="steam-line" d="M76 40c-6-8 6-12 0-22"/>
            </g>
            <path class="fill-cream" d="M30 52h60l-6 40q-2 10-12 10H48q-10 0-12-10z"/>
            <path class="stroke-cream" d="M90 60q20 0 18 14t-22 15" stroke-width="5" stroke-linecap="round"/>
            <path class="stroke-gold" d="M30 52h60" stroke-width="3"/>
        </svg>
        <p class="mt-3 font-serif text-2xl tracking-[0.3em] text-cream">AA EVENTS</p>
        <p class="mt-1 font-sans text-xs font-bold uppercase tracking-[0.28em] text-gold">Chill · Sip · Repeat</p>
    </div>
</div>
