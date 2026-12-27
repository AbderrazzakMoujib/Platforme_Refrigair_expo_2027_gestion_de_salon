<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\InvoiceDocument;
use App\Models\FinanceMailOutbox;
use App\Models\PaymentDeclaration;
use App\Models\PaymentDeclarationEvent;
use App\Models\User;
use App\Support\ConfirmedFinancialAmounts;
use App\Notifications\InvoiceWorkflowNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class InvoiceService
{
    /** Finance records the figures from the external official invoice; no tax is inferred. */
    public function approve(Invoice $invoice, User $actor, array $amounts): Invoice
    {
        $this->assertFinance($actor);

        return DB::transaction(function () use ($invoice, $actor, $amounts): Invoice {
            $locked = Invoice::query()->with('order')->lockForUpdate()->findOrFail($invoice->id);
            abort_unless($locked->status === InvoiceStatus::Requested, 409, 'Cette demande de facture a déjà été traitée.');
            abort_unless($locked->documents()->whereNull('sent_at')->exists(), 409, 'Importez d’abord le PDF officiel externe avant de confirmer ses montants.');
            abort_unless(($amounts['currency'] ?? null) === $locked->currency, 422, 'La devise doit rester celle de la demande.');

            $taxRate = $amounts['tax_rate'] ?? null;
            if (! is_numeric($taxRate) || (float) $taxRate < 0 || (float) $taxRate > 100) {
                throw ValidationException::withMessages(['tax_rate' => 'Le taux de TVA confirmé doit être renseigné entre 0 et 100 %.']);
            }
            ConfirmedFinancialAmounts::assertConsistent(
                $amounts['amount_ht'],
                $taxRate,
                $amounts['tax_amount'],
                $amounts['amount_ttc'],
            );

            $locked->update([
                'status' => InvoiceStatus::Approved,
                'amount_ht' => $amounts['amount_ht'],
                'tax_rate' => $taxRate,
                'tax_amount' => $amounts['tax_amount'],
                'amount_ttc' => $amounts['amount_ttc'],
                'decided_by' => $actor->id,
                'decided_at' => now(),
            ]);
            $locked->order->update([
                'subtotal_ht' => $amounts['amount_ht'],
                'tax_rate' => $taxRate,
                'tax_amount' => $amounts['tax_amount'],
                'total_ttc' => $amounts['amount_ttc'],
                'pricing_snapshot' => array_merge($locked->order->pricing_snapshot ?? [], [
                    'status' => 'finance_confirmed',
                    'confirmed_by' => $actor->id,
                    'confirmed_at' => now()->toIso8601String(),
                    'currency' => $locked->currency,
                    'amount_ht' => $amounts['amount_ht'],
                    'tax_rate' => $taxRate,
                    'tax_amount' => $amounts['tax_amount'],
                    'amount_ttc' => $amounts['amount_ttc'],
                ]),
            ]);
            $locked->events()->create([
                'actor_id' => $actor->id,
                'event' => 'invoice_approved',
                'metadata' => [
                    'currency' => $locked->currency,
                    'amount_ht' => $amounts['amount_ht'],
                    'tax_rate' => $taxRate,
                    'tax_amount' => $amounts['tax_amount'],
                    'amount_ttc' => $amounts['amount_ttc'],
                ],
            ]);
            $this->notifyExhibitor($locked, 'invoice_approved', 'Le Département Finance a validé les montants de votre demande de facture.');
            $this->notifyCommercial($locked, 'invoice_approved', 'La demande de facture d’un exposant de votre portefeuille a été prise en charge.');

            return $locked->fresh(['order', 'events']);
        });
    }

    public function refuse(Invoice $invoice, User $actor, ?string $reason): Invoice
    {
        $this->assertFinance($actor);

        return DB::transaction(function () use ($invoice, $actor, $reason): Invoice {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            abort_unless($locked->status === InvoiceStatus::Requested, 409, 'Cette demande de facture a déjà été traitée.');
            $locked->update([
                'status' => InvoiceStatus::Refused,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'decision_reason' => $reason,
            ]);
            $locked->order()->update(['status' => \App\Enums\OrderStatus::Cancelled]);
            $locked->events()->create(['actor_id' => $actor->id, 'event' => 'invoice_refused', 'reason' => $reason]);
            $this->notifyExhibitor($locked, 'invoice_refused', 'Votre demande de facture a été refusée. Consultez le motif dans votre espace.');
            $this->notifyCommercial($locked, 'invoice_refused', 'La demande de facture d’un exposant de votre portefeuille a été refusée.');

            return $locked->fresh(['order', 'events']);
        });
    }

    public function upload(Invoice $invoice, User $actor, UploadedFile $file): InvoiceDocument
    {
        $this->assertFinance($actor);
        $storedPath = null;

        try {
            return DB::transaction(function () use ($invoice, $actor, $file, &$storedPath): InvoiceDocument {
                $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
                abort_unless(in_array($locked->status, [InvoiceStatus::Requested, InvoiceStatus::Approved], true), 409, 'La demande doit être en cours d’examen ou approuvée avant le dépôt du PDF officiel.');
                $version = ((int) $locked->documents()->max('version')) + 1;
                $storedPath = $file->storeAs("invoices/{$locked->id}", Str::uuid().'.pdf', 'local');
                $document = $locked->documents()->create([
                    'version' => $version,
                    'storage_path' => $storedPath,
                    'original_name' => $file->getClientOriginalName(),
                    'sha256' => hash_file('sha256', $file->getRealPath()),
                    'uploaded_by' => $actor->id,
                ]);
                $locked->events()->create([
                    'actor_id' => $actor->id,
                    'event' => 'invoice_document_uploaded',
                    'invoice_document_id' => $document->id,
                    'metadata' => ['version' => $version, 'sha256' => $document->sha256],
                ]);

                return $document;
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $exception;
        }
    }

    public function send(Invoice $invoice, User $actor, string $invoiceNumber, ?string $dueAt = null): InvoiceDocument
    {
        $this->assertFinance($actor);

        return DB::transaction(function () use ($invoice, $actor, $invoiceNumber, $dueAt): InvoiceDocument {
            $locked = Invoice::query()->with('order.exhibitor.user')->lockForUpdate()->findOrFail($invoice->id);
            abort_unless($locked->status === InvoiceStatus::Approved, 409, 'La demande doit être approuvée avant son émission.');
            abort_unless($locked->amount_ht !== null && $locked->tax_rate !== null && $locked->tax_amount !== null && $locked->amount_ttc !== null, 409, 'La base HT, le taux de TVA et les montants officiels doivent être confirmés avant l’émission.');
            $document = $locked->documents()->whereNull('sent_at')->latest('version')->lockForUpdate()->firstOrFail();
            abort_unless(Storage::disk('local')->exists($document->storage_path), 409, 'Le PDF est introuvable. Déposez une nouvelle version.');
            $recipient = $locked->order->exhibitor?->user;
            abort_unless($recipient && filled($recipient->email), 409, 'Aucune adresse e-mail de compte exposant n’est disponible.');

            $locked->update([
                'status' => InvoiceStatus::Issued,
                'invoice_number' => $invoiceNumber,
                'issued_at' => now(),
                'due_at' => $dueAt,
                'issued_by' => $actor->id,
            ]);
            $locked->order()->update(['status' => \App\Enums\OrderStatus::Validated]);
            $document->update(['sent_by' => $actor->id, 'sent_at' => now()]);
            $locked->events()->create([
                'actor_id' => $actor->id,
                'event' => 'invoice_issued',
                'invoice_document_id' => $document->id,
                'metadata' => ['invoice_number' => $invoiceNumber, 'version' => $document->version],
            ]);

            $this->notifyExhibitor($locked, 'invoice_issued', 'Votre facture est disponible. Consultez-la dans votre espace Devis & Factures.');
            $this->notifyCommercial($locked, 'invoice_issued', 'Une facture a été transmise à un exposant de votre portefeuille.');
            FinanceMailOutbox::query()->create([
                'event_key' => "invoice-issued:{$locked->id}:document:{$document->id}",
                'message_type' => 'invoice_issued',
                'invoice_document_id' => $document->id,
                'recipient_email' => $recipient->email,
                'available_at' => now(),
            ]);

            return $document->fresh();
        });
    }

    public function confirmPayment(Invoice $invoice, User $actor, ?string $reference, ?PaymentDeclaration $declaration = null): Invoice
    {
        $this->assertFinance($actor);

        return DB::transaction(function () use ($invoice, $actor, $reference, $declaration): Invoice {
            $locked = Invoice::query()->with('order.payment')->lockForUpdate()->findOrFail($invoice->id);
            abort_unless($locked->status === InvoiceStatus::Issued, 409, 'Seule une facture émise peut être marquée comme payée.');
            abort_if($locked->order->payment?->status === PaymentStatus::Paid, 409, 'Le paiement est déjà confirmé.');
            abort_unless($locked->amount_ttc !== null && $locked->amount_ttc > 0, 409, 'Le montant TTC officiel est absent.');

            $pendingDeclaration = $declaration
                ? $locked->paymentDeclarations()->lockForUpdate()->findOrFail($declaration->id)
                : $locked->paymentDeclarations()->where('status', \App\Enums\PaymentDeclarationStatus::Pending->value)->latest('id')->lockForUpdate()->first();
            if ($declaration) {
                abort_unless($pendingDeclaration->status === \App\Enums\PaymentDeclarationStatus::Pending, 409, 'Cette déclaration a déjà été traitée.');
            }
            $reference ??= $pendingDeclaration?->bank_reference;
            if ($reference && \App\Models\Payment::query()->where('provider_reference', $reference)->where('order_id', '!=', $locked->order_id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['provider_reference' => 'Cette référence est déjà associée à un autre paiement.']);
            }

            // The existing payments table enforces one payment per order. Partial payments are not supported.
            $payment = $locked->order->payment;
            $values = [
                'method' => PaymentMethod::BankTransfer,
                'status' => PaymentStatus::Paid,
                'amount' => $locked->amount_ttc,
                'currency' => $locked->currency,
                'idempotency_key' => (string) Str::uuid(),
                'provider_reference' => $reference,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
                'metadata' => array_filter([
                    'invoice_id' => $locked->id,
                    'confirmation_source' => $declaration ? 'verified_bank_transfer_declaration' : 'finance_manual',
                    'payment_declaration_id' => $pendingDeclaration?->id,
                ], fn ($value) => $value !== null),
            ];
            if ($payment) {
                abort_unless($payment->status !== PaymentStatus::Paid, 409, 'Le paiement est déjà confirmé.');
                $payment->update($values);
            } else {
                $payment = $locked->order->payment()->create($values);
            }
            $locked->events()->create([
                'actor_id' => $actor->id,
                'event' => 'payment_confirmed',
                'metadata' => ['payment_id' => $payment->id, 'amount' => $payment->amount, 'currency' => $payment->currency, 'payment_declaration_id' => $pendingDeclaration?->id],
            ]);
            if ($pendingDeclaration) {
                $pendingDeclaration->update([
                    'status' => \App\Enums\PaymentDeclarationStatus::Confirmed,
                    'reviewed_by' => $actor->id,
                    'reviewed_at' => now(),
                    'finance_comment' => $declaration ? null : 'Paiement confirmé depuis le suivi manuel de la facture par Finance.',
                ]);
                PaymentDeclarationEvent::query()->create([
                    'payment_declaration_id' => $pendingDeclaration->id,
                    'actor_id' => $actor->id,
                    'event' => 'confirmed',
                    'comment' => $declaration ? null : 'Paiement confirmé depuis le suivi manuel de la facture par Finance.',
                ]);
            }
            $this->notifyExhibitor($locked, 'invoice_payment_confirmed', "Le Département Finance a confirmé le paiement de votre facture n° {$locked->invoice_number}.");
            $this->notifyCommercial($locked, 'invoice_payment_confirmed', 'Le paiement d’une facture de votre portefeuille a été confirmé par Finance.');

            return $locked->fresh(['order.payment', 'events']);
        });
    }

    private function assertFinance(User $actor): void
    {
        abort_unless($actor->is_active && $actor->role?->value === 'finance', 403);
    }

    private function notifyExhibitor(Invoice $invoice, string $event, string $message): void
    {
        $user = $invoice->order()->with('exhibitor.user')->first()?->exhibitor?->user;
        if ($user) {
            $user->notify(new InvoiceWorkflowNotification($event, $message, $invoice->id));
        }
    }

    private function notifyCommercial(Invoice $invoice, string $event, string $message): void
    {
        $commercial = $invoice->order()->with('exhibitor.commercial')->first()?->exhibitor?->commercial;
        if ($commercial?->is_active) {
            $commercial->notify(new InvoiceWorkflowNotification($event, $message, $invoice->id));
        }
    }

}
