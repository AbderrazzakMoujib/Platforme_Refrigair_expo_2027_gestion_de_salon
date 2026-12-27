<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class PaymentDeclarationNotification extends Notification
{
    public function __construct(
        private readonly string $event,
        private readonly string $title,
        private readonly string $message,
        private readonly int $declarationId,
        private readonly int $invoiceId,
        private readonly int $orderId,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $isFinance = $notifiable->role?->value === 'finance';

        return [
            'type' => $this->event,
            'title' => $this->title,
            'message' => $this->message,
            'payment_declaration_id' => $this->declarationId,
            'invoice_id' => $this->invoiceId,
            'url' => $isFinance
                ? route('finance.payment-declarations.show', $this->declarationId)
                : route('exhibitor.orders.show', $this->orderId),
        ];
    }
}
