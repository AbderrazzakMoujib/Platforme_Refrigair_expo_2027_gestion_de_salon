<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class CateringOrderStatusChangedNotification extends Notification
{
    public function __construct(
        private readonly int $cateringOrderId,
        private readonly string $reference,
        private readonly string $statusLabel,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'catering_order_status_changed',
            'title' => 'Mise à jour de votre précommande Catering',
            'message' => 'Le statut de la commande '.$this->reference.' est maintenant : '.$this->statusLabel.'.',
            'catering_order_id' => $this->cateringOrderId,
            'url' => route('exhibitor.catering.orders.show', $this->cateringOrderId),
        ];
    }
}
