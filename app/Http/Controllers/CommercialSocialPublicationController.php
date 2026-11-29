<?php

namespace App\Http\Controllers;

use App\Models\ExhibitorSocialPublication;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommercialSocialPublicationController extends SocialPublicationController
{
    public function index(Request $request): View
    {
        $commercial = $request->user();
        $exhibitors = $commercial->exhibitors()
            ->with('socialPublication')
            ->orderBy('company_name')
            ->paginate(15)
            ->withQueryString();

        $base = ExhibitorSocialPublication::query()
            ->whereIn('exhibitor_id', $commercial->exhibitors()->select('exhibitors.id'));

        $stats = [
            'total' => $commercial->exhibitors()->count(),
            'complete' => (clone $base)->complete()->count(),
            'incomplete' => $commercial->exhibitors()->count() - (clone $base)->complete()->count(),
        ];

        return view('commercial.social-publications.index', compact('commercial', 'exhibitors', 'stats'));
    }

    public function show(Request $request, int $exhibitor): View
    {
        $record = $request->user()
            ->exhibitors()
            ->with('socialPublication')
            ->findOrFail($exhibitor);

        return view('commercial.social-publications.show', [
            'commercial' => $request->user(),
            'exhibitor' => $record,
            'publication' => $record->socialPublication,
        ]);
    }

    public function logo(Request $request, int $exhibitor)
    {
        $record = $request->user()->exhibitors()
            ->with('socialPublication')
            ->findOrFail($exhibitor);
        abort_unless($record->socialPublication, 404);

        return $this->logoResponse($record->socialPublication);
    }
}
