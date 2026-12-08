<?php

namespace App\Http\Controllers;

use App\Models\EquipmentRequest;
use App\Models\Order;
use App\Models\Quote;
use App\Models\Slot;
use App\Services\OrderService;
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
        $exhibitor = $request->user()->exhibitorProfile()->firstOrFail();
        $orders = $exhibitor->orders()
            ->with(['items', 'quote.events.actor', 'quote.documents.sender', 'quote.messages.sender', 'quote.acceptedDocument'])
            ->latest()
            ->paginate(10);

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
                ->with('items')
                ->latest()
                ->get()
            : collect();

        return view('exhibitor.quotes.index', [
            'user' => $request->user(),
            'exhibitor' => $exhibitor,
            'orders' => $orders,
            'eligibleSlots' => $eligibleSlots,
            'eligibleEquipmentRequests' => $eligibleEquipmentRequests,
        ]);
    }

    public function requestForSlot(Request $request, Slot $slot, OrderService $orders): RedirectResponse
    {
        Gate::authorize('requestQuoteForSlot', [Order::class, $slot]);
        $data = $request->validate(
            ['rc_number' => ['required', 'string', 'max:100']],
            [
                'rc_number.required' => 'Le numéro RC (Registre de Commerce) est obligatoire pour demander un devis.',
                'rc_number.string' => 'Le numéro RC doit être une valeur valide.',
                'rc_number.max' => 'Le numéro RC ne peut pas dépasser 100 caractères.',
            ],
        );
        $orders->requestForSlot($request->user(), $slot, $data['rc_number']);

        return redirect()->route('exhibitor.quotes.index')->with('status', 'Votre demande de devis a été transmise au Département Finance.');
    }

    public function requestForEquipment(Request $request, EquipmentRequest $equipmentRequest, OrderService $orders): RedirectResponse
    {
        Gate::authorize('requestQuoteForEquipment', [Order::class, $equipmentRequest]);
        $data = $request->validate(
            ['rc_number' => ['required', 'string', 'max:100']],
            [
                'rc_number.required' => 'Le numéro RC (Registre de Commerce) est obligatoire pour demander un devis.',
                'rc_number.string' => 'Le numéro RC doit être une valeur valide.',
                'rc_number.max' => 'Le numéro RC ne peut pas dépasser 100 caractères.',
            ],
        );
        $orders->requestForEquipment($request->user(), $equipmentRequest, $data['rc_number']);

        return redirect()->route('exhibitor.quotes.index')->with('status', 'Votre demande de devis a été transmise au Département Finance.');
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
