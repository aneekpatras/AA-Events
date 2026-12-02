<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Customer: "we received your booking request". Queued. */
class BookingReceivedMail extends Mailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(public Booking $booking)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "We received your booking request ({$this->booking->reference})");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking-received');
    }
}
