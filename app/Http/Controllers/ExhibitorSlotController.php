<?php

namespace App\Http\Controllers;

use App\Enums\SlotRequestStatus;
use App\Enums\SpaceType;
use App\Http\Requests\Slots\SubmitSlotRequestForm;
use App\Http\Requests\Slots\UploadSlotSupportForm;
use App\Models\Slot;
use App\Models\SlotRequest;
use App\Rules\MaxLines;
use App\Services\ConferenceManagerNotificationService;
use App\Services\SlotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Espace exposant : demandes de créneaux, créneaux confirmés et supports. */
class ExhibitorSlotController extends Controller
{
    public function index(Request $request): View
    {
        $exhibitor = $request->user()->exhibitorProfile()->firstOrFail();

        // Planning public : seulement les colonnes utiles. Le titulaire, le titre
        // et les contacts des autres créneaux ne sont jamais chargés.
        $allSlots = Slot::query()
            ->select(['id', 'space_id', 'code', 'date', 'start_time', 'end_time', 'status'])
            ->with('space:id,type')
            ->ordered()
            ->get();

        $available = $allSlots
            ->filter(fn (Slot $slot) => ! $slot->status->isTaken())
            ->groupBy(fn (Slot $slot) => $slot->space->type->value);

        $myRequests = $exhibitor->slotRequests()
            ->with([
                'firstChoice:id,code,date,start_time,end_time',
                'secondChoice:id,code,date,start_time,end_time',
                'assignedSlot:id,space_id,exhibitor_id,code,date,start_time,end_time,status,support_path,support_original_name,support_uploaded_at',
                'assignedSlot.space:id,type,name',
            ])
            ->latest()
            ->latest('id')
            ->get();

        $confirmedRequests = $myRequests
            ->filter(fn ($item) =>
                $item->status === SlotRequestStatus::Accepted
                && $item->assignedSlot?->status?->isSold()
                && (int) $item->assignedSlot?->exhibitor_id === (int) $exhibitor->id
            )
            ->values();

        $selectedId = (int) $request->query('conference', 0);
        $selectedConference = $confirmedRequests->firstWhere('id', $selectedId)
            ?? $confirmedRequests->first();

        // Lire uniquement la conversation sélectionnée et affichée.
        if ($selectedConference) {
            $selectedConference->conferenceMessages()
                ->where('sender_id', '!=', $request->user()->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            $selectedConference->load('conferenceMessages.sender:id,name,role,profile_photo');
        }

        $mySlots = $exhibitor->slots()->with('space:id,type')->ordered()->get();

        // Créneaux attribués directement par l'organisation (Responsable / commercial),
        // sans demande acceptée : ils doivent aussi apparaître dans « Mes réservations ».
        $requestSlotIds = $myRequests
            ->where('status', SlotRequestStatus::Accepted)
            ->pluck('assigned_slot_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        $directSlots = $mySlots
            ->filter(fn (Slot $slot) => $slot->status->isTaken() && ! in_array((int) $slot->id, $requestSlotIds, true))
            ->values();

        // Planning visuel : type d'espace → jour → créneaux.
        $planning = collect(SpaceType::cases())->mapWithKeys(fn (SpaceType $type) => [
            $type->value => $allSlots
                ->filter(fn (Slot $slot) => $slot->space->type === $type)
                ->groupBy(fn (Slot $slot) => $slot->date->toDateString()),
        ]);

        return view('exhibitor.slots.index', [
            'user' => $request->user(),
            'exhibitor' => $exhibitor,
            'mySlots' => $mySlots,
            'directSlots' => $directSlots,
            'myRequests' => $myRequests,
            'confirmedRequests' => $confirmedRequests,
            'selectedConference' => $selectedConference,
            'availableSlots' => $available,
            'planning' => $planning,
            'requestedSlotIds' => $myRequests
                ->where('status', SlotRequestStatus::Pending)
                ->flatMap(fn ($slotRequest) => $slotRequest->choiceIds())
                ->unique()
                ->values()
                ->all(),
            'spaceTypes' => SpaceType::cases(),
        ]);
    }

    public function store(SubmitSlotRequestForm $request): RedirectResponse
    {
        $slotRequest = DB::transaction(function () use ($request): SlotRequest {
            $exhibitor = $request->user()->exhibitorProfile()->lockForUpdate()->firstOrFail();
            return $exhibitor->slotRequests()->create(
                $request->validated() + ['status' => SlotRequestStatus::Pending]
            );
        });

        app(ConferenceManagerNotificationService::class)->newRequest($slotRequest);

        return redirect()
            ->route('exhibitor.slots.index')
            ->with('status', 'Votre demande a bien été envoyée. Vous recevrez une confirmation dès qu\'un créneau vous sera attribué.');
    }

    /** Annulation par l'exposant d'une demande encore en attente. */
    public function cancel(Request $request, SlotRequest $slotRequest, SlotService $service): RedirectResponse
    {
        Gate::authorize('cancelOwn', $slotRequest);

        $slotRequest = $service->cancelOwnRequest($slotRequest, $request->user());

        app(ConferenceManagerNotificationService::class)->cancelledByExhibitor($slotRequest);

        return redirect()
            ->route('exhibitor.slots.index')
            ->with('status', 'Votre demande DEM-'.str_pad((string) $slotRequest->id, 4, '0', STR_PAD_LEFT).' a été annulée.');
    }

    /** Réservation acceptée : l'exposant envoie une demande d'annulation au Responsable. */
    public function requestCancellation(Request $request, SlotRequest $slotRequest, SlotService $service): RedirectResponse
    {
        Gate::authorize('requestCancellation', $slotRequest);

        $data = $request->validateWithBag('cancellation', [
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], ['cancellation_reason' => 'motif de l’annulation']);

        $service->requestCancellation($slotRequest, $request->user(), $data['cancellation_reason']);

        return redirect()
            ->route('exhibitor.slots.index', ['conference' => $slotRequest->id])
            ->withFragment('conference-followup')
            ->with('status', 'Votre demande d’annulation a été envoyée au Responsable Conférences. Votre réservation reste active jusqu’à sa décision.');
    }

    /** Réservation acceptée : l'exposant complète le titre, le résumé et les intervenants. */
    public function updateDetails(Request $request, SlotRequest $slotRequest, SlotService $service): RedirectResponse
    {
        Gate::authorize('updateDetails', $slotRequest);

        $data = $request->validateWithBag('details', [
            'title' => ['required', 'string', 'max:150'],
            'summary' => ['required', 'string', 'max:800', new MaxLines(5)],
            'speakers' => ['required', 'string', 'max:500'],
        ], [], [
            'title' => 'titre',
            'summary' => 'résumé',
            'speakers' => 'intervenants',
        ]);

        $service->updateRequestDetails($slotRequest, $data, $request->user());

        return redirect()
            ->route('exhibitor.slots.index', ['conference' => $slotRequest->id])
            ->withFragment('conference-followup')
            ->with('status', 'Les informations de votre intervention ont été enregistrées.');
    }

    public function uploadSupport(UploadSlotSupportForm $request, Slot $slot, SlotService $service): RedirectResponse
    {
        Gate::authorize('uploadSupport', $slot);

        // Les réservations issues d'une demande acceptée passent
        // obligatoirement par le suivi de la conférence (workflow de validation).
        $conferenceRequest = SlotRequest::query()
            ->where('assigned_slot_id', $slot->id)
            ->where('status', SlotRequestStatus::Accepted)
            ->first();

        if ($conferenceRequest) {
            return redirect()
                ->route('exhibitor.conferences.collaboration.show', $conferenceRequest)
                ->with('status', 'Veuillez envoyer votre support depuis le suivi de votre conférence.');
        }

        $service->storeSupport($slot, $request->file('support'), $request->user());

        return back()->with('status', "Support envoyé pour le créneau {$slot->code}.");
    }

    public function downloadSupport(Request $request, Slot $slot): StreamedResponse
    {
        Gate::authorize('downloadSupport', $slot);

        abort_unless(Storage::disk('local')->exists($slot->support_path), 404);

        return Storage::disk('local')->download(
            $slot->support_path,
            $slot->support_original_name ?? basename($slot->support_path)
        );
    }
}
