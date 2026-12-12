<?php

namespace App\Http\Controllers;

use App\Models\Contractor;
use App\Models\Project;
use App\Models\User;
use Illuminate\View\View;

class SuperAdminDashboardController
{
    public function __invoke(): View
    {
        return view('super-admin.dashboard', [
            'userCount' => User::count(),
            'contractorCount' => Contractor::count(),
            'projectCount' => Project::count(),
            'recentProjects' => Project::query()->with('contractor')->latest('created_at')->latest('id')->limit(5)->get(),
        ]);
    }
}
