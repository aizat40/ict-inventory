<?php

namespace App\Http\Controllers;

use App\Models\Contractor;
use App\Models\Device;
use App\Models\Project;
use App\Models\User;
use Illuminate\View\View;

class SuperAdminDashboardController
{
    public function __invoke(): View
    {
        return view('super-admin.dashboard', [
            'userCount' => User::count(),
            'deviceCount' => Device::count(),
            'deviceGroups' => Device::groupCounts(),
            'devicesByContractor' => Contractor::query()->select(['id', 'company_name'])->withCount('devices')->orderBy('company_name')->get(),
            'recentDevices' => Device::query()->select(['id', 'device_model_id', 'project_id', 'running_number', 'created_at'])
                ->with('model.type', 'project.contractor')->latest('created_at')->latest('id')->limit(5)->get(),
            'contractorCount' => Contractor::count(),
            'projectCount' => Project::count(),
            'recentProjects' => Project::query()->with('contractor')->latest('created_at')->latest('id')->limit(5)->get(),
        ]);
    }
}
