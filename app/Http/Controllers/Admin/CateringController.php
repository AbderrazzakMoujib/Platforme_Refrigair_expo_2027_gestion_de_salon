<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CateringOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCateringProductRequest;
use App\Http\Requests\Admin\UpdateCateringSettingsRequest;
use App\Models\CateringOrder;
use App\Models\CateringOrderEvent;
use App\Models\CateringProduct;
use App\Models\CateringSetting;
use App\Models\Exhibitor;
use App\Models\User;
use App\Notifications\CateringOrderStatusChangedNotification;
use App\Services\CateringOrderSpreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CateringController extends Controller
{
    public function dashboard()
    {
        $settings = CateringSetting::current();
        $firstDay = $settings->salon_starts_on->format('Y-m-d');
        $lastDay = $settings->salon_ends_on->format('Y-m-d');
        $orders = CateringOrder::query();
        $stats = [
            'orders' => (clone $orders)->count(),
            'exhibitors' => (clone $orders)->whereNotNull('exhibitor_id')->distinct('exhibitor_id')->count('exhibitor_id'),
            'items' => (int) DB::table('catering_order_items')->sum('quantity'),
            'estimated_mad' => (clone $orders)->where('currency', 'MAD')->sum('total_reference'),
            'estimated_eur' => (clone $orders)->where('currency', 'EUR')->sum('total_reference'),
            'to_process' => (clone $orders)->whereIn('status', [CateringOrderStatus::Registered->value, CateringOrderStatus::ToProcess->value])->count(),
        ];

        $daily = CateringOrder::query()
            ->select('consumption_date', DB::raw('COUNT(*) as orders_count'))
            ->whereBetween('consumption_date', [$firstDay, $lastDay])
            ->groupBy('consumption_date')->orderBy('consumption_date')->get()->keyBy(fn ($row) => $row->consumption_date->format('Y-m-d'));
        $dayLabels = ['2027-02-02' => '2 février', '2027-02-03' => '3 février', '2027-02-04' => '4 février'];
        $byDay = collect($dayLabels)->map(fn ($label, $date) => ['label' => $label, 'count' => (int) ($daily[$date]->orders_count ?? 0)])->values();
        $byStatus = CateringOrder::query()->select('status', DB::raw('COUNT(*) as aggregate'))->groupBy('status')->pluck('aggregate', 'status');
        $byProduct = DB::table('catering_order_items')->select('product_name_snapshot', DB::raw('SUM(quantity) as quantity'))
            ->groupBy('product_name_snapshot')->orderByDesc('quantity')->limit(8)->get();

        return view('admin.catering.dashboard', [...$this->layoutData(request()), 'stats' => $stats, 'byDay' => $byDay, 'byStatus' => $byStatus, 'byProduct' => $byProduct]);
    }

    public function orders(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(array_column(CateringOrderStatus::cases(), 'value'))],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'exhibitor_id' => ['nullable', 'integer', 'exists:catering_orders,exhibitor_id'],
            'product_id' => ['nullable', 'integer', 'exists:catering_products,id'],
        ]);

        $query = CateringOrder::query()->with(['items.product', 'exhibitor'])->withCount('items')->latest('id');
        $this->applyOrderFilters($query, $filters);
        $orders = $query->paginate(20)->withQueryString();
        $exhibitors = Exhibitor::query()->whereHas('cateringOrders')->orderBy('company_name')->get(['id', 'company_name']);

        return view('admin.catering.orders.index', [...$this->layoutData($request), 'orders' => $orders, 'filters' => $filters, 'exhibitors' => $exhibitors]);
    }

    public function show(CateringOrder $cateringOrder)
    {
        $cateringOrder->load(['items.product', 'items.financeOrderItem.order.invoice', 'items.financeOrderItem.order.payment', 'exhibitor', 'commercial', 'events.actor']);
        $financeOrder = $cateringOrder->items->first()?->financeOrderItem?->order;

        return view('admin.catering.orders.show', [
            ...$this->layoutData(request()),
            'order' => $cateringOrder,
            'financeOrder' => $financeOrder,
            'nextStatuses' => $cateringOrder->status->nextStatuses(),
        ]);
    }

    public function updateStatus(Request $request, CateringOrder $cateringOrder)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_column(CateringOrderStatus::cases(), 'value'))]]);
        $target = CateringOrderStatus::from($data['status']);

        DB::transaction(function () use ($cateringOrder, $target, $request): void {
            $order = CateringOrder::query()->lockForUpdate()->findOrFail($cateringOrder->id);
            $current = $order->status;

            if (! in_array($target, $current->nextStatuses(), true)) {
                abort(422, 'Cette transition de statut n’est pas autorisée.');
            }

            $order->update(['status' => $target]);
            CateringOrderEvent::query()->create([
                'catering_order_id' => $order->id,
                'actor_id' => $request->user()->id,
                'event' => 'status_changed',
                'from_status' => $current->value,
                'to_status' => $target->value,
                'metadata' => null,
            ]);

            $exhibitorUserId = $order->exhibitor()->value('user_id');
            if ($exhibitorUserId) {
                DB::afterCommit(function () use ($exhibitorUserId, $order, $target): void {
                    $recipient = User::query()->find($exhibitorUserId);
                    $recipient?->notify(new CateringOrderStatusChangedNotification($order->id, $order->reference, $target->label()));
                });
            }
        });

        return back()->with('success', 'Le statut de la précommande a été mis à jour.');
    }

    public function products(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'state' => ['nullable', Rule::in(['active', 'inactive', 'unavailable'])]]);
        $query = CateringProduct::query()->withCount('orderItems')->orderBy('category')->orderBy('name');
        if (filled($filters['q'] ?? null)) {
            $term = '%'.addcslashes($filters['q'], '%_\\').'%';
            $query->where(fn ($builder) => $builder->where('name', 'like', $term)->orWhere('code', 'like', $term)->orWhere('category', 'like', $term));
        }
        match ($filters['state'] ?? null) {
            'active' => $query->where('is_active', true)->where('is_available', true),
            'inactive' => $query->where('is_active', false),
            'unavailable' => $query->where('is_active', true)->where('is_available', false),
            default => null,
        };

        $products = $query->paginate(20)->withQueryString();
        return view('admin.catering.products.index', [...$this->layoutData($request), 'products' => $products, 'filters' => $filters]);
    }

    public function createProduct(Request $request)
    {
        return view('admin.catering.products.form', [...$this->layoutData($request), 'product' => new CateringProduct]);
    }

    public function storeProduct(SaveCateringProductRequest $request)
    {
        $data = $request->validated();
        $path = $request->file('image')?->store('catering/products', 'public');
        unset($data['image']);
        $data['image_path'] = $path;
        $data['is_active'] = $request->boolean('is_active');
        $data['is_available'] = $request->boolean('is_available');

        try {
            CateringProduct::query()->create($data);
        } catch (Throwable $exception) {
            if ($path) Storage::disk('public')->delete($path);
            throw $exception;
        }

        return to_route('admin.catering.products.index')->with('success', 'La formule a été ajoutée.');
    }

    public function editProduct(Request $request, CateringProduct $cateringProduct)
    {
        return view('admin.catering.products.form', [...$this->layoutData($request), 'product' => $cateringProduct]);
    }

    public function updateProduct(SaveCateringProductRequest $request, CateringProduct $cateringProduct)
    {
        $data = $request->validated();
        $newPath = $request->file('image')?->store('catering/products', 'public');
        unset($data['image']);
        if ($newPath) $data['image_path'] = $newPath;
        $data['is_active'] = $request->boolean('is_active');
        $data['is_available'] = $request->boolean('is_available');

        try {
            DB::transaction(fn () => $cateringProduct->update($data));
        } catch (Throwable $exception) {
            if ($newPath) Storage::disk('public')->delete($newPath);
            throw $exception;
        }

        // Existing image files are deliberately retained; historic order snapshots never depend on them.
        return to_route('admin.catering.products.index')->with('success', 'La formule a été mise à jour.');
    }

    public function toggleProduct(CateringProduct $cateringProduct)
    {
        $cateringProduct->update(['is_active' => ! $cateringProduct->is_active]);
        return back()->with('success', 'La visibilité de la formule a été mise à jour.');
    }

    public function settings(Request $request)
    {
        return view('admin.catering.settings', [...$this->layoutData($request), 'settings' => CateringSetting::current()]);
    }

    public function updateSettings(UpdateCateringSettingsRequest $request)
    {
        CateringSetting::current()->update($request->validated());
        return back()->with('success', 'Les paramètres de précommande ont été enregistrés.');
    }

    public function export(Request $request, CateringOrderSpreadsheet $spreadsheet): StreamedResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(array_column(CateringOrderStatus::cases(), 'value'))],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'exhibitor_id' => ['nullable', 'integer', 'exists:catering_orders,exhibitor_id'],
            'product_id' => ['nullable', 'integer', 'exists:catering_products,id'],
        ]);
        $query = CateringOrder::query()->with(['items', 'exhibitor']);
        $this->applyOrderFilters($query, $filters);
        $filename = 'REFRIGAIR_CATERING_'.now('Africa/Casablanca')->format('Ymd_His').'.xls';

        return $spreadsheet->download($query, $filename);
    }
    private function applyOrderFilters($query, array $filters): void
    {
        if (filled($filters['q'] ?? null)) {
            $term = '%'.addcslashes($filters['q'], '%_\\').'%';
            $query->where(fn ($builder) => $builder->where('reference', 'like', $term)->orWhere('exhibitor_company_snapshot', 'like', $term));
        }
        if (filled($filters['status'] ?? null)) $query->where('status', $filters['status']);
        if (filled($filters['date'] ?? null)) $query->whereDate('consumption_date', $filters['date']);
        if (filled($filters['exhibitor_id'] ?? null)) $query->where('exhibitor_id', $filters['exhibitor_id']);
        if (filled($filters['product_id'] ?? null)) $query->whereHas('items', fn ($items) => $items->where('catering_product_id', $filters['product_id']));
    }

    private function layoutData(Request $request): array
    {
        $admin = $request->user();
        return ['admin' => $admin, 'adminInitials' => $admin->initials];
    }
}
