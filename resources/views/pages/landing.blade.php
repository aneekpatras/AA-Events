@extends('layouts.app')

@section('title', $page->meta_title ?: $page->title.' | AA Events')
@section('description', $page->meta_description ?: ($page->intro ?: $page->title.' by AA Events.'))
@if ($page->og_image)@section('og_image', \App\Support\Seo::absolute('storage/'.$page->og_image))@endif

@php
    $faqs = $page->faqItems();
    $isArea = $page->type === 'area';
    $areaName = $isArea ? \Illuminate\Support\Str::of($page->title)->after('Coffee Stall in ')->before(', Lahore')->toString() : null;
@endphp

@push('jsonld')
    <x-json-ld :data="$schema->business()"/>
    <x-json-ld :data="$schema->service($page)"/>
    <x-json-ld :data="$schema->faqPage($faqs)"/>
    <x-json-ld :data="$schema->breadcrumbs([['Home', \App\Support\Seo::absolute()], [$page->title, $page->url()]])"/>
@endpush

@section('content')
<x-page-hero :eyebrow="$isArea ? 'Serving '.$areaName : 'All of Lahore'" :title="$page->heading ?: $page->title" :intro="$page->intro">
    <div data-rise class="mt-8 flex flex-wrap justify-center gap-3">
        <a href="{{ route('booking.create') }}" class="btn btn-gold">Book Your Event</a>
        <a href="{{ $site->whatsappUrl('Hi AA Events! I saw your page: '.$page->title) }}" target="_blank" rel="noopener" class="btn btn-outline">WhatsApp us</a>
    </div>
</x-page-hero>

{{-- Breadcrumbs --}}
<nav aria-label="Breadcrumb" class="border-b border-gold/30 bg-cream-deep/50">
    <ol class="container-x flex flex-wrap items-center gap-2 py-3 text-sm text-coffee-soft">
        <li><a class="underline-offset-2 hover:underline" href="{{ route('home') }}">Home</a></li>
        <li aria-hidden="true">›</li>
        <li aria-current="page" class="font-semibold text-maroon">{{ $page->title }}</li>
    </ol>
</nav>

<section class="section">
    <div class="container-x grid gap-12 lg:grid-cols-3">
        <article class="prose-aa text-lg text-coffee-soft lg:col-span-2">
            {!! \App\Support\Html::clean($page->content) !!}
        </article>

        <aside class="lg:col-span-1">
            <div class="frame bg-white p-5 lg:sticky lg:top-28">
                <h2 class="text-2xl">Book your event</h2>
                <p class="mt-2 text-coffee-soft">Send a request in one minute. Choosing drinks is optional.</p>
                <ul class="mt-4 space-y-2 text-coffee-soft">
                    <li class="flex gap-2"><x-ico name="pin" class="mt-0.5 size-5 shrink-0 text-gold-dark"/> Events anywhere in Lahore</li>
                    @if ($isArea)<li class="flex gap-2"><x-ico name="pin" class="mt-0.5 size-5 shrink-0 text-gold-dark"/> We serve all of Lahore, not only {{ $areaName }}</li>@endif
                    <li class="flex gap-2"><x-ico name="coffee" class="mt-0.5 size-5 shrink-0 text-gold-dark"/> Choosing drinks is optional. Minimum {{ $site->minCups() }} cups if you do</li>
                    <li class="flex gap-2"><x-ico name="sparkle" class="mt-0.5 size-5 shrink-0 text-gold-dark"/> Bulk discounts available</li>
                </ul>
                <a href="{{ route('booking.create') }}" class="btn btn-maroon mt-6 w-full">Book Now</a>
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $site->phone()) }}" class="mt-3 block text-center font-serif text-xl font-bold text-maroon hover:text-gold-dark">{{ $site->phone() }}</a>
                <p class="mt-2 text-center text-xs text-coffee-soft">The price on the form is an estimate. We confirm the final price on WhatsApp.</p>
            </div>
        </aside>
    </div>
</section>

{{-- What we serve (live from the menu) --}}
@if ($categories->isNotEmpty())
<section class="section bg-cream-deep/60">
    <div class="container-x">
        <div class="mx-auto max-w-2xl text-center" data-reveal>
            <p class="eyebrow">On the menu</p>
            <h2 class="h-section mt-2">Drinks you can choose from</h2>
            <div class="ornament mt-5"><i></i></div>
        </div>
        <div class="mt-10 grid gap-6 md:grid-cols-3">
            @foreach ($categories as $category)
                <div data-reveal class="frame bg-white p-5">
                    <h3 class="text-xl">{{ $category->name }}</h3>
                    <ul class="mt-3 space-y-1.5 text-coffee-soft">
                        @foreach ($category->items as $item)
                            <li class="flex justify-between gap-3"><span>{{ $item->name }}</span><span class="text-gold-dark">Rs. {{ number_format($item->price) }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
        <p class="mt-6 text-center text-sm text-coffee-soft">Prices are per cup. <a class="font-semibold text-maroon underline" href="{{ route('menu') }}">See the full menu</a></p>
    </div>
</section>
@endif

{{-- FAQ --}}
@if ($faqs)
<section class="section">
    <div class="container-x max-w-3xl">
        <div class="text-center" data-reveal>
            <p class="eyebrow">Good to know</p>
            <h2 class="h-section mt-2">Questions about this service</h2>
            <div class="ornament mt-5"><i></i></div>
        </div>
        <div class="mt-10 divide-y divide-gold/40 border-y border-gold/30 px-5 sm:px-6" x-data="{ open: null }">
            @foreach ($faqs as $i => $faq)
                <div>
                    <h3 class="!font-sans !text-base">
                        <button type="button" class="flex min-h-14 w-full items-center justify-between gap-4 py-4 text-left font-serif text-lg font-medium text-maroon"
                                @click="open = open === {{ $i }} ? null : {{ $i }}" :aria-expanded="open === {{ $i }}" aria-controls="landing-faq-{{ $i }}">
                            {{ $faq['question'] }}
                            <span class="text-2xl text-gold-dark transition" :class="open === {{ $i }} && 'rotate-45'" aria-hidden="true">+</span>
                        </button>
                    </h3>
                    <div id="landing-faq-{{ $i }}" x-show="open === {{ $i }}" x-collapse x-cloak class="pb-5 text-coffee-soft">{{ $faq['answer'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Related pages (internal links) --}}
@if ($services->isNotEmpty() || $areas->isNotEmpty())
<section class="section bg-cream-deep/60 !py-12 sm:!py-16">
    <div class="container-x grid gap-10 md:grid-cols-2">
        @if ($services->isNotEmpty())
        <div>
            <h2 class="text-2xl">{{ $isArea ? 'Our services' : 'Other services' }}</h2>
            <ul class="mt-4 flex flex-wrap gap-2">
                @foreach ($services as $s)<li><a class="inline-flex min-h-11 items-center border border-gold/35 bg-white px-4 py-2 text-maroon transition hover:bg-gold hover:text-coffee" href="{{ $s->path() }}">{{ $s->title }}</a></li>@endforeach
            </ul>
        </div>
        @endif
        @if ($areas->isNotEmpty())
        <div>
            <h2 class="text-2xl">{{ $isArea ? 'Popular areas in Lahore (we serve all of Lahore)' : 'Popular areas in Lahore (we serve all of Lahore)' }}</h2>
            <ul class="mt-4 flex flex-wrap gap-2">
                @foreach ($areas as $a)<li><a class="inline-flex min-h-11 items-center border border-gold/35 bg-white px-4 py-2 text-maroon transition hover:bg-gold hover:text-coffee" href="{{ $a->path() }}">{{ \Illuminate\Support\Str::of($a->title)->after('Coffee Stall in ')->before(', Lahore') }}</a></li>@endforeach
            </ul>
        </div>
        @endif
    </div>
</section>
@endif

<section class="dark-section grain section text-center">
    <div class="container-x" data-reveal>
        <p class="eyebrow !text-gold">Ready when you are</p>
        <h2 class="h-section mt-2">Book drinks for your event in Lahore</h2>
        <p class="mx-auto mt-4 max-w-xl text-cream/80">Send a request in one minute. Choosing drinks is optional.</p>
        <a href="{{ route('booking.create') }}" class="btn btn-gold mt-8">Book Your Event</a>
    </div>
</section>
@endsection
