@php
    $nav = \App\Models\Page::navLinks();
    $links = [
        ['Home', route('home'), 'home'],
        ['Menu', route('menu'), 'menu'],
        ['Gallery', route('gallery'), 'gallery'],
        ['About', route('about'), 'about'],
        ['Contact', route('contact'), 'contact'],
    ];
@endphp
{{-- Sticky header: transparent over the hero, solid cream/maroon after scrolling --}}
<div x-data="siteHeader" @keydown.escape.window="if (open) { open = false; $nextTick(() => $refs.burger.focus()) }">
<header :class="open ? 'py-3' : (scrolled ? 'bg-coffee/95 backdrop-blur shadow-lg shadow-black/20 py-2' : 'bg-gradient-to-b from-coffee/70 to-coffee/0 py-4')"
        class="fixed inset-x-0 top-0 z-50 text-cream transition-all duration-500">
    <div class="container-x flex items-center justify-between">
        <a href="{{ route('home') }}" class="group leading-none">
            <span class="block font-serif text-2xl font-bold tracking-[0.22em] text-cream">AA EVENTS</span>
            <span class="mt-1 block font-sans text-[10px] font-bold uppercase tracking-[0.22em] text-gold">Good Drinks · Great Vibes</span>
        </a>

        <nav class="hidden items-center gap-5 xl:gap-8 lg:flex" aria-label="Main">
            @foreach ($links as [$label, $url, $route])
                @if ($route === 'gallery' && ($nav['services'] || $nav['areas']))
                    {{-- Services & areas dropdown (keyboard friendly) --}}
                    <div class="relative" x-data="{ o: false }" @mouseenter="o = true" @mouseleave="o = false" @keydown.escape="o = false" @click.outside="o = false">
                        <button type="button" class="inline-flex items-center gap-1 text-sm uppercase tracking-[0.16em] hover:text-gold" @click="o = true" @keydown.enter.prevent="o = !o" @keydown.space.prevent="o = !o" :aria-expanded="o" aria-haspopup="true">Services <svg viewBox="0 0 20 20" class="size-3" fill="currentColor" aria-hidden="true"><path d="M5 7l5 6 5-6z"/></svg></button>
                        <div x-show="o" x-cloak x-transition.opacity class="absolute left-1/2 top-full z-50 w-[34rem] -translate-x-1/2 pt-4">
                            <div class="grid grid-cols-2 gap-6 border border-gold/30 bg-coffee p-6 text-sm normal-case tracking-normal shadow-2xl">
                                <div><p class="mb-2 font-serif text-base text-gold">Our services</p><ul class="space-y-1.5">@foreach ($nav['services'] as $l)<li><a class="block py-0.5 text-cream/90 hover:text-gold" href="{{ $l['path'] }}">{{ $l['title'] }}</a></li>@endforeach</ul></div>
                                <div><p class="mb-2 font-serif text-base text-gold">Areas in Lahore</p><ul class="space-y-1.5">@foreach ($nav['areas'] as $l)<li><a class="block py-0.5 text-cream/90 hover:text-gold" href="{{ $l['path'] }}">{{ $l['label'] }}</a></li>@endforeach</ul></div>
                            </div>
                        </div>
                    </div>
                @endif
                <a href="{{ $url }}" @if (request()->routeIs($route)) aria-current="page" @endif
                   class="relative text-sm uppercase tracking-[0.16em] after:absolute after:-bottom-1 after:left-0 after:h-px after:w-full after:origin-left after:scale-x-0 after:bg-gold after:transition after:duration-300 hover:text-gold hover:after:scale-x-100 {{ request()->routeIs($route) ? 'text-gold after:scale-x-100' : '' }}">{{ $label }}</a>
            @endforeach
            <a href="{{ route('booking.create') }}" class="btn btn-gold !min-h-10 !py-2">Book Your Event</a>
        </nav>

        <button type="button" x-ref="burger" class="grid size-11 place-items-center lg:hidden" @click="open = !open" :aria-expanded="open" aria-controls="mobile-menu" aria-label="Menu">
            <span class="relative block h-4 w-7">
                <span class="absolute left-0 top-0 h-0.5 w-full bg-cream transition" :class="open && 'translate-y-[7px] rotate-45'"></span>
                <span class="absolute left-0 top-[7px] h-0.5 w-full bg-cream transition" :class="open && 'opacity-0'"></span>
                <span class="absolute left-0 top-[14px] h-0.5 w-full bg-cream transition" :class="open && '-translate-y-[7px] -rotate-45'"></span>
            </span>
        </button>
    </div>

</header>
{{-- Mobile menu: its own full-screen overlay, outside the header so the header's blur/scroll classes cannot affect it --}}
    <div id="mobile-menu" x-show="open" x-cloak x-transition.opacity
         data-lenis-prevent class="fixed inset-0 z-[45] flex flex-col overflow-y-auto overscroll-contain bg-maroon px-8 pb-10 pt-24 lg:hidden grain">
        <div class="my-auto">
        <nav class="flex flex-col gap-5" aria-label="Mobile">
            @foreach ($links as [$label, $url, $route])
                <a href="{{ $url }}" @click="open = false" class="font-serif text-4xl text-cream hover:text-gold">{{ $label }}</a>
            @endforeach
            @if ($nav['services'] || $nav['areas'])
                <div x-data="{ more: false }" class="border-t border-gold/30 pt-4">
                    <button type="button" class="flex w-full items-center justify-between font-serif text-2xl text-gold" @click="more = !more" :aria-expanded="more">Services &amp; areas <span aria-hidden="true" x-text="more ? '−' : '+'"></span></button>
                    <div x-show="more" x-collapse x-cloak class="mt-3 grid gap-1 text-cream/90">
                        @foreach ($nav['services'] as $l)<a class="py-1.5" href="{{ $l['path'] }}" @click="open = false">{{ $l['title'] }}</a>@endforeach
                        <p class="mt-2 font-serif text-lg text-gold">Areas in Lahore</p>
                        @foreach ($nav['areas'] as $l)<a class="py-1.5" href="{{ $l['path'] }}" @click="open = false">{{ $l['label'] }}</a>@endforeach
                    </div>
                </div>
            @endif
            <a href="{{ route('booking.create') }}" class="btn btn-gold mt-4">Book Your Event</a>
        </nav>
        <p class="mt-10 text-sm text-cream/80">All of Lahore · Drinks optional · <a class="text-gold" href="tel:{{ preg_replace('/[^\d+]/', '', $site->phone()) }}">{{ $site->phone() }}</a></p>
        </div>
    </div>
</div>
