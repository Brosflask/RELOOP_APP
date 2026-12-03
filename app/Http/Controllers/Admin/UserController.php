<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Admin user management: find people, see their roles and history. */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(RoleName::class)],
            'status' => ['nullable', Rule::in(['active', 'suspended'])],
        ]);

        $search = trim($filters['search'] ?? '');

        $users = User::query()
            ->with('roles')
            ->when($search !== '', function ($query) use ($search) {
                $phone = User::normalisePhone($search);
                $query->where(fn ($conditions) => $conditions
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->when($phone, fn ($phoneConditions) => $phoneConditions->orWhere('phone', 'like', "%{$phone}%")));
            })
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->whereHas('roles', fn ($roleQuery) => $roleQuery->where('name', $role)))
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->whereNull('suspended_at'))
            ->when(($filters['status'] ?? null) === 'suspended', fn ($query) => $query->whereNotNull('suspended_at'))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->displayPhone(),
                'roles' => $this->roles($user),
                'status' => $user->isSuspended() ? 'suspended' : 'active',
                'created_at' => $user->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $filters['role'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'roleOptions' => $this->roleOptions(),
            'counts' => [
                'total' => User::count(),
                'suspended' => User::whereNotNull('suspended_at')->count(),
            ],
        ]);
    }

    public function show(Request $request, User $user): Response
    {
        $user->load(['roles', 'profile']);

        $assigners = User::query()
            ->whereIn('id', $user->roles->pluck('pivot.assigned_by')->filter()->unique())
            ->pluck('name', 'id');

        $history = AuditLog::query()
            ->with('user:id,name')
            ->where(fn ($query) => $query
                ->where(fn ($subjectMatch) => $subjectMatch->where('subject_type', $user->getMorphClass())->where('subject_id', $user->id))
                ->orWhere('user_id', $user->id))
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (AuditLog $log) => AuditLogController::present($log));

        return Inertia::render('Admin/Users/Show', [
            'person' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->displayPhone(),
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'phone_verified_at' => $user->phone_verified_at?->toIso8601String(),
                'suspended_at' => $user->suspended_at?->toIso8601String(),
                'status' => $user->isSuspended() ? 'suspended' : 'active',
                'created_at' => $user->created_at?->toIso8601String(),
                'roles' => $user->roles->sortBy('id')->values()->map(fn (Role $role) => [
                    'value' => $role->name->value,
                    'label' => $role->name->label(),
                    'assigned_by' => $role->pivot->assigned_by ? ($assigners[$role->pivot->assigned_by] ?? 'Deleted user') : null,
                    'assigned_at' => $role->pivot->created_at?->toIso8601String(),
                ]),
                'is_me' => $user->is($request->user()),
            ],
            'roleOptions' => $this->roleOptions(),
            'history' => $history,
            'profile' => VerificationController::presentProfile($user->profile),
            'verifications' => $user->verifications()->with('reviewer:id,name')->latest('id')->get()
                ->map(fn ($verification) => VerificationController::summary($verification)),
        ]);
    }

    /** Confirm someone's email by hand, for example when they never got the link. */
    public function confirmEmail(Request $request, User $user, AuditService $audit): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return back()->with('success', "{$user->name}'s email is already confirmed.");
        }

        $user->markEmailAsVerified();
        $audit->record($request->user()->id, 'user.email_confirmed_by_admin', $user, ['email' => $user->email]);

        return back()->with('success', "{$user->name}'s email is now confirmed.");
    }

    private function roles(User $user): array
    {
        return $user->roles->sortBy('id')->values()->map(fn (Role $role) => ['value' => $role->name->value, 'label' => $role->name->label()])->all();
    }

    private function roleOptions(): array
    {
        return array_map(fn (RoleName $roleName) => ['value' => $roleName->value, 'label' => $roleName->label()], RoleName::cases());
    }
}
