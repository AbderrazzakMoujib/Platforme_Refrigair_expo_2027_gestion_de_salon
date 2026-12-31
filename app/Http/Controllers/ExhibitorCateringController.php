<?php

namespace App\Http\Controllers;

use App\Enums\CateringOrderStatus;
use App\Models\CateringOrder;
use App\Models\CateringProduct;
use App\Models\CateringSetting;
use App\Services\CateringOrderService;
use App\Services\OrderService;
use App\Support\ExhibitorPricing;
use Carbon\CarbonPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExhibitorCateringController extends Controller
{
    public function create(Request $request, CateringOrderService $service): View
    {
        $user = $request->user();
        abort_unless($user->is_active && $user->role?->value === 'exposant', 403);
        $exhibitor = $user->exhibitorProfile()->firstOrFail();
        $settings = CateringSetting::current();
        $products = CateringProduct::query()->orderable()->orderBy('category')->orderBy('name')->get();

        $products->each(function (CateringProduct $product) use ($exhibitor): void {
            $tariff = ExhibitorPricing::cateringForDisplay($exhibitor, $product);
            $product->setAttribute('display_tariff', $tariff);
            $product->setAttribute('display_price_available', $tariff !== null);
        });

        $dates = collect(CarbonPeriod::create($settings->salon_starts_on, $settings->salon_ends_on))
            ->map(function ($date) use ($service): array {
                $value = $date->format('Y-m-d');
                try {
                    $service->assertConsumptionDateAllowed($value, CarbonImmutable::now('Africa/Casablanca'));
                    return [
                        'value' => $value,
                        'weekday' => ucfirst($date->locale('fr')->translatedFormat('l')),
                        'full_date' => $date->locale('fr')->translatedFormat('d F Y'),
                        'label' => $date->locale('fr')->translatedFormat('l d F Y'),
                        'available' => true,
                        'reason' => null,
                    ];
                } catch (ValidationException $exception) {
                    return [
                        'value' => $value,
                        'weekday' => ucfirst($date->locale('fr')->translatedFormat('l')),
                        'full_date' => $date->locale('fr')->translatedFormat('d F Y'),
                        'label' => $date->locale('fr')->translatedFormat('l d F Y'),
                        'available' => false,
                        'reason' => collect($exception->errors())->flatten()->first(),
                    ];
                }
            })->values();

        return view('exhibitor.catering.create', [
            'user' => $user,
            'exhibitor' => $exhibitor,
            'productsByCategory' => $products->groupBy('category'),
            'settings' => $settings,
            'dates' => $dates,
            'initialDays' => collect(old('days', []))->keyBy('consumption_date'),
            'idempotencyKey' => old('idempotency_key', (string) Str::uuid()),
        ]);
    }

    public function store(Request $request, CateringOrderService $catering, OrderService $finance): RedirectResponse
    {
        $exhibitor = $request->user()->exhibitorProfile()->firstOrFail();
        $registeredRc = trim((string) $exhibitor->rc_number);
        $rcRules = $registeredRc !== ''
            ? ['nullable', 'string', 'max:100']
            : ['required', 'string', 'max:100'];

        if ($request->has('pickup_mode')) {
            $data = $request->validate([
                'idempotency_key' => ['required', 'uuid'],
                'rc_number' => $rcRules,
                'pickup_mode' => ['required', Rule::in(['shared', 'per_day'])],
                'shared_pickup_name' => ['required_if:pickup_mode,shared', 'nullable', 'string', 'max:191'],
                'shared_pickup_phone' => ['required_if:pickup_mode,shared', 'nullable', 'string', 'max:50'],
                'days' => ['required', 'array', 'min:1', 'max:3'],
                'days.*.consumption_date' => ['required', 'date_format:Y-m-d', 'distinct'],
                'days.*.pickup_name' => ['required', 'string', 'max:191'],
                'days.*.pickup_phone' => ['required', 'string', 'max:50'],
                'days.*.items' => ['required', 'array', 'min:1', 'max:50'],
                'days.*.items.*.product_id' => ['required', 'integer', 'min:1'],
                'days.*.items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
                'days.*.items.*.options' => ['nullable', 'array', 'max:20'],
                'days.*.items.*.options.*' => ['nullable', 'string', 'max:191'],
            ], [
                'rc_number.required' => 'Le numéro RC est obligatoire pour transmettre la demande au Département Finance.',
                'days.required' => 'Sélectionnez au moins une journée et ajoutez les repas correspondants.',
                'days.*.items.required' => 'Ajoutez au moins une formule pour chaque journée sélectionnée.',
            ]);

            $rcNumber = $registeredRc !== '' ? $registeredRc : trim((string) $data['rc_number']);
            $orders = $catering->submitMultiDayOrders($request->user(), $data, $rcNumber, $finance);

            return to_route('exhibitor.catering.orders.index')->with('status', sprintf(
                '%d précommande(s) journalière(s) enregistrée(s) et transmise(s) au suivi Finance.',
                $orders->count(),
            ));
        }

        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'rc_number' => $rcRules,
            'consumption_date' => ['required', 'date_format:Y-m-d'],
            'pickup_name' => ['required', 'string', 'max:191'],
            'pickup_phone' => ['required', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.options' => ['nullable', 'array', 'max:20'],
            'items.*.options.*' => ['nullable', 'string', 'max:191'],
        ], [
            'rc_number.required' => 'Le numéro RC est obligatoire pour transmettre la demande au Département Finance.',
            'items.required' => 'Ajoutez au moins un article à votre précommande.',
        ]);

        $rcNumber = $registeredRc !== '' ? $registeredRc : trim((string) $data['rc_number']);
        $order = $catering->submitOrder($request->user(), $data, $rcNumber, $finance);

        return to_route('exhibitor.catering.orders.show', $order)->with('status', 'Votre précommande a été enregistrée et transmise au suivi du salon. La facturation reste en attente de vérification par le Département Finance.');
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->is_active && $user->role?->value === 'exposant', 403);
        $exhibitor = $user->exhibitorProfile()->firstOrFail();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(array_column(CateringOrderStatus::cases(), 'value'))],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $query = $exhibitor->cateringOrders()->with(['items.product', 'items.financeOrderItem.order.invoice', 'items.financeOrderItem.order.payment'])->latest('id');
        if (filled($filters['q'] ?? null)) {
            $term = '%'.addcslashes(trim($filters['q']), '%_\\').'%';
            $query->where('reference', 'like', $term);
        }
        if (filled($filters['status'] ?? null)) $query->where('status', $filters['status']);
        if (filled($filters['date'] ?? null)) $query->whereDate('consumption_date', $filters['date']);

        return view('exhibitor.catering.orders.index', [
            'user' => $user,
            'exhibitor' => $exhibitor,
            'orders' => $query->paginate(12)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, int $cateringOrder): View
    {
        $user = $request->user();
        abort_unless($user->is_active && $user->role?->value === 'exposant', 403);
        $exhibitor = $user->exhibitorProfile()->firstOrFail();
        $order = $exhibitor->cateringOrders()->with([
            'items.product', 'items.financeOrderItem.order.invoice', 'items.financeOrderItem.order.payment', 'events.actor:id,name',
        ])->findOrFail($cateringOrder);

        return view('exhibitor.catering.orders.show', [
            'user' => $user,
            'exhibitor' => $exhibitor,
            'order' => $order,
            'financeOrder' => $order->items->first()?->financeOrderItem?->order,
        ]);
    }
}
