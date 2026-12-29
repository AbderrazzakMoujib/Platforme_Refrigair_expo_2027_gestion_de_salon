<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class CateringOrderRegisteredNotification extends Notification
{
    public function __construct(private readonly int $cateringOrderId, private readonly string $reference) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $isExhibitor = $notifiable->role?->value === 'exposant';

        return [
            'type' => 'catering_order_registered',
            'title' => $isExhibitor ? 'Votre précommande Catering est enregistrée' : 'Nouvelle précommande Catering',
            'message' => $isExhibitor
                ? 'Votre commande '.$this->reference.' a été enregistrée et transmise au suivi du salon.'
                : 'La commande '.$this->reference.' a été enregistrée par un Exposant.',
            'catering_order_id' => $this->cateringOrderId,
            'url' => $isExhibitor
                ? route('exhibitor.catering.orders.show', $this->cateringOrderId)
                : route('admin.catering.orders.show', $this->cateringOrderId),
        ];
    }
}
