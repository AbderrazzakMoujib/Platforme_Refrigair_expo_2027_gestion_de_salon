<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'filter' => ['nullable', 'in:all,unread'],
            'quote' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $filter = $filters['filter'] ?? 'all';
        $search = trim($filters['search'] ?? '');

        // Notifications non lues liées aux devis.
        $unreadNotifications = $user->unreadNotifications()
            ->get()
            ->filter(function ($notification) {
                return in_array(
                    $notification->data['type'] ?? null,
                    ['quote_revision_requested', 'quote_message'],
                    true
                );
            });

        $unreadByQuote = $unreadNotifications
            ->groupBy(fn ($notification) =>
                (int) ($notification->data['quote_id'] ?? 0)
            )
            ->map->count();

        // Une conversation = un devis ayant des messages.
        $query = Quote::query()
            ->whereHas('messages')
            ->with([
                'order.exhibitor',
                'messages' => fn ($query) => $query
                    ->latest('id')
                    ->limit(1),
            ])
            ->withMax('messages', 'created_at');

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->whereHas('order', function ($order) use ($search) {
                    $order
                        ->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('exhibitor', function ($exhibitor) use ($search) {
                            $exhibitor->where(
                                'company_name',
                                'like',
                                "%{$search}%"
                            );
                        });
                });
            });
        }

        if ($filter === 'unread') {
            $ids = $unreadByQuote
                ->filter(fn ($count) => $count > 0)
                ->keys()
                ->all();

            $query->whereIn('id', $ids);
        }

        $conversations = $query
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $selectedQuote = null;

        if (! empty($filters['quote'])) {
            $selectedQuote = Quote::query()
                ->with([
                    'order.exhibitor',
                    'messages' => fn ($query) => $query
                        ->with('sender:id,name')
                        ->orderBy('created_at')
                        ->orderBy('id'),
                ])
                ->findOrFail($filters['quote']);

            Gate::authorize('manage', $selectedQuote);
        } elseif ($conversations->isNotEmpty()) {
            $selectedQuote = Quote::query()
                ->with([
                    'order.exhibitor',
                    'messages' => fn ($query) => $query
                        ->with('sender:id,name')
                        ->orderBy('created_at')
                        ->orderBy('id'),
                ])
                ->findOrFail($conversations->first()->id);

            Gate::authorize('manage', $selectedQuote);
        }

        return view('finance.messages.index', [
            'user' => $user,
            'conversations' => $conversations,
            'selectedQuote' => $selectedQuote,
            'unreadByQuote' => $unreadByQuote,
            'unreadTotal' => $unreadByQuote->sum(),
            'filter' => $filter,
            'search' => $search,
        ]);
    }

    public function show(Request $request, Quote $quote): RedirectResponse
    {
        Gate::authorize('manage', $quote);

        return redirect()->route('finance.messages.index', [
            'quote' => $quote->id,
        ]);
    }

    public function send(
        Request $request,
        Quote $quote,
        OrderService $orders
    ): RedirectResponse {
        Gate::authorize('manage', $quote);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $orders->replyToMessage(
            $quote,
            $request->user(),
            $data['body']
        );

        return redirect()
            ->route('finance.messages.show', $quote)
            ->with('status', 'Message envoyé avec succès.');
    }

    public function markRead(Request $request, Quote $quote): RedirectResponse
    {
        Gate::authorize('manage', $quote);

        $request->user()
            ->unreadNotifications()
            ->get()
            ->filter(function ($notification) use ($quote) {
                return (int) ($notification->data['quote_id'] ?? 0) === $quote->id
                    && in_array(
                        $notification->data['type'] ?? null,
                        ['quote_revision_requested', 'quote_message'],
                        true
                    );
            })
            ->each(fn ($notification) => $notification->markAsRead());

        return redirect()
            ->route('finance.messages.show', $quote)
            ->with('status', 'Conversation marquée comme lue.');
    }
}
