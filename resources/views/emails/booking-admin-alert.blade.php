@extends('emails.layout')
@section('title', 'New booking')
@section('preheader', 'New booking '.$booking->reference.' from '.$booking->name)
@section('content')
    <h1 style="font-family:Georgia,'Times New Roman',serif;font-size:24px;color:{{ $site->color('primary') }};margin:0 0 12px;">New booking request</h1>
    <p style="margin:0 0 8px;">{{ $booking->name }} just booked an event for <strong>{{ $booking->event_date->format('d M Y') }}</strong>. Status: <strong>pending</strong>. Reply to this email to reach the customer.</p>
    <p style="margin:0 0 8px;padding:10px 14px;background:{{ $booking->has_estimate ? $site->color('background') : '#fff3cd' }};border-left:4px solid {{ $site->color('accent') }};font-size:15px;">
        @if ($booking->has_estimate)
            <strong>With estimate: Rs. {{ number_format($booking->estimated_total) }}</strong>
            @if ($booking->advance_amount !== null) &middot; Advance requested: <strong>Rs. {{ number_format($booking->advance_amount) }}</strong> ({{ $booking->advance_percent }}%) &middot; Remaining: Rs. {{ number_format($booking->advanceRemaining()) }}@endif
        @else
            <strong>ENQUIRY: no drinks chosen.</strong> Please call or WhatsApp the customer to plan the drinks and share the price.
        @endif
    </p>
    @include('emails.partials.booking-summary', ['notesLabel' => 'Customer notes'])
    @if (filled($booking->email))<p style="margin:6px 0;font-size:15px;"><strong>Email:</strong> <a href="mailto:{{ $booking->email }}" style="color:{{ $site->color('primary') }};">{{ $booking->email }}</a></p>@endif
    <p style="text-align:center;margin:24px 0;">
        <a href="https://wa.me/{{ $booking->whatsappNumber() }}?text={{ rawurlencode('Hi '.$booking->name.', this is AA Events about your booking '.$booking->reference.'.') }}" style="display:inline-block;background:#25D366;color:#0b2f17;text-decoration:none;font-weight:bold;padding:14px 24px;margin:4px;">WHATSAPP CUSTOMER</a>
        <a href="{{ url('/'.config('app.admin_path')) }}" style="display:inline-block;background:{{ $site->color('primary') }};color:{{ $site->color('background') }};text-decoration:none;font-weight:bold;padding:14px 24px;margin:4px;">OPEN CONTROL PANEL</a>
    </p>
@endsection
