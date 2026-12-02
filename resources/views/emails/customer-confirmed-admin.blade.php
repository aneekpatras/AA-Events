@extends('emails.layout')
@section('title', 'Customer confirmed')
@section('preheader', $booking->name.' confirmed request '.$booking->reference)
@section('content')
    <h1 style="font-family:Georgia,'Times New Roman',serif;font-size:24px;color:{{ $site->color('primary') }};margin:0 0 12px;">Customer confirmed their request</h1>
    <p style="margin:0 0 8px;"><strong>{{ $booking->name }}</strong> pressed "Confirm my booking request" in their email.</p>
    <p style="margin:0 0 8px;font-size:15px;line-height:1.8;"><strong>Reference:</strong> {{ $booking->reference }}<br><strong>Name:</strong> {{ $booking->name }}<br><strong>Phone:</strong> {{ $booking->phone }}<br><strong>Event date:</strong> {{ $booking->event_date->format('l, d F Y') }}</p>
    <p style="margin:12px 0;padding:12px 14px;background:{{ $site->color('background') }};border-left:4px solid {{ $site->color('accent') }};font-size:14px;">The booking is still <strong>pending</strong>. Message the customer on WhatsApp to agree the date and final price, then confirm it in the control panel.</p>
    <p style="text-align:center;margin:24px 0;">
        <a href="https://wa.me/{{ $booking->whatsappNumber() }}?text={{ rawurlencode('Hi '.$booking->name.', this is AA Events about your booking '.$booking->reference.'.') }}" style="display:inline-block;background:#25D366;color:#0b2f17;text-decoration:none;font-weight:bold;padding:14px 24px;margin:4px;">WHATSAPP CUSTOMER</a>
        <a href="{{ url('/'.config('app.admin_path')) }}" style="display:inline-block;background:{{ $site->color('primary') }};color:{{ $site->color('background') }};text-decoration:none;font-weight:bold;padding:14px 24px;margin:4px;">OPEN CONTROL PANEL</a>
    </p>
@endsection
