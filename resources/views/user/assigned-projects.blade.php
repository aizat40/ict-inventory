@extends('layouts.user-workspace')
@section('title', 'Assigned Projects')
@push('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/contractors.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard/projects.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('dashboard/contractors.js') }}" defer></script>
@endpush

@section('content')
@php
    $state = $filters + ($projects->currentPage() > 1 ? ['page' => $projects->currentPage()] : []);
    $directory = route('user.projects.index', $state);
@endphp
<div class="contractor-page project-page my-projects assigned-projects">
    <div class="intro">
        <h1>Assigned Projects</h1>
        <p>View projects and ICT hardware within your assigned access.</p>
        <div class="contractor-name"><span>View & Register Assets</span></div>
    </div>
    <p>Only projects assigned by your system administrator are displayed.</p>
    <section class="metrics project-metrics" aria-label="Assigned project totals">
        @foreach ([['Assigned Projects', 'folder', $totals->projects], ['Contractors', 'building-office-2', $totals->contractors], ['Agencies', 'building-library', $totals->agencies], ['Accessible Devices', 'computer-desktop', $deviceCount]] as [$label, $icon, $count])
            <article class="metric available">
                <div class="metric-head"><h2>{{ $label }}</h2><x-dynamic-component :component="'flux::icon.'.$icon" /></div>
                <strong class="count">{{ number_format($count) }}</strong>
            </article>
        @endforeach
    </section>

    <section class="directory-panel" aria-labelledby="project-directory">
        <div class="directory-tools">
            <h2 id="project-directory">Project directory</h2>
            <form method="get" action="{{ route('user.projects.index') }}" class="filters">
                <div><label for="project-search">Search projects</label><input id="project-search" name="q" type="search" maxlength="255" value="{{ $filters['q'] ?? '' }}" placeholder="Title, contract number, contractor or agency"></div>
                @foreach (['contractor' => ['Contractor', 'All Contractors', $companies], 'agency' => ['Agency', 'All Agencies', $agencies->mapWithKeys(fn ($name) => [$name => $name])], 'sort' => ['Sort by', 'Recently assigned', ['title' => 'Project title', 'contract' => 'Contract number', 'devices' => 'Total devices']]] as $key => [$label, $default, $options])
                    <div><label for="project-{{ $key }}">{{ $label }}</label>
                        <select id="project-{{ $key }}" name="{{ $key }}">
                            <option value="">{{ $default }}</option>
                            @foreach ($options as $value => $name)
                                <option value="{{ $value }}" @selected(($filters[$key] ?? '') === (string) $value)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <button class="secondary-action" type="submit">Apply filters</button>
                @if ($filters)<a class="quiet-action" href="{{ route('user.projects.index') }}">Clear filters</a>@endif
            </form>
        </div>
        @if ($projects->isEmpty())
            <div class="empty directory-empty">
                @if ((int) $totals->projects === 0)
                    <p>No projects are currently assigned to your account.</p>
                    <small>Contact your system administrator to request project access.</small>
                @else
                    <p>No projects match this search or these filters.</p>
                    <small>Try a different search or clear the filters.</small>
                @endif
            </div>
        @else
            <div class="directory-scroll" tabindex="0" role="region" aria-label="Assigned projects table">
                <table>
                    <thead><tr>
                        @foreach (['No.', 'Project Title', 'Contract Number', 'Contractor Company', 'Agency / Organization', 'Total Devices', 'Access Granted Date', 'Actions'] as $column)
                            <th scope="col">{{ $column }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach ($projects as $record)
                            @php($detail = route('user.projects.show', ['project' => $record] + $state))
                            <tr>
                                <td>{{ $projects->firstItem() + $loop->index }}</td>
                                <th scope="row"><a id="title-{{ $record->id }}" class="project-title" href="{{ route('user.projects.show', ['project' => $record, 'from' => 'title'] + $state) }}" title="{{ $record->project_title }}">{{ $record->project_title }}</a></th>
                                <td class="contract-cell">{{ $record->contract_number }}</td>
                                <td>{{ $record->contractor->company_name }}</td><td>{{ $record->agency }}</td>
                                <td>{{ number_format($record->devices_count) }}</td><td>{{ $record->access_granted_at?->format('j M Y') ?? 'Not available' }}</td>
                                <td><div class="row-actions"><a id="view-{{ $record->id }}" href="{{ $detail }}" title="View Project" aria-label="View Project: {{ $record->project_title }}"><flux:icon.eye /></a></div></td>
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
                    @if ($projects->previousPageUrl())<a href="{{ $projects->previousPageUrl() }}">Previous</a>@endif
                    <span>Page {{ $projects->currentPage() }} of {{ $projects->lastPage() }}</span>
                    @if ($projects->nextPageUrl())<a href="{{ $projects->nextPageUrl() }}">Next</a>@endif
                </nav>
            @endif
        </div>
    </section>

    @if ($selected)
        @php($returnUrl = $directory.'#'.(request()->query('from') === 'title' ? 'title-' : 'view-').$selected->id)
        <dialog class="contractor-dialog" open aria-labelledby="detail-title" data-return="{{ $returnUrl }}">
            <div class="dialog-heading"><h2 id="detail-title">Project Details</h2><a autofocus class="icon-action" href="{{ $returnUrl }}" aria-label="Close dialog"><flux:icon.x-mark /></a></div>
            @foreach ([
                'Project Information' => ['Project Title' => $selected->project_title, 'Contract Number' => $selected->contract_number, 'Agency / Organization' => $selected->agency, 'Project Registration Date' => $selected->created_at?->format('j M Y'), 'Last Updated Date' => $selected->updated_at?->format('j M Y')],
                'Contractor Information' => ['Contractor Company Name' => $selected->contractor->company_name],
                'Access Information' => ['Access Permission' => 'View project and register assets', 'Access Granted Date' => $selected->access_granted_at?->format('j M Y, H:i')],
                'Hardware Summary' => ['Total Registered Devices' => number_format($selected->devices_count)] + collect($groups)->mapWithKeys(fn ($count, $name) => ['Total '.$name => number_format($count)])->all(),
            ] as $heading => $fields)
                <h3 class="dialog-subheading">{{ $heading }}</h3>
                <dl class="contractor-details">
                    @foreach ($fields as $label => $value)
                        <div @class(['wide-field' => $label === 'Project Title'])><dt>{{ $label }}</dt><dd>{{ $value ?? 'Not available' }}</dd></div>
                    @endforeach
                </dl>
            @endforeach
            <h3 class="dialog-subheading">Device types</h3>
            <dl class="contractor-details">
                @foreach (\App\Models\DeviceType::CATALOG as $key => [$label])
                    <div><dt>{{ $label }}</dt><dd>{{ number_format($counts[$key] ?? 0) }}</dd></div>
                @endforeach
            </dl>
            <div class="dialog-actions"><a class="primary-action" href="{{ route('user.inventory.index', ['project_id' => $selected->id]) }}">View Project Devices</a><a class="secondary-action" href="{{ route('user.inventory.index', ['mode' => 'add', 'contractor_id' => $selected->contractor_id, 'project_id' => $selected->id]) }}">Register Asset</a><a class="quiet-action" href="{{ $returnUrl }}">Close</a></div>
        </dialog>
    @endif
</div>
@endsection
