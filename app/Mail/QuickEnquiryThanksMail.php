<?php

namespace App\Mail;

use App\Models\QuickEnquiry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Customer: short thank-you after a quick enquiry (only sent when an email was given). Queued. */
class QuickEnquiryThanksMail extends Mailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(public QuickEnquiry $enquiry)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Thank you for contacting AA Events');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.quick-enquiry-thanks');
    }
}
