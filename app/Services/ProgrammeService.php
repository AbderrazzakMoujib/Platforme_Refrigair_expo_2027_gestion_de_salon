<?php

namespace App\Services;

use App\Enums\ProgrammeEspace;
use App\Enums\ProgrammeSessionStatut;
use App\Enums\ProgrammeStatut;
use App\Enums\ProgrammeType;
use App\Models\ProgrammeDocument;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Dépôt, extraction, édition et publication des documents « Programme ». */
class ProgrammeService
{
    public const DISK = 'public';

    public const DIRECTORY = 'programmes';

    public function __construct(private ProgrammePdfParser $parser) {}

    /**
     * Dépose un PDF, crée le document en brouillon et ses sessions extraites.
     *
     * @return array{0: ProgrammeDocument, 1: int, 2: ?string} document, nombre de sessions, erreur d'extraction
     */
    public function store(UploadedFile $file, ProgrammeType $type, string $titre, User $user): array
    {
        $path = $file->store(self::DIRECTORY, self::DISK);
        [$sessions, $error] = $this->extract($path);

        $document = DB::transaction(function () use ($file, $type, $titre, $user, $path, $sessions): ProgrammeDocument {
            $document = ProgrammeDocument::query()->create([
                'type' => $type,
                'titre' => $titre,
                'fichier_pdf' => $path,
                'fichier_nom_original' => mb_substr($file->getClientOriginalName(), 0, 255),
                'statut' => ProgrammeStatut::Brouillon,
                'uploaded_by' => $user->id,
            ]);

            $this->replaceSessions($document, $sessions);

            return $document;
        });

        return [$document, count($sessions), $error];
    }

    /**
     * Remplace le PDF d'un document et relance l'extraction.
     * Le document repasse en brouillon : les nouvelles sessions doivent être relues avant publication.
     *
     * @return array{0: int, 1: ?string} nombre de sessions, erreur d'extraction
     */
    public function replacePdf(ProgrammeDocument $document, UploadedFile $file, User $user): array
    {
        $previousPath = $document->fichier_pdf;
        $path = $file->store(self::DIRECTORY, self::DISK);
        [$sessions, $error] = $this->extract($path);

        DB::transaction(function () use ($document, $file, $user, $path, $sessions): void {
            $document->update([
                'fichier_pdf' => $path,
                'fichier_nom_original' => mb_substr($file->getClientOriginalName(), 0, 255),
                'uploaded_by' => $user->id,
                'statut' => ProgrammeStatut::Brouillon,
                'published_at' => null,
            ]);

            $this->replaceSessions($document, $sessions);
        });

        if ($previousPath && $previousPath !== $path) {
            Storage::disk(self::DISK)->delete($previousPath);
        }

        return [count($sessions), $error];
    }

    /** Enregistre les sessions relues / corrigées dans l'écran de prévisualisation. */
    public function saveSessions(ProgrammeDocument $document, array $rows, ?string $titre = null): void
    {
        DB::transaction(function () use ($document, $rows, $titre): void {
            if ($titre !== null) {
                $document->update(['titre' => $titre]);
            }

            $this->replaceSessions($document, $rows);
        });
    }

    /** Publie le document ; l'ancienne version publiée du même type repasse en brouillon. */
    public function publish(ProgrammeDocument $document): void
    {
        DB::transaction(function () use ($document): void {
            ProgrammeDocument::query()
                ->where('type', $document->type->value)
                ->where('statut', ProgrammeStatut::Publie->value)
                ->whereKeyNot($document->id)
                ->lockForUpdate()
                ->update(['statut' => ProgrammeStatut::Brouillon->value, 'updated_at' => now()]);

            $document->update([
                'statut' => ProgrammeStatut::Publie,
                'published_at' => now(),
            ]);
        });
    }

    public function unpublish(ProgrammeDocument $document): void
    {
        $document->update(['statut' => ProgrammeStatut::Brouillon]);
    }

    public function delete(ProgrammeDocument $document): void
    {
        $path = $document->fichier_pdf;
        $document->delete();

        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * Aligne le statut des créneaux C* / L* du document sur le planning en direct.
     *
     * @return int nombre de sessions mises à jour
     */
    public function syncStatusesWithPlanning(ProgrammeDocument $document): int
    {
        $planning = Slot::query()->pluck('status', 'code');
        $updated = 0;

        foreach ($document->sessions()->whereNotNull('code')->get() as $session) {
            $slotStatus = $planning[$session->code] ?? null;

            if (! $session->espace->isExhibitorSlot() || $slotStatus === null) {
                continue;
            }

            $statut = ProgrammeSessionStatut::fromSlotStatus($slotStatus);

            if ($session->statut !== $statut) {
                $session->update(['statut' => $statut]);
                $updated++;
            }
        }

        return $updated;
    }

    /**
     * Écarts entre le statut lu dans le PDF et le planning en direct, par code de créneau.
     *
     * @return Collection<string, array{pdf: ?ProgrammeSessionStatut, planning: ProgrammeSessionStatut}>
     */
    public function planningGaps(Collection $sessions): Collection
    {
        $planning = Slot::query()->pluck('status', 'code');

        return $sessions
            ->filter(fn ($session) => $session->espace?->isExhibitorSlot() && $session->code && isset($planning[$session->code]))
            ->mapWithKeys(fn ($session) => [$session->code => [
                'pdf' => $session->statut,
                'planning' => ProgrammeSessionStatut::fromSlotStatus($planning[$session->code]),
            ]])
            ->filter(fn (array $gap) => $gap['pdf'] !== $gap['planning']);
    }

    /** @return array{0: list<array>, 1: ?string} */
    private function extract(string $path): array
    {
        try {
            return [$this->parser->parseFile(Storage::disk(self::DISK)->path($path)), null];
        } catch (Throwable $exception) {
            Log::warning('Extraction du programme PDF impossible', ['path' => $path, 'error' => $exception->getMessage()]);

            return [[], 'Le texte de ce PDF n’a pas pu être lu (PDF scanné ou protégé ?). Vous pouvez saisir les sessions à la main.'];
        }
    }

    private function replaceSessions(ProgrammeDocument $document, array $rows): void
    {
        $document->sessions()->delete();

        $ordre = 0;

        foreach ($rows as $row) {
            $espace = $row['espace'] instanceof ProgrammeEspace ? $row['espace'] : ProgrammeEspace::tryFrom((string) ($row['espace'] ?? ''));

            // Une session sans espace ni jour ne peut pas être affichée : elle est ignorée.
            if ($espace === null || blank($row['jour'] ?? null)) {
                continue;
            }

            $document->sessions()->create([
                'espace' => $espace,
                'jour' => $row['jour'],
                'heure_debut' => ($row['heure_debut'] ?? null) ?: null,
                'heure_fin' => ($row['heure_fin'] ?? null) ?: null,
                'code' => filled($row['code'] ?? null) ? trim($row['code']) : null,
                'intitule' => filled($row['intitule'] ?? null) ? trim($row['intitule']) : null,
                'theme' => filled($row['theme'] ?? null) ? trim($row['theme']) : null,
                'details' => filled($row['details'] ?? null) ? trim($row['details']) : null,
                'statut' => filled($row['statut'] ?? null) ? $row['statut'] : null,
                'ordre' => ++$ordre,
            ]);
        }
    }
}
