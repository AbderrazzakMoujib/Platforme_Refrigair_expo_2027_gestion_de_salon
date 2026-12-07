<?php

namespace App\Http\Controllers\Exposant;

use App\Enums\ProgrammeEspace;
use App\Enums\ProgrammeSessionStatut;
use App\Enums\ProgrammeType;
use App\Enums\SlotStatus;
use App\Enums\SpaceType;
use App\Http\Controllers\Controller;
use App\Models\ProgrammeDocument;
use App\Models\Slot;
use App\Models\Space;
use App\Support\ExhibitorPricing;
use App\Services\ProgrammeService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exposant : tableau de bord du programme, en lecture seule.
 *
 * - Salle de conférence et Lounge : lus en direct dans le planning (statuts toujours à jour).
 * - Programme scientifique (panels, cérémonies, pauses) : document publié par le Responsable.
 */
class ProgrammeController extends Controller
{
    public function index(Request $request): View
    {
        $exhibitor = $request->user()->exhibitorProfile()->firstOrFail();
        $spaces = Space::query()->get()->keyBy(fn (Space $space) => $space->type->value);
        $prices = [
            'conference' => isset($spaces['conference']) ? ExhibitorPricing::conferenceForDisplay($exhibitor, $spaces['conference']) : null,
            'lounge' => isset($spaces['lounge']) ? ExhibitorPricing::conferenceForDisplay($exhibitor, $spaces['lounge']) : null,
        ];

        $documents = ProgrammeDocument::query()
            ->publie()
            ->with('sessions')
            ->get()
            ->keyBy(fn (ProgrammeDocument $document) => $document->type->value);

        $slots = Slot::query()
            ->select(['id', 'space_id', 'code', 'date', 'start_time', 'end_time', 'status', 'exhibitor_id', 'exhibitor_name', 'title'])
            ->with(['space:id,type', 'exhibitor:id,company_name'])
            ->ordered()
            ->get();

        // Thèmes du PDF publié, par code de créneau (complète un créneau vendu sans titre).
        $pdfThemes = $documents->get(ProgrammeType::ConferencesLounge->value)?->sessions
            ->filter(fn ($session) => $session->code && $session->theme)
            ->mapWithKeys(fn ($session) => [$session->code => $session->theme]) ?? collect();

        $rows = $slots->map(fn (Slot $slot) => $this->slotRow($slot, (int) $exhibitor->id, $pdfThemes));

        // Panels, cérémonies et pauses des documents publiés.
        $scientific = $documents
            ->flatMap(fn (ProgrammeDocument $document) => $document->sessions)
            ->reject(fn ($session) => $session->espace->isExhibitorSlot())
            ->sortBy(fn ($session) => $session->jour->toDateString().' '.($session->heure_debut ?? '99').' '.str_pad((string) $session->ordre, 5, '0', STR_PAD_LEFT))
            ->values();

        $companyName = mb_strtolower(trim((string) $exhibitor->company_name));

        $days = $rows->pluck('day')
            ->merge($scientific->map(fn ($session) => $session->jour->toDateString()))
            ->unique()
            ->sort()
            ->values();

        $conference = $rows->where('space', SpaceType::Conference->value)->values();
        $lounge = $rows->where('space', SpaceType::Lounge->value)->values();

        // Tableau « Salle de conférence » comme dans le PDF : créneaux du planning en direct,
        // avec les pauses et cérémonies du document « Conférences & Lounge » intercalées par horaire.
        $conferenceInterludes = $documents->get(ProgrammeType::ConferencesLounge->value)?->sessions
            ->filter(fn ($session) => $session->espace->isInterlude())
            ->map(fn ($session) => [
                'interlude' => true,
                'day' => $session->jour->toDateString(),
                'start' => substr((string) $session->heure_debut, 0, 5),
                'horaire' => $session->horaire,
                'intitule' => $session->intitule ?? $session->espace->label(),
            ]) ?? collect();

        $conferenceDays = $conference
            ->map(fn (array $row) => $row + ['interlude' => false, 'start' => substr(str_replace('h', ':', $row['horaire']), 0, 5)])
            ->merge($conferenceInterludes->filter(fn (array $row) => $conference->contains('day', $row['day'])))
            ->sortBy(fn (array $row) => $row['day'].' '.$row['start'])
            ->groupBy('day')
            ->sortKeys();

        return view('exhibitor.programme.index', [
            'user' => $request->user(),
            'exhibitor' => $exhibitor,
            'documents' => $documents,
            'prices' => $prices,
            'days' => $days,
            'conference' => $conference,
            'conferenceDays' => $conferenceDays,
            'lounge' => $lounge,
            'loungeDays' => $lounge->groupBy('day')->sortKeys(),
            'scientific' => $scientific,
            'scientificDays' => $documents->get(ProgrammeType::Scientifique->value)?->sessions->groupBy(fn ($session) => $session->jour->toDateString())->sortKeys() ?? collect(),
            'mySlots' => $rows->where('mine', true)->values(),
            'myScientific' => $companyName === ''
                ? collect()
                : $scientific->filter(fn ($session) => str_contains(mb_strtolower((string) $session->intitule), $companyName))->values(),
            'counters' => [
                'conference_free' => $conference->where('statut', ProgrammeSessionStatut::Disponible)->count(),
                'conference_taken' => $conference->where('statut', '!==', ProgrammeSessionStatut::Disponible)->count(),
                'lounge_free' => $lounge->where('statut', ProgrammeSessionStatut::Disponible)->count(),
                'lounge_taken' => $lounge->where('statut', '!==', ProgrammeSessionStatut::Disponible)->count(),
                'panels' => $scientific->where('espace', ProgrammeEspace::Panel)->count(),
            ],
        ]);
    }

    public function download(ProgrammeDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        abort_unless($document->fichier_pdf && Storage::disk(ProgrammeService::DISK)->exists($document->fichier_pdf), 404);

        return Storage::disk(ProgrammeService::DISK)->download($document->fichier_pdf, $document->downloadName());
    }

    /**
     * Ligne de timeline d'un créneau du planning.
     * Le nom et le sujet d'un autre exposant ne sont affichés que pour un créneau confirmé
     * (réservé ou payé), comme dans le programme public ; jamais pour une option.
     */
    private function slotRow(Slot $slot, int $exhibitorId, Collection $pdfThemes): array
    {
        $mine = (int) $slot->exhibitor_id === $exhibitorId;
        $public = $mine || $slot->status->isSold();

        return [
            'id' => $slot->id,
            'code' => $slot->code,
            'space' => $slot->space->type->value,
            'day' => $slot->date->toDateString(),
            'horaire' => str_replace(':', 'h', $slot->start_label).' – '.str_replace(':', 'h', $slot->end_label),
            'statut' => ProgrammeSessionStatut::fromSlotStatus($slot->status),
            'intitule' => $public ? $slot->holder_name : null,
            'theme' => $public ? ($slot->title ?: ($pdfThemes[$slot->code] ?? null)) : null,
            'mine' => $mine,
            'available' => $slot->status === SlotStatus::Available,
        ];
    }
}
