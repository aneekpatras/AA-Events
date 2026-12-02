{{-- ================= WHY CHOOSE US (asymmetric bento: alternating wide/narrow cards, big numerals, accent shapes) ================= --}}
@php $cards = collect($s['cards'])->filter(fn ($c) => filled($c['title'] ?? null))->values()->take(\App\Support\HomeDefaults::MAX_WHY); $whyIcons = ['coffee', 'sparkle', 'menu', 'pin', 'coffee', 'sparkle']; @endphp
@if ($cards->isNotEmpty())
<section class="section">
    <div class="container-x">
        <div class="grid items-end gap-5 lg:grid-cols-12" data-reveal>
            <div class="lg:col-span-7">
                @if (filled($s['eyebrow']))<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
                <h2 class="h-section mt-4">{{ $s['heading'] }}</h2>
                @if ($intro = $hc->rich($s['intro']))<div class="mt-4 max-w-xl text-coffee-soft">{!! $intro !!}</div>@endif
            </div>
            <div class="hidden h-px bg-gold/40 lg:col-span-5 lg:mb-5 lg:block" aria-hidden="true"></div>
        </div>

        <div class="mt-10 grid gap-4 lg:grid-cols-12 lg:gap-5">
            @foreach ($cards as $i => $card)
                @php
                    $icon = $whyIcons[$i % 6];
                    $tone = [
                        ['lg:col-span-7', 'bg-coffee', true],
                        ['lg:col-span-5', 'bg-cream-deep', false],
                        ['lg:col-span-5', 'bg-white', false],
                        ['lg:col-span-7', 'bg-maroon', true],
                    ][$i % 4];
                @endphp
                <article data-reveal class="group relative isolate flex min-h-[15rem] flex-col overflow-hidden border border-gold/30 p-6 transition duration-500 motion-safe:hover:-translate-y-1 sm:p-9 {{ $tone[0] }} {{ $tone[1] }}">
                    <span aria-hidden="true" class="pointer-events-none absolute -right-12 -top-12 size-44 rounded-full border border-gold/40 transition duration-700 motion-safe:group-hover:scale-125"></span>
                    <span aria-hidden="true" class="pointer-events-none absolute right-8 top-8 size-14 rounded-full bg-gold/20 transition duration-700 motion-safe:group-hover:translate-x-2"></span>
                    <span aria-hidden="true" class="font-serif text-6xl font-semibold italic leading-none sm:text-7xl {{ $tone[2] ? 'text-gold' : 'text-gold-dark' }}">{{ filled($card['number'] ?? null) ? $card['number'] : sprintf('%02d', $i + 1) }}</span>
                    <h3 class="mt-5 max-w-md text-3xl {{ $tone[2] ? '!text-cream' : '' }}">{{ $card['title'] }}</h3>
                    <p class="mt-3 max-w-lg {{ $tone[2] ? 'text-cream/85' : 'text-coffee-soft' }}">{{ $card['text'] ?? '' }}</p>
                    <x-ico :name="$icon" class="mt-auto ml-auto size-9 pt-4 text-gold transition duration-500 motion-safe:group-hover:rotate-6 {{ $tone[2] ? '' : '!text-gold-dark' }}"/>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
