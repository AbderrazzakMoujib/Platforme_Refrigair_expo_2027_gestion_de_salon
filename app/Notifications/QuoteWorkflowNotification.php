<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class QuoteWorkflowNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $event,
        private readonly string $message,
        private readonly int $quoteId,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $role = $notifiable->role?->value;
        $isFinance = $notifiable->role?->value === 'finance';
        $isCommercial = $role === 'commercial';

        return [
            'type' => $this->event,
            'title' => $isFinance ? 'Activité du service Finance' : ($isCommercial ? 'Suivi financier d’un exposant' : 'Mise à jour de votre demande de devis'),
            'message' => $this->message,
            'quote_id' => $this->quoteId,
            'url' => $isFinance
                ? route('finance.quotes.show', $this->quoteId)
                : ($isCommercial ? route('commercial.finance.index') : route('exhibitor.quotes.index')),
        ];
    }
}
