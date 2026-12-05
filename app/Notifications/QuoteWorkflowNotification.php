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
        $route = $notifiable->role?->value === 'finance' ? 'finance.quotes.show' : 'exhibitor.quotes.index';

        $isFinance = $notifiable->role?->value === 'finance';

        return [
            'type' => $this->event,
            'title' => $isFinance ? 'Activité du service Finance' : 'Mise à jour de votre demande de devis',
            'message' => $this->message,
            'quote_id' => $this->quoteId,
            'url' => route($route, $route === 'finance.quotes.show' ? $this->quoteId : []),
        ];
    }
}
