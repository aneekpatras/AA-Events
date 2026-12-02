@props(['eyebrow' => null, 'title', 'intro' => null])
{{-- Dark maroon banner used at the top of inner pages. Contains the page's single H1. --}}
<section {{ $attributes->merge(['class' => 'grain relative overflow-hidden bg-gradient-to-br from-maroon via-maroon to-coffee pb-14 pt-36 text-center text-cream sm:pb-20 sm:pt-44']) }}>
    <div class="container-x relative">
        @if ($eyebrow)<p data-rise class="eyebrow !text-gold">{{ $eyebrow }}</p>@endif
        <h1 data-rise class="h-display mt-2 !text-cream">{{ $title }}</h1>
        <div data-rise class="ornament mt-5"><i></i></div>
        @if ($intro)<p data-rise class="mx-auto mt-5 max-w-2xl text-lg text-cream/85">{{ $intro }}</p>@endif
        {{ $slot }}
    </div>
</section>
