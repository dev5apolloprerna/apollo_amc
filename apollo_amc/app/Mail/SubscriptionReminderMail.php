<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SubscriptionReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $name,
        public string $companyName,
        public string $planName,
        public string $paidThrough,
        public int $daysLeft,
        public bool $isTrial,
        public string $renewUrl,
    ) {}

    public function envelope(): Envelope
    {
        $what = $this->isTrial ? 'free trial' : 'subscription';
        $subject = $this->daysLeft > 0
            ? "Your Apollo AMC {$what} ends in {$this->daysLeft} day(s)"
            : "Your Apollo AMC {$what} has ended";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.subscription-reminder');
    }
}
