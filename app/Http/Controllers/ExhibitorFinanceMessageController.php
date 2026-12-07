<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\QuoteWorkflowNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class ExhibitorFinanceMessageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $exhibitor = $user->exhibitorProfile()
            ->with('commercial')
            ->firstOrFail();

        $filters = $request->validate([
            'quote' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $search = trim($filters['search'] ?? '');

        $query = Quote::query()
            ->whereHas('order', fn ($q) =>
                $q->where('exhibitor_id', $exhibitor->id)
            )
            ->with([
                'order.exhibitor',
                'messages' => fn ($q) =>
                    $q->latest('id')->limit(1),
            ])
            ->withMax('messages', 'created_at');

        if ($search !== '') {
            $query->whereHas('order', fn ($q) =>
                $q->where(
                    'order_number',
                    'like',
                    "%{$search}%"
                )
            );
        }

        $quotes = $query
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $selectedQuote = null;

        if (!empty($filters['quote'])) {
            $selectedQuote = Quote::query()
                ->whereKey($filters['quote'])
                ->whereHas('order', fn ($q) =>
                    $q->where('exhibitor_id', $exhibitor->id)
                )
                ->firstOrFail();
        } elseif ($quotes->isNotEmpty()) {
            $selectedQuote = $quotes->first();
        }

        if ($selectedQuote) {
            $selectedQuote->load([
                'order.exhibitor',
                'messages' => fn ($q) => $q
                    ->with('sender:id,name')
                    ->orderBy('created_at')
                    ->orderBy('id'),
            ]);
        }

        return view('exhibitor.messages.index', [
            'user' => $user,
            'exhibitor' => $exhibitor,
            'quotes' => $quotes,
            'selectedQuote' => $selectedQuote,
            'search' => $search,
        ]);
    }

    public function send(
        Request $request,
        Quote $quote
    ): RedirectResponse {
        $user = $request->user();

        $exhibitor = $user->exhibitorProfile()
            ->firstOrFail();

        // Interdire l'accès aux devis d'autres entreprises.
        abort_unless(
            $quote->order()
                ->where('exhibitor_id', $exhibitor->id)
                ->exists(),
            404
        );

        $data = $request->validate([
            'body' => [
                'required',
                'string',
                'max:5000',
            ],
        ]);

        $body = trim($data['body']);

        if ($body === '') {
            return back()->withErrors([
                'body' => 'Le message ne peut pas être vide.',
            ]);
        }

        DB::transaction(function () use ($quote, $user, $body) {
            $lockedQuote = Quote::query()
                ->lockForUpdate()
                ->findOrFail($quote->id);

            $lockedQuote->messages()->create([
                'sender_id' => $user->id,
                'body' => $body,
            ]);

            $financeUsers = User::query()
                ->where('role', UserRole::Finance)
                ->where('is_active', true)
                ->get();

            if ($financeUsers->isNotEmpty()) {
                Notification::send(
                    $financeUsers,
                    new QuoteWorkflowNotification(
                        'quote_message',
                        'Un exposant a envoyé un message au service Finance.',
                        $lockedQuote->id
                    )
                );
            }
        });

        return redirect()
            ->route('exhibitor.messages.index', [
                'quote' => $quote->id,
            ])
            ->with('status', 'Message envoyé au service Finance.');
    }
}
