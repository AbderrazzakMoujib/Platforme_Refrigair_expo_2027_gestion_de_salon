<?php

namespace App\Services;

use App\Enums\SponsorshipStatus;
use App\Enums\UserRole;
use App\Models\SponsorshipRequest;
use App\Models\User;
use App\Notifications\SponsorshipPlatformNotification;
use Illuminate\Support\Facades\Notification;

class SponsorshipNotificationService
{
    public function requestSubmitted(SponsorshipRequest $sponsorshipRequest): void
    {
        $sponsorshipRequest->loadMissing('commercial');

        $recipients = User::query()
            ->whereIn('role', [UserRole::Admin->value, UserRole::ResponsableTechnique->value])
            ->where('is_active', true)
            ->get();

        $commercial = $sponsorshipRequest->commercial;

        if ($commercial && $commercial->role === UserRole::Commercial) {
            $recipients->push($commercial);
        }

        $recipients = $recipients->unique('id')->values();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::sendNow($recipients, new SponsorshipPlatformNotification(
            'sponsorship_request',
            'Nouvelle demande de sponsoring',
            "{$sponsorshipRequest->company_name} a envoyé une demande de sponsoring.",
            $sponsorshipRequest->id
        ), ['database']);
    }

    public function statusChanged(SponsorshipRequest $sponsorshipRequest): void
    {
        $sponsorshipRequest->loadMissing('exhibitor.user');
        $exhibitor = $sponsorshipRequest->exhibitor;
        $user = $exhibitor?->user;

        if (! $user || ! $user->is_active || $user->role !== UserRole::Exposant) {
            return;
        }

        $status = $sponsorshipRequest->status;
        $label = $status instanceof SponsorshipStatus ? $status->label() : (string) $status;

        Notification::sendNow($user, new SponsorshipPlatformNotification(
            'sponsorship_status_updated',
            'Mise à jour de votre demande de sponsoring',
            "Le statut de votre demande est maintenant : {$label}.",
            $sponsorshipRequest->id
        ), ['database']);
    }
}
