<?php

namespace App\Notifications;

use App\Models\Slot;
use Illuminate\Notifications\Messages\MailMessage;

class SlotRequestAcceptedNotification extends SlotNotification
{
    private const TITLE = 'Votre demande de conférence a été validée';

    private const MESSAGE = 'Votre demande de réservation a été acceptée par le Responsable Conférences. Veuillez le contacter via la messagerie de votre conférence afin de préciser le programme de votre intervention, les sujets abordés et les démonstrations prévues pendant votre créneau.';

    public function __construct(Slot $slot, public int $slotRequestId)
    {
        parent::__construct($slot);
    }

    protected function title(): string
    {
        return self::TITLE;
    }

    protected function message(): string
    {
        return self::MESSAGE;
    }

    public function toArray(object $notifiable): array
    {
        $slot = $this->slot->loadMissing('space');

        return array_replace(parent::toArray($notifiable), [
            'type' => 'conference_request_accepted',
            'slot_request_id' => $this->slotRequestId,
            'slot_code' => $slot->code,
            'slot_date' => $slot->date?->toDateString(),
            'slot_time' => $slot->time_range,
            'slot_details' => $this->slotDetails(),
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $slot = $this->slot->loadMissing('space');
        $mail = $this->baseMail()
            ->line(self::MESSAGE)
            ->line('Créneau confirmé : '.$slot->code);

        if ($this->slotDetails() !== '') {
            $mail->line('Date et horaire : '.$this->slotDetails());
        }

        return $this->nextStep($mail, 'Ouvrir ma conférence')
            ->salutation('L’équipe Refrigair Expo 2027');
    }

    protected function spaceUrl(): string
    {
        return route('exhibitor.slots.index', ['conference' => $this->slotRequestId])
            .'#conference-followup';
    }

    private function slotDetails(): string
    {
        $date = $this->slot->date?->locale('fr')->isoFormat('dddd D MMMM YYYY');

        return collect([$date, $this->slot->time_range])
            ->filter(fn ($value) => filled($value))
            ->implode(' · ');
    }
}
