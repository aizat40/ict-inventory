@extends('layouts.contractor')
@push('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/contractor-workspace.css') }}">
@endpush

@section('content')
<div class="contractor-overview">
    <section class="contractor-welcome intro">
        <p class="workspace-label">Contractor Workspace</p>
        <h1>Welcome back, {{ auth()->user()->name }}.</h1>
        <p>Manage your company's projects and ICT hardware from a centralized workspace.</p>
        <div class="contractor-name"><flux:icon.building-office-2 /><strong>{{ $contractor->company_name }}</strong><span>Active</span></div>
    </section>
    <section class="metrics contractor-overview-metrics" aria-label="Workspace totals">
        @foreach ([
            ['My Projects', 'folder', $projectCount], ['Total Devices', 'cpu-chip', $deviceCount],
            ['Total Laptops', 'rectangle-stack', $deviceGroups['Laptops']], ['Total PCs', 'computer-desktop', $deviceGroups['PCs']],
            ['Total Printers', 'printer', $deviceGroups['Printers']], ['Total Projectors', 'video-camera', $deviceGroups['Projectors']],
        ] as [$label, $icon, $count])
            <article class="metric {{ $loop->first ? 'available' : '' }}">
                <div class="metric-head"><h2>{{ $label }}</h2><x-dynamic-component :component="'flux::icon.'.$icon" /></div>
                <strong class="count" @if($loop->first) data-count="{{ $count }}" @endif>{{ number_format($count) }}</strong>
            </article>
        @endforeach
    </section>
    <section class="analytics contractor-analytics" aria-label="Inventory analysis">
        <article class="panel">
            <h2>Devices by Project</h2>
            @if ($deviceCount === 0)
                <div class="empty"><flux:icon.chart-bar /><p>No project device data yet</p><small>Device counts will appear here after hardware is registered.</small></div>
            @else
                <ul class="categories device-chart contractor-bars" tabindex="0" aria-label="Projects and device counts">
                    @foreach ($projects as $project)
                        <li>
                            <span>{{ $project->project_title }}</span>
                            <meter aria-label="Devices in {{ $project->project_title }}" min="0" max="{{ $maxDevicesPerProject }}" value="{{ $project->devices_count }}"></meter>
                            <strong>{{ number_format($project->devices_count) }}</strong>
                        </li>
                    @endforeach
                </ul>
            @endif
        </article>
        <article class="panel">
            <h2>Hardware Distribution</h2>
            @if ($deviceCount === 0)
                <div class="empty"><flux:icon.chart-pie /><p>No devices registered yet</p><small>Hardware categories populate as devices are registered.</small></div>
            @else
                @php
                    $palette = ['#2056ce', '#008069', '#8055ad', '#a35b08'];
                    $end = 0;
                    $stops = [];
                    foreach (array_values($deviceGroups) as $index => $count) {
                        $start = $end;
                        $end += $count;
                        $stops[] = $palette[$index].' '.($start / $deviceCount * 100).'% '.($end / $deviceCount * 100).'%';
                    }
                @endphp
                <div class="contractor-distribution">
                    <div class="hardware-donut" aria-hidden="true" style="--distribution: conic-gradient({{ implode(', ', $stops) }})">
                        <div><strong>{{ number_format($deviceCount) }}</strong><small>Total devices</small></div>
                    </div>
                    <ul class="hardware-legend" aria-label="Device counts by hardware category">
                        @foreach ($deviceGroups as $group => $count)
                            <li><i aria-hidden="true" style="--swatch: {{ $palette[$loop->index] }}"></i><span>{{ $group }}</span><strong>{{ number_format($count) }}</strong></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </article>
    </section>
    <section class="panel contractor-records" aria-labelledby="recent-company-projects">
        <h2 id="recent-company-projects">Recent Projects</h2>
        @if ($recentProjects->isEmpty())
            <div class="empty"><p>No projects have been registered for your company yet.</p></div>
        @else
            <div class="workspace-table-scroll" tabindex="0" role="region" aria-label="Recent projects table">
                <table>
                    <thead><tr><th scope="col">Project Title</th><th scope="col">Contract Number</th><th scope="col">Agency</th><th scope="col">Total Devices</th><th scope="col">Created Date</th></tr></thead>
                    <tbody>
                        @foreach ($recentProjects as $project)
                            <tr><th scope="row">{{ $project->project_title }}</th><td>{{ $project->contract_number }}</td><td>{{ $project->agency }}</td><td>{{ number_format($project->devices_count) }}</td><td>{{ $project->created_at?->format('j M Y') ?? '—' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    <section class="panel contractor-records" aria-labelledby="recent-company-devices">
        <h2 id="recent-company-devices">Recently Registered Devices</h2>
        @if ($recentDevices->isEmpty())
            <div class="empty"><p>No devices have been registered for your company yet.</p></div>
        @else
            <div class="workspace-table-scroll" tabindex="0" role="region" aria-label="Recent devices table">
                <table>
                    <thead><tr><th scope="col">Running Number</th><th scope="col">Device Type</th><th scope="col">Brand and Model</th><th scope="col">Serial Number</th><th scope="col">Project</th><th scope="col">Department</th><th scope="col">Registered Date</th></tr></thead>
                    <tbody>
                        @foreach ($recentDevices as $device)
                            <tr><th scope="row">{{ $device->running_number }}</th><td>{{ $device->model->type->name }}</td><td>{{ $device->model->brand }} {{ $device->model->model_name }}</td><td>{{ $device->serial_number }}</td><td>{{ $device->project->project_title }}</td><td>{{ $device->department }}</td><td>{{ $device->created_at?->format('j M Y') ?? '—' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
