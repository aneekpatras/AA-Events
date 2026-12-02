@extends('layouts.app')
@section('hide_qe', '1')

@section('title', 'Confirm your booking request | AA Events')
@section('description', 'Confirm your AA Events booking request.')
@section('noindex', '1')

@section('content')
<x-page-hero eyebrow="{{ $state === 'done' ? 'Thank you' : 'Your booking request' }}"
    :title="['ask' => 'Confirm your booking request', 'done' => 'Thank you, you are confirmed', 'closed' => 'This booking is closed', 'invalid' => 'This link has expired'][$state]"
    :intro="$booking ? 'Reference '.$booking->reference : 'Do not worry, you can still reach us on WhatsApp.'"/>

<section class="section !pt-10">
    <div class="container-x max-w-3xl space-y-8">
        <div class="frame bg-white p-5 text-center">
            @if ($state === 'ask')
                <h2 class="text-2xl">Is this your booking request?</h2>
                <p class="mx-auto mt-2 max-w-lg text-coffee-soft">Check the details below, then press the button. This does not book the date yet: we will message you on WhatsApp to finalise it.</p>
                <form method="POST" action="{{ request()->fullUrl() }}" class="mt-6">
                    @csrf
                    <button type="submit" class="btn btn-gold w-full sm:w-auto">Yes, confirm</button>
                </form>
            @elseif ($state === 'done')
                <h2 class="text-2xl">Thank you!</h2>
                <p class="mx-auto mt-2 max-w-lg text-coffee-soft">Your request is confirmed from your side. We will message you on WhatsApp to finalise the date and price.</p>
            @elseif ($state === 'closed')
                <p class="mx-auto max-w-lg text-coffee-soft">This booking is no longer open, so nothing was changed. If you would like to book again or have a question, please message us on WhatsApp.</p>
            @else
                <p class="mx-auto max-w-lg text-coffee-soft">This confirmation link is not valid any more (links last 14 days). Please message us on WhatsApp with your booking reference and we will help you.</p>
            @endif
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" data-no-transition class="btn mt-6 w-full bg-[#25D366] !text-coffee hover:bg-[#1da851] sm:w-auto">Chat on WhatsApp</a>
        </div>

        @if ($booking && $state !== 'closed')
        <div class="frame bg-white p-5">
            <h2 class="text-2xl">Your booking</h2>
            <dl class="mt-4 grid gap-x-8 gap-y-2 sm:grid-cols-2">
                <div><dt class="text-sm text-coffee-soft">Date</dt><dd class="font-semibold">{{ $booking->event_date->format('l, d F Y') }}</dd></div>
                <div><dt class="text-sm text-coffee-soft">Event</dt><dd class="font-semibold">{{ $booking->eventTypeLabel() }} · {{ $booking->guests }} guests</dd></div>
                <div class="sm:col-span-2"><dt class="text-sm text-coffee-soft">Venue</dt><dd class="font-semibold">{{ $booking->venue }}, {{ $booking->area }}, Lahore</dd></div>
                <div><dt class="text-sm text-coffee-soft">Name</dt><dd class="font-semibold">{{ $booking->name }}</dd></div>
                @if ($booking->has_estimate)<div><dt class="text-sm text-coffee-soft">Estimated total</dt><dd class="font-semibold">Rs. {{ number_format($booking->estimated_total) }} · {{ $booking->total_cups }} cups</dd></div>@endif
            </dl>
            <ul class="mt-4 text-coffee-soft">
                @foreach ($booking->items as $item)<li>{{ $item->item_name }} × {{ $item->quantity }}</li>@endforeach
            </ul>
        </div>
        @endif
        <p class="text-center"><a href="{{ route('home') }}" class="btn btn-outline-dark">Back to home</a></p>
    </div>
</section>
@endsection
