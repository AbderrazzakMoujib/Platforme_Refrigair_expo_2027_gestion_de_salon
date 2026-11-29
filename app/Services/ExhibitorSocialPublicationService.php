<?php

namespace App\Services;

use App\Models\Exhibitor;
use App\Models\ExhibitorSocialPublication;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ExhibitorSocialPublicationService
{
    public function save(Exhibitor $exhibitor, ?string $description, ?UploadedFile $logo): ExhibitorSocialPublication
    {
        $disk = Storage::disk('local');
        $newPath = null;
        $safeOriginalName = null;
        $description = blank($description) ? null : $description;

        if ($logo !== null) {
            try {
                $extension = match ($logo->getMimeType()) {
                    'image/png' => 'png',
                    'application/pdf' => 'pdf',
                    default => throw new RuntimeException('Le format du logo est invalide.'),
                };

                $newPath = $logo->storeAs(
                    'exhibitor-social-publications/logos/'.$exhibitor->id,
                    Str::uuid().'.'.$extension,
                    'local',
                );

                if (! is_string($newPath) || $newPath === '' || ! $disk->exists($newPath)) {
                    throw new RuntimeException('Le logo n’a pas pu être enregistré.');
                }

                $baseName = Str::slug(pathinfo($logo->getClientOriginalName(), PATHINFO_FILENAME));
                $safeOriginalName = Str::limit($baseName !== '' ? $baseName : 'logo-haute-definition', 150, '').'.'.$extension;
            } catch (Throwable $exception) {
                if (is_string($newPath) && $newPath !== '') {
                    try {
                        $disk->delete($newPath);
                    } catch (Throwable $cleanupException) {
                        report($cleanupException);
                    }
                }

                throw $exception;
            }
        }

        try {
            [$profile, $oldPath] = DB::transaction(function () use ($exhibitor, $description, $newPath, $safeOriginalName): array {
                $lockedExhibitor = Exhibitor::query()->lockForUpdate()->findOrFail($exhibitor->id);
                $profile = $lockedExhibitor->socialPublication()->lockForUpdate()->firstOrNew();
                $oldPath = $profile->logo_path;

                $profile->description = $description;

                if ($newPath !== null) {
                    $profile->logo_path = $newPath;
                    $profile->logo_original_name = $safeOriginalName;
                }

                $profile->saveOrFail();

                return [$profile, $oldPath];
            });
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                try {
                    $disk->delete($newPath);
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }

        if ($newPath !== null && $oldPath !== null && $oldPath !== $newPath) {
            try {
                $isShared = ExhibitorSocialPublication::query()
                    ->where('logo_path', $oldPath)
                    ->whereKeyNot($profile->getKey())
                    ->exists();

                if (! $isShared) {
                    $disk->delete($oldPath);
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $profile;
    }
}
