<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Models\InvoiceDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceIssuedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Invoice $invoice,
        public InvoiceDocument $document,
        public string $downloadUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre facture REFRIGAIR EXPO 2027 est disponible');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invoices.issued');
    }
}
