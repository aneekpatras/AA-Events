@extends('emails.layout')
@section('title', 'Booking request received')
@section('preheader', 'We received your booking request '.$booking->reference)
@section('content')
    <h1 style="font-family:Georgia,'Times New Roman',serif;font-size:24px;color:{{ $site->color('primary') }};margin:0 0 12px;">Thank you, {{ $booking->name }}!</h1>
    <p style="margin:0 0 8px;">We have received your booking request. Here are your details:</p>
    @include('emails.partials.booking-summary')
    @if ($booking->has_estimate)
        <p style="margin:16px 0;font-size:15px;">We will message you on WhatsApp to confirm your date and final price. To reserve your date, please pay the advance below and send us the receipt on WhatsApp.</p>
        @include('emails.partials.advance')
    @else
        <p style="margin:16px 0;font-size:15px;">We will contact you soon to plan the drinks and share the price. We will message you on WhatsApp to confirm your date and final price.</p>
    @endif
    @php $confirmUrl = $booking->customerConfirmUrl(); @endphp
    <p style="text-align:center;margin:24px 0 8px;"><a href="{{ $confirmUrl }}" style="display:inline-block;background:{{ $site->color('primary') }};color:{{ $site->color('background') }};border:2px solid {{ $site->color('accent') }};text-decoration:none;font-weight:bold;font-size:17px;letter-spacing:1px;padding:18px 36px;">CONFIRM MY BOOKING REQUEST</a></p>
    <p style="text-align:center;margin:0 0 16px;font-size:12px;color:{{ $site->palette()['muted'] }};word-break:break-all;">Button not working? Copy this link into your browser:<br><a href="{{ $confirmUrl }}" style="color:{{ $site->color('primary') }};">{{ $confirmUrl }}</a></p>
    <p style="text-align:center;margin:24px 0;"><a href="https://wa.me/{{ $site->whatsapp() }}?text={{ rawurlencode('Hi AA Events! My booking reference is '.$booking->reference) }}" style="display:inline-block;background:{{ $site->color('accent') }};color:{{ $site->color('dark') }};text-decoration:none;font-weight:bold;letter-spacing:1px;padding:14px 28px;">CHAT ON WHATSAPP</a></p>
    @include('emails.partials.policies')
@endsection
