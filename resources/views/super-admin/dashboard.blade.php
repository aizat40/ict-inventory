@extends('layouts.super-admin')

@section('content')
<div class="intro">
    <time datetime="{{ now()->toDateString() }}">{{ now()->format('l, j F Y') }}</time>
    <h1>Welcome back, {{ auth()->user()->name }}.</h1>
    <p>Monitor and manage your ICT inventory ecosystem from a centralized workspace.</p>
</div>
<section aria-label="Workspace totals" class="metrics">
    @foreach ([['Total Contractors', 'building-office-2', $contractorCount], ['Total Projects', 'folder', $projectCount], ['Total Devices', 'computer-desktop', null], ['Total Users', 'users', $userCount]] as [$label, $icon, $count])
        <article class="metric {{ $count !== null ? 'available' : '' }}">
            <div class="metric-head"><h2>{{ $label }}</h2><x-dynamic-component :component="'flux::icon.'.$icon" /></div>
            @if ($count !== null)
                <strong class="count" data-count="{{ $count }}">{{ number_format($count) }}</strong>
                <small>{{ $label === 'Total Users' ? 'Registered accounts' : ($label === 'Total Projects' ? 'Registered contracts' : 'Registered companies') }}</small>
            @else
                <strong class="dash" aria-hidden="true">—</strong><small>Unavailable</small>
            @endif
        </article>
    @endforeach
</section>
<section class="analytics" aria-label="Inventory analysis">
    <article class="panel"><h2>Devices by contractor</h2>
        <div class="empty"><flux:icon.chart-bar /><p>Contractor breakdown unavailable</p><small>Device totals will appear here when contractor and inventory records are available.</small></div>
    </article>
    <article class="panel"><h2>Device distribution</h2>
        <ul class="categories">
        @foreach (['PC' => 'computer-desktop', 'Laptop' => 'rectangle-stack', 'Printer' => 'printer'] as $type => $icon)
            <li><x-dynamic-component :component="'flux::icon.'.$icon" /><strong>{{ $type }}</strong><small>Unavailable</small></li>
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
    <article><flux:icon.cpu-chip /><div><h2>Recently registered devices</h2><p>Device registration data is unavailable.</p></div></article>
</section>
@endsection
