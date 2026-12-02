<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Admin: "new booking". Queued. Reply-To is the customer. */
class BookingAdminAlertMail extends Mailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(public Booking $booking)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: filled($this->booking->email) ? [new Address($this->booking->email, $this->booking->name)] : [],
            subject: ($this->booking->has_estimate ? 'With estimate: Rs. '.number_format((int) $this->booking->estimated_total) : 'ENQUIRY: no drinks chosen')
                ." | New booking {$this->booking->reference}: {$this->booking->name}, ".$this->booking->event_date->format('d M Y'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking-admin-alert');
    }
}
