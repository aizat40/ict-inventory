<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveManagedUserRequest;
use App\Models\Contractor;
use App\Models\User;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserManagementController
{
    public function index(Request $request): View
    {
        return $this->directory($request);
    }

    public function show(Request $request, User $user): View
    {
        return $this->directory($request, $user->load('contractor')->loadCount('assignedProjects'));
    }

    public function store(SaveManagedUserRequest $request): RedirectResponse
    {
        return $this->save($request);
    }

    public function update(SaveManagedUserRequest $request, User $user): RedirectResponse
    {
        return $this->save($request, $user);
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['bail', 'required', 'string', 'current_password:web'],
            'password' => SaveManagedUserRequest::passwordRules(),
        ]);

        $response = $this->write(function () use ($request, $user, $data): void {
            $this->lockActiveAdmins($request);
            $target = User::query()->lockForUpdate()->findOrFail($user->id);
            Password::broker()->deleteToken($target);
            $target->password = $data['password'];
            $this->revokeAccess($target);
        }, 'Password reset successfully.');

        if (session()->has('notice') && $user->is($request->user())) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return to_route('login')->with('status', 'Password reset. Sign in with your new password.');
        }

        return $response;
    }

    public function disable(Request $request, User $user): RedirectResponse
    {
        return $this->changeStatus($request, $user, false);
    }

    public function enable(Request $request, User $user): RedirectResponse
    {
        return $this->changeStatus($request, $user, true);
    }

    private function directory(Request $request, ?User $selected = null): View
    {
        $term = mb_substr(trim($request->string('q', '', strict: true)->toString()), 0, 255);
        $role = $request->string('role', '', strict: true)->toString();
        $status = $request->string('status', '', strict: true)->toString();
        $contractor = $request->string('contractor', '', strict: true)->toString();
        $query = User::query()->with('contractor')->withCount('assignedProjects')->orderBy('name')->orderBy('id');

        if ($term !== '') {
            $query->where(fn ($search) => $search->whereLike('name', '%'.$term.'%')->orWhereLike('email', '%'.$term.'%'));
        }
        if ($role === 'unassigned') {
            $query->whereNull('role');
        } elseif (isset(User::ROLE_LABELS[$role])) {
            $query->where('role', $role);
        }
        if (in_array($status, ['active', 'disabled'], true)) {
            $status === 'disabled' ? $query->whereNotNull('disabled_at') : $query->whereNull('disabled_at');
        }
        if (ctype_digit($contractor)) {
            $query->where('contractor_id', $contractor);
        }

        $filters = array_filter(['q' => $term, 'role' => $role, 'status' => $status, 'contractor' => $contractor], fn ($value) => $value !== '');
        $counts = User::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');

        return view('super-admin.users', [
            'users' => $query->paginate(10)->appends($filters),
            'filters' => $filters,
            'total' => $counts->sum(),
            'counts' => $counts,
            'disabledCount' => User::whereNotNull('disabled_at')->count(),
            'contractors' => Contractor::withTrashed()->orderBy('company_name')->get(['id', 'company_name', 'status', 'deleted_at']),
            'selected' => $selected,
            'mode' => $selected
                ? match ($request->query('mode')) { 'edit' => 'edit', 'password' => 'password', 'disable' => 'disable', 'enable' => 'enable', default => 'view' }
                : ($request->query('mode') === 'add' ? 'add' : null),
        ]);
    }

    private function save(SaveManagedUserRequest $request, ?User $user = null): RedirectResponse
    {
        $data = $request->validated();

        return $this->write(function () use ($request, $user, $data): void {
            $admins = $this->lockActiveAdmins($request);
            $target = $user ? User::query()->lockForUpdate()->findOrFail($user->id) : new User;
            if ($data['role'] === 'super_admin' && $target->role !== 'super_admin' && empty($data['confirm_super_admin'])) {
                throw ValidationException::withMessages(['confirm_super_admin' => 'Confirm the Super Admin access grant.']);
            }
            $this->protectAdmin($request, $target, $admins, $data['role'] === 'super_admin' && $data['status'] === 'active');
            $contractorId = $data['role'] === 'contractor_admin' ? (int) $data['contractor_id'] : null;
            $this->validateAssignment($data['role'], $contractorId);
            $emailChanged = $target->exists && $target->email !== $data['email'];
            if ($emailChanged) {
                Password::broker()->deleteToken($target);
            }
            if ($target->exists && $target->role === 'user' && $data['role'] !== 'user') {
                $target->assignedProjects()->detach();
            }
            $target->fill(Arr::only($data, ['name', 'email', 'password']));
            if ($emailChanged) {
                Password::broker()->deleteToken($target);
                $target->email_verified_at = null;
            }
            $target->forceFill([
                'role' => $data['role'],
                'contractor_id' => $contractorId,
                'disabled_at' => $data['status'] === 'disabled' ? ($target->disabled_at ?? now()) : null,
            ]);

            if ($target->exists && $target->isDirty(['role', 'contractor_id', 'disabled_at', 'email'])) {
                $this->revokeAccess($target);
            } else {
                $target->save();
            }
        }, $user ? 'User updated successfully.' : 'User created successfully.');
    }

    private function changeStatus(Request $request, User $user, bool $enable): RedirectResponse
    {
        return $this->write(function () use ($request, $user, $enable): void {
            $admins = $this->lockActiveAdmins($request);
            $target = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->protectAdmin($request, $target, $admins, $enable && $target->role === 'super_admin');
            if ($enable) {
                $this->validateAssignment($target->role, $target->contractor_id);
            }
            $target->disabled_at = $enable ? null : ($target->disabled_at ?? now());
            if ($target->isDirty('disabled_at')) {
                $this->revokeAccess($target);
            }
        }, $enable ? 'Account enabled.' : 'Account disabled.');
    }

    private function validateAssignment(?string $role, ?int $contractorId): void
    {
        if (! isset(User::ROLE_LABELS[$role])) {
            throw ValidationException::withMessages(['role' => 'Assign a supported role before enabling this account.']);
        }

        $valid = $role === 'contractor_admin'
            ? Contractor::query()->lockForUpdate()->find($contractorId)?->status === 'active'
            : $contractorId === null;

        if (! $valid) {
            throw ValidationException::withMessages(['contractor_id' => 'Select a valid active contractor for this role.']);
        }
    }

    private function lockActiveAdmins(Request $request): array
    {
        $admins = User::where('role', 'super_admin')->whereNull('disabled_at')->orderBy('id')->lockForUpdate()->pluck('id')->all();
        abort_unless(in_array($request->user()->id, $admins, true), 403);

        return $admins;
    }

    private function protectAdmin(Request $request, User $target, array $admins, bool $willRemainAdmin): void
    {
        if (! $willRemainAdmin && ($target->is($request->user()) || $admins === [$target->id])) {
            throw ValidationException::withMessages(['account' => 'You cannot remove your own administrative access or the last active Super Admin.']);
        }
    }

    private function revokeAccess(User $user): void
    {
        $user->remember_token = null;
        $user->save();
        $user->revokeDatabaseSessions();
    }

    private function write(Closure $operation, string $notice): RedirectResponse
    {
        try {
            DB::transaction($operation, 3);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['email' => 'The email address is already in use.'])->withInput(request()->except('password', 'password_confirmation', 'current_password'));
        } catch (QueryException) {
            Log::warning('User management write failed.');
            return back()->with('operationError', 'The change could not be saved. Try again.');
        }

        return to_route('super-admin.users.index')->with('notice', $notice);
    }
}
