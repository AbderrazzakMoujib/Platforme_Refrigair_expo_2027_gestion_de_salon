<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\BadgeCheckIn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BadgeCheckInController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qr_token' => ['required', 'uuid'],
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $badge = Badge::query()
                ->where('qr_token', $validated['qr_token'])
                ->lockForUpdate()
                ->first();

            if (!$badge) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'badge_not_found',
                        'message' => 'Badge introuvable.',
                    ],
                ], 404);
            }

            if (!$badge->is_active) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'badge_inactive',
                        'message' => 'Ce badge est désactivé.',
                    ],
                ], 403);
            }

            $checkIn = BadgeCheckIn::query()
                ->where('badge_id', $badge->id)
                ->first();

            $alreadyCheckedIn = $checkIn !== null;

            if (!$alreadyCheckedIn) {
                $checkIn = BadgeCheckIn::create([
                    'badge_id' => $badge->id,
                    'badge_api_client_id' => $request->attributes
                        ->get('badge_api_client_id'),
                    'checked_in_at' => now(),
                ]);
            }

            $badge->load('exhibitor:id,company_name,stand_number,country_code');

            return response()->json([
                'success' => true,
                'data' => [
                    'type' => 'exhibitor',
                    'status' => $alreadyCheckedIn
                        ? 'already_checked_in'
                        : 'checked_in',
                    'active' => true,
                    'reference' => $badge->reference,
                    'first_name' => $badge->first_name,
                    'last_name' => $badge->last_name,
                    'function' => $badge->function,
                    'holder' => $badge->full_name,
                    'qr_token' => $badge->qr_token,
                    'company' => [
                                'name' => $badge->exhibitor?->company_name,
                                'stand_number' => $badge->exhibitor?->stand_number,
                                'country_code' => $badge->exhibitor?->country_code,
                              ],
                    'checked_in_at' => $checkIn
                        ->checked_in_at
                        ->toIso8601String(),
                ],
            ]);
        }, 3);
    }
}
