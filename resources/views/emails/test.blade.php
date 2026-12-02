@extends('emails.layout')
@section('title', 'Test email')
@section('preheader', 'Your AA Events email settings work')
@section('content')
    <h1 style="font-family:Georgia,'Times New Roman',serif;font-size:24px;color:{{ $site->color('primary') }};margin:0 0 12px;">It works!</h1>
    <p style="margin:0 0 12px;">This is a test email from your AA Events website. If you can read this, your email settings are correct and booking emails will reach customers.</p>
    <p style="margin:0;font-size:14px;color:{{ $site->palette()['muted'] }};">Sent on {{ now()->format('d M Y, h:i A') }} from {{ config('app.url') }}</p>
@endsection