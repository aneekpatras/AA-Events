@extends('layouts.app')
@section('title', $title.' | AA Events')
@section('noindex', '1')
@section('content')
    <section class="dark-section grain grid min-h-[70vh] place-items-center px-5 pt-28 text-center">
        <div>
            <p class="eyebrow">Coming soon</p>
            <h1 class="h-display">{{ $title }}</h1>
            <p class="mx-auto mt-4 max-w-md text-cream/80">This page is being prepared. Meanwhile, chat with us on WhatsApp.</p>
            <a class="btn btn-gold mt-8" href="{{ $site->whatsappUrl() }}">WhatsApp us</a>
        </div>
    </section>
@endsection
