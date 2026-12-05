<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class FinanceManagerController extends Controller
{
    public function index(Request $request): View
    {
        $financeUsers = User::query()
            ->where('role', UserRole::Finance)
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->input('search'));
                $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"));
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.finance.index', [
            'admin' => $request->user(),
            'adminInitials' => $request->user()->initials,
            'financeUsers' => $financeUsers,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.finance.form', [
            'admin' => $request->user(),
            'adminInitials' => $request->user()->initials,
            'financeUser' => new User(['is_active' => true]),
            'editing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);

        User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => UserRole::Finance,
            'is_active' => true,
        ]);

        return redirect()->route('admin.finance.index')->with('status', 'Le compte Finance a été créé.');
    }

    public function edit(Request $request, User $financeUser): View
    {
        $this->ensureFinance($financeUser);

        return view('admin.finance.form', [
            'admin' => $request->user(),
            'adminInitials' => $request->user()->initials,
            'financeUser' => $financeUser,
            'editing' => true,
        ]);
    }

    public function update(Request $request, User $financeUser): RedirectResponse
    {
        $this->ensureFinance($financeUser);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($financeUser->id)],
            'password' => ['nullable', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);

        $financeUser->fill(['name' => $data['name'], 'email' => $data['email']]);
        if (filled($data['password'] ?? null)) {
            $financeUser->password = $data['password'];
        }
        $financeUser->save();

        return redirect()->route('admin.finance.index')->with('status', 'Le compte Finance a été mis à jour.');
    }

    public function toggleAccess(User $financeUser): RedirectResponse
    {
        $this->ensureFinance($financeUser);
        $financeUser->forceFill(['is_active' => ! $financeUser->is_active])->save();

        return back()->with('status', $financeUser->is_active ? 'Compte Finance réactivé.' : 'Accès Finance révoqué.');
    }

    private function ensureFinance(User $user): void
    {
        abort_unless($user->role === UserRole::Finance, 404);
    }
}
