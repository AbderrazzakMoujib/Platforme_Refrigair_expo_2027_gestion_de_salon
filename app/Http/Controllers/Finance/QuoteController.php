<?php

namespace App\Http\Controllers\Finance;

use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Models\Quote;
use App\Services\OrderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuoteController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => [
                'nullable',
                'in:requested,approved,issued,accepted,refused,revision_requested',
            ],
            'search' => ['nullable', 'string', 'max:150'],
            'prestation' => ['nullable', 'in:conferences,equipements'],
            'period' => ['nullable', 'in:all,7d,30d,90d'],
            'sort' => ['nullable', 'in:recent,oldest'],
        ]);

        $query = Quote::query();

        // Filtre par statut
        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        // Recherche par entreprise, référence, RC ou email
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

        // Filtre par prestation
        if (filled($filters['prestation'] ?? null)) {
            $query->whereHas('order.items', function ($items) use ($filters): void {
                if ($filters['prestation'] === 'conferences') {
                    $items->whereNotNull('slot_id');
                } else {
                    $items->whereNotNull('equipment_request_item_id');
                }
            });
        }

        // Filtre par période
        $period = $filters['period'] ?? 'all';

        if ($period !== 'all') {
            $days = (int) $period;

            $query->where(
                'created_at',
                '>=',
                now()->subDays($days)
            );
        }

        // Tri
        $direction = ($filters['sort'] ?? 'recent') === 'oldest'
            ? 'asc'
            : 'desc';

        /*
        |--------------------------------------------------------------------------
        | REGROUPEMENT PAR ENTREPRISE
        |--------------------------------------------------------------------------
        | Une entreprise apparaît une seule fois.
        | La pagination concerne les entreprises et non les devis.
        | Tous les devis respectant les filtres sont conservés.
        */

        $filteredQuoteIds = (clone $query)->select('quotes.id');

        $companies = DB::table('orders as grouped_orders')
            ->join(
                'quotes as grouped_quotes',
                'grouped_quotes.order_id',
                '=',
                'grouped_orders.id'
            )
            ->whereIn('grouped_quotes.id', $filteredQuoteIds)
            ->selectRaw(
                'grouped_orders.exhibitor_id AS exhibitor_id'
            )
            ->selectRaw(
                'COUNT(grouped_quotes.id) AS quotes_count'
            )
            ->selectRaw(
                'MAX(grouped_quotes.created_at) AS latest_quote_at'
            )
            ->selectRaw(
                'MIN(grouped_quotes.created_at) AS oldest_quote_at'
            )
            ->groupBy('grouped_orders.exhibitor_id')
            ->orderBy(
                $direction === 'asc'
                    ? 'oldest_quote_at'
                    : 'latest_quote_at',
                $direction
            )
            ->orderBy('grouped_orders.exhibitor_id')
            ->paginate(10)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | DEVIS DES ENTREPRISES DE LA PAGE COURANTE
        |--------------------------------------------------------------------------
        */

        $companyIds = $companies
            ->getCollection()
            ->pluck('exhibitor_id')
            ->all();

        $quotesByCompany = collect();

        if (! empty($companyIds)) {
            $quotesByCompany = (clone $query)
                ->with([
                    'order.exhibitor',
                    'order.items',
                ])
                ->whereHas(
                    'order',
                    fn ($order) => $order
                        ->whereIn('exhibitor_id', $companyIds)
                )
                ->orderBy('created_at', $direction)
                ->orderBy('id', $direction)
                ->get()
                ->groupBy(
                    fn ($quote) => $quote->order->exhibitor_id
                );
        }

        /*
        |--------------------------------------------------------------------------
        | STATISTIQUES GLOBALES
        |--------------------------------------------------------------------------
        */

        $statusCounts = Quote::query()
            ->selectRaw('status, COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $sentCount = Quote::query()
            ->whereHas('documents', fn ($documents) => $documents
                ->whereNotNull('sent_at'))
            ->count();

        $needsActionCount = Quote::query()
            ->whereIn('status', [
                QuoteStatus::Requested->value,
                QuoteStatus::Approved->value,
                QuoteStatus::RevisionRequested->value,
            ])
            ->count();

        return view('finance.quotes.index', [
            'user' => $request->user(),
            'companies' => $companies,
            'quotesByCompany' => $quotesByCompany,
            'statusCounts' => $statusCounts,
            'sentCount' => $sentCount,
            'needsActionCount' => $needsActionCount,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Quote $quote): View
    {
        Gate::authorize('manage', $quote);

        $quote->load([
            'order.exhibitor.commercial',
            'order.items.slot.space',
            'order.items.equipmentRequestItem.request',
            'decider:id,name',
            'issuer:id,name',
            'documents' => fn ($query) => $query
                ->with(['uploader:id,name', 'sender:id,name'])
                ->orderBy('version'),
            'events' => fn ($query) => $query
                ->with(['actor:id,name', 'document'])
                ->orderBy('created_at')
                ->orderBy('id'),
            'messages' => fn ($query) => $query
                ->with('sender:id,name')
                ->orderBy('created_at')
                ->orderBy('id'),
            'acceptedDocument',
        ]);

        return view('finance.quotes.show', [
            'user' => $request->user(),
            'quote' => $quote,
        ]);
    }

    public function summary(Quote $quote)
    {
        Gate::authorize('manage', $quote);

        $quote->load([
            'order.exhibitor',
            'order.items.slot.space',
            'order.items.equipmentRequestItem',
        ]);

        return Pdf::loadView('finance.quotes.summary-pdf', [
            'quote' => $quote,
        ])
            ->setPaper('a4')
            ->download('demande-devis-'.$quote->id.'.pdf');
    }

    public function approve(
        Request $request,
        Quote $quote,
        OrderService $orders
    ): RedirectResponse {
        Gate::authorize('manage', $quote);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $orders->approve(
            $quote,
            $request->user(),
            $data['reason'] ?? null
        );

        return back()->with(
            'status',
            'Demande prise en charge par le service Finance. Préparez le devis dans le logiciel externe.'
        );
    }

    public function preparePricing(Request $request, Quote $quote, OrderService $orders): RedirectResponse
    {
        Gate::authorize('manage', $quote);
        $data = $request->validate([
            'amount_ht' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'tax_rate' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
            'tax_amount' => ['required', 'numeric', 'decimal:0,2', 'gte:0'],
            'amount_ttc' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'currency' => ['required', 'in:MAD,EUR'],
        ]);
        $orders->prepareQuotePricing($quote, $request->user(), $data);

        return back()->with('status', 'Montants du devis enregistrés depuis la tarification validée par Finance.');
    }

    public function refuse(
        Request $request,
        Quote $quote,
        OrderService $orders
    ): RedirectResponse {
        Gate::authorize('manage', $quote);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $orders->refuse(
            $quote,
            $request->user(),
            $data['reason'] ?? null
        );

        return back()->with(
            'status',
            'Demande refusée avec historique conservé.'
        );
    }

    public function upload(
        Request $request,
        Quote $quote,
        OrderService $orders
    ): RedirectResponse {
        Gate::authorize('manage', $quote);

        $data = $request->validate([
            'document' => [
                'required',
                'file',
                'mimes:pdf',
                'mimetypes:application/pdf',
                'max:10240',
            ],
        ]);

        $orders->uploadDocument(
            $quote,
            $request->user(),
            $data['document']
        );

        return back()->with(
            'status',
            'PDF officiel déposé en brouillon privé.'
        );
    }

    public function send(
        Request $request,
        Quote $quote,
        OrderService $orders
    ): RedirectResponse {
        Gate::authorize('manage', $quote);

        $orders->sendDocument(
            $quote,
            $request->user()
        );

        return back()->with(
            'status',
            'Le devis PDF a été envoyé explicitement à l’Exposant.'
        );
    }

    public function reply(
        Request $request,
        Quote $quote,
        OrderService $orders
    ): RedirectResponse {
        Gate::authorize('manage', $quote);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $orders->replyToMessage(
            $quote,
            $request->user(),
            $data['body']
        );

        return back()->with(
            'status',
            'Réponse transmise à l’Exposant.'
        );
    }

    public function downloadDraft(
        Quote $quote,
        int $document
    ): StreamedResponse {
        Gate::authorize('manage', $quote);

        $file = $quote->documents()->findOrFail($document);

        abort_unless(
            Storage::disk('local')->exists($file->storage_path),
            404
        );

        return Storage::disk('local')->download(
            $file->storage_path,
            $file->original_name,
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }

    public function previewDocument(
        Quote $quote,
        int $document
    ): StreamedResponse {
        Gate::authorize('manage', $quote);

        $file = $quote->documents()->findOrFail($document);

        abort_unless(
            Storage::disk('local')->exists($file->storage_path),
            404
        );

        return Storage::disk('local')->response(
            $file->storage_path,
            $file->original_name,
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ],
            'inline'
        );
    }
}
