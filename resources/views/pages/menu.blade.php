@extends('layouts.app')

@section('title', 'Drinks Menu & Prices | Coffee, Chai, Mocktails in Lahore | AA Events')
@section('description', 'See the AA Events menu: cappuccino, café latte, karak chai, iced teas, juices and mocktails for weddings and events in Lahore. Rs. 200–300 per cup, minimum '.$site->minCups().' cups.')

@section('content')
<x-page-hero eyebrow="Our Menu" title="Fresh drinks, made live at your event"
    :intro="'Coffee, chai, iced teas, juices and mocktails, priced per cup.'"/>

{{-- Category quick links (sticky on scroll) --}}
@if ($categories->count() > 1)
<nav aria-label="Menu categories" class="sticky top-[60px] z-30 border-b border-gold/40 bg-cream/95 backdrop-blur">
    <ul class="container-x flex gap-2 overflow-x-auto py-3 text-sm uppercase tracking-[0.12em] [scrollbar-width:none]">
        @foreach ($categories as $category)
            <li class="shrink-0"><a href="#{{ $category->slug }}" class="inline-flex min-h-10 items-center border border-gold/35 px-4 py-2 text-maroon transition hover:bg-gold hover:text-coffee">{{ $category->name }}</a></li>
        @endforeach
    </ul>
</nav>
@endif

<section class="section">
    <div class="container-x">
        {{-- The most important facts, up front --}}
        <div data-reveal class="frame mx-auto mb-14 flex max-w-3xl flex-col items-center gap-2 bg-white px-6 py-6 text-center sm:flex-row sm:justify-center sm:gap-8">
            <p class="font-serif text-xl text-maroon"><strong>Min. order {{ $site->minCups() }} cups</strong> <span class="text-coffee-soft">(mix any drinks)</span></p>
            <span class="hidden h-8 w-px bg-gold/60 sm:block"></span>
            <p class="text-coffee-soft">Bulk discounts available: <a class="font-semibold text-maroon underline" href="{{ $site->whatsappUrl('Hi AA Events! I would like custom pricing for a bigger order.') }}" target="_blank" rel="noopener">contact us for custom pricing</a>.</p>
        </div>

        @forelse ($categories as $category)
            <div id="{{ $category->slug }}" class="scroll-mt-32 {{ ! $loop->first ? 'mt-20' : '' }}">
                <div class="text-center" data-reveal>
                    <h2 class="h-section">{{ $category->name }}</h2>
                    <div class="ornament mt-4"><i></i></div>
                    @if ($category->description)<p class="mx-auto mt-3 max-w-xl text-coffee-soft">{{ $category->description }}</p>@endif
                </div>

                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($category->items as $item)
                        <x-drink-card :item="$item" data-reveal data-tilt/>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="frame mx-auto max-w-xl bg-white p-5 text-center">
                <h2 class="text-2xl">Our menu is being updated</h2>
                <p class="mt-2 text-coffee-soft">Please message us on WhatsApp and we will share today's drinks and prices.</p>
                <a href="{{ $site->whatsappUrl() }}" class="btn btn-maroon mt-6" target="_blank" rel="noopener">WhatsApp us</a>
            </div>
        @endforelse

        <p data-reveal class="mx-auto mt-16 max-w-2xl text-center text-sm text-coffee-soft">Prices are in PKR per cup.</p>
    </div>
</section>

<section class="dark-section grain section text-center">
    <div class="container-x" data-reveal>
        <p class="eyebrow !text-gold">Ready when you are</p>
        <h2 class="h-section mt-2">Ready to book?</h2>
        <p class="mx-auto mt-4 max-w-xl text-cream/80">Send a request in one minute.</p>
        <a href="{{ route('booking.create') }}" class="btn btn-gold mt-8">Book Your Event</a>
    </div>
</section>
@endsection
