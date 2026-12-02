{{-- Advance box + "How to pay" accounts for emails (inline CSS, QR as absolute https URL). Needs $booking. --}}
@php $accounts = $accounts ?? \App\Models\PaymentAccount::active()->get(); @endphp
@if ($booking->has_estimate && $booking->advance_amount !== null)
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:18px 0 8px;border:2px solid {{ $site->color('primary') }};">
    <tr><td style="padding:14px 18px;font-size:15px;line-height:1.8;">
        <strong style="font-family:Georgia,serif;font-size:18px;color:{{ $site->color('primary') }};">Advance to reserve your date</strong><br>
        Estimated total: <strong>Rs. {{ number_format($booking->estimated_total) }}</strong><br>
        Advance to pay: <strong style="font-size:18px;color:{{ $site->color('primary') }};">Rs. {{ number_format($booking->advance_amount) }}</strong><br>
        Remaining: <strong>Rs. {{ number_format($booking->advanceRemaining()) }}</strong>
        @if ($note = $site->advanceNote($booking->advance_percent))<br><span style="font-size:13px;color:{{ $site->palette()['muted'] }};">{{ $note }}</span>@endif
    </td></tr>
</table>
<p style="margin:16px 0 6px;"><strong style="font-family:Georgia,serif;font-size:17px;">How to pay</strong>@if ($site->payIntro())<br><span style="font-size:14px;">{{ $site->payIntro() }}</span>@endif</p>
@forelse ($accounts as $a)
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 10px;border:1px solid {{ $site->color('accent') }};background:{{ $site->color('background') }};">
        <tr><td style="padding:12px 16px;font-size:14px;line-height:1.7;">
            <strong style="font-size:15px;">{{ $a->bank_name }}</strong> <span style="color:{{ $site->palette()['muted'] }};">({{ $a->typeLabel() }})</span><br>
            Account title: <strong>{{ $a->account_title }}</strong><br>
            Number: <strong style="font-family:'Courier New',monospace;font-size:16px;">{{ $a->account_number }}</strong>
            @if ($a->iban)<br>IBAN: <span style="font-family:'Courier New',monospace;">{{ $a->iban }}</span>@endif
            @if ($a->qr_path)<br><img src="{{ $a->qrUrl(true) }}" width="120" height="120" alt="QR code for {{ $a->bank_name }}" style="display:block;margin-top:8px;border:1px solid {{ $site->color('accent') }};background:#ffffff;">@endif
        </td></tr>
    </table>
@empty
    <p style="margin:0 0 10px;font-size:14px;">We will share our payment details with you on WhatsApp.</p>
@endforelse
<p style="text-align:center;margin:18px 0;"><a href="https://wa.me/{{ $site->whatsapp() }}?text={{ rawurlencode(app(\App\Services\BookingService::class)->receiptMessage($booking)) }}" style="display:inline-block;background:#25D366;color:#0b2f17;text-decoration:none;font-weight:bold;padding:14px 24px;">SEND PAYMENT RECEIPT ON WHATSAPP</a></p>
@endif
