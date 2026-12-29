<?php

namespace App\Http\Controllers;

use App\Enums\CateringOrderStatus;
use App\Models\CateringOrder;
use App\Models\CateringSetting;
use App\Models\Exhibitor;
use App\Services\CateringOrderSpreadsheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommercialCateringController extends Controller
{
    public function index(Request $request): View
    {
        $commercial = $request->user();
        abort_unless($commercial->is_active && $commercial->role?->value === 'commercial', 403);

        $filters = $this->validatedFilters($request, $commercial->id);
        $query = $this->portfolioQuery((int) $commercial->id)->with([
            'items.product', 'items.financeOrderItem.order.invoice', 'items.financeOrderItem.order.payment', 'exhibitor:id,company_name,commercial_id,logo,stand_number',
        ])->withCount('items');
        $this->applyFilters($query, $filters);

        $base = $this->portfolioQuery((int) $commercial->id);
        $stats = [
            'total' => (clone $base)->count(),
            'confirmed' => (clone $base)->where('status', CateringOrderStatus::Confirmed->value)->count(),
            'cancelled' => (clone $base)->where('status', CateringOrderStatus::Cancelled->value)->count(),
            'invoice_pending' => (clone $base)->whereHas('items.financeOrderItem.order.invoice', fn (Builder $invoices) => $invoices->whereIn('status', ['requested', 'approved']))->count(),
        ];
        $exhibitors = Exhibitor::query()->where('commercial_id', $commercial->id)
            ->whereHas('cateringOrders')->orderBy('company_name')->get(['id', 'company_name']);
        $settings = CateringSetting::current();

        return view('commercial.catering.orders.index', [
            'commercial' => $commercial,
            'commercialInitials' => $commercial->initials,
            'orders' => $query->latest('id')->paginate(15)->withQueryString(),
            'filters' => $filters,
            'exhibitors' => $exhibitors,
            'settings' => $settings,
            'stats' => $stats,
        ]);
    }

    public function show(Request $request, int $cateringOrder): View
    {
        $commercial = $request->user();
        abort_unless($commercial->is_active && $commercial->role?->value === 'commercial', 403);

        $order = $this->portfolioQuery((int) $commercial->id)
            ->with(['items.product', 'items.financeOrderItem.order.invoice', 'items.financeOrderItem.order.payment', 'exhibitor:id,company_name,commercial_id,logo,stand_number', 'events.actor:id,name'])
            ->whereKey($cateringOrder)->firstOrFail();

        return view('commercial.catering.orders.show', [
            'commercial' => $commercial,
            'commercialInitials' => $commercial->initials,
            'order' => $order,
        ]);
    }

    public function export(Request $request, CateringOrderSpreadsheet $spreadsheet): StreamedResponse
    {
        $commercial = $request->user();
        abort_unless($commercial->is_active && $commercial->role?->value === 'commercial', 403);

        $filters = $this->validatedFilters($request, $commercial->id);
        $query = $this->portfolioQuery((int) $commercial->id)->with('items');
        $this->applyFilters($query, $filters);
        $filename = 'REFRIGAIR_CATERING_PORTEFEUILLE_'.now('Africa/Casablanca')->format('Ymd_His').'.xls';

        return $spreadsheet->download($query, $filename);
    }

    private function portfolioQuery(int $commercialId): Builder
    {
        return CateringOrder::query()->whereHas('exhibitor', fn (Builder $exhibitors) => $exhibitors->where('commercial_id', $commercialId));
    }

    /** @return array{q?:string,status?:string,date?:string,exhibitor_id?:string} */
    private function validatedFilters(Request $request, int $commercialId): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(array_column(CateringOrderStatus::cases(), 'value'))],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'exhibitor_id' => ['nullable', 'integer', Rule::exists('exhibitors', 'id')->where('commercial_id', $commercialId)],
        ]);
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if (filled($filters['q'] ?? null)) {
            $term = '%'.addcslashes(trim($filters['q']), '%_\\').'%';
            $query->where(fn (Builder $builder) => $builder
                ->where('reference', 'like', $term)
                ->orWhere('exhibitor_company_snapshot', 'like', $term)
                ->orWhereHas('exhibitor', fn (Builder $exhibitors) => $exhibitors->where('company_name', 'like', $term)));
        }
        if (filled($filters['status'] ?? null)) $query->where('status', $filters['status']);
        if (filled($filters['date'] ?? null)) $query->whereDate('consumption_date', $filters['date']);
        if (filled($filters['exhibitor_id'] ?? null)) $query->where('exhibitor_id', $filters['exhibitor_id']);
    }
}
