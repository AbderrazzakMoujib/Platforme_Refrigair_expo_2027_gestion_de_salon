<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Support\ProfilePhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('finance.profile', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:40'],
            'profile_photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'remove_profile_photo' => ['nullable', 'boolean'],
        ]);

        $oldPhoto = $user->profile_photo;
        $newPhoto = null;

        if ($request->hasFile('profile_photo')) {
            $newPhoto = ProfilePhotoStorage::store(
                $request->file('profile_photo'),
                'finance'
            );
        }

        $emailChanged = $user->email !== $data['email'];

        unset(
            $data['profile_photo'],
            $data['remove_profile_photo']
        );

        if ($newPhoto) {
            $data['profile_photo'] = $newPhoto;
        } elseif ($request->boolean('remove_profile_photo')) {
            $data['profile_photo'] = null;
        }

        if ($emailChanged) {
            $data['email_verified_at'] = null;
        }

        try {
            $user->forceFill($data)->saveOrFail();
        } catch (Throwable $exception) {
            if ($newPhoto) {
                Storage::disk('public')->delete($newPhoto);
            }

            throw $exception;
        }

        if ($oldPhoto !== $user->profile_photo) {
            ProfilePhotoStorage::deleteIfUnreferenced(
                $oldPhoto,
                $user
            );
        }

        return redirect()
            ->route('finance.profile')
            ->with('status', 'Profil mis à jour avec succès.');
    }

    public function updatePassword(
        Request $request
    ): RedirectResponse {
        $data = $request->validateWithBag('passwordUpdate', [
            'current_password' => [
                'required',
                'current_password',
            ],
            'password' => [
                'required',
                'confirmed',
                Password::min(12)->mixedCase()->numbers(),
                'different:current_password',
            ],
        ]);

        $request->user()->forceFill([
            'password' => Hash::make($data['password']),
        ])->saveOrFail();

        $request->session()->regenerate();

        return redirect()
            ->route('finance.profile')
            ->with(
                'password_status',
                'Mot de passe modifié avec succès.'
            );
    }
}
