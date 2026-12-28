<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** A rendered notification template (plain text). */
class TemplateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $subjectLine, public string $bodyText, public string $companyName, public ?string $actionUrl = null, public ?string $replyToAddress = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine, replyTo: $this->replyToAddress ? [$this->replyToAddress] : []);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.template');
    }
}
