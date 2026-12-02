{{-- Booking details table shared by the booking emails (inline CSS for Gmail/Outlook) --}}
@php $b = $booking->loadMissing('items'); @endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid {{ $site->color('accent') }};background:{{ $site->color('background') }};margin:16px 0;">
    <tr><td style="padding:14px 18px;font-size:15px;line-height:1.8;">
        <strong>Reference:</strong> <span style="font-family:'Courier New',monospace;font-size:17px;color:{{ $site->color('primary') }};"><strong>{{ $b->reference }}</strong></span><br>
        <strong>Date:</strong> {{ $b->event_date->format('l, d F Y') }}<br>
        <strong>Event:</strong> {{ $b->eventTypeLabel() }} &middot; {{ $b->guests }} guests<br>
        <strong>Venue:</strong> {{ $b->venue }}, {{ $b->area }}, Lahore<br>
        <strong>Name:</strong> {{ $b->name }} &middot; {{ $b->phone }}
    </td></tr>
</table>
@if ($b->has_estimate)
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px;border-collapse:collapse;">
    <tr style="background:{{ $site->color('primary') }};color:{{ $site->color('background') }};"><td style="padding:8px 10px;">Drink</td><td align="center" style="padding:8px 10px;">Cups</td><td align="right" style="padding:8px 10px;">Price</td></tr>
    @foreach ($b->items as $item)
        <tr><td style="padding:8px 10px;border-bottom:1px solid {{ $site->palette()['line'] }};">{{ $item->item_name }}</td><td align="center" style="padding:8px 10px;border-bottom:1px solid {{ $site->palette()['line'] }};">{{ $item->quantity }}</td><td align="right" style="padding:8px 10px;border-bottom:1px solid {{ $site->palette()['line'] }};">Rs. {{ number_format($item->unit_price * $item->quantity) }}</td></tr>
    @endforeach
    @if ($b->discount_percent > 0)
        <tr><td colspan="2" style="padding:8px 10px;">Bulk discount ({{ $b->discount_percent }}%)</td><td align="right" style="padding:8px 10px;">included</td></tr>
    @endif
    <tr><td style="padding:10px;"><strong>Estimated total</strong></td><td align="center" style="padding:10px;"><strong>{{ $b->total_cups }}</strong></td><td align="right" style="padding:10px;font-size:17px;color:{{ $site->color('primary') }};"><strong>Rs. {{ number_format($b->estimated_total) }}</strong></td></tr>
</table>
@else
<p style="margin:0;font-size:15px;"><strong>Drinks:</strong> not chosen yet. We will plan them together with you.</p>
@endif
@if ($b->notes)<p style="margin:12px 0 0;font-size:14px;"><strong>{{ $notesLabel ?? 'Your notes' }}:</strong> {{ $b->notes }}</p>@endif
