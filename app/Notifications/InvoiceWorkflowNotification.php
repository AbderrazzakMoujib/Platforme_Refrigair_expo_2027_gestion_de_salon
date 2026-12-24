<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class InvoiceWorkflowNotification extends Notification
{
    public function __construct(
        private readonly string $event,
        private readonly string $message,
        private readonly int $invoiceId,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $role = $notifiable->role?->value;
        $isFinance = $role === 'finance';
        $isCommercial = $role === 'commercial';
        $isIssuedInvoiceForExhibitor = $role === 'exposant' && $this->event === 'invoice_issued';

        return [
            'type' => $this->event,
            'title' => $isIssuedInvoiceForExhibitor
                ? 'Votre facture est disponible'
                : ($isFinance ? 'Activité Finance · Facture' : ($isCommercial ? 'Suivi financier d’un exposant' : 'Mise à jour de votre facture')),
            'message' => $this->message,
            'invoice_id' => $this->invoiceId,
            'url' => $isFinance
                ? route('finance.invoices.show', $this->invoiceId)
                : ($isCommercial
                    ? route('commercial.finance.index')
                    : ($isIssuedInvoiceForExhibitor
                        ? route('exhibitor.quotes.index', ['invoice' => $this->invoiceId]).'#invoice-'.$this->invoiceId
                        : route('exhibitor.quotes.index'))),
        ];
    }
}
