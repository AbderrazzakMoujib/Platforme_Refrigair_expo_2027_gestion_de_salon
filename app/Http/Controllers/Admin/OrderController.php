<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quote;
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
