<?php

namespace App\Http\Controllers;

use App\Models\ExhibitorCatalogProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ExhibitorCatalogProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $exhibitor = $user->exhibitorProfile()->with('catalogProfile', 'commercial')->firstOrFail();
        $profile = $exhibitor->catalogProfile;

        return view('exhibitor.catalog-profile.edit', compact('user', 'exhibitor', 'profile'));
    }

    public function update(Request $request): RedirectResponse
    {
        $exhibitor = $request->user()->exhibitorProfile()->with('catalogProfile')->firstOrFail();
        $validated = $request->validate([
            'company_description' => ['nullable', 'string', 'max:400'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9][0-9\s().-]{5,38}$/'],
            'company_address' => ['nullable', 'string', 'max:2000'],
            'manager_name' => ['nullable', 'string', 'max:255'],
            'manager_function' => ['nullable', 'string', 'max:255'],
            'manager_phone' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9][0-9\s().-]{5,38}$/'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'action' => ['required', 'in:draft,complete'],
        ]);

        if ($validated['action'] === 'complete') {
            $missing = [];
            $requiredFields = [
                'company_name' => [$exhibitor->company_name, 'Le nom de l’entreprise est obligatoire.'],
                'phone' => [$validated['phone'] ?? null, 'Le téléphone de l’entreprise est obligatoire.'],
                'company_address' => [$validated['company_address'] ?? null, 'L’adresse de l’entreprise est obligatoire.'],
                'manager_name' => [$validated['manager_name'] ?? null, 'Le nom complet du responsable est obligatoire.'],
                'manager_function' => [$validated['manager_function'] ?? null, 'La fonction du responsable est obligatoire.'],
                'manager_phone' => [$validated['manager_phone'] ?? null, 'Le téléphone du responsable est obligatoire.'],
                'email' => [$validated['email'] ?? null, 'L’e-mail de l’entreprise est obligatoire.'],
                'company_description' => [$validated['company_description'] ?? null, 'La description de l’activité est obligatoire.'],
            ];
            foreach ($requiredFields as $field => [$value, $message]) {
                if (blank($value)) {
                    $missing[$field] = $message;
                }
            }

            $hasNewLogo = $request->hasFile('logo');
            $hasStoredLogo = ! $request->boolean('remove_logo')
                && $exhibitor->catalogProfile?->logo_path
                && Storage::disk('local')->exists($exhibitor->catalogProfile->logo_path);
            $hasExistingExhibitorLogo = ! $request->boolean('remove_logo')
                && ! $exhibitor->catalogProfile?->logo_path
                && $exhibitor->logo
                && Storage::disk('public')->exists($exhibitor->logo);

            if (! $hasNewLogo && ! $hasStoredLogo && ! $hasExistingExhibitorLogo) {
                $missing['logo'] = 'Le logo est obligatoire pour finaliser la fiche.';
            }

            if ($missing !== []) {
                return back()->withInput()->withErrors($missing);
            }
        }

        $profile = $exhibitor->catalogProfile ?? new ExhibitorCatalogProfile(['exhibitor_id' => $exhibitor->id]);
        $oldPath = $profile->logo_path;
        $newPath = null;
        $disk = Storage::disk('local');
        try {
            if ($request->hasFile('logo')) {
                $extension = strtolower($request->file('logo')->extension());
                $newPath = $request->file('logo')->storeAs('exhibitor-catalog/logos/'.$exhibitor->id, Str::uuid().'.'.$extension, 'local');
                if (! $newPath) {
                    throw new \RuntimeException('Le logo n’a pas pu être enregistré.');
                }
                $profile->logo_path = $newPath;
            } elseif (! $profile->logo_path && ! $request->boolean('remove_logo') && $exhibitor->logo && Storage::disk('public')->exists($exhibitor->logo)) {
                $extension = strtolower(pathinfo($exhibitor->logo, PATHINFO_EXTENSION));
                $newPath = 'exhibitor-catalog/logos/'.$exhibitor->id.'/'.Str::uuid().'.'.$extension;
                if (! $disk->put($newPath, Storage::disk('public')->get($exhibitor->logo))) {
                    throw new \RuntimeException('Le logo existant n’a pas pu être copié.');
                }
                $profile->logo_path = $newPath;
            }

            if (($validated['remove_logo'] ?? false) && ! $request->hasFile('logo')) {
                $profile->logo_path = null;
            }
            foreach ([
                'company_description',
                'email',
                'phone',
                'company_address',
                'manager_name',
                'manager_function',
                'manager_phone',
            ] as $field) {
                if (array_key_exists($field, $validated)) {
                    $profile->{$field} = $validated[$field];
                }
            }

            $profile->fill([
                'status' => $validated['action'] === 'complete' ? 'completed' : 'draft',
                'completed_at' => $validated['action'] === 'complete' ? ($profile->completed_at ?? now()) : $profile->completed_at,
            ]);
            DB::transaction(fn () => $profile->save());
        } catch (\Throwable $exception) {
            if ($newPath) {
                $disk->delete($newPath);
            }
            throw $exception;
        }

        if ($oldPath && $oldPath !== $profile->logo_path && ! $exhibitor->catalogProfile()->where('logo_path', $oldPath)->exists()) {
            $disk->delete($oldPath);
        }

        return redirect()->route('exhibitor.catalog-profile.edit')->with('status', 'Votre fiche catalogue a été enregistrée.');
    }

    public function logo(Request $request)
    {
        $exhibitor = $request->user()->exhibitorProfile()->with('catalogProfile')->firstOrFail();
        abort_unless($exhibitor->catalogProfile?->logo_path && Storage::disk('local')->exists($exhibitor->catalogProfile->logo_path), 404);

        return Storage::disk('local')->response($exhibitor->catalogProfile->logo_path);
    }
}
