{{-- ================= FAQ ================= --}}
@if ($faqs->count())
<section class="section">
    <div class="container-x max-w-3xl">
        <div class="text-center" data-reveal>
            @if (filled($s['eyebrow']))<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
            <h2 class="h-section mt-2">{{ $s['heading'] }}</h2>
            <div class="ornament mt-5"><i></i></div>
        </div>
        <div class="mt-10 divide-y divide-gold/40 border-y border-gold/30 px-5 sm:px-6" x-data="{ open: null }">
            @foreach ($faqs as $faq)
                <div data-reveal>
                    <h3 class="!font-sans !text-base">
                        <button type="button" class="flex min-h-14 w-full items-center justify-between gap-4 py-4 text-left font-serif text-lg font-medium text-maroon"
                                @click="open = open === {{ $faq->id }} ? null : {{ $faq->id }}" :aria-expanded="open === {{ $faq->id }}" aria-controls="faq-{{ $faq->id }}">
                            {{ $faq->question }}
                            <span class="text-2xl text-gold-dark transition" :class="open === {{ $faq->id }} && 'rotate-45'" aria-hidden="true">+</span>
                        </button>
                    </h3>
                    <div id="faq-{{ $faq->id }}" x-show="open === {{ $faq->id }}" x-collapse x-cloak class="pb-5 text-coffee-soft">{{ $faq->answer }}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

