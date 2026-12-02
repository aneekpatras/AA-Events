<?php

namespace App\Mail;

use App\Models\QuickEnquiry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Admin alert: someone used the Quick enquiry popup. Queued. */
class QuickEnquiryAdminMail extends Mailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(public QuickEnquiry $enquiry)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: $this->enquiry->email ? [new Address($this->enquiry->email, $this->enquiry->name)] : [],
            subject: 'New quick enquiry: '.$this->enquiry->name,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.quick-enquiry-admin');
    }
}
