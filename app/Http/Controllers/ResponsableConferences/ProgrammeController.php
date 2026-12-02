<?php

namespace App\Http\Controllers\ResponsableConferences;

use App\Enums\ProgrammeEspace;
use App\Enums\ProgrammeSessionStatut;
use App\Enums\ProgrammeType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Programme\ReplaceProgrammePdfRequest;
use App\Http\Requests\Programme\StoreProgrammeDocumentRequest;
use App\Http\Requests\Programme\UpdateProgrammeSessionsRequest;
use App\Models\ProgrammeDocument;
use App\Services\ProgrammeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Responsable Conférences : dépôt, extraction, relecture et publication du programme. */
class ProgrammeController extends Controller
{
    public function __construct(private ProgrammeService $service) {}

    public function index(): View
    {
        Gate::authorize('manage', ProgrammeDocument::class);

        return view('responsable-conferences.programme.index', [
            'documents' => ProgrammeDocument::query()
                ->with('uploader:id,name')
                ->withCount('sessions')
                ->latest('id')
                ->get(),
            'types' => ProgrammeType::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage', ProgrammeDocument::class);

        return view('responsable-conferences.programme.create', [
            'types' => ProgrammeType::cases(),
        ]);
    }

    public function store(StoreProgrammeDocumentRequest $request): RedirectResponse
    {
        [$document, $count, $error] = $this->service->store(
            $request->file('fichier_pdf'),
            ProgrammeType::from($request->validated('type')),
            $request->validated('titre'),
            $request->user()
        );

        return redirect()
            ->route('responsable-conferences.programme.edit', $document)
            ->with($count > 0 ? 'status' : 'warning', $this->extractionMessage($count, $error));
    }

    /** Prévisualisation éditable des sessions extraites. */
    public function edit(ProgrammeDocument $document): View
    {
        Gate::authorize('update', $document);

        $document->load('sessions', 'uploader:id,name');

        return view('responsable-conferences.programme.edit', [
            'document' => $document,
            'espaces' => ProgrammeEspace::cases(),
            'statuts' => ProgrammeSessionStatut::cases(),
            'gaps' => $this->service->planningGaps($document->sessions),
        ]);
    }

    public function update(UpdateProgrammeSessionsRequest $request, ProgrammeDocument $document): RedirectResponse
    {
        $this->service->saveSessions($document, $request->validated('sessions', []), $request->validated('titre'));

        if ($request->validated('action') === 'publier') {
            $this->service->publish($document);

            return redirect()
                ->route('responsable-conferences.programme.edit', $document)
                ->with('status', 'Programme publié : les exposants le voient maintenant. L’ancienne version de ce type repasse en brouillon.');
        }

        return redirect()
            ->route('responsable-conferences.programme.edit', $document)
            ->with('status', $document->fresh()->isPublie()
                ? 'Modifications enregistrées : elles sont déjà visibles par les exposants.'
                : 'Brouillon enregistré. Il n’est pas encore visible par les exposants.');
    }

    public function replace(ReplaceProgrammePdfRequest $request, ProgrammeDocument $document): RedirectResponse
    {
        [$count, $error] = $this->service->replacePdf($document, $request->file('fichier_pdf'), $request->user());

        return redirect()
            ->route('responsable-conferences.programme.edit', $document)
            ->with($count > 0 ? 'status' : 'warning', 'PDF remplacé, le document repasse en brouillon. '.$this->extractionMessage($count, $error));
    }

    public function syncStatuses(ProgrammeDocument $document): RedirectResponse
    {
        Gate::authorize('update', $document);

        $updated = $this->service->syncStatusesWithPlanning($document);

        return back()->with('status', $updated > 0
            ? "{$updated} statut(s) aligné(s) sur le planning en direct."
            : 'Les statuts sont déjà alignés sur le planning.');
    }

    public function unpublish(ProgrammeDocument $document): RedirectResponse
    {
        Gate::authorize('update', $document);

        $this->service->unpublish($document);

        return back()->with('status', 'Programme dépublié : il n’est plus visible par les exposants.');
    }

    public function destroy(ProgrammeDocument $document): RedirectResponse
    {
        Gate::authorize('update', $document);

        $this->service->delete($document);

        return redirect()
            ->route('responsable-conferences.programme.index')
            ->with('status', 'Document supprimé.');
    }

    public function download(ProgrammeDocument $document): StreamedResponse
    {
        Gate::authorize('update', $document);

        abort_unless($document->fichier_pdf && Storage::disk(ProgrammeService::DISK)->exists($document->fichier_pdf), 404);

        return Storage::disk(ProgrammeService::DISK)->download($document->fichier_pdf, $document->downloadName());
    }

    private function extractionMessage(int $count, ?string $error): string
    {
        return match (true) {
            $error !== null => $error,
            $count === 0 => 'Aucune session n’a été reconnue dans ce PDF. Vous pouvez les saisir à la main ci-dessous.',
            default => "{$count} session(s) détectée(s). Vérifiez-les, corrigez si besoin, puis enregistrez ou publiez.",
        };
    }
}
