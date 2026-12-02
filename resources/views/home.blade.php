@extends('layouts.app')

@section('title', 'Coffee Stall for Weddings & Events in Lahore | AA Events')
@section('description', 'Live coffee bar, chai, juice and mocktail stalls for weddings, mehndis and events across Lahore. Trained baristas, fresh drinks, easy online booking. Min. '.$site->minCups().' cups.')

@php
    // Everything below the hero is edited in the control panel (Website > Home page). The original words are the defaults.
    $hc = app(\App\Services\HomeContent::class);
    $c = $hc->get();
    $sec = $c['sections'];
    $h = $sec['hero'];
    $visible = $hc->visible();
@endphp

@if (in_array('faq', $visible, true))
@push('jsonld')
    <x-json-ld :data="app(\App\Support\StructuredData::class)->faqPage($faqs->map(fn ($f) => ['question' => $f->question, 'answer' => $f->answer])->all())"/>
@endpush
@endif

@section('content')

{{-- ================= HERO (full-bleed background video; the poster is painted first and stays if the video cannot play) ================= --}}
@php $videoFile = $site->heroVideoFileUrl(); $videoId = $site->heroVideoId(); $poster = $site->heroPosterUploaded(); @endphp
@push('head')@if ($poster)<link rel="preload" as="image" href="{{ $poster }}" fetchpriority="high">@endif@if ($videoId)<link rel="preconnect" href="https://www.youtube-nocookie.com">@endif @endpush
<section data-hero class="relative isolate flex min-h-[100svh] items-center overflow-hidden bg-[#14110f] text-cream">
    <div class="absolute inset-0 -z-20" aria-hidden="true">
        @if ($poster)<img src="{{ $poster }}" alt="" width="1600" height="900" fetchpriority="high" decoding="async" class="absolute inset-0 h-full w-full object-cover">@endif
        @if ($videoFile)
            {{-- Your own video file: the tiny script below attaches the file at once (unless reduced motion / data saver / slow network), so nothing is downloaded for those visitors. The poster stays until it is really playing. --}}
            <video id="hero-video-file" class="hero-video-file" autoplay muted loop playsinline preload="auto" @if ($poster) poster="{{ $poster }}" @endif disablepictureinpicture tabindex="-1" aria-hidden="true" width="1920" height="1080" data-src="{{ $videoFile }}" data-type="{{ $site->heroVideoFileMime() }}"></video>
            <script>(function(){var v=document.getElementById('hero-video-file'),c=navigator.connection;if(matchMedia('(prefers-reduced-motion: reduce)').matches||(c&&(c.saveData||/^(slow-2g|2g|3g)$/.test(c.effectiveType||'')))){v.remove();return;}var s=document.createElement('source');s.src=v.dataset.src;s.type=v.dataset.type;v.appendChild(s);})();</script>
        @elseif ($videoId)
            <div id="hero-video" data-video-id="{{ $videoId }}" class="hero-video"></div>
        @endif
    </div>
    {{-- Light neutral scrim (about 30% black) + soft text-shadow keep the text readable without tinting the video --}}
    <div class="absolute inset-0 -z-10 bg-black/30" aria-hidden="true"></div>

    <div class="container-x hero-text relative py-32 lg:py-24">
        <div class="max-w-xl">
            <p data-rise class="eyebrow !text-gold">{{ $h['eyebrow'] }}</p>
            <h1 data-rise class="h-display mt-3 !text-cream">{{ $h['heading'] }}</h1>
            <p data-rise class="mt-5 max-w-md text-lg text-cream">{{ $h['subtitle'] }}@if (filled($h['text'])). {{ $h['text'] }}@endif</p>
            <div data-rise class="mt-8 flex flex-wrap gap-3">
                @if (filled($h['button1_label']))<a href="{{ $hc->link($h['button1_link'], route('booking.create')) }}" class="btn btn-gold">{{ $h['button1_label'] }}</a>@endif
                @if (filled($h['button2_label']))<a href="{{ $hc->link($h['button2_link'], route('menu')) }}" class="btn btn-outline">{{ $h['button2_label'] }}</a>@endif
            </div>
            <ul data-rise class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-cream">
                @foreach ([['pin', 0], ['coffee', 1], ['sparkle', 2]] as [$bIcon, $bi])
                    @php $bText = trim((string) ($h['badges'][$bi] ?? '')); @endphp
                    @continue($bText === '' || ($bi === 2 && ! $hasDiscounts && $bText === 'Bulk discounts available'))
                    <li class="flex items-center gap-2"><x-ico name="{{ $bIcon }}" class="size-4 text-gold"/> {{ $hc->plain($bText) }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</section>

@foreach ($visible as $key)
    @include('home.sections.'.$key, ['s' => $sec[$key]])
@endforeach
@endsection
