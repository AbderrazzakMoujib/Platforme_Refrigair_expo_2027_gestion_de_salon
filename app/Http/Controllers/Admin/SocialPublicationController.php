<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\SocialPublicationController as BaseSocialPublicationController;
use App\Models\Exhibitor;
use App\Models\ExhibitorSocialPublication;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SocialPublicationController extends BaseSocialPublicationController
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['complete', 'incomplete'])],
        ]);

        $query = Exhibitor::query()->with(['socialPublication', 'commercial']);
        if ($term = trim($filters['q'] ?? '')) {
            $query->where(fn ($builder) => $builder
                ->where('company_name', 'like', '%'.$term.'%')
                ->orWhere('stand_number', 'like', '%'.$term.'%'));
        }

        if (($filters['status'] ?? null) === 'complete') {
            $query->whereHas('socialPublication', fn ($publication) => $publication->complete());
        } elseif (($filters['status'] ?? null) === 'incomplete') {
            $query->where(fn ($builder) => $builder
                ->whereDoesntHave('socialPublication')
                ->orWhereHas('socialPublication', fn ($publication) => $publication->incomplete()));
        }

        $completeCount = ExhibitorSocialPublication::query()->complete()->count();
        $totalCount = Exhibitor::query()->count();
        $stats = [
            'total' => $totalCount,
            'complete' => $completeCount,
            'incomplete' => $totalCount - $completeCount,
        ];
        $exhibitors = $query->orderBy('company_name')->paginate(15)->withQueryString();

        return view('admin.social-publications.index', compact('exhibitors', 'stats'));
    }

    public function show(Exhibitor $exhibitor): View
    {
        $exhibitor->load(['socialPublication', 'commercial']);

        return view('admin.social-publications.show', [
            'exhibitor' => $exhibitor,
            'publication' => $exhibitor->socialPublication,
        ]);
    }

    public function logo(Exhibitor $exhibitor)
    {
        $exhibitor->load('socialPublication');
        abort_unless($exhibitor->socialPublication, 404);

        return $this->logoResponse($exhibitor->socialPublication);
    }
}
