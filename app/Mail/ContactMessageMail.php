<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Address;

/** Admin alert: someone used the Contact form. Queued (processed by the cron queue worker). */
class ContactMessageMail extends Mailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(public ContactMessage $contact)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->contact->email, $this->contact->name)],
            subject: 'New message from '.$this->contact->name.' (AA Events website)',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-message');
    }
}
