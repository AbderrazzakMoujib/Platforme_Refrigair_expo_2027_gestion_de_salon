<?php

namespace App\Http\Controllers\Finance;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentDeclarationStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentDeclaration;
use App\Services\InvoiceService;
use App\Support\ExhibitorPricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['requested', 'approved', 'issued', 'refused', 'unpaid', 'paid'])],
            'search' => ['nullable', 'string', 'max:150'],
            'period' => ['nullable', Rule::in(['all', '7d', '30d', '90d'])],
        ]);
        $query = Invoice::query()->with([
            'order.exhibitor:id,company_name,email,commercial_id,logo',
            'order.items.equipmentRequestItem.equipment:id,image_path',
            'order.items.visibilityOption:id,name,image_path',
            'order.items.cateringOrderItem.product:id,image_path',
            'order.items.slot.space:id,name',
            'order.payment',
        ]);
        if (filled($filters['status'] ?? null)) {
            if ($filters['status'] === 'paid') {
                $query->whereHas('order.payment', fn ($payment) => $payment->where('status', PaymentStatus::Paid->value));
            } elseif ($filters['status'] === 'unpaid') {
                $query->where('status', InvoiceStatus::Issued->value)->whereDoesntHave('order.payment', fn ($payment) => $payment->where('status', PaymentStatus::Paid->value));
            } else {
                $query->where('status', $filters['status']);
            }
        }
        if (filled($filters['search'] ?? null)) {
            $term = trim($filters['search']);
            $query->where(function ($query) use ($term): void {
                $query->where('invoice_number', 'like', "%{$term}%")
                    ->orWhereHas('order', fn ($order) => $order->where('order_number', 'like', "%{$term}%")
                        ->orWhereHas('exhibitor', fn ($exhibitor) => $exhibitor->where('company_name', 'like', "%{$term}%")));
            });
        }
        if (($filters['period'] ?? 'all') !== 'all') {
            $query->where('created_at', '>=', now()->subDays((int) $filters['period']));
        }

        $invoices = $query->latest()->paginate(15)->withQueryString();
        $invoices->getCollection()->each(function (Invoice $invoice): void {
            $logo = $invoice->order?->exhibitor?->logo;
            $invoice->order?->exhibitor?->setAttribute('validated_logo_url', $logo && Storage::disk('public')->exists($logo)
                ? Storage::disk('public')->url($logo)
                : null);

            $invoice->order?->items->each(function ($item): void {
                $path = $item->source_snapshot['image_path'] ?? $item->equipmentRequestItem?->equipment?->image_path
                    ?? $item->visibilityOption?->image_path ?? $item->cateringOrderItem?->product?->image_path;
                $item->setAttribute('product_image_url', $path && Storage::disk('public')->exists($path)
                    ? Storage::disk('public')->url($path)
                    : null);
            });
        });
        $counts = [
            'requested' => Invoice::where('status', InvoiceStatus::Requested)->count(),
            'approved' => Invoice::where('status', InvoiceStatus::Approved)->count(),
            'issued' => Invoice::where('status', InvoiceStatus::Issued)->count(),
            'unpaid' => Invoice::where('status', InvoiceStatus::Issued)->whereDoesntHave('order.payment', fn ($payment) => $payment->where('status', PaymentStatus::Paid->value))->count(),
            'paid' => Invoice::whereHas('order.payment', fn ($payment) => $payment->where('status', PaymentStatus::Paid->value))->count(),
        ];

        return view('finance.invoices.index', [
            'user' => $request->user(),
            'invoices' => $invoices,
            'counts' => $counts,
            'filters' => $filters,
            'paymentDeclarationsPendingCount' => PaymentDeclaration::query()->where('status', PaymentDeclarationStatus::Pending)->count(),
        ]);
    }

    public function show(Request $request, Invoice $invoice): View
    {
        Gate::authorize('manage', $invoice);
        $invoice->load([
            'order.exhibitor.commercial', 'order.items.slot.space', 'order.items.equipmentRequestItem', 'order.items.visibilityOption', 'order.items.cateringOrderItem.product', 'order.payment.confirmer',
            'paymentDeclarations.events.actor', 'paymentDeclarations.declarant', 'paymentDeclarations.reviewer',
            'quote', 'issuer:id,name', 'decider:id,name',
            'documents' => fn ($q) => $q->with(['uploader:id,name', 'sender:id,name'])->orderBy('version'),
            'events' => fn ($q) => $q->with(['actor:id,name', 'document'])->orderBy('created_at')->orderBy('id'),
        ]);

        return view('finance.invoices.show', [
            'user' => $request->user(),
            'invoice' => $invoice,
            'countryName' => ExhibitorPricing::countries()[$invoice->order->exhibitor->country_code] ?? $invoice->order->exhibitor->country_code ?? 'Non renseigné',
        ]);
    }

    public function downloadRequestSummary(Request $request, Invoice $invoice)
    {
        Gate::authorize('manage', $invoice);
        $invoice->load(['order.exhibitor.commercial', 'order.items.slot.space', 'order.items.equipmentRequestItem', 'order.items.visibilityOption', 'order.items.cateringOrderItem.product']);

        return Pdf::loadView('finance.invoices.request-summary-pdf', [
            'invoice' => $invoice,
            'countryName' => ExhibitorPricing::countries()[$invoice->order->exhibitor->country_code] ?? $invoice->order->exhibitor->country_code ?? 'Non renseigné',
        ])->setPaper('a4')->download('demande-facture-'.$invoice->order->order_number.'.pdf');
    }

    public function approve(Request $request, Invoice $invoice, InvoiceService $service): RedirectResponse
    {
        Gate::authorize('manage', $invoice);
        $data = $request->validate([
            'amount_ht' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'tax_rate' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'tax_amount' => ['required', 'numeric', 'decimal:0,2', 'gte:0', 'max:9999999999.99'],
            'amount_ttc' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'currency' => ['required', Rule::in(['MAD', 'EUR'])],
        ]);
        $service->approve($invoice, $request->user(), $data);

        return back()->with('status', 'Montants contrôlés et demande de facture prise en charge.');
    }

    public function refuse(Request $request, Invoice $invoice, InvoiceService $service): RedirectResponse
    {
        Gate::authorize('manage', $invoice);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);
        $service->refuse($invoice, $request->user(), $data['reason'] ?? null);

        return back()->with('status', 'Demande de facture refusée.');
    }

    public function upload(Request $request, Invoice $invoice, InvoiceService $service): RedirectResponse
    {
        Gate::authorize('manage', $invoice);
        $data = $request->validate(['document' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240']]);
        $service->upload($invoice, $request->user(), $data['document']);

        return back()->with('status', 'PDF officiel déposé en brouillon privé.');
    }

    public function send(Request $request, Invoice $invoice, InvoiceService $service): RedirectResponse
    {
        Gate::authorize('manage', $invoice);
        $data = $request->validate([
            'invoice_number' => ['required', 'string', 'max:100', Rule::unique('invoices', 'invoice_number')->ignore($invoice->id)],
            'due_at' => ['nullable', 'date'],
        ]);
        $service->send($invoice, $request->user(), $data['invoice_number'], $data['due_at'] ?? null);

        return back()->with('status', 'Facture officielle transmise à l’Exposant.');
    }

    public function confirmPayment(Request $request, Invoice $invoice, InvoiceService $service): RedirectResponse
    {
        Gate::authorize('manage', $invoice);
        $data = $request->validate([
            'confirmation' => ['required', 'accepted'],
            'provider_reference' => ['nullable', 'string', 'max:191', Rule::unique('payments', 'provider_reference')],
        ]);
        $service->confirmPayment($invoice, $request->user(), $data['provider_reference'] ?? null);

        return back()->with('status', 'Paiement bancaire confirmé et historisé.');
    }

    public function download(Request $request, Invoice $invoice, int $document): StreamedResponse
    {
        Gate::authorize('download', $invoice);
        $file = $invoice->sentDocuments()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->storage_path), 404);

        return Storage::disk('local')->download($file->storage_path, $file->original_name, ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store, max-age=0']);
    }

    public function preview(Request $request, Invoice $invoice, int $document): StreamedResponse
    {
        Gate::authorize('download', $invoice);
        $file = $invoice->sentDocuments()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->storage_path), 404);

        return Storage::disk('local')->response($file->storage_path, $file->original_name, ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store, max-age=0'], 'inline');
    }

    public function downloadDraft(Invoice $invoice, int $document): StreamedResponse
    {
        Gate::authorize('manage', $invoice);
        $file = $invoice->documents()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->storage_path), 404);

        return Storage::disk('local')->download($file->storage_path, $file->original_name, ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store, max-age=0']);
    }

    public function previewDraft(Invoice $invoice, int $document): StreamedResponse
    {
        Gate::authorize('manage', $invoice);
        $file = $invoice->documents()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->storage_path), 404);

        return Storage::disk('local')->response($file->storage_path, $file->original_name, ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store, max-age=0'], 'inline');
    }
}
