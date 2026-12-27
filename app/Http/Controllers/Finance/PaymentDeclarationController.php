<?php

namespace App\Http\Controllers\Finance;

use App\Enums\PaymentDeclarationStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentDeclaration;
use App\Services\InvoiceService;
use App\Services\PaymentDeclarationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentDeclarationController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate(['status' => ['nullable', 'in:pending,confirmed,not_found,all']])['status'] ?? 'all';
        $declarations = PaymentDeclaration::query()
            ->when($filter !== 'all', fn ($query) => $query->where('status', $filter))
            ->with(['invoice', 'order.exhibitor', 'declarant', 'reviewer'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('finance.payment-declarations.index', [
            'user' => $request->user(),
            'declarations' => $declarations,
            'pendingCount' => PaymentDeclaration::query()->where('status', PaymentDeclarationStatus::Pending)->count(),
            'filter' => $filter,
        ]);
    }

    public function show(Request $request, PaymentDeclaration $declaration): View
    {
        $declaration->load([
            'invoice.order.exhibitor.commercial',
            'invoice.order.payment',
            'invoice.documents' => fn ($query) => $query->whereNotNull('sent_at')->orderByDesc('sent_at'),
            'order.items.slot.space',
            'order.items.equipmentRequestItem.equipment',
            'declarant',
            'reviewer',
            'events.actor',
        ]);
        $proofExists = $declaration->proof_path && Storage::disk('local')->exists($declaration->proof_path);

        return view('finance.payment-declarations.show', [
            'user' => $request->user(),
            'declaration' => $declaration,
            'proofExists' => $proofExists,
        ]);
    }

    public function proof(PaymentDeclaration $declaration): StreamedResponse
    {
        abort_unless($declaration->proof_path && Storage::disk('local')->exists($declaration->proof_path), 404);
        $mime = Storage::disk('local')->mimeType($declaration->proof_path) ?: 'application/octet-stream';
        abort_unless(in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true), 404);

        return Storage::disk('local')->download($declaration->proof_path, $declaration->proof_original_name ?: 'justificatif-virement', [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function confirm(Request $request, PaymentDeclaration $declaration, InvoiceService $service): RedirectResponse
    {
        $request->validate(['confirmation' => ['required', 'accepted']]);
        $service->confirmPayment(
            Invoice::query()->findOrFail($declaration->invoice_id),
            $request->user(),
            $declaration->bank_reference,
            $declaration,
        );

        return redirect()->route('finance.payment-declarations.show', $declaration)
            ->with('status', 'Paiement confirmé après vérification bancaire.');
    }

    public function notFound(Request $request, PaymentDeclaration $declaration, PaymentDeclarationService $service): RedirectResponse
    {
        $data = $request->validate([
            'finance_comment' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'finance_comment.required' => 'Un commentaire est obligatoire pour signaler un virement non retrouvé.',
            'finance_comment.min' => 'Le commentaire doit préciser les informations manquantes ou à corriger.',
        ]);
        $service->markNotFound($declaration, $request->user(), $data['finance_comment']);

        return redirect()->route('finance.payment-declarations.show', $declaration)
            ->with('status', 'Le virement a été signalé comme non retrouvé. L’Exposant a été informé.');
    }
}
