@extends('layouts.user-workspace')
@section('title', 'ICT Inventory')
@push('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/contractors.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard/inventory.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('dashboard/contractors.js') }}" defer></script>
    <script src="{{ asset('dashboard/inventory.js') }}" defer></script>
@endpush

@section('content')
@php
    $state = $filters + ($records->currentPage() > 1 ? ['page' => $records->currentPage()] : []);
    $directory = route('user.inventory.index', $state);
    $projectCompanies = $projects->pluck('contractor_id', 'id');
    $modelTypes = $models->pluck('device_type_id', 'id');
@endphp
<div class="contractor-page inventory user-inventory">
    <a class="secondary-action" href="{{ route('assets.scanner') }}"><flux:icon.qr-code /> Scan QR Code</a>
    <div class="intro">
        <h1>ICT Hardware Inventory</h1>
        <p>View and register ICT hardware assets within your assigned projects.</p>
        <div class="contractor-name"><span>View & Register Access</span></div>
    </div>
    <p>Showing ICT hardware belonging to your assigned projects only.</p>
    @if (session('notice'))<p class="feedback success" role="status">{{ session('notice') }}</p>@endif
    @if (session('operationError'))<p class="feedback failure" role="alert">{{ session('operationError') }}</p>@endif
    @if ($projects->isNotEmpty())
        <a id="register-asset" class="primary-action" href="{{ route('user.inventory.index', $filters + ['mode' => 'add']) }}"><flux:icon.plus /> Register Asset</a>
    @endif
    <section class="metrics inventory-metrics" aria-label="Accessible hardware totals">
        @foreach ([['Accessible Devices', 'squares-2x2', $total], ['Total Laptops', 'rectangle-stack', $groups['Laptops']], ['Total PCs', 'computer-desktop', $groups['PCs']], ['Total Printers', 'printer', $groups['Printers']], ['Total Projectors', 'video-camera', $groups['Projectors']], ['Uncategorized', 'cpu-chip', $groups['Uncategorized'] ?? null]] as [$label, $icon, $count])
            @continue($count === null)
            <article class="metric available">
                <div class="metric-head"><h2>{{ $label }}</h2><x-dynamic-component :component="'flux::icon.'.$icon" /></div>
                <strong class="count">{{ number_format($count) }}</strong>
            </article>
        @endforeach
    </section>

    <section class="directory-panel" aria-labelledby="inventory-directory">
        <div class="directory-tools">
            <h2 id="inventory-directory">Device directory</h2>
            <form method="get" action="{{ route('user.inventory.index') }}" class="filters inventory-filters" data-user-inventory-filters>
                <div><label for="inventory-search">Search devices</label><input id="inventory-search" name="q" type="search" maxlength="255" value="{{ $filters['q'] ?? '' }}" placeholder="Serial number, model, department or project"></div>
                @foreach ([
                    'contractor_id' => ['Contractor', 'All Contractors', $companies],
                    'project_id' => ['Project', 'All Projects', $projects->pluck('project_title', 'id')],
                    'type_id' => ['Device Type', 'All Types', $types],
                    'model_id' => ['Model', 'All Models', $models->mapWithKeys(fn ($model) => [$model->id => $model->brand.' '.$model->model_name])],
                    'brand' => ['Brand', 'All Brands', $models->pluck('brand')->unique()->mapWithKeys(fn ($brand) => [$brand => $brand])],
                    'department' => ['Department', 'All Departments', $departments->mapWithKeys(fn ($name) => [$name => $name])],
                    'sort' => ['Sort by', 'Recently registered', ['running' => 'Running number', 'serial' => 'Serial number', 'type' => 'Device type', 'brand' => 'Brand', 'project' => 'Project']],
                ] as $key => [$label, $default, $options])
                    <div><label for="inventory-{{ $key }}">{{ $label }}</label>
                        <select id="inventory-{{ $key }}" name="{{ $key }}">
                            <option value="">{{ $default }}</option>
                            @foreach ($options as $value => $name)
                                <option value="{{ $value }}"
                                    @if ($key === 'project_id') data-parent="{{ $projectCompanies[$value] }}" @endif
                                    @if ($key === 'model_id') data-parent="{{ $modelTypes[$value] }}" @endif
                                    @selected(($filters[$key] ?? '') === (string) $value)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <button class="secondary-action" type="submit">Apply filters</button>
                @if ($filters)<a class="quiet-action" href="{{ route('user.inventory.index') }}">Clear filters</a>@endif
            </form>
        </div>
        @if ($records->isEmpty())
            <div class="empty directory-empty">
                @if ($projects->isEmpty())
                    <p>No projects are currently assigned to your account.</p>
                    <small>Contact your system administrator to obtain project access before registering assets.</small>
                @elseif ($total === 0)
                    <p>No ICT hardware has been registered under your assigned projects yet.</p>
                @else
                    <p>No devices match your current search or filters.</p>
                    <small>Try another search or clear the filters.</small>
                @endif
            </div>
        @else
            <div class="directory-scroll" tabindex="0" role="region" aria-label="Accessible devices table">
                <table>
                    <thead><tr>
                        @foreach (['No.', 'Running Number', 'Device Type', 'Brand and Model', 'Serial Number', 'Department', 'Recipient Name', 'Project and Contractor', 'Actions'] as $heading)
                            <th scope="col">{{ $heading }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach ($records as $record)
                            <tr>
                                <td>{{ $records->firstItem() + $loop->index }}</td>
                                <th scope="row">{{ $record->running_number }}</th>
                                <td>{{ $record->model->type->name }}</td><td>{{ $record->model->brand }} {{ $record->model->model_name }}</td>
                                <td>{{ $record->serial_number }}</td><td>{{ $record->department }}</td><td>{{ $record->recipient_name }}</td>
                                <td><strong>{{ $record->project->project_title }}</strong><br><small>{{ $record->project->contractor->company_name }}</small></td>
                                <td><div class="row-actions"><a id="device-{{ $record->id }}" href="{{ route('user.inventory.show', ['device' => $record] + $state) }}" title="View Device" aria-label="View Device {{ $record->running_number }}"><flux:icon.eye /></a><x-asset-qr-trigger :device="$record" compact /></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="directory-footer">
            <small>{{ number_format($records->total()) }} {{ Str::plural('device', $records->total()) }} found</small>
            @if ($records->hasPages())
                <nav class="directory-pages" aria-label="Pagination">
                    @if ($records->previousPageUrl())<a href="{{ $records->previousPageUrl() }}">Previous</a>@endif
                    <span>Page {{ $records->currentPage() }} of {{ $records->lastPage() }}</span>
                    @if ($records->nextPageUrl())<a href="{{ $records->nextPageUrl() }}">Next</a>@endif
                </nav>
            @endif
        </div>
    </section>

    @if ($selected)
        @php($returnUrl = $directory.'#device-'.$selected->id)
        <dialog class="contractor-dialog inventory-dialog" open aria-labelledby="device-detail-title" data-return="{{ $returnUrl }}">
            <div class="dialog-heading"><h2 id="device-detail-title">Device Details</h2><a autofocus class="icon-action" href="{{ $returnUrl }}" aria-label="Close dialog"><flux:icon.x-mark /></a></div>
            <p>View Only</p>
            @foreach ([
                'Hardware Classification' => ['Device Type' => $selected->model->type->name, 'Brand' => $selected->model->brand, 'Model' => $selected->model->model_name],
                'Technical Specifications' => $selected->model->type->requires_computer_specs ? ['Processor' => $selected->processor, 'RAM' => $selected->ram, 'Hard Disk / Storage' => $selected->hard_disk] : [],
                'Device Identification' => ['Running Number' => $selected->running_number, 'Serial Number' => $selected->serial_number],
                'Project Information' => ['Contractor Company' => $selected->project->contractor->company_name, 'Project Title' => $selected->project->project_title, 'Contract Number' => $selected->project->contract_number, 'Agency / Organization' => $selected->project->agency],
                'Recipient Information' => ['Department / Jabatan' => $selected->department, 'Recipient Name' => $selected->recipient_name, 'Contact Number' => $maskedContact],
                'Record Information' => ['Registered Date' => $selected->created_at?->format('j M Y, H:i'), 'Last Updated Date' => $selected->updated_at?->format('j M Y, H:i')],
            ] as $heading => $fields)
                @continue($fields === [])
                <section class="device-detail-group">
                    <h3>{{ $heading }}</h3>
                    <dl class="contractor-details">
                        @foreach ($fields as $label => $value)
                            <div @class(['wide-field' => $label === 'Project Title'])><dt>{{ $label }}</dt><dd>{{ $value ?? 'Not recorded' }}</dd></div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
            <div class="dialog-actions"><x-asset-qr-trigger :device="$selected" /><a class="secondary-action" href="{{ $returnUrl }}">Close</a></div>
        </dialog>
    @endif
</div>
@if ($mode === 'add' && $projects->isNotEmpty())
    @include('user.device-registration-dialog')
@endif
<x-asset-qr-dialog />
@endsection
