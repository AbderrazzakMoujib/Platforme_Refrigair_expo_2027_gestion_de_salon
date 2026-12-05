<?php

namespace App\Http\Controllers\Finance;

use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Models\Quote;
use App\Services\OrderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuoteController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:requested,approved,issued,accepted,refused,revision_requested'],
            'search' => ['nullable', 'string', 'max:150'],
            'prestation' => ['nullable', 'in:conferences,equipements'],
            'period' => ['nullable', 'in:all,7d,30d,90d'],
            'sort' => ['nullable', 'in:recent,oldest'],
        ]);
        $query = Quote::query()->with([
            'order.exhibitor', 'order.items', 'documents', 'events', 'messages',
        ]);
        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }
        if (filled($filters['search'] ?? null)) {
            $term = trim($filters['search']);
            $query->whereHas('order', fn ($order) => $order
                ->where('order_number', 'like', "%{$term}%")
                ->orWhere('exhibitor_rc_snapshot', 'like', "%{$term}%")
                ->orWhereHas('exhibitor', fn ($exhibitor) => $exhibitor
                    ->where('company_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('rc_number', 'like', "%{$term}%")));
        }
        if (filled($filters['prestation'] ?? null)) {
            $query->whereHas('order.items', function ($items) use ($filters): void {
                if ($filters['prestation'] === 'conferences') {
                    $items->whereNotNull('slot_id');
                } else {
                    $items->whereNotNull('equipment_request_item_id');
                }
            });
        }
        $period = $filters['period'] ?? 'all';
        if ($period !== 'all') {
            $query->where('created_at', '>=', now()->subDays((int) $period));
        }
        $direction = ($filters['sort'] ?? 'recent') === 'oldest' ? 'asc' : 'desc';

        return view('finance.quotes.index', [
            'user' => $request->user(),
            'quotes' => $query->orderBy('created_at', $direction)->orderBy('id', $direction)->paginate(15)->withQueryString(),
            'statusCounts' => Quote::query()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status'),
            'sentCount' => Quote::query()->whereHas('documents', fn ($documents) => $documents->whereNotNull('sent_at'))->count(),
            'needsActionCount' => (int) (Quote::query()->whereIn('status', [QuoteStatus::Requested->value, QuoteStatus::Approved->value, QuoteStatus::RevisionRequested->value])->count()),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Quote $quote): View
    {
        Gate::authorize('manage', $quote);
        $quote->load([
            'order.exhibitor.commercial', 'order.items.slot.space', 'order.items.equipmentRequestItem.request',
            'decider:id,name', 'issuer:id,name',
            'documents' => fn ($query) => $query->with(['uploader:id,name', 'sender:id,name'])->orderBy('version'),
            'events' => fn ($query) => $query->with(['actor:id,name', 'document'])->orderBy('created_at')->orderBy('id'),
            'messages' => fn ($query) => $query->with('sender:id,name')->orderBy('created_at')->orderBy('id'),
            'acceptedDocument',
        ]);

        return view('finance.quotes.show', ['user' => $request->user(), 'quote' => $quote]);
    }

    public function summary(Quote $quote)
    {
        Gate::authorize('manage', $quote);
        $quote->load(['order.exhibitor', 'order.items.slot.space', 'order.items.equipmentRequestItem']);

        return Pdf::loadView('finance.quotes.summary-pdf', ['quote' => $quote])->setPaper('a4')->download('demande-devis-'.$quote->id.'.pdf');
    }

    public function approve(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('manage', $quote);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);
        $orders->approve($quote, $request->user(), $data['reason'] ?? null);
        return back()->with('status', 'Demande prise en charge par le service Finance. Préparez le devis dans le logiciel externe.');
    }

    public function refuse(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('manage', $quote);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);
        $orders->refuse($quote, $request->user(), $data['reason'] ?? null);
        return back()->with('status', 'Demande refusée avec historique conservé.');
    }

    public function upload(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('manage', $quote);
        $data = $request->validate(['document' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240']]);
        $orders->uploadDocument($quote, $request->user(), $data['document']);
        return back()->with('status', 'PDF officiel déposé en brouillon privé.');
    }

    public function send(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('manage', $quote);
        $orders->sendDocument($quote, $request->user());
        return back()->with('status', 'Le devis PDF a été envoyé explicitement à l’Exposant.');
    }

    public function reply(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('manage', $quote);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $orders->replyToMessage($quote, $request->user(), $data['body']);
        return back()->with('status', 'Réponse transmise à l’Exposant.');
    }

    public function downloadDraft(Quote $quote, int $document): StreamedResponse
    {
        Gate::authorize('manage', $quote);
        $file = $quote->documents()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->storage_path), 404);
        return Storage::disk('local')->download($file->storage_path, $file->original_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function previewDocument(Quote $quote, int $document): StreamedResponse
    {
        Gate::authorize('manage', $quote);
        $file = $quote->documents()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->storage_path), 404);

        return Storage::disk('local')->response($file->storage_path, $file->original_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ], 'inline');
    }
}
