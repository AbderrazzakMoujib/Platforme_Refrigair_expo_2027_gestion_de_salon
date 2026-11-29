<?php

namespace App\Http\Controllers;

use App\Services\ExhibitorSocialPublicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class ExhibitorSocialPublicationController extends SocialPublicationController
{
    public function edit(Request $request): View
    {
        $exhibitor = $request->user()
            ->exhibitorProfile()
            ->with('socialPublication')
            ->firstOrFail();

        return view('exhibitor.social-publications.edit', [
            'user' => $request->user(),
            'exhibitor' => $exhibitor,
            'publication' => $exhibitor->socialPublication,
            'logoMaxKb' => (int) config('exhibitor-social-publications.logo_max_kb', 10240),
            'logoExists' => $exhibitor->socialPublication?->logo_path
                && Storage::disk('local')->exists($exhibitor->socialPublication->logo_path),
        ]);
    }

    public function update(Request $request, ExhibitorSocialPublicationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:1500'],
            'logo' => [
                'nullable',
                'file',
                'mimes:png,pdf',
                'mimetypes:image/png,application/pdf',
                'max:'.(int) config('exhibitor-social-publications.logo_max_kb', 10240),
            ],
        ]);

        $exhibitor = $request->user()->exhibitorProfile()->firstOrFail();

        try {
            $service->save($exhibitor, $validated['description'] ?? null, $request->file('logo'));
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'logo' => 'La publication n’a pas pu être enregistrée. Vos informations et le logo précédent sont conservés.',
            ]);
        }

        return redirect()
            ->route('exhibitor.social-publication.edit')
            ->with('status', 'Les éléments de votre publication ont été enregistrés.');
    }

    public function logo(Request $request)
    {
        $exhibitor = $request->user()->exhibitorProfile()->with('socialPublication')->firstOrFail();
        abort_unless($exhibitor->socialPublication, 404);

        return $this->logoResponse($exhibitor->socialPublication);
    }
}
