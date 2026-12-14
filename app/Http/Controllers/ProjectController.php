<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveProjectRequest;
use App\Models\Contractor;
use App\Models\Device;
use App\Models\Project;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use Illuminate\View\View;

class ProjectController
{
    private const SORTS = ['newest' => ['created_at', 'desc'], 'oldest' => ['created_at', 'asc'], 'title' => ['project_title', 'asc'], 'contract' => ['contract_number', 'asc']];

    public function index(Request $request): View
    {
        return $this->directory($request);
    }

    public function show(Request $request, Project $project): View
    {
        return $this->directory($request, $project->load('contractor', 'creator'));
    }

    public function store(SaveProjectRequest $request): RedirectResponse
    {
        return $this->save($request, new Project);
    }

    public function update(SaveProjectRequest $request, Project $project): RedirectResponse
    {
        return $this->save($request, $project);
    }

    public function destroy(Project $project): RedirectResponse
    {
        try {
            $deleted = DB::transaction(function () use ($project): bool {
                $record = Project::query()->lockForUpdate()->findOrFail($project->id);
                if ($record->hasDependentRecords()) {
                    return false;
                }

                return (bool) $record->delete();
            }, 3);

            if (! $deleted) {
                return back()->with('operationError', 'This project still has dependent device or access records. Deletion is blocked until they are removed through the approved module.');
            }
        } catch (QueryException) {
            Log::warning('Project deletion failed.');

            return back()->with('operationError', 'The project could not be deleted. Please try again.');
        }

        return to_route('super-admin.projects.index')->with('notice', 'Project deleted successfully.');
    }

    private function directory(Request $request, ?Project $selected = null): View
    {
        $term = mb_substr(trim($request->string('q', '', strict: true)->toString()), 0, 255);
        $contractor = $request->string('contractor', '', strict: true)->toString();
        $agency = $request->string('agency', '', strict: true)->toString();
        $sort = $request->string('sort', '', strict: true)->toString();
        $sort = isset(self::SORTS[$sort]) ? $sort : 'newest';

        $aggregate = (array) Project::query()->toBase()
            ->selectRaw('count(*) as projects, count(distinct contractor_id) as contractors')
            ->selectRaw('count(distinct lower(trim(agency))) as agencies')->first();
        $deviceCounts = Device::query()->selectRaw('project_id, count(*) as total')->groupBy('project_id')->pluck('total', 'project_id');
        $deviceTotal = $deviceCounts->sum();

        $query = Project::query()->with('contractor', 'creator');
        if ($term !== '') {
            $query->where(fn ($search) => $search
                ->orWhereLike('project_title', '%'.$term.'%')
                ->orWhereLike('contract_number', '%'.$term.'%')
                ->orWhereLike('agency', '%'.$term.'%')
                ->orWhereHas('contractor', fn ($c) => $c->whereLike('company_name', '%'.$term.'%')));
        }
        if (ctype_digit($contractor)) {
            $query->where('contractor_id', (int) $contractor);
        }
        if ($agency !== '') {
            $query->whereRaw('LOWER(TRIM(agency)) = ?', [Project::agencyKey($agency)]);
        }
        [$column, $direction] = self::SORTS[$sort];
        $query->orderBy($column, $direction)->orderBy('id', $direction === 'desc' ? 'desc' : 'asc');

        $filters = array_filter(['q' => $term, 'contractor' => $contractor, 'agency' => $agency, 'sort' => $sort !== 'newest' ? $sort : ''], fn ($value) => $value !== '');
        $rankedAgencies = Project::query()->toBase()->selectRaw(
            'TRIM(agency) AS agency, ROW_NUMBER() OVER (PARTITION BY LOWER(TRIM(agency)) ORDER BY created_at IS NULL, created_at, id) AS agency_rank'
        );
        $agencyOptions = DB::query()->fromSub($rankedAgencies, 'ranked_agencies')
            ->where('agency_rank', 1)->orderBy('agency')->pluck('agency');

        return view('super-admin.projects', [
            'projects' => $query->paginate(10)->appends($filters),
            'filters' => $filters,
            'sort' => $sort,
            'term' => $term,
            'contractor' => $contractor,
            'agency' => $agency,
            'totals' => [
                'projects' => (int) ($aggregate['projects'] ?? 0),
                'contractors' => (int) ($aggregate['contractors'] ?? 0),
                'agencies' => (int) ($aggregate['agencies'] ?? 0),
                'devices' => $deviceTotal,
            ],
            'deviceCounts' => $deviceCounts,
            'contractorOptions' => Contractor::withTrashed()
                ->whereHas('projects')->orWhere(fn ($active) => $active->whereNull('deleted_at')->where('status', 'active'))
                ->orderBy('company_name')->orderBy('id')->get(['id', 'company_name', 'status', 'deleted_at'])->unique('id')->values(),
            'agencyOptions' => $agencyOptions,
            'selected' => $selected,
            'assignedUsersCount' => $selected?->assignedUsers()->where('users.role', 'user')->count(),
            'mode' => $selected
                ? match ($request->query('mode')) {
                    'edit' => 'edit', 'delete' => 'delete', default => 'view'
                }
                : ($request->query('mode') === 'add' ? 'add' : null),
        ]);
    }

    private function save(SaveProjectRequest $request, Project $project): RedirectResponse
    {
        $editing = $project->exists;
        $data = $request->validated();
        $transferred = $editing && (int) $data['contractor_id'] !== (int) $project->contractor_id;

        try {
            DB::transaction(function () use ($request, $project, $data, $editing, $transferred): void {
                $target = $editing ? Project::query()->lockForUpdate()->findOrFail($project->id) : $project;
                if ($editing && (int) $data['contractor_id'] !== (int) $target->contractor_id
                    && ((Project::deviceCount($target->id) ?? 0) > 0 || (Project::accessCount($target->id) ?? 0) > 0)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'contractor_id' => 'This project has dependent device or access records.',
                    ]);
                }
                $target->fill($data);
                if (! $editing) {
                    $target->forceFill(['created_by' => $request->user()->getKey()]);
                }
                $target->save();
                if ($transferred) {
                    Log::info('Project ownership transferred.', ['project' => $target->getKey()]);
                }
            }, 3);
        } catch (QueryException) {
            Log::warning('Project save failed.');

            return back()->withInput()->with('operationError', 'The project could not be saved. Please try again.');
        }

        return to_route('super-admin.projects.index')->with('notice', $transferred
            ? 'Project updated and transferred to the selected contractor.'
            : ($editing ? 'Project updated successfully.' : 'Project created successfully.'));
    }
}
