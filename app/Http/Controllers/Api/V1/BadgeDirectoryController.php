<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BadgeDirectoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:active,inactive'],
            'presence' => ['nullable', 'in:present,absent'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Badge::query()
            ->with([
                'exhibitor:id,company_name,stand_number,country_code',
                'checkIn:id,badge_id,checked_in_at',
            ]);

        $search = trim($validated['search'] ?? '');

        if ($search !== '') {

            $query->where(function ($q) use ($search) {

                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('function', 'like', "%{$search}%")
                    ->orWhere('qr_token', $search)
                    ->orWhereHas('exhibitor', function ($company) use ($search) {
                        $company
                            ->where('company_name', 'like', "%{$search}%")
                            ->orWhere('stand_number', 'like', "%{$search}%");
                    });

                if (preg_match('/^REF-(\d+)$/i', $search, $matches)) {
                    $q->orWhere('id', (int) $matches[1]);
                }

                $words = preg_split('/\s+/', $search);

                if (count($words) > 1) {
                    $q->orWhere(function ($names) use ($words) {
                        foreach ($words as $word) {
                            $names->where(function ($name) use ($word) {
                                $name
                                    ->where('first_name', 'like', "%{$word}%")
                                    ->orWhere('last_name', 'like', "%{$word}%");
                            });
                        }
                    });
                }
            });
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (($validated['presence'] ?? null) === 'present') {
            $query->whereHas('checkIn');
        }

        if (($validated['presence'] ?? null) === 'absent') {
            $query->whereDoesntHave('checkIn');
        }

        $badges = $query
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 25);

        return response()->json([
            'success' => true,

            'data' => $badges->getCollection()->map(
                function (Badge $badge) {
                    return [
                        'type' => 'exhibitor',
                        'reference' => $badge->reference,
                        'qr_token' => $badge->qr_token,
                        'first_name' => $badge->first_name,
                        'last_name' => $badge->last_name,
                        'full_name' => $badge->full_name,
                        'function' => $badge->function,

                        'company' => [
                        'name' => $badge->exhibitor?->company_name,
                        'stand_number' => $badge->exhibitor?->stand_number,
                       'country_code' => $badge->exhibitor?->country_code,
                         ],

                        'status' => $badge->status,
                        'active' => $badge->is_active,
                        'checked_in' => $badge->checkIn !== null,

                        'checked_in_at' => $badge->checkIn
                            ?->checked_in_at
                            ?->toIso8601String(),
                    ];
                }
            )->values(),

            'meta' => [
                'current_page' => $badges->currentPage(),
                'last_page' => $badges->lastPage(),
                'per_page' => $badges->perPage(),
                'total' => $badges->total(),
            ],
        ]);
    }
}
