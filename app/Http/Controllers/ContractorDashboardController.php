<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContractorDashboardController
{
    public function __invoke(Request $request): View
    {
        $account = $request->user();
        $contractor = $account->contractor;
        $projectScope = Project::visibleTo($account)->where('projects.contractor_id', $contractor->id);
        $deviceScope = Device::query()->whereIn('project_id', (clone $projectScope)->select('projects.id'));

        $projectStats = (clone $projectScope)->select([
            'projects.id', 'projects.project_title', 'projects.contract_number', 'projects.agency', 'projects.created_at',
        ])->withCount('devices');

        $projects = (clone $projectStats)->orderByDesc('devices_count')->orderBy('project_title')->orderBy('id')->get();
        $groups = Device::groupCounts($deviceScope);

        return view('contractor.dashboard', [
            'contractor' => $contractor,
            'projectCount' => $projects->count(),
            'deviceCount' => $projects->sum('devices_count'),
            'deviceGroups' => $groups,
            'projects' => $projects,
            'maxDevicesPerProject' => max(1, $projects->max('devices_count')),
            'recentProjects' => $projectStats->latest('created_at')->latest('id')->limit(5)->get(),
            'recentDevices' => $deviceScope->select([
                'id', 'project_id', 'device_model_id', 'running_number', 'serial_number', 'department', 'created_at',
            ])->with(['model.type', 'project:id,project_title'])->latest('created_at')->latest('id')->limit(5)->get(),
        ]);
    }
}
