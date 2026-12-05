<?php

namespace App\Mail;

use App\Models\Quote;
use App\Models\QuoteDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class QuoteIssuedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Quote $quote,
        public QuoteDocument $document,
        public string $downloadUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre devis REFRIGAIR EXPO 2027 est disponible');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.quotes.issued');
    }
}
