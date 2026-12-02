@extends('emails.layout')

@section('title', 'Your login code')
@section('preheader', 'Your AA Events admin login code is '.$code)

@section('content')
    <h1 style="font-family:Georgia,'Times New Roman',serif;font-size:24px;color:{{ $site->color('primary') }};margin:0 0 12px;">Your login code</h1>
    <p style="margin:0 0 20px;">Hello {{ $user->name }}, use this code to finish signing in to the AA Events control panel:</p>

    <div style="text-align:center;margin:24px 0;">
        <span style="display:inline-block;font-family:'Courier New',monospace;font-size:36px;letter-spacing:10px;font-weight:bold;color:{{ $site->color('primary') }};background-color:{{ $site->color('background') }};border:1px solid {{ $site->color('accent') }};padding:14px 26px;">{{ $code }}</span>
    </div>

    <p style="margin:0 0 12px;">This code works for <strong>{{ $minutes }} minutes</strong> and can be used only once.</p>
    <p style="margin:0;font-size:14px;color:{{ $site->palette()['muted'] }};">If you did not try to sign in, please ignore this email and tell the website owner. Never share this code with anyone.</p>
@endsection
