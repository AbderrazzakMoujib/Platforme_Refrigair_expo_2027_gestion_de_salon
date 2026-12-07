<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class SponsorshipPlatformNotification extends Notification
{
    public function __construct(
        public string $eventType,
        public string $title,
        public string $message,
        public int $sponsorshipRequestId
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->eventType,
            'title' => $this->title,
            'message' => $this->message,
            'sponsorship_request_id' => $this->sponsorshipRequestId,
        ];
    }
}
