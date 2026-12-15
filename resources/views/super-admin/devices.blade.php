@extends($company ? 'layouts.contractor' : 'layouts.super-admin')
@section('title', $company ? 'ICT Inventory' : 'ICT Hardware Inventory')
@section('breadcrumb', $company ? 'Workspace' : 'Management')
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
    $filters += $devices->currentPage() > 1 ? ['page' => $devices->currentPage()] : [];
    $directory = route($routePrefix.'.index', $filters);
    $summary = ['Devices' => array_sum($groupCounts)] + $groupCounts;
@endphp
<div class="contractor-page inventory">
    <a class="secondary-action" href="{{ route('assets.scanner') }}"><flux:icon.qr-code /> Scan QR Code</a>
    <div class="directory-heading">
        <div class="intro">
            @if ($company)<p class="inventory-company"><flux:icon.building-office-2 /> {{ $company->company_name }}</p>@endif
            <h1>{{ $company ? 'My ICT Hardware Inventory' : 'ICT Hardware Inventory' }}</h1>
            <p>{{ $company ? "Register and track ICT hardware across your company’s projects." : 'Track hardware, project assignments and recipient details.' }}</p>
        </div>
        <div class="inventory-actions">
            @unless ($company)<a id="add-model" class="secondary-action" href="{{ route($routePrefix.'.index', $filters + ['mode' => 'model']) }}"><flux:icon.plus /> Add Model</a>@endunless
            <a id="add" class="primary-action" href="{{ route($routePrefix.'.index', $filters + ['mode' => 'add']) }}"><flux:icon.plus /> Register Device</a>
        </div>
    </div>
    @if (session('notice')) <p class="feedback success" role="status">{{ session('notice') }}</p> @endif
    @if (session('operationError') && !$mode) <p class="feedback failure" role="alert">{{ session('operationError') }}</p> @endif
    <section class="metrics inventory-metrics" aria-label="Hardware totals">
        @foreach (['Devices' => 'squares-2x2', 'Laptops' => 'rectangle-stack', 'PCs' => 'computer-desktop', 'Printers' => 'printer', 'Projectors' => 'video-camera', 'Uncategorized' => 'cpu-chip'] as $label => $icon)
            @continue(!isset($summary[$label]))
            <article class="metric {{ $label === 'Devices' ? 'available' : '' }}">
                <div class="metric-head"><h2>Total {{ $label }}</h2><x-dynamic-component :component="'flux::icon.'.$icon" /></div>
                <strong class="count">{{ number_format($summary[$label]) }}</strong>
            </article>
        @endforeach
    </section>
    <section class="directory-panel" aria-labelledby="directory-heading">
        <div class="directory-tools">
            <h2 id="directory-heading">Device directory</h2>
            <form method="get" action="{{ route($routePrefix.'.index') }}" class="filters inventory-filters">
                <div><label for="device-search">Search devices</label><input id="device-search" type="search" name="q" maxlength="255" value="{{ $filters['q'] ?? '' }}" placeholder="Serial number, model, recipient or project"></div>
                @foreach ([
                    'contractor' => ['Contractor', $contractors->pluck('company_name', 'id')],
                    'project' => ['Project', $projects->pluck('project_title', 'id')],
                    'type' => ['Device Type', $types->pluck('name', 'id')],
                    'model' => ['Model', $models->mapWithKeys(fn ($model) => [$model->id => $model->brand.' '.$model->model_name])],
                    'brand' => ['Brand', ($brands ?? $models->pluck('brand')->unique())->mapWithKeys(fn ($brand) => [$brand => $brand])],
                    'department' => ['Department', $departments->mapWithKeys(fn ($department) => [$department => $department])],
                ] as $field => [$label, $options])
                    @continue($company && $field === 'contractor')
                    <div><label for="filter-{{ $field }}">{{ $label }}</label>
                        <select id="filter-{{ $field }}" name="{{ $field }}">
                            <option value="">All</option>
                            @foreach ($options as $value => $name)
                                <option value="{{ $value }}" @if ($company && $field === 'model') data-parent="{{ $models->firstWhere('id', $value)?->device_type_id }}" @endif @selected(($filters[$field] ?? '') === (string) $value)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <button class="secondary-action" type="submit">Apply filters</button>
                @if ($filters) <a class="quiet-action" href="{{ route($routePrefix.'.index') }}">Clear filters</a> @endif
            </form>
        </div>
        @if ($devices->isEmpty())
            <div class="empty directory-empty"><flux:icon.computer-desktop /><p>{{ $filters ? 'No devices match these filters' : 'No devices registered yet' }}</p><small>{{ $filters ? 'Try another search or clear the filters.' : 'Choose a project and a hardware model to register the first device.' }}</small></div>
        @else
            <div class="directory-scroll" tabindex="0" role="region" aria-label="Device directory table">
                <table>
                    <thead><tr>@if ($company)<th>No.</th>@endif<th>Running Number</th><th>Device Type</th><th>Brand and Model</th><th>Serial Number</th><th>Department</th><th>Recipient Name</th><th>Project</th>@unless ($company)<th>Contractor</th>@endunless<th>Actions</th></tr></thead>
                    <tbody>
                    @foreach ($devices as $device)
                        <tr>
                            @if ($company)<td>{{ $devices->firstItem() + $loop->index }}</td>@endif
                            <th scope="row">{{ $device->running_number }}</th><td>{{ $device->model->type->name }}</td>
                            <td>{{ $device->model->brand }} {{ $device->model->model_name }}</td><td>{{ $device->serial_number }}</td>
                            <td>{{ $device->department }}</td><td>{{ $device->recipient_name }}</td>
                            <td>{{ $device->project->project_title }}</td>@unless ($company)<td>{{ $device->project->contractor->company_name }}</td>@endunless
                            <td><div class="row-actions">
                                @foreach (($company ? ['view' => ['View', 'eye'], 'delete' => ['Delete', 'trash']] : ['view' => ['View', 'eye'], 'edit' => ['Edit', 'pencil-square'], 'delete' => ['Archive', 'archive-box']]) as $action => [$label, $icon])
                                    <a id="{{ $action }}-{{ $device->id }}" href="{{ route($routePrefix.'.show', ['device' => $device] + $filters + ['mode' => $action]) }}" title="{{ $label }}" aria-label="{{ $label }} device {{ $device->running_number }}"><x-dynamic-component :component="'flux::icon.'.$icon" /></a>
                                @endforeach
                                <x-asset-qr-trigger :device="$device" compact />
                            </div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="directory-footer">
            <small>{{ $devices->total() }} {{ Str::plural('device', $devices->total()) }} found</small>
            @if ($devices->hasPages())
                <nav class="directory-pages" aria-label="Pagination">
                    @if ($devices->previousPageUrl()) <a href="{{ $devices->previousPageUrl() }}">Previous</a> @endif
                    <span>Page {{ $devices->currentPage() }} of {{ $devices->lastPage() }}</span>
                    @if ($devices->nextPageUrl()) <a href="{{ $devices->nextPageUrl() }}">Next</a> @endif
                </nav>
            @endif
        </div>
    </section>
    @if ($mode)
        @include('super-admin.device-dialog')
    @endif
</div>
<x-asset-qr-dialog />
@endsection
