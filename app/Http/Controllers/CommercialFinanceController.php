<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommercialFinanceController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->is_active && $request->user()->role?->value === 'commercial', 403);
        $filters = $request->validate([
            'status' => ['nullable', 'in:all,quote_requested,quote_issued,quote_accepted,quote_revision_requested,invoice_requested,invoice_issued,invoice_unpaid,invoice_paid'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);
        $commercialId = (int) $request->user()->id;
        $query = Order::query()
            ->whereHas('exhibitor', fn ($exhibitor) => $exhibitor->where('commercial_id', $commercialId))
            ->where(function ($query): void {
                $query->whereHas('quote')->orWhereHas('invoice');
            })
            ->with(['exhibitor:id,company_name,commercial_id', 'items', 'quote', 'invoice', 'payment']);

        if (filled($filters['search'] ?? null)) {
            $term = trim($filters['search']);
            $query->where(function ($q) use ($term): void {
                $q->where('order_number', 'like', "%{$term}%")
                    ->orWhereHas('exhibitor', fn ($exhibitor) => $exhibitor->where('commercial_id', auth()->id())->where('company_name', 'like', "%{$term}%"))
                    ->orWhereHas('invoice', fn ($invoice) => $invoice->where('invoice_number', 'like', "%{$term}%"));
            });
        }

        $status = $filters['status'] ?? 'all';
        if (str_starts_with($status, 'quote_')) {
            $quoteStatus = substr($status, 6);
            $query->whereHas('quote', fn ($quote) => $quote->where('status', $quoteStatus));
        } elseif ($status === 'invoice_requested') {
            $query->whereHas('invoice', fn ($invoice) => $invoice->where('status', InvoiceStatus::Requested->value));
        } elseif ($status === 'invoice_issued') {
            $query->whereHas('invoice', fn ($invoice) => $invoice->where('status', InvoiceStatus::Issued->value));
        } elseif ($status === 'invoice_unpaid') {
            $query->whereHas('invoice', fn ($invoice) => $invoice->where('status', InvoiceStatus::Issued->value))
                ->whereDoesntHave('payment', fn ($payment) => $payment->where('status', PaymentStatus::Paid->value));
        } elseif ($status === 'invoice_paid') {
            $query->whereHas('invoice')->whereHas('payment', fn ($payment) => $payment->where('status', PaymentStatus::Paid->value));
        }

        $base = Order::query()->whereHas('exhibitor', fn ($q) => $q->where('commercial_id', $commercialId));
        $counts = [
            'all' => (clone $base)->where(fn ($q) => $q->whereHas('quote')->orWhereHas('invoice'))->count(),
            'quote_requested' => (clone $base)->whereHas('quote', fn ($q) => $q->where('status', QuoteStatus::Requested->value))->count(),
            'quote_issued' => (clone $base)->whereHas('quote', fn ($q) => $q->where('status', QuoteStatus::Issued->value))->count(),
            'quote_accepted' => (clone $base)->whereHas('quote', fn ($q) => $q->where('status', QuoteStatus::Accepted->value))->count(),
            'quote_revision_requested' => (clone $base)->whereHas('quote', fn ($q) => $q->where('status', QuoteStatus::RevisionRequested->value))->count(),
            'invoice_requested' => (clone $base)->whereHas('invoice', fn ($q) => $q->where('status', InvoiceStatus::Requested->value))->count(),
            'invoice_issued' => (clone $base)->whereHas('invoice', fn ($q) => $q->where('status', InvoiceStatus::Issued->value))->count(),
            'invoice_unpaid' => (clone $base)->whereHas('invoice', fn ($q) => $q->where('status', InvoiceStatus::Issued->value))->whereDoesntHave('payment', fn ($q) => $q->where('status', PaymentStatus::Paid->value))->count(),
            'invoice_paid' => (clone $base)->whereHas('invoice')->whereHas('payment', fn ($q) => $q->where('status', PaymentStatus::Paid->value))->count(),
        ];

        return view('commercial.finance.index', [
            'commercial' => $request->user(),
            'commercialInitials' => collect(preg_split('/\s+/', trim($request->user()->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'C',
            'orders' => $query->latest()->paginate(15)->withQueryString(),
            'filters' => $filters,
            'counts' => $counts,
            'statusLabels' => [
                'all' => 'Tous', 'quote_requested' => 'Devis en attente', 'quote_issued' => 'Devis envoyés',
                'quote_accepted' => 'Devis acceptés', 'quote_revision_requested' => 'Corrections demandées',
                'invoice_requested' => 'Factures à examiner', 'invoice_issued' => 'Factures émises',
                'invoice_unpaid' => 'Factures à payer', 'invoice_paid' => 'Factures payées',
            ],
        ]);
    }
}
