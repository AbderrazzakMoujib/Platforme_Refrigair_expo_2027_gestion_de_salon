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
        return view('finance.notifications.index', [
            'user' => $request->user(),
            'notifications' => $request->user()->notifications()->latest()->paginate(15),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        $item->markAsRead();
        $quoteId = $item->data['quote_id'] ?? null;
        if (is_scalar($quoteId) && ctype_digit((string) $quoteId)) {
            $quote = Quote::query()->find((int) $quoteId);
            if ($quote) return redirect()->route('finance.quotes.show', $quote);
        }
        return redirect()->route('finance.notifications.index');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return back()->with('status', 'Toutes les notifications ont été marquées comme lues.');
    }
}
