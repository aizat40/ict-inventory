@extends('layouts.contractor')
@section('title', 'My Projects')
@push('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/contractors.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard/projects.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('dashboard/contractors.js') }}" defer></script>
@endpush

@section('content')
@php
    $filters = $filters + ($projects->currentPage() > 1 ? ['page' => $projects->currentPage()] : []);
    $directory = route('contractor.projects.index', $filters);
    $returnUrl = $directory.'#'.($selected ? $mode.'-'.$selected->id : 'add');
@endphp
<div class="contractor-page project-page my-projects">
    <div class="directory-heading">
        <div class="intro">
            <div class="project-company"><flux:icon.building-office-2 /> <span>{{ $contractor->company_name }}</span></div>
            <h1>My Projects</h1>
            <p>Manage projects registered under your company.</p>
        </div>
        <a id="add" class="primary-action" href="{{ route('contractor.projects.index', $filters + ['mode' => 'add']) }}"><flux:icon.plus /> Add Project</a>
    </div>

    @if (session('notice'))
        <p class="feedback success" role="status">{{ session('notice') }}</p>
    @endif

    <section class="metrics contractor-metrics" aria-label="Company project totals">
        @foreach (['projects' => ['My Projects', 'folder'], 'agencies' => ['Agencies Supplied', 'building-library'], 'devices' => ['Registered Devices', 'computer-desktop']] as $key => [$label, $icon])
            <article class="metric available">
                <div class="metric-head"><h2>{{ $label }}</h2><x-dynamic-component :component="'flux::icon.'.$icon" /></div>
                <strong class="count">{{ number_format($totals[$key]) }}</strong>
            </article>
        @endforeach
    </section>

    <section class="directory-panel" aria-labelledby="directory-heading">
        <div class="directory-tools">
            <h2 id="directory-heading">Project directory</h2>
            <form method="get" action="{{ route('contractor.projects.index') }}" class="filters">
                <div><label for="project-search">Search projects</label><input id="project-search" type="search" name="q" maxlength="255" value="{{ $term }}" placeholder="Title, contract number or agency"></div>
                <div><label for="project-agency">Agency</label><select id="project-agency" name="agency">
                    <option value="">All Agencies</option>
                    @foreach ($agencyOptions as $option)
                        <option value="{{ $option }}" @selected($agency === $option)>{{ $option }}</option>
                    @endforeach
                </select></div>
                <div><label for="project-sort">Sort by</label><select id="project-sort" name="sort">
                    @foreach (['newest' => 'Newest first', 'oldest' => 'Oldest first', 'title' => 'Project title', 'contract' => 'Contract number'] as $value => $label)
                        <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                    @endforeach
                </select></div>
                <button class="secondary-action" type="submit">Apply filters</button>
                @if ($filters)
                    <a class="quiet-action" href="{{ route('contractor.projects.index') }}">Clear filters</a>
                @endif
            </form>
        </div>
        @if ($projects->isEmpty())
            <div class="empty directory-empty">
                <flux:icon.folder />
                <p>{{ $totals['projects'] === 0 ? 'No projects registered yet' : 'No projects match this view' }}</p>
                <small>{{ $totals['projects'] === 0 ? 'Use Add Project to register your first contract.' : 'Try another search or clear the filters.' }}</small>
            </div>
        @else
            <div class="directory-scroll" tabindex="0" role="region" aria-label="Project directory table">
                <table>
                    <thead><tr><th scope="col">No.</th><th scope="col">Project Title</th><th scope="col">Contract Number</th><th scope="col">Agency / Organization</th><th scope="col">Total Devices</th><th scope="col">Created Date</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                    @foreach ($projects as $project)
                        @php
                            $detail = ['project' => $project] + $filters;
                        @endphp
                        <tr>
                            <td>{{ $projects->firstItem() + $loop->index }}</td>
                            <th scope="row"><a class="project-title" href="{{ route('contractor.projects.show', $detail) }}" title="{{ $project->project_title }}">{{ $project->project_title }}</a></th>
                            <td class="contract-cell">{{ $project->contract_number }}</td>
                            <td>{{ $project->agency }}</td>
                            <td>{{ number_format($project->devices_count) }}</td>
                            <td>{{ $project->created_at?->format('j M Y') ?? '—' }}</td>
                            <td><div class="row-actions">
                                <a id="view-{{ $project->id }}" href="{{ route('contractor.projects.show', $detail) }}" title="View Project" aria-label="View Project: {{ $project->contract_number }}"><flux:icon.eye /></a>
                                <a id="delete-{{ $project->id }}" href="{{ route('contractor.projects.show', $detail + ['mode' => 'delete']) }}" title="Delete Project" aria-label="Delete Project: {{ $project->contract_number }}"><flux:icon.trash /></a>
                            </div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="directory-footer">
            <small>{{ number_format($projects->total()) }} {{ Str::plural('project', $projects->total()) }} found</small>
            @if ($projects->hasPages())
                <nav class="directory-pages" aria-label="Pagination">
                    @if ($projects->previousPageUrl()) <a href="{{ $projects->previousPageUrl() }}">Previous</a> @endif
                    <span>Page {{ $projects->currentPage() }} of {{ $projects->lastPage() }}</span>
                    @if ($projects->nextPageUrl()) <a href="{{ $projects->nextPageUrl() }}">Next</a> @endif
                </nav>
            @endif
        </div>
    </section>

    @if ($mode)
        <dialog class="contractor-dialog" open aria-labelledby="dialog-title" data-return="{{ $returnUrl }}">
            <div class="dialog-heading">
                <h2 id="dialog-title">{{ match ($mode) { 'add' => 'Add Project', 'delete' => 'Delete Project', default => 'Project Details' } }}</h2>
                <a href="{{ $returnUrl }}" class="icon-action" aria-label="Close dialog"><flux:icon.x-mark /></a>
            </div>
            @if ($errors->any())
                <p class="feedback failure" role="alert">Review the highlighted fields and try again.</p>
            @endif
            @if (session('operationError'))
                <p class="feedback failure" role="alert">{{ session('operationError') }}</p>
            @endif

            @if ($mode === 'add')
                <form method="post" action="{{ route('contractor.projects.store') }}">
                    @csrf
                    <div class="contractor-fields">
                        <div class="wide-field project-company-field">
                            <label for="project-owner">Contractor Company</label>
                            <input id="project-owner" value="{{ $contractor->company_name }}" readonly aria-describedby="project-owner-note">
                            <p id="project-owner-note" class="field-note">Ownership is automatically assigned to your company.</p>
                        </div>
                        <x-project-fields :$agencyOptions />
                    </div>
                    <div class="dialog-actions">
                        <a class="secondary-action" href="{{ $returnUrl }}">Cancel</a>
                        <button class="primary-action" type="submit">Save Project</button>
                    </div>
                </form>
            @else
                @if ($mode === 'delete')
                    <p>Are you sure you want to delete this project? It will be removed from your active project directory.</p>
                @endif
                <dl class="contractor-details">
                    @foreach ($mode === 'view' ? [
                        'Project ID' => $selected->id, 'Project Title' => $selected->project_title,
                        'Contract Number' => $selected->contract_number, 'Agency / Organization' => $selected->agency,
                        'Contractor Company' => $contractor->company_name, 'Total Registered Devices' => number_format($selected->devices_count),
                        'Created By' => $selected->creator?->name ?? 'Not available', 'Created Date' => $selected->created_at?->format('j M Y, H:i'),
                        'Last Updated' => $selected->updated_at?->format('j M Y, H:i'),
                    ] : [
                        'Project Title' => $selected->project_title,
                        'Contract Number' => $selected->contract_number, 'Agency / Organization' => $selected->agency,
                    ] as $label => $value)
                        <div @class(['wide-field' => $label === 'Project Title'])><dt>{{ $label }}</dt><dd>{{ $value ?? 'Not available' }}</dd></div>
                    @endforeach
                </dl>
                @if ($mode === 'delete')
                    <p class="dialog-note">{{ $deletionBlocked ? 'This project has dependent device or project access records. Deletion is blocked.' : 'Projects with dependent device or project access records cannot be deleted.' }}</p>
                    <form method="post" action="{{ route('contractor.projects.destroy', $selected) }}" class="dialog-actions">
                        @csrf @method('DELETE')
                        <a autofocus class="secondary-action" href="{{ $returnUrl }}">Cancel</a>
                        @unless ($deletionBlocked)
                            <button class="danger-action" type="submit">Delete Project</button>
                        @endunless
                    </form>
                @else
                    <div class="dialog-actions"><a autofocus class="secondary-action" href="{{ $returnUrl }}">Close</a></div>
                @endif
            @endif
        </dialog>
    @endif
</div>
@endsection

