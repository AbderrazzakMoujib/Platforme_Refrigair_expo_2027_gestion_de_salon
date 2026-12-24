<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\InvoiceStatus;
use App\Enums\QuoteStatus;
use App\Mail\QuoteIssuedMail;
use App\Models\Equipment;
use App\Models\EquipmentRequest;
use App\Models\Exhibitor;
use App\Models\Order;
use App\Models\Slot;
use App\Models\Space;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function exhibitorAccount(): array
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $user = User::factory()->create(['role' => 'exposant']);
        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => 'Froid Atlas',
            'contact_name' => 'Contact Atlas',
            'email' => 'atlas@example.test',
            'rc_number' => 'RC-ATLAS-001',
        ]);
        $exhibitor->user()->associate($user)->save();

        return [$user, $exhibitor];
    }

    private function confirmedSlot(Exhibitor $exhibitor, string $status = 'reserved'): Slot
    {
        $space = Space::query()->firstOrCreate(
            ['type' => 'conference'],
            ['name' => 'Salle de conférence', 'capacity' => 1, 'price_excl_tax' => '1500.00'],
        );

        $startHour = 8 + (int) $exhibitor->id + ($status === 'available' ? 1 : 0);
        $startTime = sprintf('%02d:00:00', $startHour);
        $endTime = sprintf('%02d:00:00', $startHour + 1);

        return Slot::query()->create([
            'space_id' => $space->id,
            'code' => 'C3-QT-'.str_pad((string) $exhibitor->id, 3, '0', STR_PAD_LEFT).($status === 'available' ? 'A' : 'R'),
            'date' => '2027-02-03',
            'start_time' => $startTime,
            'end_time' => $endTime,
            'price_excl_tax' => '1500.00',
            'status' => $status,
            'exhibitor_id' => $exhibitor->id,
            'title' => 'Présentation',
        ]);
    }

    private function approvedEquipmentRequest(Exhibitor $exhibitor): EquipmentRequest
    {
        $equipment = Equipment::query()->create([
            'name' => 'Comptoir',
            'category' => 'Mobilier',
            'price' => '100.00',
            'quantity_available' => 10,
        ]);
        $request = EquipmentRequest::query()->create([
            'exhibitor_id' => $exhibitor->id,
            'status' => 'approved',
            'total_amount' => '200.00',
        ]);
        $request->items()->create([
            'equipment_id' => $equipment->id,
            'equipment_name' => 'Comptoir',
            'quantity' => 2,
            'unit_price' => '100.00',
            'subtotal' => '200.00',
        ]);

        return $request;
    }

    public function test_exhibitor_can_request_quote_for_confirmed_conference_slot_without_creating_payment(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $slot = $this->confirmedSlot($exhibitor);

        $this->actingAs($user)->get(route('exhibitor.quotes.index'))
            ->assertOk()
            ->assertSee('Registre de Commerce')
            ->assertSee('value="RC-ATLAS-001"', false);

        $response = $this->actingAs($user)->post(route('exhibitor.quotes.request.slot', $slot), ['rc_number' => 'RC-ATLAS-001']);

        $response->assertRedirect(route('exhibitor.quotes.index'));
        $order = Order::query()->with('quote')->firstOrFail();
        $this->assertSame(QuoteStatus::Requested, $order->quote->status);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertNull($order->subtotal_ht);
        $this->assertNull($order->tax_amount);
        $this->assertNull($order->total_ttc);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame('1500.00', $order->items->first()->source_snapshot['source_unit_amount']);
        $this->assertSame('RC-ATLAS-001', $order->exhibitor_rc_snapshot);
        $this->assertDatabaseHas('exhibitors', ['id' => $exhibitor->id, 'rc_number' => 'RC-ATLAS-001']);
        $this->actingAs($user)->get(route('exhibitor.quotes.index'))
            ->assertOk()
            ->assertSee('Mes devis')
            ->assertSee($order->order_number);
    }

    public function test_priced_equipment_can_request_invoice_without_guessing_tax_or_price_basis(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $request = $this->approvedEquipmentRequest($exhibitor);
        $request->items()->firstOrFail()->update([
            'equipment_name' => 'Vitrine de comptoir',
            'unit_price' => '300.00',
            'subtotal' => '300.00',
        ]);

        $this->actingAs($user)->get(route('exhibitor.quotes.index'))
            ->assertOk()
            ->assertSee('Vitrine de comptoir')
            ->assertSee('300,00 MAD')
            ->assertSee('Demander une facture')
            ->assertDontSee('Demander un devis');

        $this->actingAs($user)->post(route('exhibitor.quotes.request.equipment', $request), ['rc_number' => 'RC-ATLAS-001', 'request_type' => 'invoice'])
            ->assertRedirect(route('exhibitor.quotes.index'));

        $order = Order::query()->with('items', 'invoice', 'quote')->firstOrFail();
        $this->assertSame('MAD', $order->currency);
        $this->assertNull($order->subtotal_ht);
        $this->assertNull($order->total_ttc);
        $this->assertNull($order->items->first()->subtotal_ht);
        $this->assertSame('300.00', $order->items->first()->source_snapshot['source_unit_amount']);
        $this->assertNull($order->items->first()->source_snapshot['source_price_basis']);
        $this->assertSame(InvoiceStatus::Requested, $order->invoice->status);
        $this->assertNull($order->invoice->amount_ht);
        $this->assertNull($order->invoice->tax_amount);
        $this->assertNull($order->invoice->amount_ttc);
        $this->assertNull($order->quote);
        $this->assertSame('RC-ATLAS-001', $order->exhibitor_rc_snapshot);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_unpriced_equipment_offers_quote_or_invoice_and_keeps_price_fields_unset(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $request = $this->approvedEquipmentRequest($exhibitor);
        $request->items()->firstOrFail()->update(['unit_price' => '0.00', 'subtotal' => '0.00']);

        $this->actingAs($user)->get(route('exhibitor.quotes.index'))
            ->assertOk()
            ->assertSee('Demander un devis')
            ->assertSee('Demander une facture')
            ->assertSee('Tarif à confirmer');

        $this->actingAs($user)->post(route('exhibitor.quotes.request.equipment', $request), [
            'rc_number' => 'RC-ATLAS-001', 'request_type' => 'invoice',
        ])->assertRedirect(route('exhibitor.quotes.index'));

        $order = Order::query()->with('items', 'invoice')->firstOrFail();
        $this->assertNull($order->items->first()->source_snapshot['source_unit_amount']);
        $this->assertSame(InvoiceStatus::Requested, $order->invoice->status);
        $this->assertNull($order->invoice->amount_ht);
        $this->assertNull($order->invoice->tax_amount);
        $this->assertNull($order->invoice->amount_ttc);
    }

    public function test_server_rejects_quote_type_for_equipment_with_a_positive_displayed_price(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $request = $this->approvedEquipmentRequest($exhibitor);

        $this->actingAs($user)->post(route('exhibitor.quotes.request.equipment', $request), [
            'rc_number' => 'RC-ATLAS-001', 'request_type' => 'quote',
        ])->assertSessionHasErrors('request_type');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('quotes', 0);
    }

    public function test_rc_is_required_for_both_quote_request_types(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $slot = $this->confirmedSlot($exhibitor);
        $equipmentRequest = $this->approvedEquipmentRequest($exhibitor);

        $this->actingAs($user)->post(route('exhibitor.quotes.request.slot', $slot), ['rc_number' => ''])
            ->assertSessionHasErrors('rc_number');
        $this->actingAs($user)->post(route('exhibitor.quotes.request.equipment', $equipmentRequest), [])
            ->assertSessionHasErrors('rc_number');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('exhibitors', ['id' => $exhibitor->id, 'rc_number' => 'RC-ATLAS-001']);
    }

    public function test_updated_company_rc_is_saved_and_order_keeps_request_time_snapshot(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $slot = $this->confirmedSlot($exhibitor);

        $this->actingAs($user)->post(route('exhibitor.quotes.request.slot', $slot), ['rc_number' => 'RC-ORIGINAL-77'])
            ->assertRedirect(route('exhibitor.quotes.index'));
        $order = Order::query()->with('quote')->firstOrFail();

        $this->assertDatabaseHas('exhibitors', ['id' => $exhibitor->id, 'rc_number' => 'RC-ORIGINAL-77']);
        $this->assertSame('RC-ORIGINAL-77', $order->exhibitor_rc_snapshot);

        $secondRequest = $this->approvedEquipmentRequest($exhibitor);
        $this->actingAs($user)->post(route('exhibitor.quotes.request.equipment', $secondRequest), ['rc_number' => 'RC-UPDATED-88', 'request_type' => 'invoice'])
            ->assertRedirect(route('exhibitor.quotes.index'));

        $order->refresh();
        $this->assertSame('RC-ORIGINAL-77', $order->exhibitor_rc_snapshot);
        $this->assertDatabaseHas('exhibitors', ['id' => $exhibitor->id, 'rc_number' => 'RC-UPDATED-88']);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.quotes.show', $order->quote))
            ->assertOk()
            ->assertSee('RC au d')
            ->assertSee('RC-ORIGINAL-77');
    }

    public function test_same_source_cannot_create_duplicate_order_or_quote(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $slot = $this->confirmedSlot($exhibitor);
        $service = app(OrderService::class);

        $first = $service->requestForSlot($user, $slot, 'RC-ATLAS-001');
        $second = $service->requestForSlot($user, $slot, 'RC-ATLAS-001');

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('quotes', 1);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_only_confirmed_or_approved_sources_owned_by_the_exhibitor_can_be_requested(): void
    {
        [$owner, $exhibitor] = $this->exhibitorAccount();
        [$other, $otherExhibitor] = $this->exhibitorAccount();
        $slot = $this->confirmedSlot($exhibitor);
        $pendingEquipment = $this->approvedEquipmentRequest($exhibitor);
        $pendingEquipment->update(['status' => 'pending']);
        $availableSlot = $this->confirmedSlot($exhibitor, 'available');

        $this->actingAs($other)->post(route('exhibitor.quotes.request.slot', $slot), ['rc_number' => 'RC-OTHER'])->assertForbidden();
        $this->actingAs($owner)->post(route('exhibitor.quotes.request.slot', $availableSlot), ['rc_number' => 'RC-ATLAS'])->assertForbidden();
        $this->actingAs($owner)->post(route('exhibitor.quotes.request.equipment', $pendingEquipment), ['rc_number' => 'RC-ATLAS'])->assertForbidden();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('exhibitors', ['id' => $otherExhibitor->id, 'rc_number' => 'RC-ATLAS-001']);
    }

    public function test_admin_can_approve_without_automatically_issuing_or_sending_a_quote(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $order = app(OrderService::class)->requestForSlot($user, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.quotes.index'))->assertOk()->assertSee('Gestion des devis');
        $this->actingAs($admin)->get(route('admin.quotes.show', $order->quote))->assertOk()->assertSee('Approuver la demande');
        $this->actingAs($admin)->post(route('admin.quotes.approve', $order->quote), ['reason' => 'Vérification en cours'])->assertRedirect();

        $quote = $order->quote->fresh();
        $this->assertSame(QuoteStatus::Approved, $quote->status);
        $this->assertNull($quote->issued_at);
        $this->assertDatabaseCount('quote_documents', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('quote_events', ['quote_id' => $quote->id, 'event' => 'approved', 'reason' => 'Vérification en cours']);
    }

    public function test_admin_refusal_is_audited_and_cannot_produce_a_document(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $order = app(OrderService::class)->requestForSlot($user, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.quotes.refuse', $order->quote), ['reason' => 'Prestation non disponible'])->assertRedirect();

        $this->assertSame(QuoteStatus::Refused, $order->quote->fresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertDatabaseCount('quote_documents', 0);
        $this->assertDatabaseHas('quote_events', ['quote_id' => $order->quote->id, 'event' => 'refused', 'reason' => 'Prestation non disponible']);
        $this->actingAs($admin)->post(route('admin.quotes.document.upload', $order->quote), ['document' => UploadedFile::fake()->create('devis.pdf', 20, 'application/pdf')])->assertStatus(409);
    }

    public function test_only_pdf_uploads_are_accepted_for_a_prepared_quote(): void
    {
        Storage::fake('local');
        config(['orders.price_basis.EUR' => 'ht', 'orders.tax_rates.EUR' => 20.00]);
        [$user, $exhibitor] = $this->exhibitorAccount();
        $order = app(OrderService::class)->requestForSlot($user, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001');
        $admin = User::factory()->create(['role' => 'admin']);
        app(OrderService::class)->approve($order->quote, $admin);

        $this->actingAs($admin)->post(route('admin.quotes.document.upload', $order->quote), [
            'document' => UploadedFile::fake()->image('not-a-pdf.jpg'),
        ])->assertSessionHasErrors('document');

        $this->assertDatabaseCount('quote_documents', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_finance_can_upload_send_and_exhibitor_can_accept_the_exact_sent_version(): void
    {
        Mail::fake();
        Storage::fake('local');
        [$user, $exhibitor] = $this->exhibitorAccount();
        $order = app(OrderService::class)->requestForSlot($user, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001');
        $quote = $order->quote;
        $finance = User::factory()->create(['role' => 'finance']);

        $this->assertNull($order->subtotal_ht);
        $this->assertNull($quote->amount_ht);
        $this->actingAs($finance)->get(route('finance.dashboard'))->assertOk();
        $this->actingAs($finance)->get(route('finance.quotes.show', $quote))->assertOk()->assertSee('Demande de devis');
        $commercial = User::factory()->create(['role' => 'commercial']);
        $this->actingAs($commercial)->get(route('finance.dashboard'))->assertForbidden();
        $this->actingAs($finance)->post(route('finance.quotes.approve', $quote), ['reason' => 'Dossier vérifié'])->assertRedirect();

        $this->actingAs($finance)->post(route('finance.quotes.upload', $quote), [
            'document' => UploadedFile::fake()->create('devis-officiel.pdf', 30, 'application/pdf'),
        ])->assertRedirect();
        $document = $quote->documents()->firstOrFail();
        Storage::disk('local')->assertExists($document->storage_path);
        $this->assertNull($document->sent_at);
        $this->actingAs($finance)->get(route('finance.quotes.show', $quote))
            ->assertOk()
            ->assertSee('Importer le devis officiel')
            ->assertSee('Enregistrer le devis PDF')
            ->assertSee('devis-officiel.pdf')
            ->assertSee('Brouillon privé')
            ->assertSee('Envoyer le devis à l’Exposant');
        $this->actingAs($user)->get(route('exhibitor.quotes.download', $quote))->assertForbidden();
        $this->actingAs($user)->get(route('exhibitor.quotes.document.preview', [$quote, $document->id]))->assertForbidden();
        $financePreview = $this->actingAs($finance)->get(route('finance.quotes.document.preview', [$quote, $document->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('inline', (string) $financePreview->headers->get('content-disposition'));
        $this->actingAs($finance)->get(route('finance.quotes.document', [$quote, $document->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($finance)->post(route('finance.quotes.send', $quote))->assertRedirect();
        $quote->refresh();
        $document->refresh();
        $this->assertSame(QuoteStatus::Issued, $quote->status);
        $this->assertNotNull($document->sent_at);
        $this->actingAs($finance)->get(route('finance.quotes.show', $quote))
            ->assertOk()
            ->assertSee('Devis envoyé')
            ->assertDontSee('Envoyer le devis à l’Exposant');
        Mail::assertSent(QuoteIssuedMail::class, fn ($mail) => $mail->hasTo($user->email));
        $this->actingAs($user)->get(route('exhibitor.quotes.download', $quote))->assertOk()->assertHeader('content-type', 'application/pdf');
        $exhibitorPreview = $this->actingAs($user)->get(route('exhibitor.quotes.document.preview', [$quote, $document->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('inline', (string) $exhibitorPreview->headers->get('content-disposition'));
        $this->assertStringStartsWith('attachment', (string) $this->get(route('exhibitor.quotes.document', [$quote, $document->id]))->headers->get('content-disposition'));
        $this->actingAs($user)->get(route('exhibitor.quotes.index'))
            ->assertOk()
            ->assertSee('Votre devis est disponible')
            ->assertSee('Voir le devis PDF')
            ->assertSee('Télécharger le devis PDF');
        $this->actingAs($user)->post(route('exhibitor.quotes.accept', $quote))->assertRedirect();
        $quote->refresh();
        $this->assertSame(QuoteStatus::Accepted, $quote->status);
        $this->assertSame($document->id, $quote->accepted_document_id);
        $this->assertSame(OrderStatus::Validated, $order->fresh()->status);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('quote_events', ['quote_id' => $quote->id, 'event' => 'accepted', 'quote_document_id' => $document->id]);

        [$other] = $this->exhibitorAccount();
        $this->actingAs($other)->get(route('exhibitor.quotes.download', $quote))->assertForbidden();
        $this->actingAs($other)->get(route('exhibitor.quotes.document.preview', [$quote, $document->id]))->assertForbidden();
        $this->actingAs($finance)->get(route('finance.quotes.document', [$quote, $document->id]))->assertOk();
    }
    public function test_exhibitor_cannot_use_admin_quote_management_and_non_exhibitors_cannot_request(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $order = app(OrderService::class)->requestForSlot($user, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001');
        $commercial = User::factory()->create(['role' => 'commercial']);

        $this->actingAs($user)->get(route('admin.quotes.index'))->assertForbidden();
        $this->actingAs($commercial)->get(route('exhibitor.quotes.index'))->assertForbidden();
        $this->actingAs($commercial)->post(route('exhibitor.quotes.request.slot', $order->items->first()->slot))->assertForbidden();
    }
    public function test_only_admin_can_manage_finance_accounts_and_finance_cannot_access_other_role_spaces(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $finance = User::factory()->create(['role' => 'finance']);
        $this->actingAs($admin)->get(route('admin.finance.index'))->assertOk()->assertSee('Finance');
        $this->actingAs($admin)->get(route('admin.finance.create'))->assertOk();
        $this->actingAs($admin)->post(route('admin.finance.store'), [
            'name' => 'Finance Test', 'email' => 'finance.created@example.test',
        ])->assertRedirect(route('admin.finance.index'));
        $created = User::query()->where('email', 'finance.created@example.test')->firstOrFail();
        $this->assertSame('finance', $created->role->value);
        $this->assertNull($created->password);
        $invitation = $created->invitations()->latest('id')->firstOrFail();
        $this->assertNull($invitation->expires_at);
        $this->assertSame('sent', $invitation->delivery_status);
        Mail::assertSent(\App\Mail\CommercialInvitationMail::class, fn ($mail): bool => $mail->role === 'finance');

        $this->travel(2)->minutes();
        $this->actingAs($admin)->post(route('admin.finance.invitation', $created))->assertRedirect();
        $this->assertSame('revoked', $invitation->fresh()->delivery_status);
        $replacement = $created->invitations()->latest('id')->firstOrFail();
        $this->assertNull($replacement->expires_at);
        $this->assertSame('sent', $replacement->delivery_status);

        $this->actingAs($admin)->patch(route('admin.finance.access', $created))->assertRedirect();
        $this->assertSame('revoked', $replacement->fresh()->delivery_status);

        $this->actingAs($finance)->get(route('admin.finance.index'))->assertForbidden();
        $this->actingAs($finance)->post(route('admin.finance.invitation', $created))->assertForbidden();
        $this->actingAs($finance)->get(route('admin.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('commercial.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('exhibitor.quotes.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('responsable-technique.dashboard'))->assertForbidden();
    }

    public function test_finance_is_notified_and_can_request_a_revision_with_private_conversation(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $finance = User::factory()->create(['role' => 'finance']);
        $order = app(OrderService::class)->requestForSlot($user, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001');
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $finance->id]);
        $quote = $order->quote;
        $this->actingAs($finance)->post(route('finance.quotes.approve', $quote))->assertRedirect();
        Storage::fake('local');
        Mail::fake();
        $this->actingAs($finance)->post(route('finance.quotes.upload', $quote), ['document' => UploadedFile::fake()->create('official.pdf', 20, 'application/pdf')])->assertRedirect();
        $firstDocument = $quote->documents()->firstOrFail();
        $this->actingAs($finance)->post(route('finance.quotes.send', $quote))->assertRedirect();
        $this->actingAs($user)->post(route('exhibitor.quotes.correction', $quote), ['body' => 'Merci de corriger le nom de la société.'])->assertRedirect();
        $this->assertSame(QuoteStatus::RevisionRequested, $quote->fresh()->status);
        $this->assertDatabaseHas('quote_messages', ['quote_id' => $quote->id, 'sender_id' => $user->id]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $finance->id]);
        $this->actingAs($finance)->get(route('finance.quotes.show', $quote))->assertOk()->assertSee('corriger le nom de la société.');
        $this->actingAs($user)->get(route('exhibitor.quotes.download', $quote))->assertOk();
        $this->actingAs($user)->get(route('exhibitor.quotes.document.preview', [$quote, $firstDocument->id]))->assertOk();
        $this->actingAs($user)->get(route('exhibitor.quotes.document', [$quote, $firstDocument->id]))->assertOk();
        $this->actingAs($user)->get(route('exhibitor.quotes.index'))
            ->assertOk()
            ->assertSee('Votre devis est disponible')
            ->assertSee('Correction demandée');
        app(OrderService::class)->replyToMessage($quote, $finance, 'A corrected version is ready.');
        $this->actingAs($finance)->post(route('finance.quotes.upload', $quote), ['document' => UploadedFile::fake()->create('official-v2.pdf', 20, 'application/pdf')])->assertRedirect();
        $secondDocument = $quote->documents()->whereNull('sent_at')->firstOrFail();
        $this->actingAs($finance)->post(route('finance.quotes.send', $quote))->assertRedirect();
        $this->actingAs($user)->post(route('exhibitor.quotes.accept', $quote))->assertRedirect();
        $this->assertSame($secondDocument->id, $quote->fresh()->accepted_document_id);
        $this->actingAs($user)->get(route('exhibitor.quotes.document', [$quote, $firstDocument->id]))->assertOk();
    }

    public function test_finance_can_filter_quotes_by_company_service_status_and_dates(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $order = app(OrderService::class)->requestForSlot($user, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001');
        $finance = User::factory()->create(['role' => 'finance']);

        $this->actingAs($finance)->get(route('finance.quotes.index', [
            'search' => 'Froid Atlas',
            'prestation' => 'conferences',
            'status' => 'requested',
            'period' => 'all',
            'sort' => 'recent',
        ]))->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Froid Atlas');

        $this->actingAs($finance)->get(route('finance.quotes.index', ['prestation' => 'equipements']))
            ->assertOk()
            ->assertDontSee('Froid Atlas');
    }

    public function test_deactivated_finance_account_loses_access_on_its_next_request(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $finance = User::factory()->create(['role' => 'finance', 'is_active' => true]);

        $this->actingAs($admin)->patch(route('admin.finance.access', $finance))->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $finance->id, 'is_active' => false]);

        $this->actingAs($finance->fresh())->get(route('finance.dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_finance_login_redirects_to_its_dashboard_with_a_one_time_welcome_flash(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);

        $this->post(route('login.store'), ['email' => $finance->email, 'password' => 'password'])
            ->assertRedirect(route('finance.dashboard'))
            ->assertSessionHas('welcome_toast', fn (array $toast): bool =>
                $toast['type'] === 'success'
                && $toast['duration'] === 5000
                && str_starts_with($toast['title'], 'Bienvenue, ')
                && str_contains($toast['message'], 'demandes de devis')
            );
    }

    public function test_exhibitor_can_request_invoice_when_a_slot_price_is_available(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $slot = $this->confirmedSlot($exhibitor);

        $this->actingAs($user)->get(route('exhibitor.quotes.index'))
            ->assertOk()
            ->assertSee('Demander une facture');
        $this->actingAs($user)->post(route('exhibitor.quotes.request.slot', $slot), [
            'rc_number' => 'RC-ATLAS-001',
            'request_type' => 'invoice',
        ])->assertRedirect(route('exhibitor.quotes.index'));

        $order = Order::query()->with('invoice', 'quote')->firstOrFail();
        $this->assertSame('invoice', $order->request_type);
        $this->assertSame(InvoiceStatus::Requested, $order->invoice->status);
        $this->assertNull($order->quote);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_finance_can_process_invoice_privately_send_it_and_confirm_one_bank_payment(): void
    {
        Mail::fake();
        Storage::fake('local');
        [$user, $exhibitor] = $this->exhibitorAccount();
        $order = app(OrderService::class)->requestForSlot($user, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001', 'invoice');
        $invoice = $order->invoice;
        $finance = User::factory()->create(['role' => 'finance']);

        $this->actingAs($finance)->get(route('finance.invoices.index'))->assertOk()->assertSee($order->order_number);
        $detail = $this->actingAs($finance)->get(route('finance.invoices.show', $invoice))->assertOk()
            ->assertSee('Froid Atlas')
            ->assertSee('RC-ATLAS-001')
            ->assertSee('Contact Atlas')
            ->assertSee('atlas@example.test')
            ->assertSee('Fiche de demande de facture');
        $this->assertStringStartsWith('%PDF-', $this->get(route('finance.invoices.request-summary', $invoice))->assertOk()->getContent());
        $commercial = $exhibitor->commercial;
        $this->actingAs($commercial)->get(route('finance.invoices.request-summary', $invoice))->assertForbidden();
        $this->actingAs($user)->get(route('finance.invoices.request-summary', $invoice))->assertForbidden();
        $this->actingAs($finance)->post(route('finance.invoices.approve', $invoice), [
            'amount_ht' => '1500.00', 'tax_rate' => '20.00', 'tax_amount' => '300.00', 'amount_ttc' => '1800.00', 'currency' => 'EUR',
        ])->assertStatus(409);
        $this->assertSame(InvoiceStatus::Requested, $invoice->fresh()->status);
        $this->actingAs($finance)->post(route('finance.invoices.send', $invoice), ['invoice_number' => 'FAC-NON-CONFIRMEE'])
            ->assertStatus(409);
        $this->assertDatabaseCount('invoice_documents', 0);
        $this->actingAs($finance)->post(route('finance.invoices.upload', $invoice), [
            'document' => UploadedFile::fake()->create('facture-officielle.pdf', 24, 'application/pdf'),
        ])->assertRedirect();
        $document = $invoice->documents()->firstOrFail();
        Storage::disk('local')->assertExists($document->storage_path);
        $this->assertNull($document->sent_at);
        $this->assertSame(0, $user->notifications()->where('data->type', 'invoice_issued')->where('data->invoice_id', $invoice->id)->count());
        Mail::assertNothingSent();
        $this->actingAs($user)->get(route('exhibitor.invoices.document', [$invoice, $document->id]))->assertForbidden();
        $this->actingAs($finance)->get(route('finance.invoices.show', $invoice))->assertOk()
            ->assertSee('Validation comptable secondaire')
            ->assertSee('facture-officielle.pdf');
        $this->actingAs($finance)->post(route('finance.invoices.approve', $invoice), [
            'amount_ht' => '1500.00', 'tax_amount' => '300.00', 'amount_ttc' => '1800.00', 'currency' => 'EUR',
        ])->assertSessionHasErrors('tax_rate');
        $this->actingAs($finance)->post(route('finance.invoices.approve', $invoice), [
            'amount_ht' => '1500.00', 'tax_rate' => '20.00', 'tax_amount' => '300.00', 'amount_ttc' => '1800.00', 'currency' => 'EUR',
        ])->assertRedirect();
        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Approved, $invoice->status);
        $this->actingAs($finance)->post(route('finance.invoices.send', $invoice), [
            'invoice_number' => 'FAC-2027-001',
        ])->assertRedirect();
        $invoice->refresh();
        $document->refresh();
        $this->assertSame(InvoiceStatus::Issued, $invoice->status);
        $this->assertNotNull($document->sent_at);
        Mail::assertSent(\App\Mail\InvoiceIssuedMail::class, fn ($mail) => $mail->hasTo($user->email));
        $notification = $user->notifications()->where('data->type', 'invoice_issued')->where('data->invoice_id', $invoice->id)->firstOrFail();
        $this->assertNull($notification->read_at);
        $this->assertSame('Votre facture est disponible', $notification->data['title']);
        $this->assertSame('Votre facture est disponible. Consultez-la dans votre espace Devis & Factures.', $notification->data['message']);
        $this->assertSame(route('exhibitor.quotes.index', ['invoice' => $invoice->id]).'#invoice-'.$invoice->id, $notification->data['url']);
        $this->assertSame(1, $user->notifications()->where('data->type', 'invoice_issued')->where('data->invoice_id', $invoice->id)->count());
        $liveNotifications = $this->actingAs($user)->get(route('notifications.live'))->assertOk();
        $this->assertSame(2, $liveNotifications->json('unread_count'));
        $this->assertContains('Votre facture est disponible', collect($liveNotifications->json('notifications'))->pluck('title')->all());
        $this->assertDatabaseCount('payments', 0);
        $this->actingAs($finance)->post(route('finance.invoices.send', $invoice), ['invoice_number' => 'FAC-2027-001'])->assertStatus(409);
        $this->assertSame(1, $user->notifications()->where('data->type', 'invoice_issued')->where('data->invoice_id', $invoice->id)->count());
        Mail::assertSent(\App\Mail\InvoiceIssuedMail::class, 1);
        $this->actingAs($user)->post(route('exhibitor.notifications.open', $notification->id))
            ->assertRedirect(route('exhibitor.quotes.index', ['invoice' => $invoice->id]).'#invoice-'.$invoice->id);
        $this->assertNotNull($notification->fresh()->read_at);
        $this->actingAs($user)->get(route('notifications.live'))->assertOk()->assertJsonPath('unread_count', 1);
        $this->actingAs($user)->get(route('exhibitor.invoices.document', [$invoice, $document->id]))->assertOk();
        $this->actingAs($user)->get(route('exhibitor.quotes.index', ['invoice' => $invoice->id]))->assertOk()
            ->assertSee('Voir la facture PDF')
            ->assertSee('Télécharger la facture PDF')
            ->assertSee('FAC-2027-001')
            ->assertSee('Suivi de la facture');
        $this->actingAs($exhibitor->commercial)->get(route('commercial.finance.index'))->assertOk()
            ->assertSee('FAC-2027-001')
            ->assertSee('Facture :')
            ->assertSee('Paiement :')
            ->assertSee('à payer')
            ->assertDontSee('facture-officielle.pdf');
        [$otherOwner] = $this->exhibitorAccount();
        $this->actingAs($otherOwner)->get(route('exhibitor.invoices.document', [$invoice, $document->id]))->assertForbidden();
        $this->actingAs($otherOwner)->post(route('exhibitor.notifications.open', $notification->id))->assertNotFound();

        $this->actingAs($finance)->post(route('finance.invoices.payment.confirm', $invoice), [
            'provider_reference' => 'VIR-2027-001',
        ])->assertRedirect();
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id, 'status' => 'paid', 'method' => 'bank_transfer', 'amount' => '1800.00', 'currency' => 'EUR',
        ]);
        $this->actingAs($finance)->post(route('finance.invoices.payment.confirm', $invoice))->assertStatus(409);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('invoice_events', ['invoice_id' => $invoice->id, 'event' => 'payment_confirmed']);
    }

    public function test_finance_rejects_inconsistent_invoice_totals_and_commercial_only_sees_current_portfolio(): void
    {
        Storage::fake('local');
        [$owner, $exhibitor] = $this->exhibitorAccount();
        [$otherOwner, $otherExhibitor] = $this->exhibitorAccount();
        $commercial = $exhibitor->commercial;
        $otherCommercial = $otherExhibitor->commercial;
        $ownOrder = app(OrderService::class)->requestForSlot($owner, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001', 'invoice');
        $otherOrder = app(OrderService::class)->requestForSlot($otherOwner, $this->confirmedSlot($otherExhibitor), 'RC-ATLAS-001', 'invoice');
        $finance = User::factory()->create(['role' => 'finance']);

        $this->actingAs($finance)->post(route('finance.invoices.upload', $ownOrder->invoice), [
            'document' => UploadedFile::fake()->create('draft.pdf', 20, 'application/pdf'),
        ])->assertRedirect();
        $this->actingAs($finance)->post(route('finance.invoices.approve', $ownOrder->invoice), [
            'amount_ht' => '100.00', 'tax_rate' => '20.00', 'tax_amount' => '20.00', 'amount_ttc' => '119.00', 'currency' => 'EUR',
        ])->assertSessionHasErrors('amount_ttc');
        $this->assertSame(InvoiceStatus::Requested, $ownOrder->invoice->fresh()->status);

        $this->actingAs($commercial)->get(route('commercial.finance.index'))
            ->assertOk()->assertSee($ownOrder->order_number)->assertDontSee($otherOrder->order_number);
        $notification = $commercial->notifications()->where('data->invoice_id', $ownOrder->invoice->id)->firstOrFail();
        $this->actingAs($commercial)->post(route('commercial.notifications.open', $notification->id))
            ->assertRedirect(route('commercial.finance.index'));
        $this->actingAs($otherCommercial)->get(route('commercial.finance.index'))
            ->assertOk()->assertSee($otherOrder->order_number)->assertDontSee($ownOrder->order_number);
        $this->actingAs($owner)->post(route('finance.invoices.approve', $ownOrder->invoice), [
            'amount_ht' => '100.00', 'tax_rate' => '20.00', 'tax_amount' => '20.00', 'amount_ttc' => '120.00', 'currency' => 'EUR',
        ])->assertForbidden();

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $commercial->id,
        ]);
    }
}

