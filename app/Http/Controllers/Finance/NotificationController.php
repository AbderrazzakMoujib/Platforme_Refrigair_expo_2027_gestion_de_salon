<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'all');

        if (! in_array($filter, [
            'all', 'unread', 'demandes', 'devis', 'factures', 'messages',
        ], true)) {
            $filter = 'all';
        }

        $types = [
            'demandes' => [
                'quote_requested',
                'quote_approved',
                'quote_refused',
            ],
            'devis' => [
                'quote_issued',
                'quote_accepted',
                'quote_revision_requested',
                'quote_pricing_prepared',
            ],
            'messages' => [
                'quote_message',
            ],
            'factures' => [
                'invoice_requested', 'invoice_requested_from_quote', 'invoice_approved', 'invoice_refused', 'invoice_issued', 'invoice_payment_confirmed',
                'payment_declaration_submitted',
            ],
        ];

        $user = $request->user();

        $query = $user->notifications()->latest();

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        } elseif (isset($types[$filter])) {
            $query->whereIn('data->type', $types[$filter]);
        }

        $notifications = $query
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => $user->notifications()->count(),
            'unread' => $user->unreadNotifications()->count(),
            'demandes' => $user->notifications()
                ->whereIn('data->type', $types['demandes'])
                ->count(),
            'devis' => $user->notifications()
                ->whereIn('data->type', $types['devis'])
                ->count(),
            'messages' => $user->notifications()
                ->whereIn('data->type', $types['messages'])
                ->count(),
            'factures' => $user->notifications()
                ->whereIn('data->type', $types['factures'])
                ->count(),
        ];

        return view('finance.notifications.index', [
            'user' => $user,
            'notifications' => $notifications,
            'counts' => $counts,
            'filter' => $filter,
        ]);
    }

    public function open(
        Request $request,
        string $notification
    ): RedirectResponse {
        $item = $request->user()
            ->notifications()
            ->findOrFail($notification);

        $item->markAsRead();

        $declarationId = $item->data['payment_declaration_id'] ?? null;
        if (is_scalar($declarationId) && ctype_digit((string) $declarationId)) {
            $declaration = \App\Models\PaymentDeclaration::query()->find((int) $declarationId);
            if ($declaration) {
                return redirect()->route('finance.payment-declarations.show', $declaration);
            }
        }

        $quoteId = $item->data['quote_id'] ?? null;

        if (
            is_scalar($quoteId)
            && ctype_digit((string) $quoteId)
        ) {
            $quote = Quote::query()->find((int) $quoteId);

            if ($quote) {
                return redirect()->route(
                    'finance.quotes.show',
                    $quote
                );
            }
        }

        $invoiceId = $item->data['invoice_id'] ?? null;
        if (is_scalar($invoiceId) && ctype_digit((string) $invoiceId)) {
            $invoice = \App\Models\Invoice::query()->find((int) $invoiceId);
            if ($invoice) {
                return redirect()->route('finance.invoices.show', $invoice);
            }
        }

        return redirect()->route('finance.notifications.index');
    }

    public function markAllRead(
        Request $request
    ): RedirectResponse {
        $request->user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return back()->with(
            'status',
            'Toutes les notifications ont été marquées comme lues.'
        );
    }
}
