<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentDeclarationStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\PaymentDeclaration;
use App\Models\PaymentDeclarationEvent;
use App\Models\User;
use App\Notifications\PaymentDeclarationNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentDeclarationService
{
    public function submit(
        Invoice $invoice,
        User $actor,
        string $transferDate,
        ?string $bankReference,
        ?UploadedFile $proof,
    ): PaymentDeclaration {
        abort_unless($actor->is_active && $actor->role === UserRole::Exposant, 403);
        $storedPath = null;

        try {
            return DB::transaction(function () use ($invoice, $actor, $transferDate, $bankReference, $proof, &$storedPath): PaymentDeclaration {
                $locked = Invoice::query()->with(['order.exhibitor.user', 'order.payment'])->lockForUpdate()->findOrFail($invoice->id);
                $exhibitor = $actor->exhibitorProfile()->firstOrFail();
                abort_unless((int) $locked->order->exhibitor_id === (int) $exhibitor->id, 403);
                abort_unless($locked->status === InvoiceStatus::Issued, 409, 'Seule une facture envoyée peut recevoir une déclaration de virement.');
                abort_unless($locked->sentDocuments()->exists(), 409, 'La facture officielle doit avoir été transmise avant la déclaration.');
                abort_if($locked->order->payment?->status === PaymentStatus::Paid, 409, 'Cette facture est déjà réglée.');

                $latest = $locked->paymentDeclarations()->latest('id')->lockForUpdate()->first();
                abort_if($latest?->status === PaymentDeclarationStatus::Pending, 409, 'Une déclaration est déjà en attente de vérification.');
                abort_if($latest?->status === PaymentDeclarationStatus::Confirmed, 409, 'Le paiement de cette facture est déjà confirmé.');

                if ($proof) {
                    $storedPath = $proof->storeAs(
                        "payment-declarations/{$locked->id}",
                        Str::uuid().'.'.$proof->guessExtension(),
                        'local',
                    );
                }

                $declaration = $locked->paymentDeclarations()->create([
                    'order_id' => $locked->order_id,
                    'exhibitor_id' => $exhibitor->id,
                    'declared_by' => $actor->id,
                    'transfer_date' => $transferDate,
                    'bank_reference' => filled($bankReference) ? trim($bankReference) : null,
                    'proof_path' => $storedPath,
                    'proof_original_name' => $proof?->getClientOriginalName(),
                    'status' => PaymentDeclarationStatus::Pending,
                ]);
                PaymentDeclarationEvent::query()->create([
                    'payment_declaration_id' => $declaration->id,
                    'actor_id' => $actor->id,
                    'event' => $latest?->status === PaymentDeclarationStatus::NotFound ? 'resubmitted' : 'submitted',
                ]);
                $locked->events()->create([
                    'actor_id' => $actor->id,
                    'event' => 'payment_transfer_declared',
                    'metadata' => ['payment_declaration_id' => $declaration->id],
                ]);

                $message = "Un Exposant a déclaré un virement bancaire pour la facture n° {$locked->invoice_number}. Vérification requise.";
                User::query()->where('role', UserRole::Finance->value)->where('is_active', true)->get()->each(
                    fn (User $finance) => $finance->notify(new PaymentDeclarationNotification(
                        'payment_declaration_submitted',
                        'Virement à vérifier',
                        $message,
                        $declaration->id,
                        $locked->id,
                        $locked->order_id,
                    )),
                );

                return $declaration->fresh(['invoice', 'order', 'events']);
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function markNotFound(PaymentDeclaration $declaration, User $actor, string $comment): PaymentDeclaration
    {
        abort_unless($actor->is_active && $actor->role === UserRole::Finance, 403);

        return DB::transaction(function () use ($declaration, $actor, $comment): PaymentDeclaration {
            $invoice = Invoice::query()->with('order.exhibitor.user')->lockForUpdate()->findOrFail($declaration->invoice_id);
            $locked = $invoice->paymentDeclarations()->lockForUpdate()->findOrFail($declaration->id);
            abort_unless($locked->status === PaymentDeclarationStatus::Pending, 409, 'Cette déclaration a déjà été traitée.');
            abort_if($invoice->order->payment?->status === PaymentStatus::Paid, 409, 'Le paiement de cette facture est déjà confirmé.');

            $locked->update([
                'status' => PaymentDeclarationStatus::NotFound,
                'finance_comment' => trim($comment),
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ]);
            PaymentDeclarationEvent::query()->create([
                'payment_declaration_id' => $locked->id,
                'actor_id' => $actor->id,
                'event' => 'not_found',
                'comment' => trim($comment),
            ]);
            $invoice->events()->create([
                'actor_id' => $actor->id,
                'event' => 'payment_transfer_not_found',
                'reason' => trim($comment),
                'metadata' => ['payment_declaration_id' => $locked->id],
            ]);

            $owner = $invoice->order->exhibitor?->user;
            if ($owner) {
                $owner->notify(new PaymentDeclarationNotification(
                    'payment_declaration_not_found',
                    'Virement à vérifier',
                    'Votre déclaration de virement nécessite une vérification complémentaire. Consultez les informations transmises par le Département Finance.',
                    $locked->id,
                    $invoice->id,
                    $invoice->order_id,
                ));
            }

            return $locked->fresh(['invoice', 'order', 'events.actor', 'reviewer']);
        });
    }
}
