<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceType;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssignedProjectsController
{
    private const SORTS = [
        'assigned' => ['access_granted_at', 'desc'],
        'title' => ['projects.project_title', 'asc'],
        'contract' => ['projects.contract_number', 'asc'],
        'devices' => ['devices_count', 'desc'],
    ];

    public function index(Request $request): View
    {
        return $this->directory($request);
    }

    public function show(Request $request, string $project): View
    {
        return $this->directory($request, $project);
    }

    private function directory(Request $request, ?string $project = null): View
    {
        $account = $request->user();
        $scope = Project::assignedToRegularUser($account);
        $records = (clone $scope)
            ->join('user_project_access as grant', 'grant.project_id', '=', 'projects.id')
            ->where('grant.user_id', $account->id)
            ->select('projects.*', 'grant.created_at as access_granted_at')
            ->withCasts(['access_granted_at' => 'datetime'])
            ->with('contractor:id,company_name')->withCount('devices');

        $selected = $project === null ? null : (clone $records)->whereKey($project)->firstOrFail();
        $counts = [];
        $groups = array_fill_keys(DeviceType::GROUPS, 0);
        if ($selected) {
            $counts = $selected->devices()->join('device_models', 'devices.device_model_id', '=', 'device_models.id')
                ->join('device_types', 'device_models.device_type_id', '=', 'device_types.id')
                ->selectRaw('device_types.catalog_key, count(*) as total')->groupBy('device_types.catalog_key')
                ->pluck('total', 'catalog_key')->all();
            foreach (DeviceType::CATALOG as $key => [, $group]) {
                $groups[$group] += $counts[$key] ?? 0;
            }
        }

        $filters = [];
        foreach (['q', 'agency', 'contractor', 'sort'] as $key) {
            $value = $request->query($key);
            if (is_string($value) && trim($value) !== '') {
                $filters[$key] = mb_substr(trim($value), 0, 255);
            }
        }
        if (isset($filters['q'])) {
            $like = '%'.$filters['q'].'%';
            $records->where(fn ($search) => $search
                ->whereLike('projects.project_title', $like)->orWhereLike('projects.contract_number', $like)
                ->orWhereLike('projects.agency', $like)
                ->orWhereHas('contractor', fn ($company) => $company->whereLike('company_name', $like)));
        }
        if (ctype_digit($filters['contractor'] ?? '')) {
            $records->where('projects.contractor_id', $filters['contractor']);
        }
        if (isset($filters['agency'])) {
            $records->where('projects.agency', $filters['agency']);
        }
        [$column, $direction] = self::SORTS[$filters['sort'] ?? 'assigned'] ?? self::SORTS['assigned'];
        $totals = (clone $scope)->toBase()->selectRaw('count(*) as projects, count(distinct contractor_id) as contractors, count(distinct lower(trim(agency))) as agencies')->first();
        $devices = Device::whereIn('project_id', (clone $scope)->select('projects.id'))->count();

        return view('user.assigned-projects', [
            'projects' => $records->orderBy($column, $direction)->orderBy('projects.id')->paginate(10)
                ->withPath(route('user.projects.index'))->appends($filters),
            'companies' => \App\Models\Contractor::whereIn('id', (clone $scope)->select('projects.contractor_id'))
                ->orderBy('company_name')->pluck('company_name', 'id'),
            'agencies' => (clone $scope)->distinct()->orderBy('projects.agency')->pluck('projects.agency'),
            'totals' => $totals,
            'deviceCount' => $devices,
            'filters' => $filters,
            'selected' => $selected,
            'counts' => $counts,
            'groups' => $groups,
        ]);
    }
}
