<?php

namespace App\Http\Controllers;

use App\Enums\PaymentDeclarationStatus;
use App\Models\PaymentDeclaration;
use App\Services\PaymentDeclarationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExhibitorPaymentDeclarationController extends Controller
{
    public function store(Request $request, int $invoice, PaymentDeclarationService $service): RedirectResponse
    {
        $data = $request->validate([
            'transfer_date' => ['required', 'date', 'before_or_equal:today'],
            'bank_reference' => ['nullable', 'string', 'max:191'],
            'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:10240'],
            'confirmation' => ['required', 'accepted'],
        ], [
            'transfer_date.required' => 'La date du virement est obligatoire.',
            'transfer_date.before_or_equal' => 'La date du virement ne peut pas être dans le futur.',
            'proof.mimes' => 'Le justificatif doit être un PDF, JPG, JPEG ou PNG.',
            'proof.max' => 'Le justificatif ne peut pas dépasser 10 Mo.',
            'confirmation.accepted' => 'Confirmez que vous avez réellement effectué ce virement.',
        ]);

        $declaration = $service->submit(
            \App\Models\Invoice::query()->findOrFail($invoice),
            $request->user(),
            $data['transfer_date'],
            $data['bank_reference'] ?? null,
            $data['proof'] ?? null,
        );

        return redirect()->route('exhibitor.orders.show', $declaration->order_id)
            ->with('status', 'Votre déclaration de virement a été transmise au Département Finance. Le paiement sera confirmé après vérification bancaire.');
    }

    public function proof(Request $request, PaymentDeclaration $declaration): StreamedResponse
    {
        $user = $request->user();
        $isFinance = $user->is_active && $user->role?->value === 'finance';
        $isOwner = $user->is_active
            && $user->role?->value === 'exposant'
            && $user->exhibitorProfile()->whereKey($declaration->exhibitor_id)->exists();
        abort_unless($isFinance || $isOwner, 403);
        abort_unless($declaration->proof_path && Storage::disk('local')->exists($declaration->proof_path), 404);

        $mime = Storage::disk('local')->mimeType($declaration->proof_path) ?: 'application/octet-stream';
        abort_unless(in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true), 404);

        return Storage::disk('local')->download($declaration->proof_path, $declaration->proof_original_name ?: 'justificatif-virement', [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
