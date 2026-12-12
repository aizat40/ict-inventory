@extends('layouts.super-admin')
@section('title', 'Contractors')
@section('breadcrumb', 'Management')
@push('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/contractors.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('dashboard/contractors.js') }}" defer></script>
@endpush

@section('content')
@php
    $filters = array_filter(['q' => $term, 'status' => $status, 'page' => $contractors->currentPage() > 1 ? $contractors->currentPage() : null], fn ($value) => filled($value));
    $directory = route('super-admin.contractors.index', $filters);
@endphp
<div class="contractor-page">
    <div class="directory-heading">
        <div class="intro">
            <h1>Contractors</h1>
            <p>Manage and organize registered contractor companies.</p>
        </div>
        <a id="add" class="primary-action" href="{{ route('super-admin.contractors.index', $filters + ['mode' => 'add']) }}"><flux:icon.plus /> Add Contractor</a>
    </div>

    @if (session('notice'))
        <p class="feedback success" role="status">{{ session('notice') }}</p>
    @endif
    @if (session('operationError'))
        <p class="feedback failure" role="alert">{{ session('operationError') }}</p>
    @endif

    <section class="metrics contractor-metrics" aria-label="Contractor totals">
        @foreach (['total' => ['Total Contractors', 'building-office-2'], 'active' => ['Active Contractors', 'check-circle'], 'inactive' => ['Inactive Contractors', 'minus-circle']] as $key => [$label, $icon])
            <article class="metric {{ $key === 'total' ? 'available' : '' }}">
                <div class="metric-head"><h2>{{ $label }}</h2><x-dynamic-component :component="'flux::icon.'.$icon" /></div>
                <strong class="count">{{ number_format($totals[$key]) }}</strong>
            </article>
        @endforeach
    </section>

    <section class="directory-panel" aria-labelledby="directory-heading">
        <div class="directory-tools">
            <h2 id="directory-heading">Contractor directory</h2>
            <form method="get" action="{{ route('super-admin.contractors.index') }}" class="filters">
                <div><label for="search-contractors">Search contractors</label><input id="search-contractors" type="search" name="q" maxlength="255" value="{{ $term }}" placeholder="Name, registration, contact or email"></div>
                <div><label for="contractor-status">Status</label><select id="contractor-status" name="status">
                    <option value="">All Statuses</option>
                    @foreach (\App\Models\Contractor::STATUSES as $option)
                        <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
                    @endforeach
                </select></div>
                <button class="secondary-action" type="submit">Apply filters</button>
                @if ($term !== '' || $status !== '')
                    <a class="quiet-action" href="{{ route('super-admin.contractors.index') }}">Clear filters</a>
                @endif
            </form>
        </div>
        @if ($contractors->isEmpty())
            <div class="empty directory-empty">
                <flux:icon.building-office-2 />
                <p>{{ $totals['total'] === 0 ? 'No contractors registered' : 'No contractors found on this page' }}</p>
                <small>{{ $totals['total'] === 0 ? 'Add a contractor to start your directory.' : 'Try another search or clear the filters.' }}</small>
            </div>
        @else
            <div class="directory-scroll" tabindex="0" role="region" aria-label="Contractor directory table">
                <table>
                    <thead><tr><th>No.</th><th>Company Name</th><th>Registration Number</th><th>Contact Person</th><th>Contact Number</th><th>Total Projects</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    @foreach ($contractors as $contractor)
                        <tr>
                            <td>{{ $contractors->firstItem() + $loop->index }}</td>
                            <th scope="row"><span class="company-cell"><span class="company-icon"><flux:icon.building-office-2 /></span>{{ $contractor->company_name }}</span></th>
                            <td>{{ $contractor->registration_number ?? '—' }}</td>
                            <td>{{ $contractor->contact_person ?? '—' }}</td>
                            <td>{{ $contractor->contact_number ?? '—' }}</td>
                            <td>{{ $contractor->projects_count ?? 0 }}</td>
                            <td><span class="status-pill {{ $contractor->status === 'active' ? 'status-active' : '' }}">{{ ucfirst($contractor->status) }}</span></td>
                            <td><div class="row-actions">
                                @foreach (['view' => 'eye', 'edit' => 'pencil-square', 'delete' => 'trash'] as $action => $icon)
                                    <a id="{{ $action }}-{{ $contractor->id }}" href="{{ route('super-admin.contractors.show', ['contractor' => $contractor] + $filters + ['mode' => $action]) }}" title="{{ ucfirst($action) }}" aria-label="{{ ucfirst($action) }} {{ $contractor->company_name }}"><x-dynamic-component :component="'flux::icon.'.$icon" /></a>
                                @endforeach
                            </div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="directory-footer">
            <small>{{ $contractors->total() }} {{ Str::plural('contractor', $contractors->total()) }} found</small>
            @if ($contractors->hasPages())
                <nav class="directory-pages" aria-label="Pagination">
                    @if ($contractors->previousPageUrl()) <a href="{{ $contractors->previousPageUrl() }}">Previous</a> @endif
                    <span>Page {{ $contractors->currentPage() }} of {{ $contractors->lastPage() }}</span>
                    @if ($contractors->nextPageUrl()) <a href="{{ $contractors->nextPageUrl() }}">Next</a> @endif
                </nav>
            @endif
        </div>
    </section>

    @if ($mode)
        @php
            $returnUrl = $directory.'#'.($selected ? $mode.'-'.$selected->id : 'add');
        @endphp
        <dialog class="contractor-dialog" open aria-labelledby="dialog-title" data-return="{{ $returnUrl }}">
            <div class="dialog-heading">
                <h2 id="dialog-title">{{ match ($mode) { 'add' => 'Add Contractor', 'edit' => 'Edit Contractor', 'delete' => 'Delete Contractor', default => 'Contractor Details' } }}</h2>
                <a href="{{ $returnUrl }}" class="icon-action" aria-label="Close dialog"><flux:icon.x-mark /></a>
            </div>
            @if ($errors->any())
                <p class="feedback failure" role="alert">Review the highlighted fields and try again.</p>
            @endif
            @if (session('operationError'))
                <p class="feedback failure" role="alert">{{ session('operationError') }}</p>
            @endif

            @if ($mode === 'view')
                <dl class="contractor-details">
                    @foreach ([
                        'Company Name' => $selected->company_name, 'Registration Number' => $selected->registration_number,
                        'Contact Person' => $selected->contact_person, 'Contact Number' => $selected->contact_number,
                        'Email Address' => $selected->email, 'Company Address' => $selected->address,
                        'Total Projects' => $selectedProjects, 'Status' => ucfirst($selected->status), 'Created' => $selected->created_at?->format('j M Y, H:i'),
                        'Last Updated' => $selected->updated_at?->format('j M Y, H:i'),
                    ] as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value ?? 'Not provided' }}</dd></div>
                    @endforeach
                </dl>
            @elseif ($mode === 'delete')
                <form method="post" action="{{ route('super-admin.contractors.destroy', $selected) }}">
                    @csrf @method('DELETE')
                    <p>Delete <strong>{{ $selected->company_name }}</strong>? This will remove the contractor from the active directory.</p>
                    <div class="dialog-actions"><a autofocus class="secondary-action" href="{{ $returnUrl }}">Cancel</a><button class="danger-action" type="submit">Delete Contractor</button></div>
                </form>
            @else
                <form method="post" action="{{ $selected ? route('super-admin.contractors.update', $selected) : route('super-admin.contractors.store') }}">
                    @csrf
                    @if ($selected) @method('PATCH') @endif
                    <div class="contractor-fields">
                        @foreach ([
                            'company_name' => ['Company Name', 'text', 255], 'registration_number' => ['Registration Number', 'text', 100],
                            'contact_person' => ['Contact Person', 'text', 255], 'contact_number' => ['Contact Number', 'tel', 30],
                            'email' => ['Email Address', 'email', 255], 'status' => ['Status', 'select', null],
                            'address' => ['Company Address', 'textarea', 10000],
                        ] as $field => [$label, $type, $max])
                            <div @class(['wide-field' => in_array($field, ['company_name', 'address'], true)])>
                                <label for="field-{{ $field }}">{{ $label }} @if ($field === 'company_name') <span aria-hidden="true">*</span> @endif</label>
                                @php
                                    $value = old($field, $selected?->{$field} ?? '');
                                    $value = is_string($value) ? $value : '';
                                    $errorAttributes = $errors->has($field) ? 'aria-invalid=true aria-describedby=error-'.$field : '';
                                @endphp
                                @if ($type === 'select')
                                    <select id="field-{{ $field }}" name="{{ $field }}" {!! $errorAttributes !!}>
                                        @foreach (\App\Models\Contractor::STATUSES as $option)
                                            <option value="{{ $option }}" @selected(($value ?: 'active') === $option)>{{ ucfirst($option) }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($type === 'textarea')
                                    <textarea id="field-{{ $field }}" name="{{ $field }}" maxlength="{{ $max }}" rows="3" {!! $errorAttributes !!}>{{ $value }}</textarea>
                                @else
                                    <input id="field-{{ $field }}" name="{{ $field }}" type="{{ $type }}" maxlength="{{ $max }}" value="{{ $value }}" {!! $errorAttributes !!} @if ($field === 'company_name') required autofocus @endif>
                                @endif
                                @error($field)<p class="field-error" id="error-{{ $field }}">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    <div class="dialog-actions"><a class="secondary-action" href="{{ $returnUrl }}">Cancel</a><button class="primary-action" type="submit">Save Contractor</button></div>
                </form>
            @endif
        </dialog>
    @endif
</div>
@endsection
