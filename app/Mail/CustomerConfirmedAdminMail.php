<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Admin: "the customer pressed Confirm in their email". Queued. */
class CustomerConfirmedAdminMail extends Mailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(public Booking $booking)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: filled($this->booking->email) ? [new Address($this->booking->email, $this->booking->name)] : [],
            subject: "Customer confirmed their request: {$this->booking->reference} ({$this->booking->name})",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.customer-confirmed-admin');
    }
}
