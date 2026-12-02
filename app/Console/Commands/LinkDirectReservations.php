<?php

namespace App\Console\Commands;

use App\Enums\SlotRequestStatus;
use App\Enums\SlotStatus;
use App\Models\Slot;
use App\Services\SlotService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Reprise des données : les réservations confirmées d'exposants inscrits,
 * créées avant le nouveau circuit, reçoivent leur demande acceptée
 * (support vérifié par le Responsable, messagerie, « Réservations confirmées »).
 */
class LinkDirectReservations extends Command
{
    protected $signature = 'slots:link-reservations {--dry-run : Afficher les créneaux concernés sans rien modifier}';

    protected $description = 'Crée la demande acceptée des réservations d’exposants qui n’en ont pas encore';

    public function handle(SlotService $service): int
    {
        $slots = Slot::query()
            ->with(['space:id,type', 'exhibitor:id,company_name'])
            ->whereNotNull('exhibitor_id')
            ->whereIn('status', [SlotStatus::Reserved->value, SlotStatus::Paid->value])
            ->whereDoesntHave('assignedRequests', fn ($query) => $query->where('status', SlotRequestStatus::Accepted->value))
            ->ordered()
            ->get();

        if ($slots->isEmpty()) {
            $this->info('Aucune réservation à rattacher.');

            return self::SUCCESS;
        }

        $this->table(
            ['Créneau', 'Exposant', 'Statut'],
            $slots->map(fn (Slot $slot) => [$slot->code, $slot->exhibitor?->company_name, $slot->status->label()])->all()
        );

        if ($this->option('dry-run')) {
            $this->comment("{$slots->count()} réservation(s) seraient rattachées (aucune modification).");

            return self::SUCCESS;
        }

        DB::transaction(function () use ($slots, $service): void {
            foreach ($slots as $slot) {
                $service->createAcceptedRequestFor($slot, null, 'Reprise : réservation existante rattachée au suivi.');
            }
        });

        $this->info("{$slots->count()} réservation(s) rattachée(s) au suivi Conférences & Lounge.");

        return self::SUCCESS;
    }
}
