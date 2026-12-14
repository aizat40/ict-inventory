<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContractorProjectRequest;
use App\Models\Contractor;
use App\Models\Device;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContractorProjectController
{
    private const SORTS = [
        'newest' => ['created_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
        'title' => ['project_title', 'asc'],
        'contract' => ['contract_number', 'asc'],
    ];

    public function index(Request $request): View
    {
        return $this->directory($request);
    }

    public function show(Request $request, string $project): View
    {
        $selected = $this->ownedProjects($request->user())->with('creator:id,name')
            ->withCount('devices')->whereKey($project)->firstOrFail();

        return $this->directory($request, $selected);
    }

    public function store(StoreContractorProjectRequest $request): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request): void {
                $account = $this->lockAccount($request->user());
                $this->lockActiveCompany($account);
                $project = new Project($request->validated());
                $project->contractor_id = $account->contractor_id;
                $project->created_by = $account->id;
                if (Project::contractNumberExists($account->contractor_id, $project->contract_number)) {
                    throw ValidationException::withMessages([
                        'contract_number' => 'This contract number is already registered for your company.',
                    ]);
                }
                $project->save();
            }, 3);
        } catch (ValidationException $error) {
            return $this->addDialog($request)->withErrors($error->errors());
        } catch (UniqueConstraintViolationException) {
            return $this->addDialog($request)->withErrors([
                'contract_number' => 'This contract number is already registered for your company.',
            ]);
        } catch (QueryException) {
            Log::warning('Contractor project creation failed.');

            return $this->addDialog($request)->with('operationError', 'The project could not be saved. Please try again.');
        }

        return to_route('contractor.projects.index')->with('notice', 'Project created successfully.');
    }

    public function destroy(Request $request, string $project): RedirectResponse
    {
        $confirmation = fn () => to_route('contractor.projects.show', ['project' => $project, 'mode' => 'delete']);

        try {
            $deleted = DB::transaction(function () use ($request, $project): bool {
                $account = $this->lockAccount($request->user());
                // Lock project before contractor to match device and project-access writes.
                $record = Project::query()->where('contractor_id', $account->contractor_id)
                    ->whereKey($project)->lockForUpdate()->firstOrFail();
                $this->lockActiveCompany($account);

                return ! $record->hasDependentRecords() && (bool) $record->delete();
            }, 3);
        } catch (QueryException) {
            Log::warning('Contractor project deletion failed.');

            return $confirmation()->with('operationError', 'The project could not be deleted. Please try again.');
        }

        if (! $deleted) {
            return $confirmation()->with('operationError', 'This project has dependent device or project access records. Deletion is blocked.');
        }

        return to_route('contractor.projects.index')->with('notice', 'Project deleted successfully.');
    }

    private function directory(Request $request, ?Project $selected = null): View
    {
        $account = $request->user();
        $term = $this->filter($request, 'q');
        $agency = $this->filter($request, 'agency');
        $sort = $this->filter($request, 'sort');
        $sort = array_key_exists($sort, self::SORTS) ? $sort : 'newest';
        $filters = array_filter([
            'q' => $term, 'agency' => $agency, 'sort' => $sort === 'newest' ? '' : $sort,
        ], fn ($value) => $value !== '');

        $scope = $this->ownedProjects($account);
        $aggregate = (clone $scope)->toBase()
            ->selectRaw('COUNT(*) AS projects, COUNT(DISTINCT LOWER(TRIM(agency))) AS agencies')->first();
        $deviceCount = Device::query()->whereIn('project_id', (clone $scope)->select('projects.id'))->count();
        $agencyOptions = (clone $scope)->toBase()->selectRaw('MIN(agency) AS agency')
            ->groupByRaw('LOWER(TRIM(agency))')->orderBy('agency')->pluck('agency');

        $query = (clone $scope)->withCount('devices');
        if ($term !== '') {
            $query->where(fn ($search) => $search
                ->whereLike('project_title', '%'.$term.'%')
                ->orWhereLike('contract_number', '%'.$term.'%')
                ->orWhereLike('agency', '%'.$term.'%'));
        }
        if ($agency !== '') {
            $query->whereRaw('LOWER(TRIM(agency)) = LOWER(?)', [$agency]);
        }
        [$column, $direction] = self::SORTS[$sort];
        $query->orderBy($column, $direction)->orderBy('id', $direction);
        $mode = $request->query('mode');

        return view('contractor.projects', [
            'contractor' => $account->contractor,
            'projects' => $query->paginate(10)->withPath(route('contractor.projects.index'))->appends($filters),
            'totals' => ['projects' => (int) $aggregate->projects, 'agencies' => (int) $aggregate->agencies, 'devices' => $deviceCount],
            'agencyOptions' => $agencyOptions,
            'filters' => $filters,
            'term' => $term,
            'agency' => $agency,
            'sort' => $sort,
            'selected' => $selected,
            'mode' => $selected ? ($mode === 'delete' ? 'delete' : 'view') : ($mode === 'add' ? 'add' : null),
            'deletionBlocked' => $selected && $mode === 'delete' && $selected->hasDependentRecords(),
        ]);
    }

    private function ownedProjects(User $account): Builder
    {
        return Project::visibleTo($account)->where('projects.contractor_id', $account->contractor_id);
    }

    private function filter(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? mb_substr(trim($value), 0, 255) : '';
    }

    private function lockAccount(User $current): User
    {
        $account = User::query()->lockForUpdate()->find($current->id);
        abort_unless($account && $account->role === 'contractor_admin' && $account->disabled_at === null
            && $account->contractor_id && $account->sessionFingerprint() === $current->sessionFingerprint(), 403);

        return $account;
    }

    private function lockActiveCompany(User $account): void
    {
        $company = Contractor::query()->lockForUpdate()->find($account->contractor_id);
        abort_unless($company?->status === 'active', 403);
    }

    private function addDialog(StoreContractorProjectRequest $request): RedirectResponse
    {
        return to_route('contractor.projects.index', ['mode' => 'add'])
            ->withInput($request->only('project_title', 'contract_number', 'agency'));
    }
}
