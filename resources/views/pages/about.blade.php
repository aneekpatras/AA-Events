@extends('layouts.app')

@section('title', $page?->meta_title ?: 'About AA Events | Live Coffee & Drinks Stall in Lahore')
@section('description', $page?->meta_description ?: 'Meet AA Events, a Lahore-based live coffee, chai, juice and mocktail stall for weddings and events. Nescafe coffee service, fresh drinks and a beautiful setup, for indoor and outdoor events.')
@if ($page?->og_image)@section('og_image', \App\Support\Seo::absolute('storage/'.$page->og_image))@endif

@php
    // Everything below is editable in the control panel (Pages > About). The original text is the fallback.
    $extras = $page?->extras ?? [];
    $clean = fn ($rows) => collect($rows)->filter(fn ($r) => filled($r['title'] ?? null))->values();
    $why = $clean(array_key_exists('why', $extras) ? $extras['why'] : \App\Support\AboutDefaults::why())->take(\App\Support\AboutDefaults::MAX_WHY);
    $steps = $clean(array_key_exists('steps', $extras) ? $extras['steps'] : \App\Support\AboutDefaults::steps())->take(\App\Support\AboutDefaults::MAX_STEPS);
    $icons = ['coffee', 'sparkle', 'menu', 'pin', 'coffee', 'sparkle'];
    $cols = [1 => 'lg:grid-cols-2', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4', 5 => 'lg:grid-cols-4', 6 => 'lg:grid-cols-4']; // full class names so Tailwind includes them

    $img = $extras['image'] ?? null;
    $img2 = $extras['image2'] ?? null;
    $mainSrc = $img ? asset('storage/'.$img) : asset('images/placeholders/placeholder-about.svg');
    $mainAlt = $img ? (($extras['image_alt'] ?? '') ?: 'AA Events serving drinks at an event in Lahore') : 'Placeholder photo of the AA Events team';
    $mainW = $img ? ($extras['image_w'] ?? 900) : 900;
    $mainH = $img ? ($extras['image_h'] ?? 1100) : 1100;
@endphp

@section('content')
<x-page-hero eyebrow="About us" :title="$page?->heading ?: 'Drinks that make every event feel special'"
    :intro="$page?->intro ?: 'A Lahore drinks stall for weddings, mehndis, corporate events and parties.'"/>

{{-- Brand story --}}
<section class="section">
    <div class="container-x grid items-center gap-12 lg:grid-cols-2">
        <div data-reveal class="prose-aa order-2 text-lg text-coffee-soft lg:order-1">
            {!! \App\Support\Html::clean($page?->content ?: '<p>AA Events is a Lahore-based drinks stall for weddings and events.</p>') !!}
        </div>
        <div data-reveal class="relative order-1 aspect-[4/5] overflow-hidden bg-coffee lg:order-2">
            <img src="{{ $mainSrc }}" alt="{{ $mainAlt }}" width="{{ $mainW }}" height="{{ $mainH }}"
                 loading="lazy" decoding="async" data-parallax="0.08" class="absolute inset-0 -top-[8%] h-[116%] w-full object-cover">
            <span class="absolute inset-3 border border-gold/35" aria-hidden="true"></span>
            @if ($img2)
                <img src="{{ asset('storage/'.$img2) }}" alt="{{ ($extras['image2_alt'] ?? '') ?: 'More of AA Events at work' }}" width="{{ $extras['image2_w'] ?? 600 }}" height="{{ $extras['image2_h'] ?? 600 }}"
                     loading="lazy" decoding="async" class="absolute bottom-4 left-4 aspect-square w-[38%] border-2 border-cream object-cover shadow-xl">
            @endif
        </div>
    </div>
</section>

@if ($why->isNotEmpty())
<section class="section bg-cream-deep/60">
    <div class="container-x">
        <div class="mx-auto max-w-2xl text-center" data-reveal>
            <p class="eyebrow">Why AA Events</p>
            <h2 class="h-section mt-2">What you can expect from us</h2>
            <div class="ornament mt-5"><i></i></div>
        </div>
        <div class="mt-12 grid gap-6 sm:grid-cols-2 {{ $cols[$why->count()] ?? 'lg:grid-cols-4' }}">
            @foreach ($why as $i => $card)
                <article data-reveal class="frame bg-white p-5 text-center">
                    <x-ico :name="$icons[$i % count($icons)]" class="mx-auto size-10 text-gold-dark"/>
                    <h3 class="mt-4 text-xl">{{ $card['title'] }}</h3>
                    <p class="mt-2 text-coffee-soft">{{ $card['text'] ?? '' }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="dark-section grain section">
    <div class="container-x">
        @if ($steps->isNotEmpty())
        <div class="mx-auto max-w-2xl text-center" data-reveal>
            <p class="eyebrow !text-gold">How it works</p>
            <h2 class="h-section mt-2">From booking to the last sip</h2>
            <div class="ornament mt-5"><i></i></div>
        </div>
        <ol class="mt-12 grid gap-6 sm:grid-cols-2 {{ $cols[$steps->count()] ?? 'lg:grid-cols-4' }}">
            @foreach ($steps as $n => $step)
                <li data-reveal class="border border-gold/40 p-7 text-center">
                    <span class="font-serif text-6xl font-semibold italic leading-none text-gold">{{ $n + 1 }}</span>
                    <h3 class="mt-2 text-xl">{{ $step['title'] }}</h3>
                    <p class="mt-3 text-cream/75">{{ $step['text'] ?? '' }}</p>
                </li>
            @endforeach
        </ol>
        @endif
        <div class="{{ $steps->isNotEmpty() ? 'mt-12' : '' }} flex flex-wrap justify-center gap-3" data-reveal>
            <a href="{{ route('booking.create') }}" class="btn btn-gold">Book Your Event</a>
            <a href="{{ route('contact') }}" class="btn btn-outline">Contact us</a>
        </div>
    </div>
</section>
@endsection
