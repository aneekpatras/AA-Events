@extends('layouts.app')

@section('title', 'Terms & Booking Conditions | AA Events Lahore')
@section('description', 'Booking terms for AA Events live coffee and drinks stalls in Lahore: minimum order, pricing, advance payment and cancellation.')

@section('content')
<x-page-hero title="Terms & booking conditions" intro="Please read these before booking your event."/>

<section class="section">
    <div class="container-x max-w-3xl">
        <div class="prose-aa text-lg text-coffee-soft">
            <h2>Our service</h2>
            <p>AA Events provides live coffee, tea, juice and mocktails at events anywhere in <strong>Lahore</strong>. We cannot accept bookings for venues outside Lahore.</p>

            <h2>Orders and prices</h2>
            <ul>
                <li>Choosing drinks on the booking form is optional. If you choose drinks, the minimum order is <strong>{{ $site->minCups() }} cups</strong> in total.</li>
                <li>Prices on the website are in Pakistani Rupees (PKR) per cup. Bulk discounts may apply to larger orders.</li>
                <li>The price shown on the booking form is an <strong>estimate</strong>. Guest numbers can change, so the final quantity and price are agreed with you after we talk.</li>
                <li>A booking request is not confirmed until we confirm it with you.</li>
            </ul>

            <h2>Advance payment</h2>
            <p class="{{ str_contains($site->advancePaymentPolicy(), 'EDIT ME') ? 'edit-me' : '' }}">{{ $site->advancePaymentPolicy() ?: 'Details of any advance payment are shared with you when we confirm your booking.' }}</p>

            <h2>Refunds</h2>
            <p>{{ $site->refundText() }}</p>

            <h2>Cancellation</h2>
            <p class="{{ str_contains($site->cancellationPolicy(), 'EDIT ME') ? 'edit-me' : '' }}">{{ $site->cancellationPolicy() ?: 'Please message us on WhatsApp as early as possible if you need to cancel or change your booking.' }}</p>

            <h2>Questions</h2>
            <p>Call or WhatsApp us on <a href="tel:{{ preg_replace('/[^\d+]/', '', $site->phone()) }}">{{ $site->phone() }}</a>.</p>
        </div>
    </div>
</section>
@endsection
