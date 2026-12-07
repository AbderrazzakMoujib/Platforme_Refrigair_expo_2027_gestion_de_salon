<?php

namespace App\Http\Controllers;

use App\Models\Slot;
use App\Models\Space;
use App\Support\SlotCatalog;
use App\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Exports du programme : PDF (FR / EN) et CSV compatible Excel. */
class SlotExportController extends Controller
{
    private const PDF_FACADE = 'Barryvdh\\DomPDF\\Facade\\Pdf';

    public function pdf(Request $request, string $locale): Response
    {
        $exhibitorId = null;

        if ($request->user()->role === UserRole::Exposant) {
            abort_unless($request->user()->is_active, 403);
            $exhibitorId = $request->user()->exhibitorProfile()->value('id');
            abort_unless($exhibitorId, 404);
        } else {
            Gate::authorize('view', Slot::class);
        }

        $slots = $exhibitorId !== null
            // Exposant : uniquement ses propres créneaux, aucun autre créneau du planning.
            ? Slot::query()->with(['space:id,type,name', 'exhibitor:id,company_name'])->where('exhibitor_id', $exhibitorId)->ordered()->get()
            : $this->visibleSlots($request);

        $spaces = Space::query()->orderBy('id')->get();
        $tariffs = $spaces->keyBy(fn (Space $space) => $space->type->value)
            ->map(fn (Space $space) => [
                'MAD' => $space->priceForCurrency('MAD'),
                'EUR' => $space->priceForCurrency('EUR'),
            ])
            ->all();

        $data = [
            'locale' => $locale,
            'ownOnly' => $exhibitorId !== null,
            'days' => $slots->groupBy(fn (Slot $slot) => $slot->date->toDateString()),
            'spaces' => $spaces,
            'rules' => SlotCatalog::rules($locale, $tariffs),
            'generatedAt' => now(),
            'printable' => false,
            'logoDataUri' => $this->logoDataUri(),
        ];

        // dompdf (barryvdh/laravel-dompdf) si installé ; sinon page HTML imprimable.
        if (class_exists(self::PDF_FACADE)) {
            $pdf = self::PDF_FACADE;
            $filename = $exhibitorId !== null
                ? "mes-creneaux-conferences-lounge-refrigair-2027-{$locale}.pdf"
                : "programme-conferences-lounge-refrigair-2027-{$locale}.pdf";

            return $pdf::loadView('exports.slots-program', $data)
                ->setPaper('a4', 'portrait')
                ->download($filename);
        }

        return response()->view('exports.slots-program', ['printable' => true] + $data);
    }

    public function csv(Request $request): StreamedResponse
    {
        Gate::authorize('view', Slot::class);

        $slots = $this->visibleSlots($request);

        return response()->streamDownload(function () use ($slots): void {
            $out = fopen('php://output', 'wb');

            // BOM UTF-8 + séparateur « ; » : ouverture directe dans Excel (paramètres FR).
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Code', 'Espace', 'Date', 'Début', 'Fin', 'Prix HT', 'Devise', 'Statut', 'Exposant', 'Titre', 'Intervenants', 'Support envoyé', 'Notes', 'Type de titulaire', 'Contact', 'E-mail contact', 'Téléphone contact'], ';', '"', '');

            foreach ($slots as $slot) {
                fputcsv($out, [
                    $slot->code,
                    $slot->space->type->label(),
                    $slot->date->format('d/m/Y'),
                    $slot->start_label,
                    $slot->end_label,
                    number_format((float) $slot->price_excl_tax, 2, ',', ''),
                    $slot->price_currency ?: 'EUR',
                    $slot->status->label(),
                    $this->safeCell($slot->holder_name),
                    $this->safeCell($slot->title),
                    $this->safeCell($slot->speakers),
                    $slot->support_path ? 'Oui' : 'Non',
                    $this->safeCell($slot->notes),
                    $slot->exhibitor_id ? 'Exposant' : ($slot->is_external ? 'Non exposant' : ''),
                    $this->safeCell($slot->contact_name),
                    $this->safeCell($slot->contact_email),
                    $this->safeCell($slot->contact_phone),
                ], ';', '"', '');
            }

            fclose($out);
        }, 'creneaux-conferences-lounge-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** Commercial exports have the same client visibility as the planning page. */
    private function visibleSlots(Request $request): \Illuminate\Support\Collection
    {
        $slots = Slot::query()
            ->with(['space:id,type,name', 'exhibitor:id,company_name,commercial_id'])
            ->ordered()
            ->get();

        if ($request->user()->role !== UserRole::Commercial) {
            return $slots;
        }

        return $slots->each(function (Slot $slot) use ($request): void {
            $ownerId = $slot->exhibitor_id !== null
                ? $slot->exhibitor?->commercial_id
                : $slot->commercial_id;

            if ((int) $ownerId === (int) $request->user()->id) {
                return;
            }

            $slot->setRelation('exhibitor', null);
            $slot->forceFill([
                'exhibitor_name' => null,
                'contact_name' => null,
                'contact_email' => null,
                'contact_phone' => null,
                'title' => null,
                'summary' => null,
                'speakers' => null,
                'notes' => null,
                'support_path' => null,
                'support_original_name' => null,
            ]);
        });
    }

    /**
     * Neutralise les textes saisis par les utilisateurs qui seraient interprétés
     * comme des formules par Excel (=, +, -, @, tabulation, retour chariot).
     */
    private function safeCell(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    /** Local brand image embedded for both DomPDF and the browser print fallback. */
    private function logoDataUri(): ?string
    {
        $path = public_path('assets/images/Refrigairexpo-February-2-4-2027-OFEC-Casablanca-Morocco-Sans-titre-4-removebg-preview.png');

        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $contents = file_get_contents($path);

        return $contents === false ? null : 'data:image/png;base64,'.base64_encode($contents);
    }
}
