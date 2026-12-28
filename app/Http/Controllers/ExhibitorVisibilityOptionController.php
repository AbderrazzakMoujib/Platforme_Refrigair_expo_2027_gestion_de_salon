<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use App\Models\VisibilityOption;
use App\Services\OrderService;
use App\Support\ExhibitorPricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExhibitorVisibilityOptionController extends Controller
{
    public function index(Request $request): View
    {
        $exhibitor = $request->user()->exhibitorProfile()->firstOrFail();
        $currency = filled($exhibitor->country_code) && ExhibitorPricing::isCountryCode($exhibitor->country_code)
            ? ExhibitorPricing::currency($exhibitor)
            : null;
        $options = VisibilityOption::query()->active()->orderBy('id')->get();
        $options->each(function (VisibilityOption $option): void {
            $path = $option->image_path;
            $option->setAttribute('image_url', $path && Storage::disk('public')->exists($path)
                ? Storage::disk('public')->url($path)
                : null);
        });
        $options->each(function (VisibilityOption $option) use ($currency): void {
            $price = $currency === 'MAD' ? $option->price_mad : ($currency === 'EUR' ? $option->price_eur : null);
            $option->setAttribute('applicable_currency', $currency ?? '—');
            $option->setAttribute('applicable_price', $price);
            $option->setAttribute('price_available', is_numeric($price) && (float) $price > 0);
        });

        $requestedOptionIds = OrderItem::query()
            ->whereNotNull('visibility_option_id')
            ->whereHas('order', fn ($order) => $order
                ->where('exhibitor_id', $exhibitor->id)
                ->where('status', '!=', OrderStatus::Cancelled->value))
            ->pluck('visibility_option_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return view('exhibitor.visibility-options.index', [
            'user' => $request->user(),
            'exhibitor' => $exhibitor,
            'options' => $options,
            'currency' => $currency,
            'requestedOptionIds' => $requestedOptionIds,
        ]);
    }

    public function store(Request $request, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'rc_number' => ['required', 'string', 'max:100'],
            'option_ids' => ['required', 'array', 'min:1', 'max:3'],
            'option_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('visibility_options', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
        ], [
            'option_ids.required' => 'Sélectionnez au moins une option de visibilité.',
            'option_ids.min' => 'Sélectionnez au moins une option de visibilité.',
            'option_ids.*.distinct' => 'Une option ne peut pas être sélectionnée plusieurs fois.',
            'rc_number.required' => 'Le numéro RC est requis pour transmettre votre demande.',
        ]);

        $order = $orders->requestForVisibilityOptions(
            $request->user(),
            $data['option_ids'],
            $data['rc_number'],
        );

        return redirect()
            ->route('exhibitor.orders.show', $order)
            ->with('status', 'Votre demande d’options de visibilité a été transmise au Département Finance. Les tarifs affichés restent des références HT.');
    }
}
