@extends('emails.layout')

@section('title', 'New website message')
@section('preheader', 'New message from '.$contact->name)

@section('content')
    <h1 style="font-family:Georgia,'Times New Roman',serif;font-size:24px;color:{{ $site->color('primary') }};margin:0 0 12px;">New website message</h1>
    <p style="margin:0 0 16px;">Someone sent a message from the Contact page. You can reply to this email directly.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid {{ $site->color('accent') }};background:{{ $site->color('background') }};">
        <tr><td style="padding:12px 16px;font-size:15px;line-height:1.7;">
            <strong>Name:</strong> {{ $contact->name }}<br>
            <strong>Email:</strong> <a href="mailto:{{ $contact->email }}" style="color:{{ $site->color('primary') }};">{{ $contact->email }}</a><br>
            @if ($contact->phone)<strong>Phone:</strong> <a href="https://wa.me/{{ \App\Rules\PakistaniPhone::digits($contact->phone) }}" style="color:{{ $site->color('primary') }};">{{ $contact->phone }}</a> (tap to WhatsApp)<br>@endif
        </td></tr>
    </table>

    <h2 style="font-family:Georgia,'Times New Roman',serif;font-size:18px;color:{{ $site->color('primary') }};margin:20px 0 6px;">Message</h2>
    <p style="margin:0;white-space:pre-line;">{{ $contact->message }}</p>
@endsection
