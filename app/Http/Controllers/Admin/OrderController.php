<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use App\Models\Invoice;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    private function layoutData(Request $request): array
    {
        $admin = $request->user();
        $initials = collect(preg_split('/\s+/', trim($admin->name)))
            ->filter()->take(2)->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'A';

        return ['admin' => $admin, 'adminInitials' => $initials];
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'in:requested,approved,issued,accepted,refused,revision_requested'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $query = Quote::query()->with([
            'order.exhibitor:id,company_name,email,commercial_id',
            'order.items',
            'decider:id,name',
            'documents',
        ]);
        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }
        if (filled($filters['search'] ?? null)) {
            $term = trim($filters['search']);
            $query->whereHas('order', fn ($order) => $order
                ->where('order_number', 'like', "%{$term}%")
                ->orWhereHas('exhibitor', fn ($exhibitor) => $exhibitor->where('company_name', 'like', "%{$term}%")));
        }

        return view('admin.quotes.index', [
            ...$this->layoutData($request),
            'quotes' => $query->latest()->paginate(15)->withQueryString(),
            'statusCounts' => Quote::query()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status'),
            'filters' => $filters,
        ]);
    }

    public function invoices(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:requested,approved,issued,refused,paid,unpaid'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);
        $query = Invoice::query()->with([
            'order.exhibitor:id,company_name,email,commercial_id,logo',
            'order.exhibitor.commercial:id,name',
            'order.items.equipmentRequestItem.equipment:id,image_path',
            'order.items.visibilityOption:id,image_path',
            'order.items.slot.space:id,name',
            'order.payment',
            'events',
        ]);
        if (filled($filters['status'] ?? null)) {
            if ($filters['status'] === 'paid') {
                $query->whereHas('order.payment', fn ($payment) => $payment->where('status', 'paid'));
            } elseif ($filters['status'] === 'unpaid') {
                $query->where('status', 'issued')->whereDoesntHave('order.payment', fn ($payment) => $payment->where('status', 'paid'));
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

        $invoices = $query->latest()->paginate(20)->withQueryString();
        $invoices->getCollection()->each(function (Invoice $invoice): void {
            $logo = $invoice->order?->exhibitor?->logo;
            $invoice->order?->exhibitor?->setAttribute('validated_logo_url', $logo && Storage::disk('public')->exists($logo)
                ? Storage::disk('public')->url($logo)
                : null);

            $invoice->order?->items->each(function ($item): void {
                $path = $item->source_snapshot['image_path'] ?? $item->equipmentRequestItem?->equipment?->image_path
                    ?? $item->visibilityOption?->image_path;
                $item->setAttribute('product_image_url', $path && Storage::disk('public')->exists($path)
                    ? Storage::disk('public')->url($path)
                    : null);
            });
        });

        return view('admin.quotes.invoices', [
            ...$this->layoutData($request),
            'invoices' => $invoices,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Quote $quote): View
    {
        Gate::authorize('manage', $quote);
        $quote->load([
            'order.exhibitor.commercial:id,name,email',
            'order.items.slot.space',
            'order.items.equipmentRequestItem.request',
            'decider:id,name',
            'issuer:id,name',
            'documents.uploader:id,name',
            'documents.sender:id,name',
            'events.actor:id,name',
            'events.document', 'messages.sender', 'acceptedDocument',
        ]);

        return view('admin.quotes.show', [
            ...$this->layoutData($request),
            'quote' => $quote,
        ]);
    }

    public function approve(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('manage', $quote);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);
        $orders->approve($quote, $request->user(), $data['reason'] ?? null);

        return back()->with('status', 'Demande de devis approuvée. Vous pouvez maintenant préparer le document.');
    }

    public function preparePricing(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('manage', $quote);
        $data = $request->validate([
            'amount_ht' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'tax_rate' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'tax_amount' => ['required', 'numeric', 'decimal:0,2', 'gte:0'],
            'amount_ttc' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'currency' => ['required', 'in:MAD,EUR'],
        ]);
        $orders->prepareQuotePricing($quote, $request->user(), $data);

        return back()->with('status', 'Montants du devis enregistrés.');
    }

    public function refuse(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('manage', $quote);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);
        $orders->refuse($quote, $request->user(), $data['reason'] ?? null);

        return back()->with('status', 'Demande refusée. Aucun devis ne sera émis.');
    }

    public function upload(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('manage', $quote);
        $data = $request->validate([
            'document' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240'],
        ]);

        $orders->uploadDocument($quote, $request->user(), $data['document']);

        return back()->with('status', 'PDF déposé en brouillon privé. Il ne sera visible par l’Exposant qu’après envoi explicite.');
    }

    public function send(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('manage', $quote);
        $orders->sendDocument($quote, $request->user());

        return back()->with('status', 'Le devis PDF a été envoyé à l’adresse e-mail du compte Exposant.');
    }

    public function downloadDocument(Request $request, Quote $quote, int $document): StreamedResponse
    {
        Gate::authorize('manage', $quote);
        $file = $quote->documents()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->storage_path), 404);

        return Storage::disk('local')->download($file->storage_path, $file->original_name, ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff']);
    }
}
