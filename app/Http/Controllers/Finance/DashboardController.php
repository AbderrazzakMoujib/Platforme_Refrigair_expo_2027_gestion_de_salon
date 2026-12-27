<?php

namespace App\Http\Controllers\Finance;

use App\Enums\QuoteStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Quote;
use App\Models\QuoteEvent;
use App\Models\Invoice;
use App\Models\InvoiceEvent;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $counts = Quote::query()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $total = (int) $counts->sum();
        $statusLabels = [
            QuoteStatus::Requested->value => 'En attente d’examen',
            QuoteStatus::Approved->value => 'En préparation',
            QuoteStatus::Issued->value => 'Devis envoyés',
            QuoteStatus::RevisionRequested->value => 'Corrections demandées',
            QuoteStatus::Accepted->value => 'Acceptés',
            QuoteStatus::Refused->value => 'Refusés',
        ];
        $statusColors = [
            QuoteStatus::Requested->value => '#F59E0B',
            QuoteStatus::Approved->value => '#2563EB',
            QuoteStatus::Issued->value => '#10B981',
            QuoteStatus::RevisionRequested->value => '#F97316',
            QuoteStatus::Accepted->value => '#8B5CF6',
            QuoteStatus::Refused->value => '#F43F5E',
        ];

        $statusBreakdown = collect(QuoteStatus::cases())->map(function (QuoteStatus $status) use ($counts, $statusLabels, $statusColors, $total): array {
            $count = (int) ($counts[$status->value] ?? 0);

            return [
                'key' => $status->value,
                'label' => $statusLabels[$status->value],
                'color' => $statusColors[$status->value],
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0,
            ];
        });

        $gradientStops = [];
        $offset = 0.0;
        foreach ($statusBreakdown->where('count', '>', 0) as $status) {
            $end = $offset + ($status['count'] / $total) * 100;
            $gradientStops[] = "{$status['color']} {$offset}% {$end}%";
            $offset = $end;
        }

        $donutStyle = $total > 0
            ? 'background: conic-gradient('.implode(', ', $gradientStops).')'
            : 'background: #E2E8F0';

        $monthNames = [1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.', 5 => 'mai', 6 => 'juin', 7 => 'juil.', 8 => 'août', 9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.'];
        $currentMonth = CarbonImmutable::now()->startOfMonth();
        $monthlyQuotes = collect(range(5, 0))->map(function (int $monthsAgo) use ($currentMonth, $monthNames): array {
            $start = $currentMonth->subMonths($monthsAgo);
            $count = Quote::query()->where('created_at', '>=', $start)->where('created_at', '<', $start->addMonth())->count();

            return [
                'label' => $monthNames[(int) $start->format('n')].' '.$start->format('y'),
                'count' => $count,
            ];
        });
        $maxMonthlyCount = max(1, (int) $monthlyQuotes->max('count'));
        $monthlyQuotes = $monthlyQuotes->map(fn (array $month): array => $month + [
            'height' => $month['count'] > 0 ? max(8, (int) round(($month['count'] / $maxMonthlyCount) * 100)) : 0,
        ]);

        $firstName = collect(preg_split('/\s+/u', trim((string) $request->user()->name)) ?: [])->first() ?: $request->user()->name;
        $invoiceCounts = [
            'total' => Invoice::query()->count(),
            'requested' => Invoice::query()->where('status', InvoiceStatus::Requested)->count(),
            'approved' => Invoice::query()->where('status', InvoiceStatus::Approved)->count(),
            'issued' => Invoice::query()->where('status', InvoiceStatus::Issued)->count(),
            'unpaid' => Invoice::query()->where('status', InvoiceStatus::Issued)->whereDoesntHave('order.payment', fn ($query) => $query->where('status', PaymentStatus::Paid->value))->count(),
            'paid' => Invoice::query()->whereHas('order.payment', fn ($query) => $query->where('status', PaymentStatus::Paid->value))->count(),
        ];

        $recentQuoteEvents = QuoteEvent::query()->with([
            'actor:id,name',
            'document:id,version',
            'quote:id,order_id',
            'quote.order:id,order_number,exhibitor_id',
            'quote.order.exhibitor:id,company_name',
        ])->latest('created_at')->latest('id')->limit(12)->get()->map(fn (QuoteEvent $event): array => [
            'event' => $event->event,
            'company' => $event->quote?->order?->exhibitor?->company_name,
            'reference' => $event->quote?->order?->order_number,
            'actor' => $event->actor?->name,
            'created_at' => $event->created_at,
            'reason' => $event->reason,
            'document_version' => $event->document?->version,
        ]);
        $recentInvoiceEvents = InvoiceEvent::query()->with([
            'actor:id,name',
            'document:id,version',
            'invoice:id,order_id',
            'invoice.order:id,order_number,exhibitor_id',
            'invoice.order.exhibitor:id,company_name',
        ])->latest('created_at')->latest('id')->limit(12)->get()->map(fn (InvoiceEvent $event): array => [
            'event' => $event->event,
            'company' => $event->invoice?->order?->exhibitor?->company_name,
            'reference' => $event->invoice?->order?->order_number,
            'actor' => $event->actor?->name,
            'created_at' => $event->created_at,
            'reason' => $event->reason,
            'document_version' => $event->document?->version,
        ]);
        $recentEvents = $recentQuoteEvents->concat($recentInvoiceEvents)
            ->sortByDesc(fn (array $event) => $event['created_at']?->timestamp ?? 0)
            ->take(12)
            ->values();

        return view('finance.dashboard', [
            'user' => $request->user(),
            'firstName' => $firstName,
            'total' => $total,
            'pending' => $counts[QuoteStatus::Requested->value] ?? 0,
            'approved' => $counts[QuoteStatus::Approved->value] ?? 0,
            'issued' => $counts[QuoteStatus::Issued->value] ?? 0,
            'invoiceCounts' => $invoiceCounts,
            'statusBreakdown' => $statusBreakdown,
            'donutStyle' => $donutStyle,
            'monthlyQuotes' => $monthlyQuotes,
            'recentQuotes' => Quote::query()->with([
                'order.exhibitor:id,company_name',
                'order:id,order_number,exhibitor_id',
                'order.items:id,order_id,slot_id,equipment_request_item_id',
            ])->latest('created_at')->limit(8)->get(),
            'recentEvents' => $recentEvents,
        ]);
    }
}
