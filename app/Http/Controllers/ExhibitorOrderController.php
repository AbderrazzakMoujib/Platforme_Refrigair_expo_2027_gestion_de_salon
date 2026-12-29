<?php

namespace App\Http\Controllers;

use App\Models\EquipmentRequest;
use App\Models\Invoice;
use App\Models\InvoiceDocument;
use App\Models\Order;
use App\Models\Quote;
use App\Models\QuoteDocument;
use App\Models\Slot;
use App\Services\OrderService;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExhibitorOrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'invoice' => ['nullable', 'integer', 'min:1'],
            'tab' => ['nullable', 'in:requests,invoices'],
            'type' => ['nullable', 'in:all,quote,invoice'],
            'status' => ['nullable', 'in:all,requested,approved,issued,accepted,revision_requested,refused,paid,unpaid'],
            'search' => ['nullable', 'string', 'max:150'],
            'create' => ['nullable', 'boolean'],
        ]);
        $exhibitor = $request->user()->exhibitorProfile()->firstOrFail();
        $ordersQuery = $exhibitor->orders()
            ->with([
                'items.slot.space',
                'items.equipmentRequestItem.equipment',
                'items.visibilityOption',
                'items.cateringOrderItem.product',
                'quote.events.actor',
                'quote.documents' => fn ($query) => $query->whereNotNull('sent_at')->orderBy('version'),
                'quote.messages.sender',
                'invoice.events.actor',
                'invoice.documents' => fn ($query) => $query->whereNotNull('sent_at')->orderBy('version'),
                'payment',
            ])
            ->latest();

        if (filled($filters['invoice'] ?? null)) {
            $ordersQuery->whereHas('invoice', fn ($query) => $query->whereKey((int) $filters['invoice']));
        }

        if (($filters['tab'] ?? 'requests') === 'invoices') {
            $ordersQuery->whereHas('invoice');
        } else {
            $ordersQuery->where(fn ($query) => $query->whereHas('quote')->orWhereHas('invoice'));
        }

        if (($filters['type'] ?? 'all') === 'quote') {
            $ordersQuery->whereHas('quote');
        } elseif (($filters['type'] ?? 'all') === 'invoice') {
            $ordersQuery->whereHas('invoice');
        }

        if (filled($filters['search'] ?? null)) {
            $term = trim($filters['search']);
            $ordersQuery->where(function ($query) use ($term): void {
                $query->where('order_number', 'like', "%{$term}%")
                    ->orWhereHas('items', fn ($items) => $items->where('description', 'like', "%{$term}%"))
                    ->orWhereHas('invoice', fn ($invoice) => $invoice->where('invoice_number', 'like', "%{$term}%"));
            });
        }

        $status = $filters['status'] ?? 'all';
        if ($status === 'paid') {
            $ordersQuery->whereHas('invoice')->whereHas('payment', fn ($query) => $query->where('status', PaymentStatus::Paid->value));
        } elseif ($status === 'unpaid') {
            $ordersQuery->whereHas('invoice', fn ($query) => $query->where('status', InvoiceStatus::Issued->value))
                ->whereDoesntHave('payment', fn ($query) => $query->where('status', PaymentStatus::Paid->value));
        } elseif (in_array($status, ['requested', 'approved', 'issued', 'refused'], true)) {
            $ordersQuery->where(fn ($query) => $query
                ->whereHas('quote', fn ($quote) => $quote->where('status', $status))
                ->orWhereHas('invoice', fn ($invoice) => $invoice->where('status', $status)));
        } elseif (in_array($status, ['accepted', 'revision_requested'], true)) {
            $ordersQuery->whereHas('quote', fn ($query) => $query->where('status', $status));
        }

        $orders = $ordersQuery->paginate(10)->withQueryString();

        $inProgressOrders = $exhibitor->orders()->where(fn ($query) => $query
            ->whereHas('quote', fn ($quote) => $quote->whereIn('status', [
                QuoteStatus::Requested->value,
                QuoteStatus::Approved->value,
                QuoteStatus::Issued->value,
                QuoteStatus::RevisionRequested->value,
            ]))
            ->orWhereHas('invoice', fn ($invoice) => $invoice->whereIn('status', [
                InvoiceStatus::Requested->value,
                InvoiceStatus::Approved->value,
                InvoiceStatus::Issued->value,
            ])));
        $inProgressOrders->whereDoesntHave('payment', fn ($payment) => $payment->where('status', PaymentStatus::Paid->value));
        $statistics = [
            'in_progress' => (clone $inProgressOrders)->count(),
            'available_documents' => QuoteDocument::query()
                ->whereNotNull('sent_at')
                ->whereHas('quote.order', fn ($query) => $query->where('exhibitor_id', $exhibitor->id))->count()
                + InvoiceDocument::query()
                    ->whereNotNull('sent_at')
                    ->whereHas('invoice.order', fn ($query) => $query->where('exhibitor_id', $exhibitor->id))->count(),
        ];

        $eligibleSlots = $exhibitor->slots()
            ->where('status', 'reserved')
            ->whereDoesntHave('orderItems')
            ->with('space:id,name,type')
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        $eligibleEquipmentRequests = $exhibitor->canAccessStandEquipmentModules()
            ? EquipmentRequest::query()
                ->where('exhibitor_id', $exhibitor->id)
                ->where('status', 'approved')
                ->whereDoesntHave('items.orderItem')
                ->with('items.equipment')
                ->latest()
                ->get()
            : collect();

        $orders->getCollection()->each(function (Order $order): void {
            $order->items->each(function ($item): void {
                $path = $item->source_snapshot['image_path'] ?? $item->equipmentRequestItem?->equipment?->image_path
                    ?? $item->visibilityOption?->image_path ?? $item->cateringOrderItem?->product?->image_path;
                $item->setAttribute('product_image_url', $path && Storage::disk('public')->exists($path)
                    ? Storage::disk('public')->url($path)
                    : null);
            });
        });
        $eligibleEquipmentRequests->each(function (EquipmentRequest $equipmentRequest): void {
            $equipmentRequest->items->each(function ($item): void {
                $path = $item->equipment?->image_path;
                $item->setAttribute('product_image_url', $path && Storage::disk('public')->exists($path)
                    ? Storage::disk('public')->url($path)
                    : null);
            });
        });

        return view('exhibitor.quotes.index', [
            'user' => $request->user(),
            'exhibitor' => $exhibitor,
            'orders' => $orders,
            'statistics' => $statistics,
            'filters' => [
                'tab' => $filters['tab'] ?? 'requests',
                'type' => $filters['type'] ?? 'all',
                'status' => $filters['status'] ?? 'all',
                'search' => $filters['search'] ?? '',
            ],
            'showRequestForm' => filter_var($filters['create'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'eligibleSlots' => $eligibleSlots,
            'eligibleEquipmentRequests' => $eligibleEquipmentRequests,
        ]);
    }

    public function showOrder(Request $request, Order $order): View
    {
        Gate::authorize('view', $order);

        $exhibitor = $request->user()->exhibitorProfile()->firstOrFail();
        $order->load([
            'exhibitor',
            'items.slot.space',
            'items.equipmentRequestItem.equipment',
            'items.visibilityOption',
            'items.cateringOrderItem.product',
            'quote.events.actor',
            'quote.documents' => fn ($query) => $query->whereNotNull('sent_at')->orderBy('version'),
            'quote.messages.sender',
            'invoice.events.actor',
            'invoice.paymentDeclarations.events.actor',
            'invoice.latestPaymentDeclaration',
            'invoice.documents' => fn ($query) => $query->whereNotNull('sent_at')->orderBy('version'),
            'payment',
        ]);

        $order->items->each(function ($item): void {
            $path = $item->source_snapshot['image_path'] ?? $item->equipmentRequestItem?->equipment?->image_path
                ?? $item->visibilityOption?->image_path ?? $item->cateringOrderItem?->product?->image_path;
            $item->setAttribute('product_image_url', $path && Storage::disk('public')->exists($path)
                ? Storage::disk('public')->url($path)
                : null);
        });

        return view('exhibitor.quotes.show', [
            'user' => $request->user(),
            'exhibitor' => $exhibitor,
            'order' => $order,
        ]);
    }

    public function requestForSlot(Request $request, Slot $slot, OrderService $orders): RedirectResponse
    {
        Gate::authorize('requestQuoteForSlot', [Order::class, $slot]);
        $data = $request->validate(
            ['rc_number' => ['required', 'string', 'max:100'], 'request_type' => ['nullable', 'in:quote,invoice']],
            [
                'rc_number.required' => 'Le numéro RC (Registre de Commerce) est obligatoire pour demander un devis.',
                'rc_number.string' => 'Le numéro RC doit être une valeur valide.',
                'rc_number.max' => 'Le numéro RC ne peut pas dépasser 100 caractères.',
            ],
        );
        $requestType = $data['request_type'] ?? 'quote';
        $orders->requestForSlot($request->user(), $slot, $data['rc_number'], $requestType);

        return redirect()->route('exhibitor.quotes.index')->with('status', $requestType === 'invoice' ? 'Votre demande de facture a été transmise au Département Finance pour examen.' : 'Votre demande de devis a été transmise au Département Finance.');
    }

    public function requestForEquipment(Request $request, EquipmentRequest $equipmentRequest, OrderService $orders): RedirectResponse
    {
        Gate::authorize('requestQuoteForEquipment', [Order::class, $equipmentRequest]);
        $data = $request->validate(
            ['rc_number' => ['required', 'string', 'max:100'], 'request_type' => ['nullable', 'in:quote,invoice']],
            [
                'rc_number.required' => 'Le numéro RC (Registre de Commerce) est obligatoire pour demander un devis.',
                'rc_number.string' => 'Le numéro RC doit être une valeur valide.',
                'rc_number.max' => 'Le numéro RC ne peut pas dépasser 100 caractères.',
            ],
        );
        $requestType = $data['request_type'] ?? 'quote';
        $orders->requestForEquipment($request->user(), $equipmentRequest, $data['rc_number'], $requestType);

        return redirect()->route('exhibitor.quotes.index')->with('status', $requestType === 'invoice' ? 'Votre demande de facture a été transmise au Département Finance pour examen.' : 'Votre demande de devis a été transmise au Département Finance.');
    }

    public function requestInvoiceFromQuote(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('view', $quote);
        $orders->requestInvoiceFromAcceptedQuote($quote, $request->user());

        return redirect()->route('exhibitor.quotes.index')->with('status', 'Votre demande de facture liée au devis accepté a été transmise au Département Finance.');
    }

    public function download(Request $request, Quote $quote): StreamedResponse
    {
        Gate::authorize('download', $quote);
        $document = $quote->acceptedDocument ?: $quote->latestSentDocument();
        abort_unless($document && Storage::disk('local')->exists($document->storage_path), 404);

        return Storage::disk('local')->download($document->storage_path, $document->original_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function downloadDocument(Request $request, Quote $quote, int $document): StreamedResponse
    {
        Gate::authorize('download', $quote);
        $file = $quote->sentDocuments()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->storage_path), 404);

        return Storage::disk('local')->download($file->storage_path, $file->original_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function previewDocument(Request $request, Quote $quote, int $document): StreamedResponse
    {
        Gate::authorize('download', $quote);
        $file = $quote->sentDocuments()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->storage_path), 404);

        return Storage::disk('local')->response($file->storage_path, $file->original_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ], 'inline');
    }

    public function downloadInvoice(Request $request, Invoice $invoice, int $document): StreamedResponse
    {
        Gate::authorize('download', $invoice);
        $file = $invoice->sentDocuments()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->storage_path), 404);

        return Storage::disk('local')->download($file->storage_path, $file->original_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function previewInvoice(Request $request, Invoice $invoice, int $document): StreamedResponse
    {
        Gate::authorize('download', $invoice);
        $file = $invoice->sentDocuments()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->storage_path), 404);

        return Storage::disk('local')->response($file->storage_path, $file->original_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ], 'inline');
    }

    public function accept(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('view', $quote);
        $orders->acceptDocument($quote, $request->user());

        return back()->with('status', 'Vous avez accepté cette version du devis.');
    }

    public function requestCorrection(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('view', $quote);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $orders->requestCorrection($quote, $request->user(), $data['body']);

        return back()->with('status', 'Votre demande de correction a été transmise au service Finance.');
    }
}
