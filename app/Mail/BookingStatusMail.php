<?php

namespace App\Mail;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Customer: booking confirmed / cancelled. Queued. */
class BookingStatusMail extends Mailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(public Booking $booking, public BookingStatus $status)
    {
    }

    public function envelope(): Envelope
    {
        $word = $this->status === BookingStatus::Confirmed ? 'confirmed' : 'cancelled';

        return new Envelope(subject: "Your booking {$this->booking->reference} is {$word}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking-status');
    }
}
