<?php

namespace Tests\Feature;

use App\Enums\QuoteStatus;
use App\Models\Exhibitor;
use App\Models\QuoteEvent;
use App\Models\Slot;
use App\Models\Space;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinanceDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_real_quote_statuses_months_events_and_existing_finance_routes(): void
    {
        $finance = User::factory()->create(['name' => 'Nadia Finance', 'role' => 'finance']);
        $requested = $this->createConferenceQuote('Atlas Froid');
        $inPreparation = $this->createConferenceQuote('Nord Climatisation');
        $inPreparation->quote->update(['status' => QuoteStatus::Approved]);
        $inPreparation->quote->events()->create([
            'event' => 'approved',
            'actor_id' => $finance->id,
            'reason' => 'Dossier vérifié',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($finance)->get(route('finance.dashboard'));

        $response->assertOk()
            ->assertSee('Bonjour, Nadia')
            ->assertSee('Total des demandes')
            ->assertSee('En attente d’examen')
            ->assertSee('Devis en préparation')
            ->assertSee('Devis envoyés')
            ->assertSee($requested->order_number)
            ->assertSee($inPreparation->order_number)
            ->assertSee('Atlas Froid')
            ->assertSee('Nord Climatisation')
            ->assertSee('Conférences &amp; Lounge', false)
            ->assertSee('Demande prise en charge')
            ->assertSee('Dossier vérifié')
            ->assertSee(route('finance.quotes.index'))
            ->assertSee(route('finance.notifications.index'));

        $response->assertViewHas('total', 2)
            ->assertViewHas('pending', 1)
            ->assertViewHas('approved', 1)
            ->assertViewHas('issued', 0)
            ->assertViewHas('monthlyQuotes', fn ($months): bool => $months->count() === 6 && $months->sum('count') === 2)
            ->assertViewHas('recentEvents', fn ($events): bool => $events->contains(fn (array $event): bool => $event['event'] === 'requested')
                && $events->contains(fn (array $event): bool => $event['event'] === 'approved'));
    }

    public function test_dashboard_timeline_combines_quote_and_invoice_events_in_date_order_without_losing_actors(): void
    {
        $finance = User::factory()->create(['name' => 'Nadia Finance', 'role' => 'finance']);
        $order = $this->createConferenceQuote('Invoice Timeline Ltd');
        $quote = $order->quote;
        $quote->update([
            'status' => QuoteStatus::Accepted,
            'amount_ht' => '100.00',
            'tax_rate' => '20.00',
            'tax_amount' => '20.00',
            'amount_ttc' => '120.00',
        ]);
        $invoice = app(OrderService::class)->requestInvoiceFromAcceptedQuote($quote, $order->exhibitor->user);
        $issuedAt = now()->subMinute();
        $paymentAt = now();
        $invoice->events()->create([
            'actor_id' => $finance->id,
            'event' => 'invoice_issued',
            'created_at' => $issuedAt,
        ]);
        $invoice->events()->create([
            'actor_id' => $finance->id,
            'event' => 'payment_confirmed',
            'created_at' => $paymentAt,
        ]);

        $this->actingAs($finance)->get(route('finance.dashboard'))
            ->assertOk()
            ->assertSee('Facture envoyée à l’exposant')
            ->assertSee('Paiement confirmé')
            ->assertSee('Invoice Timeline Ltd')
            ->assertSee('Nadia Finance')
            ->assertSee($order->order_number)
            ->assertViewHas('recentEvents', function ($events) use ($paymentAt, $issuedAt): bool {
                $payment = $events->firstWhere('event', 'payment_confirmed');
                $issued = $events->firstWhere('event', 'invoice_issued');

                return $payment !== null && $issued !== null
                    && $payment['created_at']->getTimestamp() === $paymentAt->getTimestamp()
                    && $issued['created_at']->getTimestamp() === $issuedAt->getTimestamp()
                    && $events->search($payment) < $events->search($issued);
            });
    }

    public function test_dashboard_shows_real_empty_states_without_invented_counts(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);

        $this->actingAs($finance)->get(route('finance.dashboard'))
            ->assertOk()
            ->assertSee('Aucune demande à analyser')
            ->assertSee('Aucune demande de devis pour le moment')
            ->assertSee('Aucune activité enregistrée')
            ->assertViewHas('total', 0)
            ->assertViewHas('statusBreakdown', fn ($statuses): bool => $statuses->sum('count') === 0)
            ->assertViewHas('monthlyQuotes', fn ($months): bool => $months->count() === 6 && $months->sum('count') === 0);
    }

    public function test_shared_finance_topbar_shows_real_unread_count_and_profile_actions_on_every_page(): void
    {
        $finance = User::factory()->create(['name' => 'Nadia Finance', 'role' => 'finance']);
        $unreadId = (string) Str::uuid();
        $readId = (string) Str::uuid();

        foreach ([[$unreadId, null], [$readId, now()]] as [$id, $readAt]) {
            DB::table('notifications')->insert([
                'id' => $id,
                'type' => 'App\\Notifications\\QuoteWorkflowNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $finance->id,
                'data' => json_encode(['title' => 'Test Finance']),
                'read_at' => $readAt,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $dashboard = $this->actingAs($finance)->get(route('finance.dashboard'))
            ->assertOk()
            ->assertSee('Espace Finance')
            ->assertSee('Refrigair Expo 2027')
            ->assertSee('Notifications, 1 non lues')
            ->assertSee('NF')
            ->assertSee('Nadia Finance')
            ->assertSee('Département Finance')
            ->assertSee(route('finance.profile'))
            ->assertSee(route('finance.notifications.index'))
            ->assertSee(route('logout'))
            ->assertSee('name="_token"', false)
            ->assertSee('menu.contains(event.target)', false)
            ->assertSee("event.key === 'Escape'", false);

        $this->get(route('finance.profile'))->assertOk()->assertSee('Notifications, 1 non lues');
        $this->get(route('finance.notifications.index'))->assertOk()->assertSee('Notifications, 1 non lues');
        $order = $this->createConferenceQuote('Navbar Test');
        $this->get(route('finance.quotes.index'))->assertOk()->assertSee('Notifications, 2 non lues');
        $this->get(route('finance.quotes.show', $order->quote))->assertOk()->assertSee('Notifications, 2 non lues');
        $this->post(route('finance.notifications.open', $unreadId))->assertRedirect(route('finance.notifications.index'));
        $this->get(route('finance.dashboard'))->assertOk()->assertSee('Notifications, 1 non lues');
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    private function createConferenceQuote(string $companyName): \App\Models\Order
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $user = User::factory()->create(['role' => 'exposant']);
        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => $companyName,
            'contact_name' => 'Contact '.$companyName,
            'email' => str($companyName)->slug().'@example.test',
            'rc_number' => 'RC-'.str($companyName)->upper()->replace(' ', '-'),
        ]);
        $exhibitor->user()->associate($user)->save();

        $space = Space::query()->firstOrCreate(
            ['type' => 'conference'],
            ['name' => 'Salle de conférence', 'capacity' => 1, 'price_excl_tax' => '1500.00'],
        );
        $startHour = 8 + (int) $exhibitor->id;
        $slot = Slot::query()->create([
            'space_id' => $space->id,
            'code' => 'FD-'.str_pad((string) $exhibitor->id, 4, '0', STR_PAD_LEFT),
            'date' => '2027-02-03',
            'start_time' => sprintf('%02d:00:00', $startHour),
            'end_time' => sprintf('%02d:00:00', $startHour + 1),
            'price_excl_tax' => '1500.00',
            'status' => 'reserved',
            'exhibitor_id' => $exhibitor->id,
            'title' => 'Présentation',
        ]);

        return app(OrderService::class)->requestForSlot($user, $slot, 'RC-'.str($companyName)->upper()->replace(' ', '-'));
    }
}
