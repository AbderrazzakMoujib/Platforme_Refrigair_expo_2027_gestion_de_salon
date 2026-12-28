<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateVisibilityOptionRequest;
use App\Models\VisibilityOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class VisibilityOptionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:all,active,inactive'],
        ]);

        $query = VisibilityOption::query()->orderBy('name');
        if (filled($filters['search'] ?? null)) {
            $term = trim($filters['search']);
            $query->where(fn ($builder) => $builder
                ->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%"));
        }
        if (($filters['status'] ?? 'all') === 'active') {
            $query->where('is_active', true);
        } elseif (($filters['status'] ?? 'all') === 'inactive') {
            $query->where('is_active', false);
        }

        $options = $query->paginate(15)->withQueryString();
        $options->getCollection()->each(function (VisibilityOption $option): void {
            $path = $option->image_path;
            $option->setAttribute('image_url', $path && Storage::disk('public')->exists($path)
                ? Storage::disk('public')->url($path)
                : null);
        });

        return view('admin.visibility-options.index', [
            ...$this->layoutData($request),
            'options' => $options,
            'filters' => $filters,
            'stats' => [
                'total' => VisibilityOption::query()->count(),
                'active' => VisibilityOption::query()->where('is_active', true)->count(),
                'eur_missing' => VisibilityOption::query()->where('is_active', true)
                    ->where(fn ($query) => $query->whereNull('price_eur')->orWhere('price_eur', '<=', 0))->count(),
            ],
        ]);
    }

    public function edit(Request $request, VisibilityOption $visibilityOption): View
    {
        $path = $visibilityOption->image_path;
        $visibilityOption->setAttribute('image_url', $path && Storage::disk('public')->exists($path)
            ? Storage::disk('public')->url($path)
            : null);

        return view('admin.visibility-options.edit', [
            ...$this->layoutData($request),
            'option' => $visibilityOption,
        ]);
    }

    public function update(UpdateVisibilityOptionRequest $request, VisibilityOption $visibilityOption): RedirectResponse
    {
        $data = $request->validated();
        $uploadedPath = $request->file('image')?->store('visibility-options', 'public');

        try {
            DB::transaction(function () use ($visibilityOption, $data, $uploadedPath): void {
                $option = VisibilityOption::query()->lockForUpdate()->findOrFail($visibilityOption->id);
                $option->forceFill([
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'price_mad' => $data['price_mad'],
                    'price_eur' => $data['price_eur'] ?? null,
                    // Keep the legacy value synchronized for older read-only integrations.
                    'price_ht' => $data['price_mad'] ?? $option->price_ht,
                    'currency' => 'MAD',
                    'image_path' => $uploadedPath ?: $option->image_path,
                ])->save();
            });
        } catch (Throwable $exception) {
            if ($uploadedPath) {
                Storage::disk('public')->delete($uploadedPath);
            }

            throw $exception;
        }

        return redirect()->route('admin.visibility-options.index')->with('status', 'Option de visibilité enregistrée.');
    }

    public function toggle(Request $request, VisibilityOption $visibilityOption): RedirectResponse
    {
        abort_unless($request->user()?->is_active
            && in_array($request->user()?->role?->value, ['admin', 'responsable_technique'], true), 403);

        DB::transaction(function () use ($visibilityOption): void {
            $option = VisibilityOption::query()->lockForUpdate()->findOrFail($visibilityOption->id);
            $option->forceFill(['is_active' => ! $option->is_active])->save();
        });

        return back()->with('status', 'Disponibilité de la prestation mise à jour.');
    }

    private function layoutData(Request $request): array
    {
        $admin = $request->user();
        $initials = collect(preg_split('/\s+/', trim($admin->name)))
            ->filter()->take(2)->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'A';

        return ['admin' => $admin, 'adminInitials' => $initials];
    }
}
