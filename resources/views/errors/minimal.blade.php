<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>@yield('title') | AA Events</title>
<style>
 body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;background:#FAF3E3;color:#2B1810;font-family:Georgia,'Times New Roman',serif;text-align:center}
 .box{max-width:460px;background:#fff;border:1px solid #C9A25B;padding:36px 28px;box-shadow:0 10px 30px rgba(43,24,16,.12)}
 .brand{font-size:22px;letter-spacing:.25em;color:#6B1F2A;font-weight:bold;margin:0 0 4px}
 h1{font-size:26px;color:#6B1F2A;margin:18px 0 8px} p{font-family:Arial,sans-serif;line-height:1.6;margin:8px 0}
 a.btn{display:inline-block;margin-top:18px;background:#6B1F2A;color:#FAF3E3;text-decoration:none;padding:13px 26px;font-family:Arial,sans-serif;font-weight:bold;letter-spacing:.08em;border-bottom:3px solid #C9A25B}
</style>
</head>
<body><main class="box">
<p class="brand">AA EVENTS</p>
<h1>@hasSection('heading')@yield('heading')@else@yield('title')@endif</h1>
<p>@yield('message')</p>
<a class="btn" href="/">Back to home</a>
<p style="margin-top:22px;font-size:14px">Need help? Call or WhatsApp <a href="tel:03018160621" style="color:#6B1F2A">0301-8160621</a></p>
</main></body></html>