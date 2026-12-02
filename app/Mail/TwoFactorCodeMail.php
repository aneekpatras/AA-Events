<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Admin login verification code. Sent immediately (never queued) so the code is not stored in the jobs table. */
class TwoFactorCodeMail extends Mailable
{
    public function __construct(public User $user, public string $code, public int $minutes)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your AA Events login code: '.$this->code);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.two-factor-code');
    }
}
