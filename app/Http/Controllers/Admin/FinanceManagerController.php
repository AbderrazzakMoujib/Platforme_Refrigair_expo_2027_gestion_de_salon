<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function store(Request $request, AccountInvitationService $invitations): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);

        [$financeUser, $issued] = DB::transaction(function () use ($data, $invitations): array {
            $financeUser = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => null,
                'role' => UserRole::Finance,
                'is_active' => true,
            ]);

            return [$financeUser, $invitations->issueFor($financeUser)];
        });

        $sent = $invitations->deliver($issued['invitation'], $issued['token']);

        return redirect()->route('admin.finance.index')->with(
            $sent ? 'status' : 'warning',
            $sent ? 'Le compte Finance a été créé et une invitation a été envoyée.' : 'Le compte est créé, mais le courriel a échoué. Renvoyez l’invitation depuis la liste.'
        );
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

    public function toggleAccess(User $financeUser, AccountInvitationService $invitations): RedirectResponse
    {
        $this->ensureFinance($financeUser);
        $isDeactivating = $financeUser->is_active;
        $financeUser->forceFill(['is_active' => ! $isDeactivating])->save();

        if ($isDeactivating) {
            $invitations->revokeOutstanding($financeUser);
        }

        return back()->with('status', $financeUser->is_active ? 'Compte Finance réactivé.' : 'Accès Finance révoqué.');
    }

    public function resendInvitation(User $financeUser, AccountInvitationService $invitations): RedirectResponse
    {
        $this->ensureFinance($financeUser);
        $issued = $invitations->prepareResend($financeUser);

        if (! isset($issued['invitation'])) {
            return back()->with('warning', match ($issued['reason'] ?? '') {
                'activated' => 'Ce compte est déjà activé.',
                'disabled' => 'Réactivez le compte avant de renvoyer une invitation.',
                'recent' => 'Une invitation vient d’être envoyée. Réessayez dans une minute.',
                default => 'Cette invitation ne peut pas être renvoyée.',
            });
        }

        $sent = $invitations->deliver($issued['invitation'], $issued['token']);

        return back()->with($sent ? 'status' : 'warning', $sent
            ? 'Invitation Finance envoyée.'
            : 'Le courriel n’a pas pu être envoyé. Vérifiez le SMTP puis réessayez.');
    }

    private function ensureFinance(User $user): void
    {
        abort_unless($user->role === UserRole::Finance, 404);
    }
}
