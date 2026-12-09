@php
    $metaTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES) ?: 'Coffee Stall for Weddings & Events in Lahore | AA Events';
    $metaDesc = html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES) ?: ($site->get('seo_default_description') ?: 'AA Events sets up live coffee, chai, juice and mocktail stalls at indoor and outdoor weddings and events across Lahore. Nescafe coffee service, fresh drinks, easy booking.');
    $canonical = html_entity_decode(trim($__env->yieldContent('canonical')), ENT_QUOTES) ?: \App\Support\Seo::current();
    // Sharing picture: the page's own, else the one set in Settings, else the AA Events logo card (always 1200x630, absolute URL).
    $ogImage = html_entity_decode(trim($__env->yieldContent('og_image')), ENT_QUOTES) ?: ($site->get('seo_default_og_image') ? \App\Support\Seo::absolute('storage/'.$site->get('seo_default_og_image')) : \App\Support\Seo::absolute('images/og-default.jpg'));
    $ogAlt = str_ends_with($ogImage, 'images/og-default.jpg') ? 'AA Events logo' : $metaTitle;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDesc }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta name="theme-color" content="{{ $site->color('primary') }}">
    @if ($code = $site->get('search_console_code'))<meta name="google-site-verification" content="{{ $code }}">@endif
    @hasSection('noindex')<meta name="robots" content="noindex, nofollow">@endif

    {{-- Open Graph / Twitter (full structured data & per-page SEO arrives in Phase 6) --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="AA Events">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $ogAlt }}">
    <meta property="og:locale" content="en_US">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDesc }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta name="twitter:image:alt" content="{{ $ogAlt }}">

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/icon-32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/icon-180.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    {{-- Mark JS availability before first paint so reveal animations never leave content hidden without JS --}}
    <script>document.documentElement.classList.add('js')</script>
    @php
        // Preload the fonts used above the fold so text never jumps when fonts arrive (no layout shift).
        try {
            $fontPreloads = array_map(fn ($f) => \Illuminate\Support\Facades\Vite::asset($f), [
                'node_modules/@fontsource-variable/manrope/files/manrope-latin-wght-normal.woff2',
                'node_modules/@fontsource/cormorant-garamond/files/cormorant-garamond-latin-600-normal.woff2',
            ]);
        } catch (\Throwable) { $fontPreloads = []; }
    @endphp
    @foreach (array_filter($fontPreloads) as $font)<link rel="preload" href="{{ $font }}" as="font" type="font/woff2" crossorigin>@endforeach
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Site colours from Settings > Website colours (empty while the original colours are in use) --}}
    @if ($themeCss = $site->themeCss())<style id="aa-theme">{!! $themeCss !!}</style>@endif
    @if (($ga = $site->get('google_analytics_id')) && preg_match('/^G-[A-Z0-9]+$/', $ga))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','{{ $ga }}');</script>
    @endif
    @include('partials.jsonld-default')
    @stack('jsonld')
    @stack('head')
</head>
<body data-admin-path="{{ config('app.admin_path') }}">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[120] focus:bg-gold focus:px-4 focus:py-2 focus:text-coffee">Skip to content</a>

    @if (request()->routeIs('home'))
        @include('partials.preloader')
    @endif
    <div class="page-curtain" aria-hidden="true"></div>

    @include('partials.header')

    <main id="main">
        @yield('content')
    </main>

    @include('partials.footer')

    {{-- Floating WhatsApp button (hidden on the booking form, which has its own sticky bar) --}}
    @unless (View::hasSection('hide_wa'))<aside aria-label="Chat on WhatsApp"><a href="{{ $site->whatsappUrl('Hi AA Events! I would like to know about booking drinks for my event.') }}" target="_blank" rel="noopener"
       class="fixed bottom-5 right-5 z-40 grid size-14 place-items-center rounded-full bg-[#25D366] text-white shadow-xl shadow-black/25 transition hover:scale-110"
       aria-label="Chat with us on WhatsApp" data-no-transition>
        <svg viewBox="0 0 24 24" class="size-7" fill="currentColor" aria-hidden="true"><path d="M20.5 3.5A11.8 11.8 0 0 0 12 0C5.4 0 .1 5.3.1 11.9c0 2.1.6 4.1 1.6 5.9L0 24l6.4-1.7a11.9 11.9 0 0 0 5.6 1.4c6.6 0 11.9-5.3 11.9-11.9 0-3.2-1.2-6.2-3.4-8.3zM12 21.7c-1.8 0-3.5-.5-5-1.4l-.4-.2-3.800 1 1-3.700-.2-.4a9.800 9.800 0 0 1-1.500-5.200C2.100 6.500 6.500 2.100 12 2.100c2.600 0 5.100 1 6.900 2.900a9.700 9.700 0 0 1 2.900 6.900c0 5.400-4.400 9.800-9.800 9.800zm5.400-7.300c-.3-.1-1.800-.9-2-1-.3-.1-.5-.1-.7.1l-1 1.200c-.2.200-.4.200-.7.100a8 8 0 0 1-4-3.500c-.3-.5.300-.5.900-1.600.1-.2.100-.4 0-.5l-.9-2.200c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.100-.8.400-.3.300-1 1-1 2.400s1 2.800 1.200 3c.1.200 2 3.100 4.900 4.300 1.800.8 2.500.8 3.400.7.600-.1 1.800-.7 2-1.400.3-.7.300-1.300.2-1.400-.1-.1-.3-.2-.6-.3z"/></svg>
    </a></aside>@endunless
    @if ($site->qeButton() && ! View::hasSection('hide_qe') && ! request()->routeIs('booking.*'))
        @php $qeAuto = $site->qeAuto() && ! View::hasSection('no_auto_qe') && ! request()->routeIs('contact'); @endphp
        @include('partials.quick-enquiry')
    @endif
    @stack('scripts')
</body>
</html>
