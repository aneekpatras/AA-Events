<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent by `php artisan aa:mail-test` to prove that email works. Sent immediately (not queued). */
class TestMail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'AA Events test email: it works!');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.test');
    }
}