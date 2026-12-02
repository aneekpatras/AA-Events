@php $showRefund = ($booking->has_estimate ?? false) && $site->refundText(); @endphp
@if ($site->cancellationPolicy() || $site->advancePaymentPolicy() || $showRefund)
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px;border-top:1px solid {{ $site->color('accent') }};">
    <tr><td style="padding-top:14px;font-size:13px;line-height:1.6;color:{{ $site->palette()['muted'] }};">
        @if ($site->advancePaymentPolicy())<strong style="color:{{ $site->color('dark') }};">Advance payment:</strong> {{ $site->advancePaymentPolicy() }}<br>@endif
        @if ($showRefund)<strong style="color:{{ $site->color('dark') }};">Refunds:</strong> {{ $site->refundText() }}<br>@endif
        @if ($site->cancellationPolicy())<strong style="color:{{ $site->color('dark') }};">Cancellation:</strong> {{ $site->cancellationPolicy() }}@endif
    </td></tr>
</table>
@endif
