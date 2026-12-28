<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmployeeWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $name, public string $companyName, public string $email, public string $loginUrl, public bool $existingAccount) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "You have been added to {$this->companyName} on Apollo AMC");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.employee-welcome');
    }
}
