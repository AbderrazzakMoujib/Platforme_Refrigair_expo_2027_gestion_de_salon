<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommercialFinanceController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->is_active && $request->user()->role?->value === 'commercial', 403);
        $commercialId = (int) $request->user()->id;
        $filters = $request->validate([
            'status' => ['nullable', 'in:all,quote_requested,quote_issued,quote_accepted,quote_revision_requested,invoice_requested,invoice_issued,invoice_unpaid,invoice_paid'],
            'search' => ['nullable', 'string', 'max:150'],
            'exhibitor_id' => ['nullable', 'integer', Rule::exists('exhibitors', 'id')->where('commercial_id', $commercialId)],
        ]);
        $query = Order::query()
            ->whereHas('exhibitor', fn ($exhibitor) => $exhibitor->where('commercial_id', $commercialId))
            ->where(function ($query): void {
                $query->whereHas('quote')->orWhereHas('invoice');
            })
            ->with([
                'exhibitor:id,company_name,commercial_id,logo',
                'items.equipmentRequestItem.equipment:id,image_path',
                'items.visibilityOption:id,name,image_path',
                'items.slot.space:id,name',
                'quote',
                'invoice',
                'invoice.latestPaymentDeclaration',
                'payment',
            ]);

        if (filled($filters['exhibitor_id'] ?? null)) {
            $query->where('exhibitor_id', (int) $filters['exhibitor_id']);
        }

        if (filled($filters['search'] ?? null)) {
            $term = trim($filters['search']);
            $query->where(function ($q) use ($term): void {
                $q->where('order_number', 'like', "%{$term}%")
                    ->orWhereHas('exhibitor', fn ($exhibitor) => $exhibitor->where('commercial_id', auth()->id())->where('company_name', 'like', "%{$term}%"))
                    ->orWhereHas('invoice', fn ($invoice) => $invoice->where('invoice_number', 'like', "%{$term}%"))
                    ->orWhereHas('quote.documents', fn ($document) => $document->where('original_name', 'like', "%{$term}%"));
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

        $orders = $query->latest()->paginate(15)->withQueryString();
        $orders->getCollection()->each(function (Order $order): void {
            $logo = $order->exhibitor?->logo;
            $order->exhibitor?->setAttribute('validated_logo_url', $logo && Storage::disk('public')->exists($logo)
                ? Storage::disk('public')->url($logo)
                : null);

            $order->items->each(function ($item): void {
                $path = $item->source_snapshot['image_path'] ?? $item->equipmentRequestItem?->equipment?->image_path
                    ?? $item->visibilityOption?->image_path;
                $item->setAttribute('product_image_url', $path && Storage::disk('public')->exists($path)
                    ? Storage::disk('public')->url($path)
                    : null);
            });
        });

        return view('commercial.finance.index', [
            'commercial' => $request->user(),
            'commercialInitials' => collect(preg_split('/\s+/', trim($request->user()->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'C',
            'orders' => $orders,
            'filters' => $filters,
            'exhibitors' => $request->user()->exhibitors()
                ->orderBy('company_name')
                ->get(['id', 'company_name']),
            'counts' => $counts,
            'statusLabels' => [
                'all' => 'Tous', 'quote_requested' => 'Devis en attente', 'quote_issued' => 'Devis envoyés',
                'quote_accepted' => 'Devis acceptés', 'quote_revision_requested' => 'Corrections demandées',
                'invoice_requested' => 'Factures à examiner', 'invoice_issued' => 'Factures émises',
                'invoice_unpaid' => 'Factures à payer', 'invoice_paid' => 'Factures payées',
            ],
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($request->user()->is_active && $request->user()->role?->value === 'commercial', 403);

        $order = Order::query()
            ->whereHas('exhibitor', fn ($query) => $query->where('commercial_id', $request->user()->id))
            ->with([
                'exhibitor:id,company_name,commercial_id,contact_name,email,phone,country_code,rc_number',
                'items.equipmentRequestItem.equipment:id,image_path',
                'items.visibilityOption:id,name,image_path',
                'items.slot.space:id,name',
                'quote.events.actor:id,name',
                'invoice.events.actor:id,name',
                'invoice.latestPaymentDeclaration',
                'payment',
            ])
            ->findOrFail($order->id);

        $order->items->each(function ($item): void {
            $path = $item->source_snapshot['image_path'] ?? $item->equipmentRequestItem?->equipment?->image_path
                ?? $item->visibilityOption?->image_path;
            $item->setAttribute('product_image_url', $path && Storage::disk('public')->exists($path)
                ? Storage::disk('public')->url($path)
                : null);
        });

        $quoteEventLabels = [
            'requested' => 'Demande de devis créée',
            'approved' => 'Prise en charge confirmée',
            'refused' => 'Demande de devis refusée',
            'document_uploaded' => 'Document de devis déposé',
            'issued' => 'Devis envoyé à l’Exposant',
            'accepted' => 'Devis accepté par l’Exposant',
            'revision_requested' => 'Correction demandée par l’Exposant',
            'finance_message' => 'Message ajouté au suivi du devis',
        ];
        $invoiceEventLabels = [
            'invoice_requested' => 'Demande de facture créée',
            'invoice_requested_from_quote' => 'Demande de facture liée au devis acceptée',
            'invoice_approved' => 'Demande de facture validée',
            'invoice_refused' => 'Demande de facture refusée',
            'invoice_document_uploaded' => 'Document de facture déposé',
            'invoice_issued' => 'Facture envoyée à l’Exposant',
            'payment_confirmed' => 'Paiement confirmé',
            'payment_transfer_declared' => 'Virement déclaré par l’Exposant',
            'payment_transfer_not_found' => 'Virement signalé comme non retrouvé',
        ];
        $timeline = collect()
            ->push(['label' => 'Demande créée', 'date' => $order->created_at, 'actor' => null])
            ->merge($order->quote?->events->map(fn ($event) => [
                'label' => $quoteEventLabels[$event->event] ?? 'Suivi du devis mis à jour',
                'date' => $event->created_at,
                'actor' => $event->actor?->name,
            ]) ?? collect())
            ->merge($order->invoice?->events->map(fn ($event) => [
                'label' => $invoiceEventLabels[$event->event] ?? 'Suivi de la facture mis à jour',
                'date' => $event->created_at,
                'actor' => $event->actor?->name,
            ]) ?? collect())
            ->sortByDesc(fn (array $event) => $event['date']?->timestamp ?? 0)
            ->values();

        return view('commercial.finance.show', [
            'commercial' => $request->user(),
            'commercialInitials' => collect(preg_split('/\s+/', trim($request->user()->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'C',
            'order' => $order,
            'timeline' => $timeline,
        ]);
    }
}
