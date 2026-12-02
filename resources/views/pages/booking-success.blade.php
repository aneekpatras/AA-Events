@extends('layouts.app')
@section('hide_qe', '1')

@section('title', 'Booking request received | AA Events')
@section('description', 'Your AA Events booking request has been received.')
@section('noindex', '1')

@php
    $showAdvance = $booking->has_estimate && $booking->advance_amount !== null;
    $waIcon = '<svg viewBox="0 0 24 24" class="size-5" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.600 15L2 22l5.200-1.400A10 10 0 1 0 12 2zm5 13.800c-.2.600-1.200 1.100-1.700 1.200-.500.100-1.100.100-3.500-.900-3-1.300-4.900-4.400-5-4.600-.2-.2-1.200-1.600-1.200-3s.7-2.100 1-2.400c.2-.3.500-.3.700-.3h.5c.2 0 .4 0 .6.500l.8 2c.1.2.1.400 0 .5l-.4.600-.3.400c-.1.200-.3.300-.1.600.2.300.8 1.300 1.700 2.100 1.200 1 2.100 1.300 2.400 1.500.3.100.5.100.6-.1l.9-1.100c.2-.2.400-.2.600-.1l2 1c.3.100.5.200.5.300.1.200.1.700-.1 1.300z"/></svg>';
@endphp

@section('content')
<x-page-hero eyebrow="Thank you" title="Booking request received!"
    :intro="$booking->has_estimate
        ? 'Your request is received. To reserve your date, please pay the advance below and send us the receipt on WhatsApp.'
        : 'Your request is received. We will contact you on WhatsApp or by phone to plan your drinks and share the price and advance details.'">
    <p data-rise class="mt-6 inline-block border border-gold px-6 py-3 font-mono text-2xl tracking-widest text-gold">{{ $booking->reference }}</p>
</x-page-hero>

<section class="section !pt-10">
    <div class="container-x max-w-3xl space-y-8">
        @if ($showAdvance)
            <div class="frame bg-white p-5 text-center sm:p-5">
                <h2 class="text-2xl">Advance to reserve your date</h2>
                <dl class="mx-auto mt-4 grid max-w-xl gap-3 text-left sm:grid-cols-3">
                    <div class="border border-gold/30 p-3"><dt class="text-sm text-coffee-soft">Estimated total</dt><dd class="font-serif text-xl font-bold">Rs. {{ number_format($booking->estimated_total) }}</dd></div>
                    <div class="border-2 border-maroon bg-gold/10 p-3"><dt class="text-sm text-coffee-soft">Advance to pay</dt><dd class="font-serif text-2xl font-bold text-maroon">Rs. {{ number_format($booking->advance_amount) }}</dd></div>
                    <div class="border border-gold/30 p-3"><dt class="text-sm text-coffee-soft">Remaining</dt><dd class="font-serif text-xl font-bold">Rs. {{ number_format($booking->advanceRemaining()) }}</dd></div>
                </dl>
                @if ($note = $site->advanceNote($booking->advance_percent))<p class="mx-auto mt-3 max-w-xl text-sm text-coffee-soft">{{ $note }}</p>@endif

                <h3 class="mt-8 text-xl">How to pay</h3>
                @if ($site->payIntro())<p class="mx-auto mt-1 max-w-xl text-coffee-soft">{{ $site->payIntro() }}</p>@endif
                @if ($accounts->isNotEmpty())
                    @include('partials.pay-accounts')
                @else
                    <p class="mt-3 text-coffee-soft">We will share our payment details with you on WhatsApp.</p>
                @endif

                <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <a href="{{ $receiptUrl }}" target="_blank" rel="noopener" data-no-transition class="btn w-full bg-[#25D366] !text-coffee hover:bg-[#1da851] sm:w-auto">{!! $waIcon !!} Send payment receipt on WhatsApp</a>
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" data-no-transition class="btn btn-outline-dark w-full sm:w-auto">Send details on WhatsApp</a>
                </div>
                @if (filled($booking->email))<p class="mt-3 text-sm text-coffee-soft">A confirmation email is also on its way to <strong>{{ $booking->email }}</strong>.</p>@endif
            </div>
        @else
            <div class="frame bg-white p-5 text-center sm:p-5">
                <h2 class="text-2xl">{{ $booking->has_estimate ? 'Send us your details' : 'What happens next' }}</h2>
                <p class="mx-auto mt-2 max-w-lg text-coffee-soft">
                    @if ($booking->has_estimate)
                        Tap the button to send us your booking details on WhatsApp.
                    @else
                        You can also message us now.
                    @endif
                </p>
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" data-no-transition class="btn mt-6 w-full bg-[#25D366] !text-coffee hover:bg-[#1da851] sm:w-auto">{!! $waIcon !!} Send details on WhatsApp</a>
                @if (filled($booking->email))<p class="mt-3 text-sm text-coffee-soft">A confirmation email is also on its way to <strong>{{ $booking->email }}</strong>.</p>@endif
            </div>
        @endif

        <div class="frame bg-white p-5 sm:p-5">
            <h2 class="text-2xl">Your booking</h2>
            <dl class="mt-4 grid gap-x-8 gap-y-2 sm:grid-cols-2">
                <div><dt class="text-sm text-coffee-soft">Date</dt><dd class="font-semibold">{{ $booking->event_date->format('l, d F Y') }}</dd></div>
                <div><dt class="text-sm text-coffee-soft">Event</dt><dd class="font-semibold">{{ $booking->eventTypeLabel() }} · {{ $booking->guests }} guests</dd></div>
                <div class="sm:col-span-2"><dt class="text-sm text-coffee-soft">Venue</dt><dd class="font-semibold">{{ $booking->venue }}, {{ $booking->area }}, Lahore</dd></div>
                <div><dt class="text-sm text-coffee-soft">Name</dt><dd class="font-semibold">{{ $booking->name }}</dd></div>
                <div><dt class="text-sm text-coffee-soft">Phone</dt><dd class="font-semibold">{{ $booking->phone }}</dd></div>
            </dl>
            @if ($booking->has_estimate)
                <table class="mt-6 w-full text-left">
                    <thead><tr class="border-b border-gold/35 text-sm text-coffee-soft"><th class="py-2 font-normal">Drink</th><th class="py-2 text-center font-normal">Cups</th><th class="py-2 text-right font-normal">Price</th></tr></thead>
                    <tbody>
                        @foreach ($booking->items as $item)
                            <tr class="border-b border-gold/20"><td class="py-2">{{ $item->item_name }}</td><td class="py-2 text-center">{{ $item->quantity }}</td><td class="py-2 text-right">Rs. {{ number_format($item->unit_price * $item->quantity) }}</td></tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        @if ($booking->discount_percent > 0)<tr><td colspan="2" class="py-2 text-green-800">Bulk discount ({{ $booking->discount_percent }}%) included</td><td></td></tr>@endif
                        <tr class="font-serif text-xl font-bold text-maroon"><td class="pt-3">Estimated total</td><td class="pt-3 text-center">{{ $booking->total_cups }}</td><td class="pt-3 text-right">Rs. {{ number_format($booking->estimated_total) }}</td></tr>
                    </tfoot>
                </table>
            @else
                <p class="mt-4 text-coffee-soft">No drinks chosen yet. We will plan them together with you.</p>
            @endif
        </div>

        @if ($booking->has_estimate && $site->refundText())
            <div class="text-sm text-coffee-soft"><p><strong class="text-coffee">Refunds:</strong> {{ $site->refundText() }} <a class="underline" href="{{ route('terms') }}">Read the full terms</a></p></div>
        @endif

        @if ($site->advancePaymentPolicy() || $site->cancellationPolicy())
            <div class="text-sm text-coffee-soft">
                @if ($site->advancePaymentPolicy())<p><strong class="text-coffee">Advance payment:</strong> {{ $site->advancePaymentPolicy() }}</p>@endif
                @if ($site->cancellationPolicy())<p class="mt-1"><strong class="text-coffee">Cancellation:</strong> {{ $site->cancellationPolicy() }}</p>@endif
            </div>
        @endif

        <p class="text-center"><a href="{{ route('home') }}" class="btn btn-outline-dark">Back to home</a></p>
    </div>
</section>
@endsection
