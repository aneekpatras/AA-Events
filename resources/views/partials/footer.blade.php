@php
    $areas = ['DHA', 'Gulberg', 'Johar Town', 'Bahria Town', 'Model Town', 'Cantt', 'Wapda Town'];
    $nav = \App\Models\Page::navLinks();
    $hiddenLinks = $site->footerHiddenLinks(); // links the owner switched off (Settings > Footer)
    $nav['services'] = array_values(array_filter($nav['services'], fn ($l) => ! in_array(ltrim($l['path'], '/'), $hiddenLinks, true)));
    $nav['areas'] = array_values(array_filter($nav['areas'], fn ($l) => ! in_array(ltrim($l['path'], '/'), $hiddenLinks, true)));
@endphp
<footer class="dark-section grain mt-0 pb-[calc(3.5rem+1.25rem+1rem+env(safe-area-inset-bottom))]">
    <div class="container-x grid gap-12 py-16 md:grid-cols-4">
        <div class="md:col-span-2">
            <p class="font-serif text-3xl font-bold tracking-[0.2em] text-cream">AA EVENTS</p>
            @if ($site->footerTagline())<p class="mt-1 font-sans text-[11px] font-bold uppercase tracking-[0.28em] text-gold">{{ $site->footerTagline() }}</p>@endif
            @if ($site->footerAbout())<p class="mt-4 max-w-md text-cream/75">{{ $site->footerAbout() }}</p>@endif
            <div class="mt-6 flex gap-3">
                <a href="{{ $site->get('instagram') }}" target="_blank" rel="noopener" class="grid size-11 place-items-center border border-gold/35 text-gold transition hover:bg-gold hover:text-coffee" aria-label="Instagram">
                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>
                </a>
                <a href="{{ $site->get('facebook') }}" target="_blank" rel="noopener" class="grid size-11 place-items-center border border-gold/35 text-gold transition hover:bg-gold hover:text-coffee" aria-label="Facebook">
                    <svg viewBox="0 0 24 24" class="size-5" fill="currentColor"><path d="M14 8h3V4h-3c-2.8 0-4 1.8-4 4v2H7v4h3v8h4v-8h3l1-4h-4V8.500c0-.3.200-.5.500-.5z"/></svg>
                </a>
                <a href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener" class="grid size-11 place-items-center border border-gold/35 text-gold transition hover:bg-gold hover:text-coffee" aria-label="WhatsApp">
                    <svg viewBox="0 0 24 24" class="size-5" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.600 15L2 22l5.200-1.400A10 10 0 1 0 12 2zm5 13.800c-.2.600-1.200 1.100-1.700 1.200-.500.100-1.100.100-3.500-.900-3-1.300-4.900-4.400-5-4.600-.2-.2-1.200-1.600-1.200-3s.7-2.100 1-2.400c.2-.3.500-.3.700-.3h.5c.2 0 .4 0 .6.500l.8 2c.1.2.1.400 0 .5l-.4.600-.3.400c-.1.200-.3.300-.1.600.2.300.8 1.300 1.700 2.100 1.200 1 2.100 1.300 2.400 1.500.3.100.5.100.6-.1l.9-1.100c.2-.2.400-.2.600-.1l2 1c.3.100.500.200.500.300.100.200.100.700-.1 1.300z"/></svg>
                </a>
            </div>
        </div>

        <div>
            <h2 class="font-serif text-xl text-gold">Explore</h2>
            <ul class="mt-4 space-y-2 text-cream/80">
                <li><a class="hover:text-gold" href="{{ route('menu') }}">Menu</a></li>
                <li><a class="hover:text-gold" href="{{ route('gallery') }}">Gallery</a></li>
                <li><a class="hover:text-gold" href="{{ route('about') }}">About us</a></li>
                <li><a class="hover:text-gold" href="{{ route('contact') }}">Contact</a></li>
                <li><a class="hover:text-gold" href="{{ route('booking.create') }}">Book your event</a></li>
            </ul>
        </div>

        <div>
            <h2 class="font-serif text-xl text-gold">Talk to us</h2>
            <ul class="mt-4 space-y-2 text-cream/80">
                <li><a class="hover:text-gold" href="tel:{{ preg_replace('/[^\d+]/', '', $site->phone()) }}">{{ $site->phone() }}</a></li>
                <li><a class="hover:text-gold" href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener">WhatsApp us</a></li>
                @if ($site->email())<li class="break-all"><a class="hover:text-gold" href="mailto:{{ $site->email() }}">{{ $site->email() }}</a></li>@endif
                @if ($site->footerAddress())<li>{{ $site->footerAddress() }}</li>@endif
                @if ($site->footerHours())<li>{{ $site->footerHours() }}</li>@endif
                <li class="pt-2 text-sm text-cream/75">We serve all of Lahore, including {{ implode(', ', $areas) }} and more.</li>
            </ul>
        </div>
    </div>
    @if ($nav['services'] || $nav['areas'])
    <div class="border-t border-gold/20">
        <div class="container-x grid gap-8 py-10 md:grid-cols-2">
            <nav aria-label="Our services"><h2 class="font-serif text-lg text-gold">Our services</h2><ul class="mt-3 grid gap-1.5 text-sm text-cream/80">@foreach ($nav['services'] as $l)<li><a class="hover:text-gold" href="{{ $l['path'] }}">{{ $l['title'] }}</a></li>@endforeach</ul></nav>
            <nav aria-label="Areas we serve"><h2 class="font-serif text-lg text-gold">Popular areas in Lahore (we serve all of Lahore)</h2><ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-sm text-cream/80">@foreach ($nav['areas'] as $l)<li><a class="hover:text-gold" href="{{ $l['path'] }}">{{ $l['label'] }}</a></li>@endforeach</ul></nav>
        </div>
    </div>
    @endif
    <div class="border-t border-gold/20">
        <div class="container-x flex flex-col items-center justify-between gap-2 py-5 text-sm text-cream/75 sm:flex-row">
            <p>{{ $site->footerCopyright() }}</p>
            <p class="space-x-4"><a class="hover:text-gold" href="{{ route('privacy') }}">Privacy Policy</a><a class="hover:text-gold" href="{{ route('terms') }}">Terms</a></p>
        </div>
    </div>
</footer>
