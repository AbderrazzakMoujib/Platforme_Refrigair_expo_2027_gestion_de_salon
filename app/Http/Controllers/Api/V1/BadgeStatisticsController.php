<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use Illuminate\Http\JsonResponse;

class BadgeStatisticsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $total = Badge::query()->count();

        $active = Badge::query()
            ->where('status', 'active')
            ->count();

        $present = Badge::query()
            ->whereHas('checkIn')
            ->count();

        return response()->json([
            'success' => true,

            'data' => [
                'type' => 'exhibitor',
                'total' => $total,
                'active' => $active,
                'inactive' => $total - $active,
                'present' => $present,
                'absent' => $total - $present,

                'attendance_rate' => $total > 0
                    ? round(($present / $total) * 100, 2)
                    : 0,
            ],
        ]);
    }
}
