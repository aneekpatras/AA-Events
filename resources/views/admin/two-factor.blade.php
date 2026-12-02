@php $c = app(\App\Services\SettingsService::class)->colors(); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Enter your code · AA Events</title>
    <style>
        :root { --maroon:{{ $c['primary'] }}; --cream:{{ $c['background'] }}; --gold:{{ $c['accent'] }}; --coffee:{{ $c['dark'] }}; }
        * { box-sizing: border-box; }
        body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:16px;
               background:var(--cream); color:var(--coffee); font-family: 'Manrope', system-ui, Arial, sans-serif; }
        .card { width:100%; max-width:440px; background:#fff; border:1px solid var(--gold); box-shadow:0 10px 30px rgba(43,24,16,.12); }
        .head { background:var(--maroon); border-bottom:3px solid var(--gold); text-align:center; padding:26px 16px; color:var(--cream); }
        .head b { font-family: Georgia, serif; letter-spacing:4px; font-size:26px; }
        .head small { display:block; color:var(--gold); font-style:italic; font-family:Georgia,serif; margin-top:4px; }
        .body { padding:28px 24px; }
        h1 { font-family:Georgia,serif; color:var(--maroon); font-size:24px; margin:0 0 8px; }
        p { line-height:1.55; margin:0 0 16px; }
        label.code { display:block; font-weight:600; margin-bottom:6px; }
        input[type=text] { width:100%; font-size:30px; letter-spacing:12px; text-align:center; padding:12px; border:2px solid var(--gold); background:var(--cream); }
        input[type=text]:focus { outline:3px solid var(--maroon); outline-offset:2px; }
        .check { display:flex; gap:10px; align-items:center; margin:16px 0; font-size:15px; }
        .check input { width:20px; height:20px; accent-color:var(--maroon); }
        button { cursor:pointer; font-size:17px; font-weight:600; border:0; padding:14px 18px; width:100%; }
        .primary { background:var(--maroon); color:var(--cream); border-bottom:3px solid var(--gold); }
        .primary:hover { background:#561823; }
        .link { background:none; color:var(--maroon); text-decoration:underline; width:auto; padding:6px; font-size:15px; }
        .link[disabled] { color:#8a7a6d; text-decoration:none; cursor:not-allowed; }
        .row { display:flex; justify-content:space-between; gap:8px; margin-top:12px; flex-wrap:wrap; }
        .error { background:#fdecea; color:#8a1c14; border-left:4px solid #b3261e; padding:10px 12px; margin-bottom:16px; }
        .ok { background:#eaf6ee; color:#1d5a37; border-left:4px solid #2e7d4f; padding:10px 12px; margin-bottom:16px; }
    </style>
</head>
<body>
<main class="card">
    <div class="head"><b>AA EVENTS</b><small>Control Panel</small></div>
    <div class="body">
        <h1>Check your email</h1>
        <p>For your safety, we sent a 6-digit code to <strong>{{ $email }}</strong>. Type it below to open the control panel.</p>

        @if (session('status'))<div class="ok" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
        @if ($lockedMinutes > 0)
            <div class="error" role="alert">Too many wrong tries. Please wait about {{ $lockedMinutes }} minute(s) and try again.</div>
        @endif

        <form method="POST" action="{{ route('two-factor.verify') }}">
            @csrf
            <label class="code" for="code">6-digit code</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                   pattern="[0-9]*" maxlength="6" required autofocus @disabled($lockedMinutes > 0)>
            <label class="check"><input type="checkbox" name="remember_device" value="1"> Remember this device for 30 days</label>
            <button class="primary" type="submit" @disabled($lockedMinutes > 0)>Confirm and open panel</button>
        </form>

        <div class="row">
            <form method="POST" action="{{ route('two-factor.resend') }}">
                @csrf
                <button id="resend" class="link" type="submit" data-wait="{{ $resendWait }}" @disabled($resendWait > 0 || $lockedMinutes > 0)>
                    Send me a new code<span id="count"></span>
                </button>
            </form>
            <form method="POST" action="{{ route('two-factor.cancel') }}">
                @csrf
                <button class="link" type="submit">Back to login</button>
            </form>
        </div>
    </div>
</main>
<script>
    // Small countdown on the "resend" button (the server enforces the 60-second wait too).
    (function () {
        var btn = document.getElementById('resend'), left = parseInt(btn.dataset.wait, 10) || 0, c = document.getElementById('count');
        if (left <= 0) return;
        btn.disabled = true;
        var t = setInterval(function () {
            left--; c.textContent = left > 0 ? ' (' + left + 's)' : '';
            if (left <= 0) { btn.disabled = false; clearInterval(t); }
        }, 1000);
        c.textContent = ' (' + left + 's)';
    })();
</script>
</body>
</html>
