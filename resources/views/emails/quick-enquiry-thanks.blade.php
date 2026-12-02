@extends('emails.layout')

@section('title', 'Thank you')
@section('preheader', 'We received your enquiry')

@section('content')
    <h1 style="font-family:Georgia,'Times New Roman',serif;font-size:24px;color:{{ $site->color('primary') }};margin:0 0 12px;">Thank you, {{ $enquiry->name }}!</h1>
    <p style="margin:0 0 16px;">We have received your enquiry and will contact you soon on {{ $enquiry->phone }}.</p>
    <p style="text-align:center;margin:24px 0;"><a href="https://wa.me/{{ $site->whatsapp() }}" style="display:inline-block;background:{{ $site->color('accent') }};color:{{ $site->color('dark') }};text-decoration:none;font-weight:bold;letter-spacing:1px;padding:14px 28px;">CHAT ON WHATSAPP</a></p>
@endsection
