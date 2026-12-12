@extends('layouts.super-admin')
@section('title', 'Projects')
@section('breadcrumb', 'Management')
@push('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/contractors.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard/projects.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('dashboard/contractors.js') }}" defer></script>
    <script src="{{ asset('dashboard/projects.js') }}" defer></script>
@endpush

@section('content')
@php
    $filters = $filters + ($projects->currentPage() > 1 ? ['page' => $projects->currentPage()] : []);
    $directory = route('super-admin.projects.index', $filters);
    $activeContractors = $contractorOptions->filter(fn ($option) => ! $option->trashed() && $option->status === 'active');
    $deviceLabel = $totals['devices'] === null ? 'Unavailable' : number_format($totals['devices']);
@endphp
<div class="contractor-page project-page">
    <div class="directory-heading">
        <div class="intro">
            <h1>Projects</h1>
            <p>Manage contracts, contractors and supplied agencies from a centralized workspace.</p>
        </div>
        <a id="add" class="primary-action" href="{{ route('super-admin.projects.index', $filters + ['mode' => 'add']) }}"><flux:icon.plus /> Add Project</a>
    </div>

    @if (session('notice'))
        <p class="feedback success" role="status">{{ session('notice') }}</p>
    @endif
    @if (session('operationError') && ! $mode)
        <p class="feedback failure" role="alert">{{ session('operationError') }}</p>
    @endif

    <section class="metrics project-metrics" aria-label="Project totals">
        @foreach (['projects' => ['Total Projects', 'folder'], 'contractors' => ['Contractors with Projects', 'building-office-2'], 'agencies' => ['Agencies Supplied', 'building-library']] as $key => [$label, $icon])
            <article class="metric available">
                <div class="metric-head"><h2>{{ $label }}</h2><x-dynamic-component :component="'flux::icon.'.$icon" /></div>
                <strong class="count">{{ number_format($totals[$key]) }}</strong>
            </article>
        @endforeach
        <article class="metric {{ $totals['devices'] !== null ? 'available' : '' }}">
            <div class="metric-head"><h2>Registered Devices</h2><flux:icon.computer-desktop /></div>
            @if ($totals['devices'] !== null)
                <strong class="count">{{ $deviceLabel }}</strong>
            @else
                <strong class="dash" aria-hidden="true">—</strong><small>Inventory module unavailable</small>
            @endif
        </article>
    </section>

    <section class="directory-panel" aria-labelledby="directory-heading">
        <div class="directory-tools">
            <h2 id="directory-heading">Project directory</h2>
            <form method="get" action="{{ route('super-admin.projects.index') }}" class="filters">
                <div><label for="project-search">Search projects</label><input id="project-search" type="search" name="q" maxlength="255" value="{{ $term }}" placeholder="Title, contract number, contractor or agency"></div>
                <div><label for="project-contractor">Contractor</label><select id="project-contractor" name="contractor">
                    <option value="">All Contractors</option>
                    @foreach ($contractorOptions as $option)
                        <option value="{{ $option->id }}" @selected($contractor === (string) $option->id)>{{ $option->company_name }}{{ $option->trashed() ? ' (deleted)' : ($option->status !== 'active' ? ' (inactive)' : '') }}</option>
                    @endforeach
                </select></div>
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
                @if ($filters) <a class="quiet-action" href="{{ route('super-admin.projects.index') }}">Clear filters</a> @endif
            </form>
        </div>
        @if ($projects->isEmpty())
            <div class="empty directory-empty">
                <flux:icon.folder />
                <p>{{ $totals['projects'] === 0 ? 'No projects registered yet' : 'No projects match this view' }}</p>
                <small>{{ $totals['projects'] === 0 ? 'Register the first contract to start the directory.' : 'Try another search or clear the filters.' }}</small>
            </div>
        @else
            <div class="directory-scroll" tabindex="0" role="region" aria-label="Project directory table">
                <table>
                    <thead><tr><th>No.</th><th>Project Title</th><th>Contract Number</th><th>Contractor</th><th>Agency</th><th>Total Devices</th><th>Created Date</th><th>Actions</th></tr></thead>
                    <tbody>
                    @foreach ($projects as $project)
                        @php
                            $deviceCount = $deviceCounts === null ? null : (int) ($deviceCounts[$project->id] ?? 0);
                        @endphp
                        <tr>
                            <td>{{ $projects->firstItem() + $loop->index }}</td>
                            <th scope="row"><span class="project-title" title="{{ $project->project_title }}"><span class="project-icon"><flux:icon.folder /></span>{{ $project->project_title }}</span></th>
                            <td class="contract-cell">{{ $project->contract_number }}</td>
                            <td>{{ $project->contractor?->company_name ?? '—' }}</td>
                            <td>{{ $project->agency }}</td>
                            <td>
                                @if ($deviceCount === null)
                                    <span class="unavailable-cell" title="The inventory module is not implemented yet.">—<span class="visually-hidden"> Inventory module unavailable</span></span>
                                @else
                                    {{ number_format($deviceCount) }}
                                @endif
                            </td>
                            <td>{{ $project->created_at?->format('j M Y') ?? '—' }}</td>
                            <td><div class="row-actions">
                                @foreach (['view' => 'eye', 'edit' => 'pencil-square', 'delete' => 'trash'] as $action => $icon)
                                    <a id="{{ $action }}-{{ $project->id }}" href="{{ route('super-admin.projects.show', ['project' => $project] + $filters + ['mode' => $action]) }}" title="{{ ucfirst($action) }}" aria-label="{{ ucfirst($action) }} {{ $project->project_title }}"><x-dynamic-component :component="'flux::icon.'.$icon" /></a>
                                @endforeach
                            </div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="directory-footer">
            <small>{{ $projects->total() }} {{ Str::plural('project', $projects->total()) }} found</small>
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
        @php
            $returnUrl = $directory.'#'.($selected ? $mode.'-'.$selected->id : 'add');
            $selectedDevices = $selected ? ($deviceCounts === null ? null : (int) ($deviceCounts[$selected->id] ?? 0)) : null;
        @endphp
        <dialog class="contractor-dialog" open aria-labelledby="dialog-title" data-return="{{ $returnUrl }}">
            <div class="dialog-heading">
                <h2 id="dialog-title">{{ match ($mode) { 'add' => 'Add Project', 'edit' => 'Edit Project', 'delete' => 'Delete Project', default => 'Project Details' } }}</h2>
                <a href="{{ $returnUrl }}" class="icon-action" aria-label="Close dialog"><flux:icon.x-mark /></a>
            </div>
            @if ($errors->any())
                <p class="feedback failure" role="alert">Review the highlighted fields and try again.</p>
            @endif
            @if (session('operationError'))
                <p class="feedback failure" role="alert">{{ session('operationError') }}</p>
            @endif

            @if ($mode === 'view')
                <h3 class="dialog-subheading">Project information</h3>
                <dl class="contractor-details">
                    @foreach ([
                        'Project ID' => $selected->id, 'Project Title' => $selected->project_title,
                        'Contract Number' => $selected->contract_number, 'Agency / Organization' => $selected->agency,
                        'Contractor Company' => $selected->contractor?->company_name,
                        'Created By' => $selected->creator?->name ?? 'System',
                        'Created Date' => $selected->created_at?->format('j M Y, H:i'),
                        'Last Updated' => $selected->updated_at?->format('j M Y, H:i'),
                    ] as $label => $value)
                        <div @class(['wide-field' => $label === 'Project Title'])><dt>{{ $label }}</dt><dd>{{ $value ?? 'Not available' }}</dd></div>
                    @endforeach
                    <div><dt>Assigned Regular Users</dt><dd>{{ $assignedUsersCount }}</dd></div>
                    <div><dt>Total Devices</dt><dd>{{ $selectedDevices === null ? 'Unavailable — inventory module not implemented' : number_format($selectedDevices) }}</dd></div>
                </dl>
                <h3 class="dialog-subheading">Contractor information</h3>
                <dl class="contractor-details">
                    <div><dt>Company</dt><dd>{{ $selected->contractor?->company_name ?? 'Not available' }}</dd></div>
                    <div><dt>Status</dt><dd>{{ $selected->contractor === null ? 'Not available' : ($selected->contractor->trashed() ? 'Deleted' : ucfirst($selected->contractor->status)) }}</dd></div>
                </dl>
                <div class="dialog-actions"><a autofocus class="secondary-action" href="{{ $returnUrl }}">Close</a><a class="primary-action" href="{{ route('super-admin.projects.show', ['project' => $selected] + $filters + ['mode' => 'edit']) }}">Edit Project</a></div>
            @elseif ($mode === 'delete')
                <form method="post" action="{{ route('super-admin.projects.destroy', $selected) }}">
                    @csrf @method('DELETE')
                    <p>Are you sure you want to delete this project? It will be removed from the active project directory.</p>
                    <dl class="contractor-details">
                        <div><dt>Project Title</dt><dd>{{ $selected->project_title }}</dd></div>
                        <div><dt>Contract Number</dt><dd>{{ $selected->contract_number }}</dd></div>
                        <div><dt>Contractor Company</dt><dd>{{ $selected->contractor?->company_name ?? 'Not available' }}</dd></div>
                    </dl>
                    <p class="dialog-note">Deletion is blocked while dependent device or project-access records exist.</p>
                    <div class="dialog-actions"><a autofocus class="secondary-action" href="{{ $returnUrl }}">Cancel</a><button class="danger-action" type="submit">Delete Project</button></div>
                </form>
            @else
                <form method="post" action="{{ $selected ? route('super-admin.projects.update', $selected) : route('super-admin.projects.store') }}">
                    @csrf
                    @if ($selected) @method('PATCH') @endif
                    <div class="contractor-fields">
                        <div class="wide-field">
                            <label for="field-contractor_id">Contractor Company <span aria-hidden="true">*</span></label>
                            <select id="field-contractor_id" name="contractor_id" required @if ($errors->has('contractor_id')) aria-invalid="true" aria-describedby="error-contractor_id" @endif>
                                <option value="">Select a contractor</option>
                                @foreach (($selected ? $contractorOptions : $activeContractors) as $option)
                                    <option value="{{ $option->id }}" @selected((string) old('contractor_id', $selected?->contractor_id) === (string) $option->id)>{{ $option->company_name }}{{ $option->trashed() ? ' (deleted)' : ($option->status !== 'active' ? ' (inactive)' : '') }}</option>
                                @endforeach
                            </select>
                            @error('contractor_id')<p class="field-error" id="error-contractor_id">{{ $message }}</p>@enderror
                            @if (! $selected && $activeContractors->isEmpty())
                                <p class="field-note">No active contractor is available. Register or reactivate a contractor before adding a project.</p>
                            @endif
                            @if ($selected && $selected->contractor && ($selected->contractor->trashed() || $selected->contractor->status !== 'active'))
                                <p class="field-note">The current contractor is {{ $selected->contractor->trashed() ? 'deleted' : 'inactive' }}. Reassign this project only to an active contractor.</p>
                            @endif
                        </div>
                        <div class="wide-field">
                            <label for="field-project_title">Project Title <span aria-hidden="true">*</span></label>
                            <textarea id="field-project_title" name="project_title" rows="3" maxlength="5000" required @if ($errors->has('project_title')) aria-invalid="true" aria-describedby="error-project_title" @endif>{{ old('project_title', $selected?->project_title) }}</textarea>
                            @error('project_title')<p class="field-error" id="error-project_title">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="field-contract_number">Contract Number <span aria-hidden="true">*</span></label>
                            <input id="field-contract_number" name="contract_number" type="text" maxlength="150" required value="{{ old('contract_number', $selected?->contract_number) }}" @if ($errors->has('contract_number')) aria-invalid="true" aria-describedby="error-contract_number" @endif>
                            @error('contract_number')<p class="field-error" id="error-contract_number">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="field-agency">Agency / Organization <span aria-hidden="true">*</span></label>
                            <input id="field-agency" name="agency" type="text" maxlength="255" required list="agency-options" value="{{ old('agency', $selected?->agency) }}" @if ($errors->has('agency')) aria-invalid="true" aria-describedby="error-agency" @endif>
                            <datalist id="agency-options">
                                @foreach ($agencyOptions as $option)
                                    <option value="{{ $option }}"></option>
                                @endforeach
                            </datalist>
                            @error('agency')<p class="field-error" id="error-agency">{{ $message }}</p>@enderror
                        </div>
                        @if ($selected)
                            <div class="wide-field confirm-field">
                                <label class="checkbox-label" for="field-confirm_ownership_change"><input id="field-confirm_ownership_change" name="confirm_ownership_change" type="checkbox" value="1" @checked(old('confirm_ownership_change'))> I confirm the contractor ownership change if I select a different contractor.</label>
                                @error('confirm_ownership_change')<p class="field-error" id="error-confirm_ownership_change">{{ $message }}</p>@enderror
                                <p class="field-note">Ownership transfer is blocked while the project has dependent device or project-access records.</p>
                            </div>
                        @endif
                    </div>
                    <div class="dialog-actions"><a class="secondary-action" href="{{ $returnUrl }}">Cancel</a><button class="primary-action" type="submit">{{ $selected ? 'Save Changes' : 'Save Project' }}</button></div>
                </form>
            @endif
        </dialog>
    @endif
</div>
@endsection
