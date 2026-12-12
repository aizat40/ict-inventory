@extends('layouts.super-admin')

@section('content')
<div class="intro">
    <time datetime="{{ now()->toDateString() }}">{{ now()->format('l, j F Y') }}</time>
    <h1>Welcome back, {{ auth()->user()->name }}.</h1>
    <p>Monitor and manage your ICT inventory ecosystem from a centralized workspace.</p>
</div>
<section aria-label="Workspace totals" class="metrics">
    @foreach ([['Total Contractors', 'building-office-2', $contractorCount], ['Total Projects', 'folder', $projectCount], ['Total Devices', 'computer-desktop', $deviceCount], ['Total Users', 'users', $userCount]] as [$label, $icon, $count])
        <article class="metric {{ $count !== null ? 'available' : '' }}">
            <div class="metric-head"><h2>{{ $label }}</h2><x-dynamic-component :component="'flux::icon.'.$icon" /></div>
            @if ($count !== null)
                <strong class="count" data-count="{{ $count }}">{{ number_format($count) }}</strong>
                <small>{{ $label === 'Total Users' ? 'Registered accounts' : match ($label) { 'Total Projects' => 'Registered contracts', 'Total Devices' => 'Registered hardware', default => 'Registered companies' } }}</small>
            @else
                <strong class="dash" aria-hidden="true">—</strong><small>Unavailable</small>
            @endif
        </article>
    @endforeach
</section>
<section class="analytics" aria-label="Inventory analysis">
    <article class="panel"><h2>Devices by contractor</h2>
        @if ($deviceCount === 0)
            <div class="empty"><flux:icon.chart-bar /><p>No devices registered yet</p><small>Contractor totals will appear after registration.</small></div>
        @else
            <ul class="categories device-chart">
                @foreach ($devicesByContractor as $contractor)
                    <li><span>{{ $contractor->company_name }}</span><meter min="0" max="{{ $deviceCount }}" value="{{ $contractor->devices_count }}" aria-label="Devices for {{ $contractor->company_name }}"></meter><strong>{{ $contractor->devices_count }}</strong></li>
                @endforeach
            </ul>
        @endif
    </article>
    <article class="panel"><h2>Device distribution</h2>
        <ul class="categories device-chart">
        @foreach ($deviceGroups as $group => $count)
            <li><strong>{{ $group }}</strong><meter min="0" max="{{ max($deviceCount, 1) }}" value="{{ $count }}" aria-label="{{ $group }} count"></meter><strong>{{ $count }}</strong></li>
        @endforeach
        </ul>
    </article>
</section>
<section class="panel lists" aria-label="Recent registrations">
    <article class="recent-projects">
        <div><flux:icon.folder /><h2>Recent projects</h2></div>
        @if ($recentProjects->isEmpty())
            <div class="empty"><p>No projects registered yet</p><small>Registered projects will appear here.</small></div>
        @else
            <ul class="recent-list">
                @foreach ($recentProjects as $project)
                    <li>
                        <strong>{{ $project->project_title }}</strong>
                        <small>{{ $project->contract_number }} · {{ $project->contractor?->company_name ?? 'No contractor' }} · {{ $project->agency }}</small>
                    </li>
                @endforeach
            </ul>
        @endif
    </article>
    <article class="recent-projects">
        <div><flux:icon.cpu-chip /><h2>Recently registered devices</h2></div>
        @if ($recentDevices->isEmpty())
            <div class="empty"><p>No devices registered yet</p></div>
        @else
            <ul class="recent-list">
                @foreach ($recentDevices as $device)
                    <li><strong>{{ $device->running_number }} · {{ $device->model->brand }} {{ $device->model->model_name }}</strong>
                        <small>{{ $device->model->type->name }} · {{ $device->project->project_title }}</small></li>
                @endforeach
            </ul>
        @endif
    </article>
</section>
@endsection
