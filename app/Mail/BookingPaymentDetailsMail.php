<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Customer: price, advance and how to pay. Sent from the control panel after the drinks and price are set. Queued. */
class BookingPaymentDetailsMail extends Mailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(public Booking $booking)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your price and advance details ({$this->booking->reference})");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking-payment-details');
    }
}
