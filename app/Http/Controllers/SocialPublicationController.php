<?php

namespace App\Http\Controllers;

use App\Models\ExhibitorSocialPublication;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

abstract class SocialPublicationController extends Controller
{
    protected function logoResponse(ExhibitorSocialPublication $publication): Response
    {
        $path = $publication->logo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $name = $publication->logo_original_name ?: 'logo-exposant.'.pathinfo($path, PATHINFO_EXTENSION);
        $headers = ['X-Content-Type-Options' => 'nosniff'];

        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf') {
            return Storage::disk('local')->download($path, $name, $headers);
        }

        return Storage::disk('local')->response($path, $name, $headers);
    }
}
