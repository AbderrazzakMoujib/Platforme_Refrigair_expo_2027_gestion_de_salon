<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Services\BadgeQrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class BadgePrintController extends Controller
{
    public function __invoke(
        string $reference,
        BadgeQrCodeService $qrCodeService
    ): Response|JsonResponse {

        if (!preg_match('/^REF-(\d+)$/i', $reference, $matches)) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'badge_not_found',
                    'message' => 'Badge introuvable.',
                ],
            ], 404);
        }

        $badge = Badge::query()
            ->with('exhibitor')
            ->find((int) $matches[1]);

        if (!$badge) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'badge_not_found',
                    'message' => 'Badge introuvable.',
                ],
            ], 404);
        }

        if (!$badge->is_active || !$badge->exhibitor) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'badge_inactive',
                    'message' => 'Ce badge ne peut pas être imprimé.',
                ],
            ], 403);
        }

        return response()
            ->view('admin.badges.print', [
                'badge' => $badge,
                'qrImage' => $qrCodeService->dataUri($badge),
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Content-Type-Options', 'nosniff');
    }
}
