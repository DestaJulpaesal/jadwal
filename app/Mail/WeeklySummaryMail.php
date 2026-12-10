<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WeeklySummaryMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly array $summary,
        public readonly bool $hideFinancialAmounts
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Ringkasan mingguanmu');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.weekly-summary');
    }
}
