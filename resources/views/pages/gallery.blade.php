@extends('layouts.app')

@section('title', 'Gallery | Coffee & Drinks Stalls at Lahore Weddings & Events | AA Events')
@section('description', 'Browse photos of AA Events live coffee, chai and mocktail stalls at weddings, mehndis, corporate events and parties across Lahore.')

@section('content')
<x-page-hero eyebrow="Gallery" title="Moments we've served"
    intro="A look at our drinks at weddings, mehndis, corporate events and parties in Lahore."/>

<section class="section">
    <div class="container-x">
        @if (count($photos) === 0 && count($videos) === 0)
            {{-- Friendly empty state --}}
            <div class="frame mx-auto max-w-xl bg-white p-5 text-center">
                <x-ico name="coffee" class="mx-auto size-12 text-gold-dark"/>
                <h2 class="mt-4 text-2xl">Photos are on their way</h2>
                <p class="mt-2 text-coffee-soft">We are adding photos from our latest events. Meanwhile, see the menu or message us on WhatsApp and we will happily share more.</p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('menu') }}" class="btn btn-outline-dark">See the menu</a>
                    <a href="{{ $site->whatsappUrl() }}" class="btn btn-maroon" target="_blank" rel="noopener">WhatsApp us</a>
                </div>
            </div>
        @else
        <div x-data="gallery(@js($photos), @js($tab), @js(array_column($videos, 'type')))"
             @keydown.escape.window="current !== null && close()"
             @keydown.arrow-right.window="current !== null && step(1)"
             @keydown.arrow-left.window="current !== null && step(-1)">

            @if ($usingPlaceholders)
                <p class="mx-auto mb-8 max-w-2xl border border-dashed border-gold-dark bg-gold/10 px-4 py-3 text-center text-sm italic text-coffee-soft">These are placeholder images. Real event photos will appear here once uploaded in the control panel.</p>
            @endif

            {{-- Photos | Videos tabs (only when there are both) --}}
            @if (count($videos) > 0 && count($photos) > 0)
            <div role="tablist" aria-label="Gallery" class="mb-8 flex justify-center gap-2">
                <button type="button" role="tab" id="tab-photos" @click="setTab('photos')" :aria-selected="tab === 'photos'"
                        :class="tab === 'photos' ? 'bg-maroon text-cream' : 'text-maroon hover:bg-gold/20'"
                        class="min-h-11 border border-maroon px-6 text-sm uppercase tracking-[0.12em] transition">Photos</button>
                <button type="button" role="tab" id="tab-videos" @click="setTab('videos')" :aria-selected="tab === 'videos'"
                        :class="tab === 'videos' ? 'bg-maroon text-cream' : 'text-maroon hover:bg-gold/20'"
                        class="min-h-11 border border-maroon px-6 text-sm uppercase tracking-[0.12em] transition">Videos</button>
            </div>
            @endif

            {{-- Filter by event type (one group per tab) --}}
            @foreach (['photos' => $types, 'videos' => $videoTypes] as $tabName => $tabTypes)
            @if (count($tabTypes) > 1)
            <div x-show="tab === '{{ $tabName }}'" @if ($tab !== $tabName) x-cloak @endif role="group" aria-label="Filter {{ $tabName }} by event type" class="mb-10 flex flex-wrap justify-center gap-2">
                <button type="button" @click="show('all')" :aria-pressed="filter === 'all'"
                        :class="filter === 'all' ? 'bg-maroon text-cream' : 'text-maroon hover:bg-gold/20'"
                        class="min-h-11 border border-maroon px-5 text-sm uppercase tracking-[0.12em] transition">All</button>
                @foreach ($tabTypes as $value => $label)
                    <button type="button" @click="show('{{ $value }}')" :aria-pressed="filter === '{{ $value }}'"
                            :class="filter === '{{ $value }}' ? 'bg-maroon text-cream' : 'text-maroon hover:bg-gold/20'"
                            class="min-h-11 border border-maroon px-5 text-sm uppercase tracking-[0.12em] transition">{{ $label }}</button>
                @endforeach
            </div>
            @endif
            @endforeach

            {{-- Masonry grid (CSS columns). Server-rendered; Alpine adds filtering + lightbox. --}}
            <ul x-show="tab === 'photos'" @if ($tab !== 'photos') x-cloak @endif class="columns-2 gap-3 md:columns-3 md:gap-4 lg:columns-4" aria-live="polite">
                @foreach ($photos as $i => $photo)
                    <li class="mb-3 break-inside-avoid md:mb-4" x-show="filter === 'all' || filter === '{{ $photo['type'] }}'" x-transition.opacity>
                        <a href="{{ $photo['full'] }}" target="_blank" rel="noopener"
                           @click.prevent="open({{ $i }}, $el)"
                           class="gallery-card group relative block bg-coffee" aria-label="View larger: {{ $photo['alt'] }}">
                            <img src="{{ $photo['thumb'] }}" alt="{{ $photo['alt'] }}" width="{{ $photo['w'] }}" height="{{ $photo['h'] }}"
                                 @if (! $photo['placeholder'] && $photo['thumb'] !== $photo['full']) srcset="{{ $photo['thumb'] }} {{ $photo['thumb_w'] }}w, {{ $photo['full'] }} {{ $photo['w'] }}w" sizes="(min-width: 1024px) 25vw, (min-width: 768px) 33vw, 50vw" @endif
                                 loading="lazy" decoding="async" class="h-auto w-full transition duration-700 group-hover:scale-105"
                                 style="aspect-ratio: {{ $photo['w'] }} / {{ $photo['h'] }}">
                            <span class="absolute inset-0 grid place-items-center bg-maroon/0 text-cream opacity-0 transition group-hover:bg-maroon/40 group-hover:opacity-100 group-focus-visible:opacity-100" aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="size-9" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="6"/><path d="M20 20l-4-4M11 8v6M8 11h6"/></svg>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>

            @if (count($videos) > 0)
            {{-- Videos: the file is attached only when the card is near the screen; plays muted while visible --}}
            <ul x-show="tab === 'videos'" @if ($tab !== 'videos') x-cloak @endif class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-live="polite" data-video-grid>
                @foreach ($videos as $video)
                    <li x-show="filter === 'all' || filter === '{{ $video['type'] }}'" x-transition.opacity>
                        <div class="gallery-card relative mx-auto bg-coffee" :class="vertical ? 'aspect-[9/16]' : 'aspect-video'" :style="boxStyle" style="width: min(100%, calc(80vh * 9 / 16)); aspect-ratio: 9 / 16" x-data="videoCard(@js($video['src']), @js((bool) $video['poster']))">
                            <video x-ref="v" muted loop playsinline controls preload="metadata"
                                   @if ($video['poster']) poster="{{ $video['poster'] }}" @endif
                                   aria-label="{{ $video['alt'] }}" class="absolute inset-0 h-full w-full object-contain"></video>
                        </div>
                        <p class="mt-2 text-sm text-coffee-soft">{{ $video['alt'] }}</p>
                    </li>
                @endforeach
            </ul>
            @endif

            <p x-show="tab === 'photos' && visible.length === 0" x-cloak class="mt-6 text-center text-coffee-soft">No photos for this event type yet: check back soon!</p>
            <p x-show="tab === 'videos' && videoCount === 0" x-cloak class="mt-6 text-center text-coffee-soft">No videos for this event type yet: check back soon!</p>

            {{-- Lightbox --}}
            <div x-show="current !== null" x-cloak x-transition.opacity role="dialog" aria-modal="true" aria-label="Photo viewer"
                 class="fixed inset-0 z-[110] flex flex-col bg-coffee/95 backdrop-blur-sm"
                 @touchstart.passive="swipeStart($event)" @touchend.passive="swipeEnd($event)">
                <template x-if="current !== null">
                    <div class="flex h-full flex-col" x-trap.noscroll="current !== null">
                        <div class="flex items-center justify-between px-4 py-3 text-cream">
                            <p class="text-sm tracking-widest" x-text="position" aria-live="polite"></p>
                            <button type="button" @click="close()" class="grid size-12 place-items-center text-cream hover:text-gold" aria-label="Close photo viewer">
                                <svg viewBox="0 0 24 24" class="size-7" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 5l14 14M19 5L5 19"/></svg>
                            </button>
                        </div>
                        <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-16" @click.self="close()">
                            <button type="button" @click="step(-1)" class="absolute left-1 z-10 grid size-12 place-items-center bg-coffee/60 text-cream hover:text-gold sm:left-4" aria-label="Previous photo">
                                <svg viewBox="0 0 24 24" class="size-7" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M15 5l-7 7 7 7"/></svg>
                            </button>
                            <img :src="item.full" :alt="item.alt" class="max-h-full max-w-full object-contain shadow-2xl">
                            <button type="button" @click="step(1)" class="absolute right-1 z-10 grid size-12 place-items-center bg-coffee/60 text-cream hover:text-gold sm:right-4" aria-label="Next photo">
                                <svg viewBox="0 0 24 24" class="size-7" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 5l7 7-7 7"/></svg>
                            </button>
                        </div>
                        <p class="px-4 py-4 text-center text-sm text-cream/80" x-text="item.alt"></p>
                    </div>
                </template>
            </div>
        </div>
        @endif
    </div>
</section>

<section class="dark-section grain section text-center">
    <div class="container-x" data-reveal>
        <p class="eyebrow !text-gold">Your event next?</p>
        <h2 class="h-section mt-2">Let's make your event unforgettable</h2>
        <a href="{{ route('booking.create') }}" class="btn btn-gold mt-8">Book Your Event</a>
    </div>
</section>
@endsection
