{{--
  Reusable branded email layout for AA Events.
  Table-based with INLINE CSS so it renders in Gmail, Outlook and phones.
  Usage: @extends('emails.layout') + @section('content') ... @endsection
  Optional: @section('preheader', 'short preview text')
--}}
@php
    $pal = $site->palette(); $maroon = $pal['primary']; $cream = $pal['background']; $gold = $pal['accent']; $coffee = $pal['dark'];
    $phone = config('aa.phone'); $wa = config('aa.whatsapp');
    $serif = "Georgia, 'Times New Roman', serif";
    $sans = "Arial, Helvetica, sans-serif";
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>@yield('title', 'AA Events')</title>
</head>
<body style="margin:0;padding:0;background-color:{{ $cream }};">
    {{-- Hidden preview text shown by inbox lists --}}
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:{{ $cream }};">@yield('preheader')</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:{{ $cream }};">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid {{ $gold }};">
                    {{-- Header: maroon with wordmark --}}
                    <tr>
                        <td align="center" style="background-color:{{ $maroon }};padding:30px 20px 24px;border-bottom:3px solid {{ $gold }};">
                            <a href="{{ config('app.url') }}" style="text-decoration:none;"><img src="{{ \App\Support\Seo::absolute('images/email-logo.png') }}" width="240" height="171" alt="AA EVENTS · Good Drinks · Great Vibes · Always" style="display:block;margin:0 auto;border:0;max-width:100%;height:auto;font-family:{{ $serif }};font-size:26px;letter-spacing:4px;color:{{ $cream }};"></a>
                        </td>
                    </tr>
                    {{-- Body --}}
                    <tr>
                        <td style="padding:32px 28px;font-family:{{ $sans }};font-size:16px;line-height:1.6;color:{{ $coffee }};">
                            @yield('content')
                        </td>
                    </tr>
                    {{-- Footer --}}
                    <tr>
                        <td align="center" style="background-color:{{ $coffee }};padding:24px 20px;font-family:{{ $sans }};font-size:13px;line-height:1.7;color:{{ $cream }};">
                            <div style="font-family:{{ $serif }};font-size:16px;color:{{ $gold }};margin-bottom:8px;">Chill · Sip · Repeat</div>
                            Call / WhatsApp: <a href="https://wa.me/{{ $wa }}" style="color:{{ $gold }};text-decoration:none;">{{ $phone }}</a><br>
                            <a href="{{ config('aa.instagram') }}" style="color:{{ $gold }};text-decoration:none;">Instagram</a>
                            &nbsp;·&nbsp;
                            <a href="{{ config('aa.facebook') }}" style="color:{{ $gold }};text-decoration:none;">Facebook</a>
                            &nbsp;·&nbsp;
                            <a href="{{ config('app.url') }}" style="color:{{ $gold }};text-decoration:none;">Website</a>
                            <div style="margin-top:10px;color:#b9a98f;font-size:12px;">Live coffee, tea, juice &amp; mocktails for events in Lahore.</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
