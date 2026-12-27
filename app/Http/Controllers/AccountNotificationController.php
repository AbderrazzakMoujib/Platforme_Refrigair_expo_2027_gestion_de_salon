<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\SlotRequestStatus;
use App\Models\SlotRequest;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountNotificationController extends Controller
{
    private function allowed(Request $request): void
    {
        abort_unless(
            in_array(
                $request->user()->role,
                [
                    UserRole::Exposant,
                    UserRole::Commercial,
                ],
                true
            ),
            403
        );
    }

    private function routePrefix(Request $request): string
    {
        return $request->user()->role === UserRole::Exposant
            ? 'exhibitor.notifications'
            : 'commercial.notifications';
    }

    public function index(Request $request): View
{
    $this->allowed($request);

    $user = $request->user();

    $isExhibitor = $user->role === UserRole::Exposant;

    $exhibitor = $isExhibitor
        ? $user->exhibitorProfile()->firstOrFail()
        : null;

    $hideEquipmentNotifications = $isExhibitor
        && ! $exhibitor?->canAccessStandEquipmentModules();

    $notificationsQuery = $user->notifications();
    $unreadQuery = $user->unreadNotifications();

    if ($hideEquipmentNotifications) {
        $this->excludeEquipmentNotifications($notificationsQuery);
        $this->excludeEquipmentNotifications($unreadQuery);
    }

    $notifications = $notificationsQuery->latest()->paginate(12);
    $unreadCount = $unreadQuery->count();

    // Récupérer les demandes liées aux notifications.

    $ticketIds = $notifications->getCollection()
        ->filter(fn ($notification) =>
            ($notification->data['type'] ?? null) === 'support'
        )
        ->map(fn ($notification) =>
            $notification->data['ticket_id'] ?? null
        )
        ->filter(fn ($id) =>
            is_scalar($id) && ctype_digit((string) $id)
        )
        ->unique()
        ->values();

    $ticketsQuery = SupportTicket::query()
        ->with(['exhibitor', 'commercial'])
        ->whereIn('id', $ticketIds);

    // Sécurité : vérifier les droits d'accès.

    if ($isExhibitor) {

        $ticketsQuery->where(
            'exhibitor_id',
            $exhibitor->id
        );

    } else {

        $ticketsQuery
            ->where('commercial_id', $user->id)
            ->whereHas('exhibitor', function ($query) use ($user) {
                $query->where('commercial_id', $user->id);
            });

    }

    $notificationTickets = $ticketsQuery
        ->get()
        ->keyBy('id');

    return view('account.notifications.index', [
        'user' => $user,
        'notifications' => $notifications,
        'unreadCount' => $unreadCount,
        'isExhibitor' => $isExhibitor,
        'exhibitor' => $exhibitor,
        'notificationTickets' => $notificationTickets,
    ]);
}

    public function open(
        Request $request,
        string $notification
    ): RedirectResponse {
        $this->allowed($request);

        $user = $request->user();

        // Important : notification appartenant
        // uniquement à l'utilisateur connecté.
        $item = $user
            ->notifications()
            ->findOrFail($notification);

        $data = $item->data ?? [];

        if (
            $user->role === UserRole::Exposant
            && ($data['type'] ?? null) === 'equipment_request'
            && ! $user->exhibitorProfile()->first()?->canAccessStandEquipmentModules()
        ) {
            return redirect()->to(route('exposant.index'));
        }

        $item->markAsRead();

        $fallback = route(
            $this->routePrefix($request) . '.index'
        );

        if ($user->role === UserRole::Exposant && in_array($data['type'] ?? null, ['payment_declaration_not_found'], true)) {
            $declarationId = $data['payment_declaration_id'] ?? null;
            $exhibitor = $user->exhibitorProfile()->first();
            if (! $exhibitor || ! is_scalar($declarationId) || ! ctype_digit((string) $declarationId)) {
                return redirect()->to($fallback);
            }
            $declaration = \App\Models\PaymentDeclaration::query()
                ->whereKey((int) $declarationId)
                ->where('exhibitor_id', $exhibitor->id)
                ->first();
            if (! $declaration) {
                return redirect()->to($fallback);
            }

            return redirect()->route('exhibitor.orders.show', $declaration->order_id);
        }

        if ($user->role === UserRole::Exposant && ($data['type'] ?? null) === 'invoice_issued') {
            $invoiceId = $data['invoice_id'] ?? null;
            $exhibitor = $user->exhibitorProfile()->first();

            if (! $exhibitor || ! is_scalar($invoiceId) || ! ctype_digit((string) $invoiceId) || (int) $invoiceId < 1) {
                return redirect()->to($fallback);
            }

            $ownsIssuedInvoice = \App\Models\Invoice::query()
                ->whereKey((int) $invoiceId)
                ->where('status', \App\Enums\InvoiceStatus::Issued->value)
                ->whereHas('order', fn ($query) => $query->where('exhibitor_id', $exhibitor->id))
                ->whereHas('sentDocuments')
                ->exists();

            if (! $ownsIssuedInvoice) {
                return redirect()->to($fallback);
            }

            return redirect()->route('exhibitor.quotes.index', ['invoice' => (int) $invoiceId])
                ->withFragment('invoice-'.(int) $invoiceId);
        }

        if (
            in_array($data['type'] ?? null, ['sponsorship_request', 'sponsorship_status_updated'], true)
            && is_scalar($data['sponsorship_request_id'] ?? null)
            && ctype_digit((string) $data['sponsorship_request_id'])
            && (int) $data['sponsorship_request_id'] > 0
        ) {
            $sponsorshipRequestId = (int) $data['sponsorship_request_id'];
            $sponsorshipQuery = \App\Models\SponsorshipRequest::query()->whereKey($sponsorshipRequestId);

            if ($user->role === UserRole::Exposant) {
                $exhibitor = $user->exhibitorProfile()->first();
                $sponsorshipQuery->where('exhibitor_id', $exhibitor?->id ?? 0);
            } else {
                $sponsorshipQuery->whereHas('exhibitor', fn ($query) => $query->where('commercial_id', $user->id));
            }

            if (! $sponsorshipQuery->exists()) {
                return redirect()->to($fallback);
            }

            $route = $user->role === UserRole::Exposant
                ? 'exhibitor.sponsorship.show'
                : 'commercial.sponsorship.show';

            return redirect()->route($route, $sponsorshipRequestId);
        }

        // Les notifications financières ouvrent une liste limitée au portefeuille du Commercial.
        if (in_array($data['type'] ?? null, [
        'quote_requested',
        'quote_approved',
        'quote_refused',
        'quote_issued',
        'quote_message',
        'quote_revision_requested',
        'quote_accepted',
        'quote_pricing_prepared',
        'invoice_requested',
        'invoice_requested_from_quote',
        'invoice_approved',
        'invoice_refused',
        'invoice_issued',
        'invoice_payment_confirmed',
    ], true)) {
            if ($user->role === UserRole::Commercial) {
                $quoteId = $data['quote_id'] ?? null;
                $invoiceId = $data['invoice_id'] ?? null;
                $belongsToPortfolio = false;

                if (is_scalar($quoteId) && ctype_digit((string) $quoteId) && (int) $quoteId > 0) {
                    $belongsToPortfolio = \App\Models\Quote::query()->whereKey((int) $quoteId)
                        ->whereHas('order.exhibitor', fn ($query) => $query->where('commercial_id', $user->id))->exists();
                } elseif (is_scalar($invoiceId) && ctype_digit((string) $invoiceId) && (int) $invoiceId > 0) {
                    $belongsToPortfolio = \App\Models\Invoice::query()->whereKey((int) $invoiceId)
                        ->whereHas('order.exhibitor', fn ($query) => $query->where('commercial_id', $user->id))->exists();
                }

                return $belongsToPortfolio
                    ? redirect()->route('commercial.finance.index')
                    : redirect()->to($fallback);
            }

            if ($user->role === UserRole::Exposant) {
                $quoteId = $data['quote_id'] ?? null;
                if (is_scalar($quoteId) && ctype_digit((string) $quoteId) && (int) $quoteId > 0) {
                    $exhibitor = $user->exhibitorProfile()->first();
                    $ownsQuote = $exhibitor && \App\Models\Quote::query()->whereKey((int) $quoteId)
                        ->whereHas('order', fn ($query) => $query->where('exhibitor_id', $exhibitor->id))->exists();
                    if ($ownsQuote) {
                        return redirect()->route('exhibitor.messages.index', ['quote' => (int) $quoteId]);
                    }
                }

                return redirect()->route('exhibitor.quotes.index');
            }
        }

        // Collaboration notifications may only open the current Exhibitor's booking.
        if (
            $user->role === UserRole::Exposant
            && in_array($data['type'] ?? null, [
                'conference_request_accepted',
                'conference_message',
                'conference_support',
                'conference_support_review',
                'conference_cancellation_declined',
            ], true)
        ) {
            $requestId = $data['slot_request_id'] ?? null;

            if (! is_scalar($requestId) || ! ctype_digit((string) $requestId) || (int) $requestId < 1) {
                return redirect()->to($fallback);
            }

            $exhibitor = $user->exhibitorProfile()->first();

            if (! $exhibitor) {
                return redirect()->to($fallback);
            }

            $reservation = SlotRequest::query()
                ->whereKey((int) $requestId)
                ->where('exhibitor_id', $exhibitor->id)
                ->where('status', SlotRequestStatus::Accepted)
                ->whereNotNull('assigned_slot_id')
                ->whereHas('assignedSlot', fn ($query) => $query
                    ->where('exhibitor_id', $exhibitor->id)
                    ->whereIn('status', ['reserved', 'paid']))
                ->first();

            if (! $reservation) {
                return redirect()->to($fallback);
            }

            return redirect()->route(
                'exhibitor.slots.index',
                ['conference' => $reservation->id]
            )->withFragment('conference-followup');
        }


        // Réservation annulée par le Responsable : retour à la page Conférences & Lounge.
        if ($user->role === UserRole::Exposant && ($data['type'] ?? null) === 'conference_reservation_cancelled') {
            return redirect()->route('exhibitor.slots.index');
        }

        // Ouvrir une notification de demande d'équipements.
        if (($data['type'] ?? null) === 'equipment_request') {

            $orderId = $data['equipment_request_id'] ?? null;

            if (
                !is_scalar($orderId)
                || !ctype_digit((string) $orderId)
                || (int) $orderId < 1
            ) {
                return redirect()->to($fallback);
            }

            $orderId = (int) $orderId;

            // Le commercial ne peut accéder qu'aux
            // demandes des exposants dont il est responsable.
            if ($user->role === UserRole::Commercial) {

                $exists = \App\Models\EquipmentRequest::query()
                    ->whereKey($orderId)
                    ->whereHas(
                        'exhibitor',
                        fn ($query) => $query->where(
                            'commercial_id',
                            $user->id
                        )
                    )
                    ->exists();

                if (!$exists) {
                    return redirect()->to($fallback);
                }

                return redirect()->route(
                    'commercial.equipment-requests.show',
                    $orderId
                );
            }

            return redirect()->to($fallback);
        }

        // Conférences & Lounge : confirmation, refus, rappels → page de l'exposant.
        if (($data['type'] ?? null) === 'conference') {
            return $user->role === UserRole::Exposant
                ? redirect()->route('exhibitor.slots.index')
                : redirect()->to($fallback);
        }

        if (
            ($data['type'] ?? null) !== 'support'
            || !isset($data['ticket_id'])
            || !ctype_digit((string) $data['ticket_id'])
        ) {
            return redirect()->to($fallback);
        }

        $ticketId = (int) $data['ticket_id'];

        if ($user->role === UserRole::Exposant) {
            $exhibitor = $user
                ->exhibitorProfile()
                ->firstOrFail();

            $exists = SupportTicket::query()
                ->where(
                    'exhibitor_id',
                    $exhibitor->id
                )
                ->whereKey($ticketId)
                ->exists();

            if (!$exists) {
                return redirect()->to($fallback);
            }

            return redirect()->route(
                'exhibitor.support.show',
                $ticketId
            );
        }

        // Accès Commercial :
        // ticket attribué au commercial connecté
        // ET exposant toujours sous sa responsabilité.
        $exists = SupportTicket::query()
            ->where('commercial_id', $user->id)
            ->whereHas(
                'exhibitor',
                fn ($query) => $query->where(
                    'commercial_id',
                    $user->id
                )
            )
            ->whereKey($ticketId)
            ->exists();

        if (!$exists) {
            return redirect()->to($fallback);
        }

        return redirect()->route(
            'commercial.support.show',
            $ticketId
        );
    }

    public function markAllRead(
        Request $request
    ): RedirectResponse {
        $this->allowed($request);

        $user = $request->user();
        $unread = $user->unreadNotifications();

        if (
            $user->role === UserRole::Exposant
            && ! $user->exhibitorProfile()->first()?->canAccessStandEquipmentModules()
        ) {
            $this->excludeEquipmentNotifications($unread);
        }

        $unread->update(['read_at' => now()]);

        return back()->with(
            'status',
            'Toutes les notifications ont été marquées comme lues.'
        );
    }

    private function excludeEquipmentNotifications($query): void
    {
        $query->where(function ($query): void {
            $query->whereNull('data->type')
                ->orWhere('data->type', '!=', 'equipment_request');
        });
    }
}
