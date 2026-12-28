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
use App\Models\Invoice;
use App\Models\PaymentDeclaration;
use App\Models\QuoteDocument;
use App\Models\Slot;
use App\Models\Space;
use App\Models\User;
use App\Services\OrderService;
use App\Services\InvoiceService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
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

        $this->actingAs($user)->get(route('exhibitor.quotes.index', ['create' => 1]))
            ->assertOk()
            ->assertSee('Registre de Commerce')
            ->assertSee('value="RC-ATLAS-001"', false)
            ->assertDontSee('Suivi de mes demandes')
            ->assertDontSee('finance-search');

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
            ->assertSee('Devis &amp; Factures', false)
            ->assertSee($order->order_number);
    }

    public function test_exhibitor_finance_overview_uses_real_statistics_filters_and_equipment_thumbnails(): void
    {
        Storage::fake('public');
        [$user, $exhibitor] = $this->exhibitorAccount();
        $slot = $this->confirmedSlot($exhibitor);
        $quoteOrder = app(OrderService::class)->requestForSlot($user, $slot, 'RC-ATLAS-001');

        $equipmentRequest = $this->approvedEquipmentRequest($exhibitor);
        $equipmentItem = $equipmentRequest->items()->firstOrFail();
        $equipmentItem->update(['equipment_name' => 'Vitrine de comptoir', 'unit_price' => '300.00', 'subtotal' => '600.00']);
        $equipmentItem->equipment()->update(['image_path' => 'equipment/vitrine.jpg']);
        Storage::disk('public')->put('equipment/vitrine.jpg', 'test-image');
        $invoiceOrder = app(OrderService::class)->requestForEquipment($user, $equipmentRequest, 'RC-ATLAS-001', 'invoice');

        $page = $this->actingAs($user)->get(route('exhibitor.quotes.index'))->assertOk()
            ->assertSee('Demandes en cours')
            ->assertSee('Documents disponibles')
            ->assertDontSee('Demandes envoyées')
            ->assertDontSee('Informations de l’entreprise')
            ->assertSee($quoteOrder->order_number)
            ->assertSee($invoiceOrder->order_number)
            ->assertSee('Vitrine de comptoir')
            ->assertSee(Storage::disk('public')->url('equipment/vitrine.jpg'), false)
            ->assertSee('aria-label="Image non disponible pour Réservation '.$slot->code.'"', false);

        $this->assertStringContainsString('Demandes en cours', $page->getContent());
        $this->assertDatabaseCount('payments', 0);

        $this->actingAs($user)->get(route('exhibitor.quotes.index', [
            'tab' => 'invoices', 'type' => 'invoice', 'status' => 'requested', 'search' => 'Vitrine',
        ]))->assertOk()
            ->assertSee($invoiceOrder->order_number)
            ->assertSee('Vitrine de comptoir')
            ->assertDontSee($quoteOrder->order_number);

        $this->actingAs($user)->get(route('exhibitor.quotes.index', ['search' => 'aucun-produit-correspondant']))
            ->assertOk()
            ->assertSee('Aucune demande ne correspond à votre recherche.');
    }

    public function test_exhibitor_order_details_show_only_sent_quote_documents_and_are_owner_scoped(): void
    {
        [$owner, $exhibitor] = $this->exhibitorAccount();
        $slot = $this->confirmedSlot($exhibitor);
        $order = app(OrderService::class)->requestForSlot($owner, $slot, 'RC-ATLAS-001');
        $quote = $order->quote;
        $quote->update(['status' => QuoteStatus::Issued]);

        $draft = $quote->documents()->create([
            'version' => 1,
            'storage_path' => 'quotes/private-draft.pdf',
            'original_name' => 'draft-finance-only.pdf',
            'sha256' => hash('sha256', 'draft'),
            'uploaded_by' => $owner->id,
        ]);
        $sent = $quote->documents()->create([
            'version' => 2,
            'storage_path' => 'quotes/sent-quote.pdf',
            'original_name' => 'devis-transmis.pdf',
            'sha256' => hash('sha256', 'sent'),
            'uploaded_by' => $owner->id,
            'sent_by' => $owner->id,
            'sent_at' => now(),
        ]);

        $this->actingAs($owner)->get(route('exhibitor.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('RC enregistré au moment de la demande')
            ->assertSee('RC-ATLAS-001')
            ->assertSee('devis-transmis.pdf')
            ->assertDontSee('draft-finance-only.pdf')
            ->assertDontSee('quotes/private-draft.pdf');

        [$other] = $this->exhibitorAccount();
        $this->actingAs($other)->get(route('exhibitor.orders.show', $order))->assertForbidden();

        $this->assertDatabaseHas('quote_documents', ['id' => $draft->id, 'sent_at' => null]);
        $this->assertDatabaseHas('quote_documents', ['id' => $sent->id]);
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

        $this->actingAs($user)->get(route('exhibitor.quotes.index', ['create' => 1]))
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

    public function test_exhibitor_can_switch_between_consultation_and_new_request_modes(): void
    {
        [$user] = $this->exhibitorAccount();

        $this->actingAs($user)->get(route('exhibitor.quotes.index'))
            ->assertOk()
            ->assertSee('Suivi de mes demandes')
            ->assertSee('finance-search')
            ->assertDontSee('Informations de l’entreprise')
            ->assertSee('max-w-4xl', false);

        $this->actingAs($user)->get(route('exhibitor.quotes.index', ['create' => 1]))
            ->assertOk()
            ->assertSee('Nouvelle demande')
            ->assertSee('Numéro RC')
            ->assertSee('Aucune demande éligible actuellement')
            ->assertDontSee('Suivi de mes demandes')
            ->assertDontSee('finance-search');
    }

    public function test_unpriced_equipment_offers_quote_or_invoice_and_keeps_price_fields_unset(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $request = $this->approvedEquipmentRequest($exhibitor);
        $request->items()->firstOrFail()->update(['unit_price' => '0.00', 'subtotal' => '0.00']);

        $this->actingAs($user)->get(route('exhibitor.quotes.index', ['create' => 1]))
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
        Mail::assertNothingSent();
        $this->assertDatabaseHas('finance_mail_outbox', [
            'event_key' => "quote-issued:{$quote->id}:document:{$document->id}",
            'message_type' => 'quote_issued',
            'delivered_at' => null,
        ]);
        $this->artisan('finance:deliver-outbox')->assertExitCode(0);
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
        $this->actingAs($user)->get(route('exhibitor.orders.show', $order))
            ->assertOk()
            ->assertSee('Visualiser PDF')
            ->assertSee('Télécharger');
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
        $this->actingAs($user)->get(route('exhibitor.orders.show', $order))
            ->assertOk()
            ->assertSee('Suivi du devis')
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

        $this->actingAs($user)->get(route('exhibitor.quotes.index', ['create' => 1]))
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
        $this->actingAs($commercial)->post(route('finance.invoices.payment.confirm', $invoice))->assertForbidden();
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
            'amount_ht' => '1500.00', 'tax_rate' => '20.00', 'tax_amount' => '299.00', 'amount_ttc' => '1799.00', 'currency' => 'EUR',
        ])->assertSessionHasErrors('tax_amount');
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
        Mail::assertNothingSent();
        $this->assertDatabaseHas('finance_mail_outbox', [
            'event_key' => "invoice-issued:{$invoice->id}:document:{$document->id}",
            'message_type' => 'invoice_issued',
            'delivered_at' => null,
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('finance.invoices.show', $invoice))
            ->assertForbidden();
        $this->artisan('finance:deliver-outbox')->assertExitCode(0);
        Mail::assertSent(\App\Mail\InvoiceIssuedMail::class, fn ($mail) => $mail->hasTo($user->email));
        $notification = $user->notifications()->where('data->type', 'invoice_issued')->where('data->invoice_id', $invoice->id)->firstOrFail();
        $this->assertNull($notification->read_at);
        $this->assertSame('Votre facture est disponible', $notification->data['title']);
        $this->assertSame('Votre facture est disponible. Consultez-la dans votre espace Devis & Factures.', $notification->data['message']);
        $this->assertSame(route('exhibitor.quotes.index', ['invoice' => $invoice->id]).'#invoice-'.$invoice->id, $notification->data['url']);
        $this->assertSame(1, $user->notifications()->where('data->type', 'invoice_issued')->where('data->invoice_id', $invoice->id)->count());
        $this->assertDatabaseCount('finance_mail_outbox', 1);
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
        $this->actingAs($user)->get(route('exhibitor.orders.show', $order))->assertOk()
            ->assertSee('Visualiser PDF')
            ->assertSee('Télécharger')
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
            'confirmation' => '1',
            'provider_reference' => 'VIR-2027-001',
        ])->assertRedirect();
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id, 'status' => 'paid', 'method' => 'bank_transfer', 'amount' => '1800.00', 'currency' => 'EUR',
        ]);
        $this->actingAs($finance)->post(route('finance.invoices.payment.confirm', $invoice), ['confirmation' => '1'])->assertStatus(409);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('invoice_events', ['invoice_id' => $invoice->id, 'event' => 'payment_confirmed']);
    }

    public function test_finance_email_outbox_rolls_back_with_the_financial_transaction_and_delivers_after_commit(): void
    {
        Mail::fake();
        Storage::fake('local');
        [$owner, $exhibitor] = $this->exhibitorAccount();
        $order = app(OrderService::class)->requestForSlot($owner, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001');
        $quote = $order->quote;
        $finance = User::factory()->create(['role' => 'finance']);
        $service = app(OrderService::class);
        $service->approve($quote, $finance);
        $document = $service->uploadDocument($quote, $finance, UploadedFile::fake()->create('quote.pdf', 20, 'application/pdf'));

        try {
            DB::transaction(function () use ($service, $quote, $finance): void {
                $service->sendDocument($quote, $finance);
                Mail::assertNothingSent();
                throw new \RuntimeException('Force outer transaction rollback.');
            });
            $this->fail('The outer transaction should have been rolled back.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Force outer transaction rollback.', $exception->getMessage());
        }

        $this->assertSame(QuoteStatus::Approved, $quote->fresh()->status);
        $this->assertNull($document->fresh()->sent_at);
        $this->assertDatabaseCount('finance_mail_outbox', 0);
        $this->assertSame(0, $owner->notifications()->where('data->type', 'quote_issued')->count());
        Mail::assertNothingSent();

        $service->sendDocument($quote, $finance);
        Mail::assertNothingSent();
        $this->assertDatabaseCount('finance_mail_outbox', 1);
        $service->acceptDocument($quote, $owner);
        $this->assertSame(QuoteStatus::Accepted, $quote->fresh()->status);
        $this->artisan('finance:deliver-outbox')->assertExitCode(0);
        Mail::assertSent(QuoteIssuedMail::class, fn ($mail) => $mail->hasTo($owner->email));
        $this->assertNotNull($document->fresh()->sent_at);
        $this->assertNotNull(\App\Models\FinanceMailOutbox::query()->firstOrFail()->delivered_at);
    }

    public function test_quote_pricing_requires_an_explicit_tax_rate_and_checks_the_tax_amount(): void
    {
        [$owner, $exhibitor] = $this->exhibitorAccount();
        $finance = User::factory()->create(['role' => 'finance']);
        $zeroTaxOrder = app(OrderService::class)->requestForSlot($owner, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001');

        $this->actingAs($finance)->post(route('finance.quotes.approve', $zeroTaxOrder->quote))->assertRedirect();
        $zeroRate = [
            'amount_ht' => '100.00', 'tax_amount' => '0.00', 'amount_ttc' => '100.00', 'currency' => 'EUR',
        ];
        $this->actingAs($finance)->post(route('finance.quotes.pricing', $zeroTaxOrder->quote), $zeroRate)
            ->assertSessionHasErrors('tax_rate');
        $this->actingAs($finance)->post(route('finance.quotes.pricing', $zeroTaxOrder->quote), $zeroRate + ['tax_rate' => '0.00'])
            ->assertRedirect();
        $this->assertSame('0.00', $zeroTaxOrder->quote->fresh()->tax_rate);
        $this->assertSame('0.00', $zeroTaxOrder->quote->fresh()->tax_amount);

        [$secondOwner, $secondExhibitor] = $this->exhibitorAccount();
        $taxedOrder = app(OrderService::class)->requestForSlot($secondOwner, $this->confirmedSlot($secondExhibitor), 'RC-ATLAS-002');
        $this->actingAs($finance)->post(route('finance.quotes.approve', $taxedOrder->quote))->assertRedirect();
        $this->actingAs($finance)->post(route('finance.quotes.pricing', $taxedOrder->quote), [
            'amount_ht' => '100.00', 'tax_rate' => '20.00', 'tax_amount' => '10.00', 'amount_ttc' => '110.00', 'currency' => 'EUR',
        ])->assertSessionHasErrors('tax_amount');
        $this->assertNull($taxedOrder->quote->fresh()->amount_ht);
        $this->actingAs($finance)->post(route('finance.quotes.pricing', $taxedOrder->quote), [
            'amount_ht' => '100.01', 'tax_rate' => '20.00', 'tax_amount' => '20.00', 'amount_ttc' => '120.01', 'currency' => 'EUR',
        ])->assertRedirect();
        $this->assertSame('120.01', $taxedOrder->quote->fresh()->amount_ttc);
    }

    public function test_finance_outbox_retries_email_failure_without_reverting_issued_financial_records(): void
    {
        $mailFake = Mail::fake();
        Storage::fake('local');
        [$owner, $exhibitor] = $this->exhibitorAccount();
        $order = app(OrderService::class)->requestForSlot($owner, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001', 'invoice');
        $finance = User::factory()->create(['role' => 'finance']);
        $service = app(\App\Services\InvoiceService::class);
        $service->upload($order->invoice, $finance, UploadedFile::fake()->create('invoice.pdf', 20, 'application/pdf'));
        $service->approve($order->invoice, $finance, [
            'amount_ht' => '100.00', 'tax_rate' => '20.00', 'tax_amount' => '20.00', 'amount_ttc' => '120.00', 'currency' => 'EUR',
        ]);
        $service->send($order->invoice, $finance, 'FAC-OUTBOX-RETRY');

        Mail::shouldReceive('to')->once()->with($owner->email)->andThrow(new \RuntimeException('SMTP credentials must not be stored.'));
        $this->artisan('finance:deliver-outbox')->assertExitCode(0);

        $outbox = \App\Models\FinanceMailOutbox::query()->firstOrFail();
        $this->assertSame(1, $outbox->attempts);
        $this->assertSame('RuntimeException', $outbox->last_error);
        $this->assertNotNull($outbox->available_at);
        $this->assertNull($outbox->delivered_at);
        $this->assertSame(InvoiceStatus::Issued, $order->invoice->fresh()->status);
        $this->assertDatabaseCount('payments', 0);

        $this->travel(2)->minutes();
        Mail::swap($mailFake);
        $this->artisan('finance:deliver-outbox')->assertExitCode(0);
        Mail::assertSent(\App\Mail\InvoiceIssuedMail::class, fn ($mail) => $mail->hasTo($owner->email));
        $this->assertNotNull($outbox->fresh()->delivered_at);
        $this->assertSame(2, $outbox->fresh()->attempts);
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

    public function test_commercial_finance_portfolio_shows_real_equipment_thumbnail_and_keeps_filters(): void
    {
        Storage::fake('public');
        [$owner, $exhibitor] = $this->exhibitorAccount();
        $request = $this->approvedEquipmentRequest($exhibitor);
        $item = $request->items()->firstOrFail();
        $item->equipment()->update(['image_path' => 'equipment/vitrine.jpg']);
        Storage::disk('public')->put('equipment/vitrine.jpg', 'test-image');
        $exhibitor->update(['logo' => 'logos/exhibitor-finance.png']);
        Storage::disk('public')->put('logos/exhibitor-finance.png', 'test-logo');
        $order = app(OrderService::class)->requestForEquipment($owner, $request, 'RC-ATLAS-001', 'invoice');
        $order->invoice->update(['invoice_number' => 'FAC-COMMERCIAL-2027-009']);

        $this->actingAs($exhibitor->commercial)
            ->get(route('commercial.finance.index', ['status' => 'invoice_requested', 'search' => $order->order_number]))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Comptoir')
            ->assertSee(Storage::disk('public')->url('logos/exhibitor-finance.png'), false)
            ->assertSee(Storage::disk('public')->url('equipment/vitrine.jpg'), false)
            ->assertSee(route('commercial.finance.show', $order), false);

        $commercial = $exhibitor->commercial;
        $this->actingAs($commercial)
            ->get(route('commercial.finance.index', ['exhibitor_id' => $exhibitor->id, 'search' => 'FAC-COMMERCIAL-2027-009']))
            ->assertOk()
            ->assertSee($order->order_number);

        [$quoteOwner, $quoteExhibitor] = $this->exhibitorAccount();
        $commercial->exhibitors()->save($quoteExhibitor);
        $quoteOrder = app(OrderService::class)->requestForSlot($quoteOwner, $this->confirmedSlot($quoteExhibitor), 'RC-ATLAS-001', 'quote');
        $quoteOrder->quote->documents()->create([
            'version' => 1,
            'storage_path' => 'quotes/private/DEVIS-ATLAS-2027-014.pdf',
            'original_name' => 'DEVIS-ATLAS-2027-014.pdf',
            'sha256' => str_repeat('a', 64),
            'uploaded_by' => $owner->id,
            'sent_at' => now(),
        ]);
        $this->actingAs($commercial)
            ->get(route('commercial.finance.index', ['search' => 'DEVIS-ATLAS-2027-014']))
            ->assertOk()
            ->assertSee($quoteOrder->order_number);

        $this->actingAs($commercial)
            ->get(route('commercial.finance.show', $order))
            ->assertOk()
            ->assertSee('Informations de l’Exposant')
            ->assertSee('État financier')
            ->assertSee('FAC-COMMERCIAL-2027-009')
            ->assertSee('lecture seule')
            ->assertDontSee('Télécharger le PDF officiel');

        [, $otherExhibitor] = $this->exhibitorAccount();
        $this->actingAs($otherExhibitor->commercial)
            ->get(route('commercial.finance.show', $order))
            ->assertNotFound();

        $this->actingAs($commercial)
            ->get(route('commercial.finance.index', ['exhibitor_id' => $otherExhibitor->id]))
            ->assertSessionHasErrors('exhibitor_id');
    }

    public function test_payment_declaration_migration_resumes_existing_tables_and_adds_only_missing_index(): void
    {
        $indexName = 'pde_decl_created_idx';
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('payment_declarations'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('payment_declaration_events'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasIndex(
            'payment_declaration_events',
            ['payment_declaration_id', 'created_at'],
        ));

        \Illuminate\Support\Facades\Schema::table('payment_declaration_events', function (\Illuminate\Database\Schema\Blueprint $table) use ($indexName): void {
            $table->dropIndex($indexName);
        });

        $migration = require database_path('migrations/2026_12_28_090000_create_payment_declarations_table.php');
        $migration->up();

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasIndex(
            'payment_declaration_events',
            ['payment_declaration_id', 'created_at'],
        ));
        $this->assertSame(0, PaymentDeclaration::query()->count());
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('payment_declaration_events')->count());
    }

    public function test_finance_invoice_list_uses_real_equipment_image_filters_and_official_amounts(): void
    {
        Storage::fake('public');
        [$owner, $exhibitor] = $this->exhibitorAccount();
        $exhibitor->update(['logo' => 'logos/atlas-finance.png']);
        Storage::disk('public')->put('logos/atlas-finance.png', 'logo');
        $request = $this->approvedEquipmentRequest($exhibitor);
        $requestItem = $request->items()->firstOrFail();
        $requestItem->update(['equipment_name' => 'Vitrine de comptoir']);
        $requestItem->equipment()->update(['image_path' => 'equipment/vitrine-finance.jpg']);
        Storage::disk('public')->put('equipment/vitrine-finance.jpg', 'image');
        $order = app(OrderService::class)->requestForEquipment($owner, $request, 'RC-ATLAS-001', 'invoice');
        $order->invoice->update(['invoice_number' => 'FAC-FINANCE-2027-011']);
        [$secondOwner, $secondExhibitor] = $this->exhibitorAccount();
        $slotOrder = app(OrderService::class)->requestForSlot($secondOwner, $this->confirmedSlot($secondExhibitor), 'RC-ATLAS-002', 'invoice');
        $finance = User::factory()->create(['role' => 'finance']);

        $this->actingAs($finance)
            ->get(route('finance.invoices.index', [
                'status' => 'requested',
                'period' => '30d',
                'search' => 'FAC-FINANCE-2027-011',
            ]))
            ->assertOk()
            ->assertSee('À examiner')
            ->assertSee('Vitrine de comptoir')
            ->assertSee(Storage::disk('public')->url('logos/atlas-finance.png'), false)
            ->assertSee('Logo de Froid Atlas')
            ->assertSee(Storage::disk('public')->url('equipment/vitrine-finance.jpg'), false)
            ->assertSee('À déterminer')
            ->assertSee(route('finance.invoices.show', $order->invoice), false);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.invoices.index'))
            ->assertOk()
            ->assertSee('Logo de Froid Atlas')
            ->assertSee(Storage::disk('public')->url('logos/atlas-finance.png'), false)
            ->assertSee($exhibitor->commercial->name)
            ->assertSee('Image de Vitrine de comptoir')
            ->assertSee(Storage::disk('public')->url('equipment/vitrine-finance.jpg'), false);

        $this->actingAs($finance)
            ->get(route('finance.invoices.index'))
            ->assertOk()
            ->assertSee($slotOrder->order_number)
            ->assertSee('FR')
            ->assertSee('aria-label="Image de prestation indisponible"', false);

        $order->invoice->update(['status' => 'issued', 'amount_ttc' => '360.00', 'currency' => 'MAD']);
        $this->actingAs($finance)
            ->get(route('finance.invoices.index', ['status' => 'issued', 'period' => '30d']))
            ->assertOk()
            ->assertSee('360,00 MAD')
            ->assertSee('À payer')
            ->assertSee('TTC');
    }

    private function issuedInvoice(User $owner, Exhibitor $exhibitor, User $finance, string $number): Invoice
    {
        $order = app(OrderService::class)->requestForSlot($owner, $this->confirmedSlot($exhibitor), 'RC-ATLAS-001', 'invoice');
        $invoice = $order->invoice;
        $service = app(InvoiceService::class);
        $service->upload($invoice, $finance, UploadedFile::fake()->create('facture.pdf', 20, 'application/pdf'));
        $service->approve($invoice, $finance, [
            'amount_ht' => '100.00', 'tax_rate' => '20.00', 'tax_amount' => '20.00', 'amount_ttc' => '120.00', 'currency' => 'EUR',
        ]);
        $service->send($invoice, $finance, $number);

        return $invoice->fresh(['order']);
    }

    public function test_exhibitor_declares_transfer_for_issued_invoice_without_creating_payment_and_notifies_finance(): void
    {
        Storage::fake('local');
        [$owner, $exhibitor] = $this->exhibitorAccount();
        $finance = User::factory()->create(['role' => 'finance']);
        $inactiveFinance = User::factory()->create(['role' => 'finance', 'is_active' => false]);
        $invoice = $this->issuedInvoice($owner, $exhibitor, $finance, 'FAC-VIR-001');
        $proof = UploadedFile::fake()->create('preuve.pdf', 24, 'application/pdf');

        $response = $this->actingAs($owner)->post(route('exhibitor.payment-declarations.store', $invoice), [
            'transfer_date' => now()->toDateString(),
            'bank_reference' => 'VIR-ATLAS-001',
            'proof' => $proof,
            'confirmation' => '1',
        ]);

        $response->assertRedirect(route('exhibitor.orders.show', $invoice->order_id));
        $declaration = PaymentDeclaration::query()->firstOrFail();
        $this->assertSame('pending', $declaration->status->value);
        $this->assertSame('120.00', $invoice->fresh()->amount_ttc);
        $this->assertDatabaseCount('payments', 0);
        $this->actingAs($owner)->post(route('exhibitor.payment-declarations.store', $invoice), [
            'transfer_date' => now()->toDateString(), 'confirmation' => '1',
        ])->assertStatus(409);
        $this->assertDatabaseCount('payment_declarations', 1);
        Storage::disk('local')->assertExists($declaration->proof_path);
        $this->assertSame(0, $inactiveFinance->notifications()->where('data->type', 'payment_declaration_submitted')->count());
        $this->assertDatabaseCount('finance_mail_outbox', 1);
        $this->actingAs($finance)->get(route('finance.payment-declarations.proof', $declaration))->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('finance.payment-declarations.proof', $declaration))->assertForbidden();
        $this->assertSame(1, $finance->notifications()->where('data->type', 'payment_declaration_submitted')->count());
        $financeNotification = $finance->notifications()->where('data->type', 'payment_declaration_submitted')->firstOrFail();
        $this->actingAs($finance)->post(route('finance.notifications.open', $financeNotification->id))
            ->assertRedirect(route('finance.payment-declarations.show', $declaration));
        $this->actingAs($owner)->get(route('exhibitor.orders.show', $invoice->order_id))
            ->assertOk()->assertSee('Virement déclaré — En attente de vérification')->assertSee('120,00 EUR');
    }

    public function test_declaration_rejects_foreign_exhibitor_unissued_invoice_quote_and_paid_invoice(): void
    {
        Storage::fake('local');
        [$owner, $exhibitor] = $this->exhibitorAccount();
        [$otherOwner] = $this->exhibitorAccount();
        $finance = User::factory()->create(['role' => 'finance']);
        $invoice = $this->issuedInvoice($owner, $exhibitor, $finance, 'FAC-VIR-002');
        $payload = ['transfer_date' => now()->toDateString(), 'confirmation' => '1'];

        $this->actingAs($otherOwner)->post(route('exhibitor.payment-declarations.store', $invoice), $payload)->assertForbidden();
        $this->actingAs($finance)->post(route('exhibitor.payment-declarations.store', $invoice), $payload)->assertForbidden();

        $space = Space::query()->where('type', 'conference')->firstOrFail();
        $unissuedSlot = Slot::query()->create([
            'space_id' => $space->id, 'code' => 'C3-DECL-NOT-SENT', 'date' => '2027-02-04',
            'start_time' => '12:00:00', 'end_time' => '13:00:00', 'price_excl_tax' => '1500.00',
            'status' => 'reserved', 'exhibitor_id' => $exhibitor->id, 'title' => 'Présentation',
        ]);
        $requestOrder = app(OrderService::class)->requestForSlot($owner, $unissuedSlot, 'RC-ATLAS-001', 'invoice');
        $this->actingAs($owner)->post(route('exhibitor.payment-declarations.store', $requestOrder->invoice), $payload)->assertStatus(409);

        $this->actingAs($owner)->post('/exposant/devis/999/declaration-virement', $payload)->assertNotFound();

        app(InvoiceService::class)->confirmPayment($invoice, $finance, null);
        $this->actingAs($owner)->post(route('exhibitor.payment-declarations.store', $invoice), $payload)->assertStatus(409);
        $this->assertDatabaseCount('payment_declarations', 0);
    }

    public function test_declaration_validates_date_confirmation_and_proof_type_and_accepts_private_image(): void
    {
        Storage::fake('local');
        [$owner, $exhibitor] = $this->exhibitorAccount();
        $finance = User::factory()->create(['role' => 'finance']);
        $invoice = $this->issuedInvoice($owner, $exhibitor, $finance, 'FAC-VIR-003');
        $url = route('exhibitor.payment-declarations.store', $invoice);

        $this->actingAs($owner)->post($url, ['transfer_date' => now()->addDay()->toDateString(), 'confirmation' => '1'])->assertSessionHasErrors('transfer_date');
        $this->actingAs($owner)->post($url, ['transfer_date' => now()->toDateString()])->assertSessionHasErrors('confirmation');
        $this->actingAs($owner)->post($url, ['transfer_date' => now()->toDateString(), 'confirmation' => '1', 'proof' => UploadedFile::fake()->create('preuve.txt', 10, 'text/plain')])->assertSessionHasErrors('proof');

        $this->actingAs($owner)->post($url, ['transfer_date' => now()->toDateString(), 'confirmation' => '1', 'proof' => UploadedFile::fake()->image('preuve.png')])->assertRedirect();
        $declaration = PaymentDeclaration::query()->firstOrFail();
        Storage::disk('local')->assertExists($declaration->proof_path);
        $this->actingAs($owner)->get(route('exhibitor.payment-declarations.proof', $declaration))->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'commercial']))->get(route('exhibitor.payment-declarations.proof', $declaration))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('exhibitor.payment-declarations.proof', $declaration))->assertForbidden();
    }

    public function test_finance_can_report_not_found_and_exhibitor_can_resubmit_without_losing_history(): void
    {
        Storage::fake('local');
        [$owner, $exhibitor] = $this->exhibitorAccount();
        $finance = User::factory()->create(['role' => 'finance']);
        $invoice = $this->issuedInvoice($owner, $exhibitor, $finance, 'FAC-VIR-004');
        $this->actingAs($owner)->post(route('exhibitor.payment-declarations.store', $invoice), ['transfer_date' => now()->toDateString(), 'confirmation' => '1'])->assertRedirect();
        $first = PaymentDeclaration::query()->firstOrFail();

        $this->actingAs($finance)->post(route('finance.payment-declarations.not-found', $first), [])->assertSessionHasErrors('finance_comment');
        $this->actingAs($finance)->post(route('finance.payment-declarations.not-found', $first), ['finance_comment' => ''])->assertSessionHasErrors('finance_comment');
        $this->actingAs($finance)->post(route('finance.payment-declarations.not-found', $first), ['finance_comment' => 'Référence non retrouvée sur le relevé.'])->assertRedirect();
        $this->assertSame('not_found', $first->fresh()->status->value);
        $this->assertSame('issued', $invoice->fresh()->status->value);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(1, $owner->notifications()->where('data->type', 'payment_declaration_not_found')->count());

        $notification = $owner->notifications()->where('data->type', 'payment_declaration_not_found')->firstOrFail();
        $this->actingAs($owner)->post(route('exhibitor.notifications.open', $notification->id))
            ->assertRedirect(route('exhibitor.orders.show', $invoice->order_id));
        $this->assertNotNull($notification->fresh()->read_at);
        $this->actingAs($owner)->post(route('exhibitor.payment-declarations.store', $invoice), [
            'transfer_date' => now()->subDay()->toDateString(), 'bank_reference' => 'VIR-CORRIGE-004', 'confirmation' => '1',
        ])->assertRedirect();
        $this->assertDatabaseCount('payment_declarations', 2);
        $this->assertSame('not_found', $first->fresh()->status->value);
        $this->assertDatabaseHas('payment_declaration_events', ['payment_declaration_id' => $first->id, 'event' => 'not_found']);
        $this->assertDatabaseHas('payment_declaration_events', ['event' => 'resubmitted']);
    }

    public function test_finance_confirmation_marks_declaration_confirmed_and_creates_one_full_payment(): void
    {
        Storage::fake('local');
        [$owner, $exhibitor] = $this->exhibitorAccount();
        $finance = User::factory()->create(['role' => 'finance']);
        $invoice = $this->issuedInvoice($owner, $exhibitor, $finance, 'FAC-VIR-005');
        $this->actingAs($owner)->post(route('exhibitor.payment-declarations.store', $invoice), [
            'transfer_date' => now()->toDateString(), 'bank_reference' => 'VIR-005', 'confirmation' => '1',
        ])->assertRedirect();
        $declaration = PaymentDeclaration::query()->firstOrFail();

        $this->actingAs($finance)->get(route('finance.payment-declarations.index', ['status' => 'pending']))
            ->assertOk()->assertSee($invoice->invoice_number)->assertSee('Paiements à vérifier');
        $this->actingAs($finance)->get(route('finance.payment-declarations.show', $declaration))->assertOk()->assertSee('120,00 EUR');
        $this->actingAs($finance)->post(route('finance.payment-declarations.confirm', $declaration), [])->assertSessionHasErrors('confirmation');
        $this->actingAs($finance)->post(route('finance.payment-declarations.confirm', $declaration), ['confirmation' => '1'])->assertRedirect();
        $this->assertSame('confirmed', $declaration->fresh()->status->value);
        $this->assertDatabaseHas('payments', ['order_id' => $invoice->order_id, 'status' => 'paid', 'amount' => '120.00', 'currency' => 'EUR', 'provider_reference' => 'VIR-005']);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(1, $owner->notifications()->where('data->type', 'invoice_payment_confirmed')->count());
        $this->actingAs($finance)->post(route('finance.payment-declarations.confirm', $declaration), ['confirmation' => '1'])->assertStatus(409);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_existing_manual_finance_confirmation_synchronizes_pending_declaration(): void
    {
        Storage::fake('local');
        [$owner, $exhibitor] = $this->exhibitorAccount();
        $finance = User::factory()->create(['role' => 'finance']);
        $invoice = $this->issuedInvoice($owner, $exhibitor, $finance, 'FAC-VIR-006');
        $this->actingAs($owner)->post(route('exhibitor.payment-declarations.store', $invoice), ['transfer_date' => now()->toDateString(), 'confirmation' => '1'])->assertRedirect();
        $declaration = PaymentDeclaration::query()->firstOrFail();

        $this->actingAs($finance)->post(route('finance.invoices.payment.confirm', $invoice), ['confirmation' => '1'])->assertRedirect();
        $this->assertSame('confirmed', $declaration->fresh()->status->value);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payment_declaration_events', ['payment_declaration_id' => $declaration->id, 'event' => 'confirmed']);
    }

    public function test_commercial_sees_only_portfolio_declaration_status_and_cannot_access_proof_or_finance_actions(): void
    {
        Storage::fake('local');
        [$owner, $exhibitor] = $this->exhibitorAccount();
        [$otherOwner, $otherExhibitor] = $this->exhibitorAccount();
        $finance = User::factory()->create(['role' => 'finance']);
        $invoice = $this->issuedInvoice($owner, $exhibitor, $finance, 'FAC-VIR-007');
        $otherInvoice = $this->issuedInvoice($otherOwner, $otherExhibitor, $finance, 'FAC-VIR-008');
        $proof = UploadedFile::fake()->create('proof.pdf', 10, 'application/pdf');
        $this->actingAs($owner)->post(route('exhibitor.payment-declarations.store', $invoice), ['transfer_date' => now()->toDateString(), 'confirmation' => '1', 'proof' => $proof])->assertRedirect();
        $declaration = PaymentDeclaration::query()->firstOrFail();

        $this->actingAs($exhibitor->commercial)->get(route('commercial.finance.index'))
            ->assertOk()->assertSee('Virement déclaré · en vérification')->assertDontSee($otherInvoice->invoice_number);
        $this->actingAs($exhibitor->commercial)->get(route('commercial.finance.show', $invoice->order_id))
            ->assertOk()->assertSee('Virement déclaré — en vérification Finance')->assertDontSee('Télécharger le justificatif');
        $this->actingAs($exhibitor->commercial)->get(route('finance.payment-declarations.proof', $declaration))->assertForbidden();
        $this->actingAs($exhibitor->commercial)->post(route('finance.payment-declarations.confirm', $declaration), ['confirmation' => '1'])->assertForbidden();
        $this->actingAs($otherExhibitor->commercial)->get(route('commercial.finance.show', $invoice->order_id))->assertNotFound();
    }
}

