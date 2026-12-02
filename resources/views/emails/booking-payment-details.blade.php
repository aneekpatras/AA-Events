@extends('emails.layout')
@section('title', 'Your price and advance details')
@section('preheader', 'Price and advance details for booking '.$booking->reference)
@section('content')
    <h1 style="font-family:Georgia,'Times New Roman',serif;font-size:24px;color:{{ $site->color('primary') }};margin:0 0 12px;">Your price and advance details</h1>
    <p style="margin:0 0 8px;">Hello {{ $booking->name }}, as discussed, here is the estimate for your event and how to reserve your date.</p>
    @include('emails.partials.booking-summary')
    @include('emails.partials.advance')
    <p style="text-align:center;margin:24px 0;"><a href="https://wa.me/{{ $site->whatsapp() }}?text={{ rawurlencode('Hi AA Events! About booking '.$booking->reference) }}" style="display:inline-block;background:{{ $site->color('accent') }};color:{{ $site->color('dark') }};text-decoration:none;font-weight:bold;letter-spacing:1px;padding:14px 28px;">CHAT ON WHATSAPP</a></p>
    @include('emails.partials.policies')
@endsection
