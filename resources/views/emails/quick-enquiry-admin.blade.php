@extends('emails.layout')

@section('title', 'New quick enquiry')
@section('preheader', 'New quick enquiry from '.$enquiry->name)

@section('content')
    <h1 style="font-family:Georgia,'Times New Roman',serif;font-size:24px;color:{{ $site->color('primary') }};margin:0 0 12px;">New quick enquiry</h1>
    <p style="margin:0 0 16px;">Someone left their number on the website. Please call them soon.</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid {{ $site->color('accent') }};background:{{ $site->color('background') }};">
        <tr><td style="padding:12px 16px;font-size:15px;line-height:1.7;">
            <strong>Name:</strong> {{ $enquiry->name }}<br>
            <strong>Phone:</strong> {{ $enquiry->phone }}<br>
            @if ($enquiry->email)<strong>Email:</strong> {{ $enquiry->email }}<br>@endif
            <strong>Event type:</strong> {{ $enquiry->eventTypeLabel() }}<br>
            @if ($enquiry->page_url)<strong>Page:</strong> {{ $enquiry->page_url }}<br>@endif
        </td></tr>
    </table>
    <p style="text-align:center;margin:24px 0;">
        <a href="https://wa.me/{{ $enquiry->whatsappDigits() }}" style="display:inline-block;background:{{ $site->color('accent') }};color:{{ $site->color('dark') }};text-decoration:none;font-weight:bold;letter-spacing:1px;padding:14px 28px;margin:4px;">WHATSAPP</a>
        <a href="tel:{{ $enquiry->phone }}" style="display:inline-block;background:{{ $site->color('primary') }};color:{{ $site->color('background') }};text-decoration:none;font-weight:bold;letter-spacing:1px;padding:14px 28px;margin:4px;">CALL NOW</a>
    </p>
@endsection
