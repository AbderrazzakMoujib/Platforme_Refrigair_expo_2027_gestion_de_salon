<?php

namespace App\Http\Controllers\Finance;

use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $counts = Quote::query()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        return view('finance.dashboard', [
            'user' => $request->user(),
            'total' => $counts->sum(),
            'pending' => $counts[QuoteStatus::Requested->value] ?? 0,
            'approved' => $counts[QuoteStatus::Approved->value] ?? 0,
            'issued' => $counts[QuoteStatus::Issued->value] ?? 0,
            'corrections' => $counts[QuoteStatus::RevisionRequested->value] ?? 0,
            'accepted' => $counts[QuoteStatus::Accepted->value] ?? 0,
            'refused' => $counts[QuoteStatus::Refused->value] ?? 0,
            'recentQuotes' => Quote::query()->with('order.exhibitor')->latest()->limit(8)->get(),
        ]);
    }
}
