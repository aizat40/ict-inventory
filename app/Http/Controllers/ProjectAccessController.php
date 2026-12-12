<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveProjectAccessRequest;
use App\Models\Contractor;
use App\Models\Device;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProjectAccessController
{
    public function index(Request $request): View
    {
        $regular = User::query()->where('role', 'user');
        $effective = fn ($query) => $query->whereNull('users.disabled_at')->whereHas('assignedProjects', fn ($project) => $project->eligibleForAssignment());
        $userFilters = $this->filters($request, ['user_q', 'account', 'access']);
        $directory = (clone $regular)->withCount('assignedProjects')
            ->withCount(['assignedProjects as eligible_count' => fn ($query) => $query->eligibleForAssignment()]);
        if ($term = $userFilters['user_q'] ?? null) {
            $directory->where(fn ($query) => $query->whereLike('name', '%'.$term.'%')->orWhereLike('email', '%'.$term.'%'));
        }
        match ($userFilters['account'] ?? null) {
            'active' => $directory->whereNull('disabled_at'),
            'disabled' => $directory->whereNotNull('disabled_at'),
            default => null,
        };
        match ($userFilters['access'] ?? null) {
            'with' => $directory->where($effective),
            'without' => $directory->whereNotIn('users.id', (clone $regular)->where($effective)->select('users.id')),
            default => null,
        };

        $selected = $request->filled('user') ? $regular->clone()->findOrFail($request->integer('user')) : null;
        $assignments = $selected ? $this->assignments($selected->id) : collect();
        $stats = $selected ? $this->panelStats($selected, $assignments) : [];
        $total = $regular->count();
        $with = (clone $regular)->where($effective)->count();

        return view('super-admin.project-access', [
            'users' => $directory->orderBy('name')->orderBy('id')->paginate(10, pageName: 'users_page')->appends($userFilters + ($selected ? ['user' => $selected->id] : [])),
            'selected' => $selected,
            'userFilters' => $userFilters,
            'revision' => $this->revision($assignments),
            'assignedIds' => $assignments->pluck('project_id')->all(),
            'stats' => $stats,
            'totals' => ['Total Regular Users' => $total, 'Users with Project Access' => $with,
                'Users without Project Access' => $total - $with,
                'Total Project Assignments' => DB::table('user_project_access')->join('users', 'users.id', '=', 'user_project_access.user_id')->where('users.role', 'user')->count()],
            'projectPanel' => $selected ? $this->projectPanel($request, $selected) : null,
        ]);
    }

    public function projects(Request $request, User $user): View
    {
        abort_unless($user->role === 'user', 404);

        return $this->projectPanel($request, $user);
    }

    public function update(SaveProjectAccessRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();
        $grant = array_map('intval', $data['grant'] ?? []);
        $revoke = array_map('intval', $data['revoke'] ?? []);

        if (array_intersect($grant, $revoke)) {
            throw ValidationException::withMessages(['grant' => 'A project cannot be granted and revoked in the same save.']);
        }

        try {
            $result = DB::transaction(function () use ($request, $user, $data, $grant, $revoke): array {
                $actor = User::query()->lockForUpdate()->find($request->user()->id);
                abort_unless($actor?->role === 'super_admin' && $actor->disabled_at === null, 403);

                $target = User::query()->lockForUpdate()->findOrFail($user->id);
                abort_unless($target->role === 'user', 404);
                $current = $this->assignments($target->id);
                abort_unless(hash_equals($this->revision($current), $data['revision']), 409, 'Permissions changed. Reload the page and review your selections.');

                $assigned = $current->pluck('project_id')->map(fn ($id) => (int) $id)->all();
                $additions = array_diff($grant, $assigned);
                if ($additions && $target->disabled_at !== null) {
                    throw ValidationException::withMessages(['grant' => 'Enable this account before granting access.']);
                }

                $projects = Project::query()->whereKey($grant)->orderBy('id')->lockForUpdate()->get();
                $contractors = Contractor::query()->whereKey($projects->pluck('contractor_id')->unique()->all())
                    ->where('status', 'active')->orderBy('id')->lockForUpdate()->pluck('id')->all();
                if ($projects->count() !== count($grant) || $projects->contains(fn ($project) => !in_array($project->contractor_id, $contractors, true))) {
                    throw ValidationException::withMessages(['grant' => 'Choose existing projects under active contractors.']);
                }

                if (array_diff($revoke, $assigned)) {
                    throw ValidationException::withMessages(['revoke' => 'Only currently assigned projects can be revoked.']);
                }
                if ($revoke) {
                    $target->assignedProjects()->detach($revoke);
                }
                if ($additions) {
                    $target->assignedProjects()->attach($additions, ['assigned_by' => $actor->id]);
                }

                return ['revision' => $this->revision($this->assignments($target->id)), 'granted' => count($additions), 'revoked' => count($revoke)];
            }, 3);
        } catch (QueryException) {
            Log::warning('Project permission save failed.');

            return response()->json(['message' => 'Permissions could not be saved. Try again.'], 503);
        }

        return response()->json($result);
    }

    private function assignments(int $user): Collection
    {
        return DB::table('user_project_access')->where('user_id', $user)->orderBy('project_id')->get(['id', 'project_id', 'assigned_by', 'created_at']);
    }

    private function revision(Collection $assignments): string
    {
        return hash('sha256', $assignments->toJson());
    }

    private function panelStats(User $user, Collection $assignments): array
    {
        $projectIds = Project::visibleTo($user)->select('projects.id');

        return [
            'assigned' => $assignments->count(),
            'effective' => Project::visibleTo($user)->count(),
            'devices' => Device::query()->whereIn('project_id', $projectIds)->count(),
        ];
    }

    private function projectPanel(Request $request, User $user): View
    {
        $filters = $this->filters($request, ['q', 'contractor', 'agency', 'state']);
        $assignment = fn ($query) => $query->where('users.id', $user->id);
        $projects = Project::query()->with('contractor')->withCount('devices')->withExists(['assignedUsers as assigned' => $assignment]);
        $available = fn ($query) => $query->eligibleForAssignment();
        $projects->where(fn ($query) => $query->where($available)->orWhereHas('assignedUsers', $assignment));

        if (isset($filters['q'])) {
            $like = '%'.$filters['q'].'%';
            $projects->where(fn ($query) => $query->whereLike('project_title', $like)->orWhereLike('contract_number', $like)
                ->orWhereLike('agency', $like)->orWhereHas('contractor', fn ($contractor) => $contractor->whereLike('company_name', $like)));
        }
        if (ctype_digit($filters['contractor'] ?? '')) {
            $projects->where('contractor_id', $filters['contractor']);
        }
        if (isset($filters['agency'])) {
            $projects->where('agency', $filters['agency']);
        }
        match ($filters['state'] ?? null) {
            'assigned' => $projects->whereHas('assignedUsers', $assignment),
            'unassigned' => $projects->whereDoesntHave('assignedUsers', $assignment),
            'restricted' => $projects->whereHas('assignedUsers', $assignment)->when(!$user->disabled_at, fn ($query) => $query->whereDoesntHave('contractor', fn ($c) => $c->whereNull('contractors.deleted_at')->where('status', 'active'))),
            default => null,
        };

        return view('super-admin.project-access-options', [
            'projects' => $projects->orderBy('contractor_id')->orderBy('project_title')->orderBy('id')->paginate(10)->appends($filters),
            'filters' => $filters,
            'target' => $user,
            'contractors' => Contractor::withTrashed()->orderBy('company_name')->get(['id', 'company_name']),
            'agencies' => Project::distinct()->orderBy('agency')->pluck('agency'),
        ]);
    }

    private function filters(Request $request, array $keys): array
    {
        $filters = [];
        foreach ($keys as $key) {
            $value = mb_substr(trim($request->string($key, '', strict: true)->toString()), 0, 255);
            if ($value !== '') {
                $filters[$key] = $value;
            }
        }

        return $filters;
    }
}
