<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\SlotStatus;
use App\Mail\QuoteIssuedMail;
use App\Models\EquipmentRequest;
use App\Models\Exhibitor;
use App\Models\Order;
use App\Models\Quote;
use App\Models\QuoteDocument;
use App\Models\QuoteMessage;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Builds quote requests from approved, server-owned source records. */
class OrderService
{
    public function requestForSlot(User $user, Slot $slot, string $rcNumber): Order
    {
        return DB::transaction(function () use ($user, $slot, $rcNumber): Order {
            $locked = Slot::query()->with('space')->lockForUpdate()->findOrFail($slot->id);
            $exhibitor = $this->ownedExhibitor($user, (int) $locked->exhibitor_id, true);
            $rcNumber = $this->saveRcNumber($exhibitor, $rcNumber);

            if ($locked->status !== SlotStatus::Reserved || $locked->exhibitor_id === null) {
                throw ValidationException::withMessages(['slot' => 'Un devis est disponible uniquement pour une réservation confirmée.']);
            }

            $existing = Order::query()->whereHas('items', fn ($q) => $q->where('slot_id', $locked->id))->with('quote')->first();
            if ($existing) {
                return $existing;
            }

            $currency = $locked->price_currency ?: 'EUR';
            $countryCode = $locked->price_country_code;
            $snapshot = [
                'kind' => 'conference_slot',
                'slot_id' => $locked->id,
                'slot_code' => $locked->code,
                'space' => $locked->space?->name,
                'date' => $locked->date?->toDateString(),
                'start_time' => $locked->start_time,
                'end_time' => $locked->end_time,
                'source_unit_amount' => $this->money($this->cents($locked->price_excl_tax)),
                'source_price_basis' => 'ht',
                'country_code' => $countryCode,
                'currency' => $currency,
                'price_snapshot' => $this->money($this->cents($locked->price_excl_tax)),
            ];

            return $this->createRequest($user, $exhibitor, $rcNumber, $currency, [[
                'source' => ['slot_id' => $locked->id],
                'description' => 'Réservation '.$locked->code,
                'quantity' => 1,
                'snapshot' => $snapshot,
            ]], $countryCode);
        });
    }

    public function requestForEquipment(User $user, EquipmentRequest $request, string $rcNumber): Order
    {
        return DB::transaction(function () use ($user, $request, $rcNumber): Order {
            $locked = EquipmentRequest::query()->with('items')->lockForUpdate()->findOrFail($request->id);
            $exhibitor = $this->ownedExhibitor($user, (int) $locked->exhibitor_id, true);
            $rcNumber = $this->saveRcNumber($exhibitor, $rcNumber);

            if ($locked->status !== 'approved' || $locked->items->isEmpty()) {
                throw ValidationException::withMessages(['equipment_request' => 'Un devis est disponible uniquement pour une demande d’équipement validée.']);
            }

            $existing = Order::query()
                ->whereHas('items', fn ($q) => $q->whereIn('equipment_request_item_id', $locked->items->modelKeys()))
                ->with('quote')
                ->first();
            if ($existing) {
                return $existing;
            }

            $currency = $locked->currency ?: 'MAD';
            $countryCode = $locked->country_code;
            $lines = $locked->items->map(fn ($item): array => [
                'source' => ['equipment_request_item_id' => $item->id],
                'description' => $item->equipment_name,
                'quantity' => (int) $item->quantity,
                'snapshot' => [
                    'kind' => 'equipment_request_item',
                    'equipment_request_id' => $locked->id,
                    'equipment_request_item_id' => $item->id,
                    'equipment_id' => $item->equipment_id,
                    'name' => $item->equipment_name,
                    'quantity' => (int) $item->quantity,
                    'country_code' => $countryCode,
                    'source_unit_amount' => $this->money($this->cents($item->unit_price)),
                    'source_price_basis' => $currency === 'MAD' ? config('orders.price_basis.MAD') : config('orders.price_basis.EUR'),
                    'currency' => $currency,
                ],
            ])->all();

            return $this->createRequest($user, $exhibitor, $rcNumber, $currency, $lines, $countryCode);
        });
    }

    public function approve(Quote $quote, User $actor, ?string $reason = null): Quote
    {
        return DB::transaction(function () use ($quote, $actor, $reason): Quote {
            $locked = Quote::query()->lockForUpdate()->findOrFail($quote->id);
            $this->assertFinanceOrAdmin($actor);
            abort_unless($locked->status === QuoteStatus::Requested, 409, 'Cette demande de devis a déjà été traitée.');

            $locked->update([
                'status' => QuoteStatus::Approved,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'decision_reason' => $reason,
            ]);
            $locked->events()->create(['actor_id' => $actor->id, 'event' => 'approved', 'reason' => $reason]);
            $this->notifyExhibitor($locked, 'quote_approved', 'Votre demande de devis a été prise en charge.');

            return $locked->fresh(['order', 'events']);
        });
    }

    public function refuse(Quote $quote, User $actor, ?string $reason = null): Quote
    {
        return DB::transaction(function () use ($quote, $actor, $reason): Quote {
            $locked = Quote::query()->lockForUpdate()->findOrFail($quote->id);
            $this->assertFinanceOrAdmin($actor);
            abort_unless($locked->status === QuoteStatus::Requested, 409, 'Cette demande de devis a déjà été traitée.');

            $locked->update([
                'status' => QuoteStatus::Refused,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'refused_at' => now(),
                'decision_reason' => $reason,
            ]);
            $locked->order()->update(['status' => OrderStatus::Cancelled]);
            $locked->events()->create(['actor_id' => $actor->id, 'event' => 'refused', 'reason' => $reason]);
            $this->notifyExhibitor($locked, 'quote_refused', 'Votre demande de devis a été refusée.');

            return $locked->fresh(['order', 'events']);
        });
    }

    public function uploadDocument(Quote $quote, User $actor, UploadedFile $file): QuoteDocument
    {
        $this->assertFinanceOrAdmin($actor);
        $storedPath = null;
        try {
            return DB::transaction(function () use ($quote, $actor, $file, &$storedPath): QuoteDocument {
                $locked = Quote::query()->with('order')->lockForUpdate()->findOrFail($quote->id);
                abort_unless(in_array($locked->status, [QuoteStatus::Approved, QuoteStatus::RevisionRequested], true), 409, 'La demande doit être approuvée ou en correction avant le dépôt du PDF.');

                $version = ((int) $locked->documents()->max('version')) + 1;
                $storedPath = $file->storeAs("quotes/{$locked->id}", Str::uuid().'.pdf', 'local');
                $document = $locked->documents()->create([
                    'version' => $version,
                    'storage_path' => $storedPath,
                    'original_name' => $file->getClientOriginalName(),
                    'sha256' => hash_file('sha256', $file->getRealPath()),
                    'uploaded_by' => $actor->id,
                ]);
                $locked->events()->create([
                    'actor_id' => $actor->id,
                    'event' => 'document_uploaded',
                    'quote_document_id' => $document->id,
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

    /** Send only the uploaded PDF explicitly selected as the current draft. */
    public function sendDocument(Quote $quote, User $actor): QuoteDocument
    {
        return DB::transaction(function () use ($quote, $actor): QuoteDocument {
            $locked = Quote::query()->with(['order.exhibitor.user'])->lockForUpdate()->findOrFail($quote->id);
            $this->assertFinanceOrAdmin($actor);
            abort_unless(in_array($locked->status, [QuoteStatus::Approved, QuoteStatus::RevisionRequested], true), 409, 'La demande doit être approuvée ou en correction avant son envoi.');
            $document = $locked->documents()->whereNull('sent_at')->latest('version')->lockForUpdate()->firstOrFail();
            abort_unless(Storage::disk('local')->exists($document->storage_path), 409, 'Le fichier PDF préparé est introuvable. Déposez une nouvelle version avant l’envoi.');
            $recipient = $locked->order->exhibitor?->user;
            abort_unless($recipient && filled($recipient->email), 409, 'Aucune adresse e-mail de compte exposant n’est disponible.');

            $downloadUrl = route('exhibitor.quotes.download', $locked);
            Mail::to($recipient->email)->send(new QuoteIssuedMail($locked, $document, $downloadUrl));

            $document->update(['sent_by' => $actor->id, 'sent_at' => now()]);
            $locked->update([
                'status' => QuoteStatus::Issued,
                'issued_by' => $actor->id,
                'issued_at' => now(),
            ]);
            $locked->order()->update(['status' => OrderStatus::Validated]);
            $locked->events()->create([
                'actor_id' => $actor->id,
                'event' => 'issued',
                'quote_document_id' => $document->id,
                'metadata' => ['version' => $document->version, 'sent_to' => $recipient->email],
            ]);
            $this->notifyExhibitor($locked, 'quote_issued', 'Un devis PDF officiel est disponible dans votre espace.');

            return $document->fresh();
        });
    }

    private function createRequest(User $user, Exhibitor $exhibitor, string $rcNumber, string $currency, array $lines, ?string $countryCode = null): Order
    {
        $order = Order::query()->create([
            'order_number' => 'RE-'.Str::upper(Str::random(12)),
            'idempotency_key' => (string) Str::uuid(),
            'exhibitor_id' => $exhibitor->id,
            'exhibitor_rc_snapshot' => $rcNumber,
            'status' => OrderStatus::Pending,
            'currency' => $currency,
            'subtotal_ht' => null,
            'tax_rate' => null,
            'tax_amount' => null,
            'total_ttc' => null,
            'pricing_snapshot' => [
                'country_code' => $countryCode,
                'currency' => $currency,
                'status' => 'reference_only',
                'created_at' => now()->toIso8601String(),
            ],
        ]);

        foreach ($lines as $line) {
            $order->items()->create($line['source'] + [
                'description' => $line['description'],
                'quantity' => $line['quantity'],
                'unit_price_ht' => null,
                'subtotal_ht' => null,
                'tax_rate' => null,
                'tax_amount' => null,
                'total_ttc' => null,
                'currency' => $currency,
                'source_snapshot' => $line['snapshot'],
            ]);
        }

        $quote = $order->quote()->create([
            'status' => QuoteStatus::Requested,
            'amount_ht' => null,
            'tax_amount' => null,
            'amount_ttc' => null,
            'currency' => $currency,
        ]);
        $quote->events()->create([
            'actor_id' => $user->id,
            'event' => 'requested',
            'metadata' => ['order_number' => $order->order_number, 'currency' => $currency],
        ]);
        $this->notifyFinance('quote_requested', 'Une nouvelle demande de devis est à examiner.', $quote);

        return $order->load(['items', 'quote', 'payment']);
    }

    private function ownedExhibitor(User $user, int $exhibitorId, bool $lock = false): Exhibitor
    {
        abort_unless($user->is_active && $user->role?->value === 'exposant', 403);

        $query = Exhibitor::query()->whereKey($exhibitorId)->where('user_id', $user->id);
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    private function saveRcNumber(Exhibitor $exhibitor, string $rcNumber): string
    {
        $rcNumber = trim($rcNumber);
        if ($rcNumber === '' || mb_strlen($rcNumber) > 100) {
            throw ValidationException::withMessages([
                'rc_number' => 'Le numéro RC est obligatoire et ne peut pas dépasser 100 caractères.',
            ]);
        }

        $exhibitor->forceFill(['rc_number' => $rcNumber])->save();

        return $rcNumber;
    }

    private function assertFinanceOrAdmin(User $actor): void
    {
        abort_unless($actor->is_active && ($actor->hasAdministratorPermissions() || $actor->role?->value === 'finance'), 403);
    }

    public function acceptDocument(Quote $quote, User $exhibitor): Quote
    {
        return DB::transaction(function () use ($quote, $exhibitor): Quote {
            $locked = Quote::query()->with('order.exhibitor')->lockForUpdate()->findOrFail($quote->id);
            abort_unless($exhibitor->is_active && $exhibitor->role?->value === 'exposant'
                && $locked->order->exhibitor?->user_id === $exhibitor->id, 403);
            abort_unless($locked->status === QuoteStatus::Issued, 409, 'Seul un devis transmis peut être accepté.');
            $document = $locked->latestSentDocument();
            abort_unless($document, 409, 'Aucun document transmis à accepter.');

            $locked->update(['status' => QuoteStatus::Accepted, 'accepted_document_id' => $document->id, 'accepted_at' => now()]);
            $locked->events()->create(['actor_id' => $exhibitor->id, 'event' => 'accepted', 'quote_document_id' => $document->id]);
            $this->notifyFinance('quote_accepted', 'Un exposant a accepté un devis.', $locked);

            return $locked->fresh(['order', 'acceptedDocument', 'events']);
        });
    }

    public function requestCorrection(Quote $quote, User $exhibitor, string $body): QuoteMessage
    {
        return DB::transaction(function () use ($quote, $exhibitor, $body): QuoteMessage {
            $locked = Quote::query()->with('order.exhibitor')->lockForUpdate()->findOrFail($quote->id);
            abort_unless($exhibitor->is_active && $exhibitor->role?->value === 'exposant'
                && $locked->order->exhibitor?->user_id === $exhibitor->id, 403);
            abort_unless($locked->status === QuoteStatus::Issued, 409, 'Signalez un problème uniquement après réception du devis.');

            $message = $locked->messages()->create(['sender_id' => $exhibitor->id, 'body' => trim($body)]);
            $locked->update(['status' => QuoteStatus::RevisionRequested]);
            $locked->events()->create(['actor_id' => $exhibitor->id, 'event' => 'revision_requested', 'reason' => trim($body)]);
            $this->notifyFinance('quote_revision_requested', 'Un exposant demande une correction de devis.', $locked);

            return $message;
        });
    }

    public function replyToMessage(Quote $quote, User $actor, string $body): QuoteMessage
    {
        return DB::transaction(function () use ($quote, $actor, $body): QuoteMessage {
            $this->assertFinanceOrAdmin($actor);
            $locked = Quote::query()->lockForUpdate()->findOrFail($quote->id);
            $message = $locked->messages()->create(['sender_id' => $actor->id, 'body' => trim($body)]);
            $locked->events()->create(['actor_id' => $actor->id, 'event' => 'finance_message']);
            $this->notifyExhibitor($locked, 'quote_message', 'Le service Finance a répondu à votre demande.');

            return $message;
        });
    }

    private function notifyFinance(string $event, string $message, Quote $quote): void
    {
        $users = User::query()->where('is_active', true)->whereIn('role', ['finance'])->get();
        if ($users->isNotEmpty()) {
            Notification::send($users, new \App\Notifications\QuoteWorkflowNotification($event, $message, $quote->id));
        }
    }

    private function notifyExhibitor(Quote $quote, string $event, string $message): void
    {
        $user = $quote->order()->with('exhibitor.user')->first()?->exhibitor?->user;
        if ($user) {
            $user->notify(new \App\Notifications\QuoteWorkflowNotification($event, $message, $quote->id));
        }
    }

    private function cents(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
