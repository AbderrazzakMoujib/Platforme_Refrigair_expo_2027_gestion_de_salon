<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\InvoiceStatus;
use App\Enums\SlotStatus;
use App\Models\EquipmentRequest;
use App\Models\CateringOrder;
use App\Models\Exhibitor;
use App\Models\FinanceMailOutbox;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\CateringOrderItem;
use App\Models\Quote;
use App\Models\QuoteDocument;
use App\Models\QuoteMessage;
use App\Models\Slot;
use App\Models\User;
use App\Models\VisibilityOption;
use App\Support\ConfirmedFinancialAmounts;
use App\Support\ExhibitorPricing;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Builds quote requests from approved, server-owned source records. */
class OrderService
{
    public function requestForSlot(User $user, Slot $slot, string $rcNumber, string $requestType = 'quote'): Order
    {
        $this->validateRequestType($requestType);

        return DB::transaction(function () use ($user, $slot, $rcNumber, $requestType): Order {
            $locked = Slot::query()->with('space')->lockForUpdate()->findOrFail($slot->id);
            $exhibitor = $this->ownedExhibitor($user, (int) $locked->exhibitor_id, true);

            if ($locked->status !== SlotStatus::Reserved || $locked->exhibitor_id === null) {
                throw ValidationException::withMessages(['slot' => 'Un devis est disponible uniquement pour une réservation confirmée.']);
            }
            $rcNumber = $this->saveRcNumber($exhibitor, $rcNumber);

            $existing = Order::query()->whereHas('items', fn ($q) => $q->where('slot_id', $locked->id))->with('quote')->first();
            if ($existing) {
                return $existing;
            }

            $currency = $locked->price_currency ?: 'EUR';
            $countryCode = $locked->price_country_code;
            $sourceUnitAmount = $this->referenceAmount($locked->price_excl_tax);
            $snapshot = [
                'kind' => 'conference_slot',
                'slot_id' => $locked->id,
                'slot_code' => $locked->code,
                'space' => $locked->space?->name,
                'date' => $locked->date?->toDateString(),
                'start_time' => $locked->start_time,
                'end_time' => $locked->end_time,
                'source_unit_amount' => $sourceUnitAmount,
                'source_price_basis' => config('orders.price_basis.'.$currency),
                'country_code' => $countryCode,
                'currency' => $currency,
                'price_snapshot' => $sourceUnitAmount,
            ];

            return $this->createRequest($user, $exhibitor, $rcNumber, $currency, [[
                'source' => ['slot_id' => $locked->id],
                'description' => 'Réservation '.$locked->code,
                'quantity' => 1,
                'snapshot' => $snapshot,
            ]], $countryCode, $requestType);
        });
    }

    public function requestForEquipment(User $user, EquipmentRequest $request, string $rcNumber, string $requestType = 'quote'): Order
    {
        $this->validateRequestType($requestType);

        return DB::transaction(function () use ($user, $request, $rcNumber, $requestType): Order {
            $locked = EquipmentRequest::query()->with('items')->lockForUpdate()->findOrFail($request->id);
            $exhibitor = $this->ownedExhibitor($user, (int) $locked->exhibitor_id, true);

            if ($locked->status !== 'approved' || $locked->items->isEmpty()) {
                throw ValidationException::withMessages(['equipment_request' => 'Un devis est disponible uniquement pour une demande d’équipement validée.']);
            }

            $allItemsHaveDisplayedPrice = $locked->items->every(fn ($item) => is_numeric($item->unit_price) && (float) $item->unit_price > 0);
            $this->requireInvoiceForDisplayedPrice($requestType, $allItemsHaveDisplayedPrice);
            $rcNumber = $this->saveRcNumber($exhibitor, $rcNumber);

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
                    'source_unit_amount' => $this->referenceAmount($item->unit_price),
                    'source_price_basis' => $currency === 'MAD' ? config('orders.price_basis.MAD') : config('orders.price_basis.EUR'),
                    'currency' => $currency,
                ],
            ])->all();

            return $this->createRequest($user, $exhibitor, $rcNumber, $currency, $lines, $countryCode, $requestType);
        });
    }

    /** Create a normal Finance invoice request from active visibility services. */
    public function requestForVisibilityOptions(User $user, array $optionIds, string $rcNumber): Order
    {
        $ids = array_map('intval', $optionIds);
        if ($ids === [] || count($ids) !== count(array_unique($ids)) || min($ids) < 1) {
            throw ValidationException::withMessages([
                'option_ids' => 'Sélectionnez au moins une option de visibilité valide, sans doublon.',
            ]);
        }

        return DB::transaction(function () use ($user, $ids, $rcNumber): Order {
            abort_unless($user->is_active && $user->role?->value === 'exposant', 403);

            $exhibitor = Exhibitor::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();
            $currency = ExhibitorPricing::currency($exhibitor);
            $rcNumber = $this->saveRcNumber($exhibitor, $rcNumber);

            $options = VisibilityOption::query()
                ->active()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($options->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'option_ids' => 'Une ou plusieurs options ne sont plus disponibles. Actualisez la page et réessayez.',
                ]);
            }

            foreach ($options as $option) {
                $price = $currency === 'MAD' ? $option->price_mad : $option->price_eur;
                if (! is_numeric($price) || (float) $price <= 0) {
                    throw ValidationException::withMessages([
                        'option_ids' => 'Tarif indisponible dans la devise applicable. Configurez le tarif avant de réessayer.',
                    ]);
                }
            }

            $alreadyRequested = OrderItem::query()
                ->whereIn('visibility_option_id', $ids)
                ->whereHas('order', fn ($order) => $order
                    ->where('exhibitor_id', $exhibitor->id)
                    ->where('status', '!=', OrderStatus::Cancelled->value))
                ->with('visibilityOption:id,name')
                ->get();

            if ($alreadyRequested->isNotEmpty()) {
                $names = $alreadyRequested->pluck('visibilityOption.name')->filter()->unique()->implode(', ');
                throw ValidationException::withMessages([
                    'option_ids' => 'Une demande active existe déjà pour : '.($names !== '' ? $names : 'une option sélectionnée').'. Consultez Devis & Factures avant de créer une nouvelle demande.',
                ]);
            }

            $lines = $options->map(function (VisibilityOption $option) use ($currency): array {
                $price = $currency === 'MAD' ? $option->price_mad : $option->price_eur;

                return [
                    'source' => ['visibility_option_id' => $option->id],
                    'description' => $option->name,
                    'quantity' => 1,
                    'snapshot' => [
                        'kind' => 'visibility_option',
                        'visibility_option_id' => $option->id,
                        'slug' => $option->slug,
                        'name' => $option->name,
                        'description' => $option->description,
                        'source_unit_amount' => $price,
                        'source_price_basis' => 'HT',
                        'currency' => $currency,
                        'image_path' => $option->image_path,
                    ],
                ];
            })->all();

            return $this->createRequest(
                $user,
                $exhibitor,
                $rcNumber,
                $currency,
                $lines,
                $exhibitor->country_code,
                'invoice',
            );
        });
    }

    /** Create the normal Finance invoice-request workflow for one immutable Catering preorder. */
    public function requestForCatering(User $user, CateringOrder $cateringOrder, string $rcNumber, string $idempotencyKey): Order
    {
        return DB::transaction(function () use ($user, $cateringOrder, $rcNumber, $idempotencyKey): Order {
            $locked = CateringOrder::query()->with('items.product')->lockForUpdate()->findOrFail($cateringOrder->id);
            $exhibitor = $this->ownedExhibitor($user, (int) $locked->exhibitor_id, true);

            $existing = Order::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                abort_unless((int) $existing->exhibitor_id === (int) $exhibitor->id, 409);
                return $existing->load(['items', 'invoice', 'payment']);
            }

            if ($locked->items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Cette précommande ne contient aucun article.']);
            }

            $alreadyLinked = OrderItem::query()
                ->whereIn('catering_order_item_id', $locked->items->modelKeys())
                ->with('order')
                ->first();
            if ($alreadyLinked) {
                abort_unless((int) $alreadyLinked->order?->exhibitor_id === (int) $exhibitor->id, 409);
                return $alreadyLinked->order->load(['items', 'invoice', 'payment']);
            }

            $currency = $locked->currency;
            // Catering displays an existing company RC as read-only; only save a
            // submitted value if the profile does not already have one.
            $rcNumber = filled($exhibitor->rc_number)
                ? trim((string) $exhibitor->rc_number)
                : $this->saveRcNumber($exhibitor, $rcNumber);
            $lines = $locked->items->map(function (CateringOrderItem $item) use ($locked, $currency): array {
                if ($item->currency !== $currency || ! is_numeric($item->unit_price) || (float) $item->unit_price <= 0) {
                    throw ValidationException::withMessages(['items' => 'Le snapshot de tarif Catering est incomplet ou incohérent. Contactez le Département Finance.']);
                }

                return [
                    'source' => ['catering_order_item_id' => $item->id],
                    'description' => $item->product_name_snapshot,
                    'quantity' => (int) $item->quantity,
                    'snapshot' => [
                        'kind' => 'catering',
                        'catering_order_id' => $locked->id,
                        'catering_order_reference' => $locked->reference,
                        'catering_order_item_id' => $item->id,
                        'name' => $item->product_name_snapshot,
                        'composition' => $item->composition_snapshot,
                        'options' => $item->options_snapshot,
                        'quantity' => (int) $item->quantity,
                        'source_unit_amount' => $item->unit_price,
                        'source_line_amount' => $item->line_total,
                        'source_price_basis' => $item->price_basis,
                        'currency' => $currency,
                        'image_path' => $item->product?->image_path,
                    ],
                ];
            })->all();

            return $this->createRequest(
                $user,
                $exhibitor,
                $rcNumber,
                $currency,
                $lines,
                $exhibitor->country_code,
                'invoice',
                $idempotencyKey,
            );
        });
    }

    public function requestInvoiceFromAcceptedQuote(Quote $quote, User $user): Invoice
    {
        return DB::transaction(function () use ($quote, $user): Invoice {
            $locked = Quote::query()->with('order.exhibitor')->lockForUpdate()->findOrFail($quote->id);
            abort_unless($user->is_active && $user->role?->value === 'exposant'
                && $locked->order->exhibitor?->user_id === $user->id, 403);
            abort_unless($locked->status === QuoteStatus::Accepted, 409, 'Seul un devis accepté peut faire l’objet d’une demande de facture.');

            $existing = Invoice::query()->where('order_id', $locked->order_id)->first();
            if ($existing) {
                return $existing;
            }

            $invoice = Invoice::query()->create([
                'order_id' => $locked->order_id,
                'quote_id' => $locked->id,
                'status' => InvoiceStatus::Requested,
                'amount_ht' => $locked->amount_ht,
                'tax_rate' => $locked->tax_rate,
                'tax_amount' => $locked->tax_amount,
                'amount_ttc' => $locked->amount_ttc,
                'currency' => $locked->currency,
            ]);
            $invoice->events()->create([
                'actor_id' => $user->id,
                'event' => 'invoice_requested_from_quote',
                'metadata' => ['quote_id' => $locked->id],
            ]);
            $this->notifyInvoiceFinance($invoice, 'invoice_requested', 'Une demande de facture liée à un devis accepté est à examiner.');
            $this->notifyInvoiceCommercial($invoice, 'invoice_requested_from_quote', 'Un exposant de votre portefeuille demande une facture pour un devis accepté.');

            return $invoice;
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
            $this->notifyCommercial($locked->order, 'quote_approved', 'Une demande de devis d’un exposant de votre portefeuille a été prise en charge.');

            return $locked->fresh(['order', 'events']);
        });
    }

    public function prepareQuotePricing(Quote $quote, User $actor, array $amounts): Quote
    {
        $this->assertFinanceOrAdmin($actor);

        return DB::transaction(function () use ($quote, $actor, $amounts): Quote {
            $locked = Quote::query()->with('order')->lockForUpdate()->findOrFail($quote->id);
            abort_unless(in_array($locked->status, [QuoteStatus::Approved, QuoteStatus::RevisionRequested], true), 409, 'La demande doit être prise en charge avant la préparation des montants.');
            abort_unless(($amounts['currency'] ?? null) === $locked->currency, 422, 'La devise du devis est figée et ne peut pas être convertie.');

            ConfirmedFinancialAmounts::assertConsistent(
                $amounts['amount_ht'],
                $amounts['tax_rate'],
                $amounts['tax_amount'],
                $amounts['amount_ttc'],
            );

            $locked->update([
                'amount_ht' => $amounts['amount_ht'],
                'tax_rate' => $amounts['tax_rate'] ?? null,
                'tax_amount' => $amounts['tax_amount'],
                'amount_ttc' => $amounts['amount_ttc'],
            ]);
            $locked->order->update([
                'subtotal_ht' => $amounts['amount_ht'],
                'tax_rate' => $amounts['tax_rate'] ?? null,
                'tax_amount' => $amounts['tax_amount'],
                'total_ttc' => $amounts['amount_ttc'],
                'pricing_snapshot' => array_merge($locked->order->pricing_snapshot ?? [], [
                    'status' => 'finance_confirmed', 'confirmed_by' => $actor->id,
                    'confirmed_at' => now()->toIso8601String(), 'currency' => $locked->currency,
                    'amount_ht' => $amounts['amount_ht'], 'tax_rate' => $amounts['tax_rate'] ?? null,
                    'tax_amount' => $amounts['tax_amount'], 'amount_ttc' => $amounts['amount_ttc'],
                ]),
            ]);
            $locked->events()->create([
                'actor_id' => $actor->id,
                'event' => 'pricing_prepared',
                'metadata' => ['currency' => $locked->currency, 'amount_ht' => $amounts['amount_ht'], 'tax_rate' => $amounts['tax_rate'] ?? null, 'tax_amount' => $amounts['tax_amount'], 'amount_ttc' => $amounts['amount_ttc']],
            ]);
            $this->notifyCommercial($locked->order, 'quote_pricing_prepared', 'Les montants d’un devis de votre portefeuille ont été préparés par Finance.');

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
            $this->notifyCommercial($locked->order, 'quote_refused', 'Une demande de devis d’un exposant de votre portefeuille a été refusée.');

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
            $this->notifyCommercial($locked->order, 'quote_issued', 'Un devis a été transmis à un exposant de votre portefeuille.');
            FinanceMailOutbox::query()->create([
                'event_key' => "quote-issued:{$locked->id}:document:{$document->id}",
                'message_type' => 'quote_issued',
                'quote_document_id' => $document->id,
                'recipient_email' => $recipient->email,
                'available_at' => now(),
            ]);

            return $document->fresh();
        });
    }

    private function createRequest(User $user, Exhibitor $exhibitor, string $rcNumber, string $currency, array $lines, ?string $countryCode = null, string $requestType = 'quote', ?string $idempotencyKey = null): Order
    {
        $order = Order::query()->create([
            'order_number' => 'RE-'.Str::upper(Str::random(12)),
            'idempotency_key' => $idempotencyKey ?: (string) Str::uuid(),
            'exhibitor_id' => $exhibitor->id,
            'exhibitor_rc_snapshot' => $rcNumber,
            'request_type' => $requestType,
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

        if ($requestType === 'quote') {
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
            $this->notifyCommercial($order, 'quote_requested', 'Un exposant de votre portefeuille a transmis une demande de devis.');
        } else {
            $invoice = $order->invoice()->create([
                'status' => InvoiceStatus::Requested,
                'currency' => $currency,
            ]);
            $invoice->events()->create([
                'actor_id' => $user->id,
                'event' => 'invoice_requested',
                'metadata' => ['order_number' => $order->order_number, 'currency' => $currency],
            ]);
            $this->notifyInvoiceFinance($invoice, 'invoice_requested', 'Une nouvelle demande de facture est à examiner.');
            $this->notifyInvoiceCommercial($invoice, 'invoice_requested', 'Un exposant de votre portefeuille a transmis une demande de facture.');
        }

        return $order->load(['items', 'quote', 'invoice', 'payment']);
    }

    private function notifyInvoiceFinance(Invoice $invoice, string $event, string $message): void
    {
        $users = User::query()->where('is_active', true)->where('role', 'finance')->get();
        if ($users->isNotEmpty()) {
            Notification::send($users, new \App\Notifications\InvoiceWorkflowNotification($event, $message, $invoice->id));
        }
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
            $this->notifyCommercial($locked->order, 'quote_accepted', 'Un exposant de votre portefeuille a accepté un devis.');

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
            $this->notifyCommercial($locked->order, 'quote_revision_requested', 'Un exposant de votre portefeuille a demandé une correction de devis.');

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

    private function notifyCommercial(Order $order, string $event, string $message): void
    {
        $commercial = $order->exhibitor()->with('commercial')->first()?->commercial;
        if ($commercial?->is_active) {
            $commercial->notify(new \App\Notifications\QuoteWorkflowNotification($event, $message, (int) $order->quote()->value('id')));
        }
    }

    private function notifyInvoiceCommercial(Invoice $invoice, string $event, string $message): void
    {
        $commercial = $invoice->order()->with('exhibitor.commercial')->first()?->exhibitor?->commercial;
        if ($commercial?->is_active) {
            $commercial->notify(new \App\Notifications\InvoiceWorkflowNotification($event, $message, $invoice->id));
        }
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    private function cents(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100, 0, PHP_ROUND_HALF_UP);
    }

    /** Preserve the displayed source tariff without assigning an unknown tax basis. */
    private function referenceAmount(mixed $amount): ?string
    {
        if (! is_numeric($amount) || (float) $amount <= 0) {
            return null;
        }

        return $this->money($this->cents($amount));
    }

    private function validateRequestType(string $requestType): void
    {
        if (! in_array($requestType, ['quote', 'invoice'], true)) {
            throw ValidationException::withMessages(['request_type' => 'Choisissez un devis ou une facture.']);
        }
    }

    private function requireInvoiceForDisplayedPrice(string $requestType, bool $hasDisplayedPrice): void
    {
        if ($hasDisplayedPrice && $requestType !== 'invoice') {
            throw ValidationException::withMessages([
                'request_type' => 'Un prix est affiché pour cette prestation. Choisissez « Demander une facture »; Finance confirmera ensuite sa base fiscale et les montants définitifs.',
            ]);
        }
    }
}
