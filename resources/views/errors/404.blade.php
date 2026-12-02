@extends('layouts.app')

@section('title', 'Page not found | AA Events')
@section('description', 'This page could not be found. Visit the AA Events home page, menu or booking page.')
@section('noindex', '1')
@section('no_auto_qe', '1')

@section('content')
<section class="dark-section grain grid min-h-[75vh] place-items-center px-5 pb-16 pt-32 text-center">
    <div class="max-w-xl">
        <p class="eyebrow !text-gold">Oops</p>
        <h1 class="h-display mt-2 !text-cream">We could not find that page</h1>
        <div class="ornament mt-5"><i></i></div>
        <p class="mt-5 text-lg text-cream/85">The link may be old or mistyped. Here are some places that will help:</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="btn btn-gold">Home</a>
            <a href="{{ route('menu') }}" class="btn btn-outline">See the menu</a>
            <a href="{{ route('booking.create') }}" class="btn btn-outline">Book your event</a>
        </div>
        <p class="mt-8 text-sm text-cream/70">Or call / WhatsApp us on <a class="text-gold underline" href="tel:{{ preg_replace('/[^\d+]/', '', $site->phone()) }}">{{ $site->phone() }}</a>.</p>
    </div>
</section>
@endsection
