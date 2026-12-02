@extends('emails.layout')
@php $confirmed = $status === \App\Enums\BookingStatus::Confirmed; @endphp
@section('title', $confirmed ? 'Booking confirmed' : 'Booking cancelled')
@section('preheader', $confirmed ? 'Your booking is confirmed' : 'Your booking has been cancelled')
@section('content')
    @if ($confirmed)
        <h1 style="font-family:Georgia,'Times New Roman',serif;font-size:24px;color:{{ $site->color('primary') }};margin:0 0 12px;">Your booking is confirmed</h1>
        <p style="margin:0 0 8px;">Great news, {{ $booking->name }}! We are all set for your event. We will see you on <strong>{{ $booking->event_date->format('l, d F Y') }}</strong>.</p>
    @else
        <h1 style="font-family:Georgia,'Times New Roman',serif;font-size:24px;color:{{ $site->color('primary') }};margin:0 0 12px;">Your booking has been cancelled</h1>
        <p style="margin:0 0 8px;">Hello {{ $booking->name }}, your booking below has been cancelled. If this is a surprise or you would like to rebook, please message us on WhatsApp.</p>
    @endif
    @include('emails.partials.booking-summary')
    <p style="text-align:center;margin:24px 0;"><a href="https://wa.me/{{ $site->whatsapp() }}?text={{ rawurlencode('Hi AA Events! About booking '.$booking->reference) }}" style="display:inline-block;background:{{ $site->color('accent') }};color:{{ $site->color('dark') }};text-decoration:none;font-weight:bold;letter-spacing:1px;padding:14px 28px;">CHAT ON WHATSAPP</a></p>
    @include('emails.partials.policies')
@endsection
