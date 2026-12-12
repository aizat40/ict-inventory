@extends('layouts.super-admin')
@section('title', 'User Management')
@section('breadcrumb', 'Management')
@push('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/contractors.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard/users.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('dashboard/contractors.js') }}" defer></script>
    <script src="{{ asset('dashboard/users.js') }}" defer></script>
@endpush

@section('content')
@php
    $filters = $filters + ($users->currentPage() > 1 ? ['page' => $users->currentPage()] : []);
    $directory = route('super-admin.users.index', $filters);
    $roles = \App\Models\User::ROLE_LABELS;
@endphp
<div class="contractor-page user-directory">
    <div class="directory-heading">
        <div class="intro"><h1>User Management</h1><p>Manage user accounts, roles and access permissions.</p></div>
        <a id="add" class="primary-action" href="{{ route('super-admin.users.index', $filters + ['mode' => 'add']) }}"><flux:icon.plus /> Add User</a>
    </div>
    @if (session('notice')) <p class="feedback success" role="status">{{ session('notice') }}</p> @endif
    @if (session('operationError') && !$mode) <p class="feedback failure" role="alert">{{ session('operationError') }}</p> @endif

    <section class="metrics user-metrics" aria-label="Account totals">
        @foreach (['total' => 'Total Users', 'super_admin' => 'Super Admins', 'contractor_admin' => 'Contractor Admins', 'user' => 'Regular Users'] as $key => $label)
            <article class="metric {{ $key === 'total' ? 'available' : '' }}">
                <div class="metric-head"><h2>{{ $label }}</h2><flux:icon.users /></div>
                <strong class="count">{{ number_format($key === 'total' ? $total : ($counts[$key] ?? 0)) }}</strong>
                @if ($key === 'total') <small>{{ $total - $disabledCount }} enabled · {{ $disabledCount }} disabled</small> @endif
            </article>
        @endforeach
    </section>

    <section class="directory-panel" aria-labelledby="directory-heading">
        <div class="directory-tools">
            <h2 id="directory-heading">User directory</h2>
            <form method="get" action="{{ route('super-admin.users.index') }}" class="filters">
                <div><label for="user-search">Search users</label><input id="user-search" type="search" name="q" maxlength="255" value="{{ $filters['q'] ?? '' }}" placeholder="Search name or email"></div>
                <div><label for="role-filter">Role</label><select id="role-filter" name="role">
                    <option value="">All Roles</option>
                    @foreach ($roles + ['unassigned' => 'Unassigned'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select></div>
                <div><label for="contractor-filter">Contractor</label><select id="contractor-filter" name="contractor">
                    <option value="">All Contractors</option>
                    @foreach ($contractors as $contractor)
                        <option value="{{ $contractor->id }}" @selected(($filters['contractor'] ?? '') === (string) $contractor->id)>{{ $contractor->company_name }}</option>
                    @endforeach
                </select></div>
                <div><label for="status-filter">Status</label><select id="status-filter" name="status">
                    <option value="">All Statuses</option>
                    @foreach (['active' => 'Active', 'disabled' => 'Disabled'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select></div>
                <button class="secondary-action" type="submit">Apply filters</button>
                @if ($filters) <a class="quiet-action" href="{{ route('super-admin.users.index') }}">Clear filters</a> @endif
            </form>
        </div>
        @if ($users->isEmpty())
            <div class="empty directory-empty"><flux:icon.users /><p>No users match this view</p><small>Try another search or clear the filters.</small></div>
        @else
            <div class="directory-scroll" tabindex="0" role="region" aria-label="User directory table">
                <table>
                    <thead><tr><th>No.</th><th>Name</th><th>Email Address</th><th>Role</th><th>Contractor</th><th>Account Status</th><th>Created Date</th><th>Actions</th></tr></thead>
                    <tbody>
                    @foreach ($users as $account)
                        <tr>
                            <td>{{ $users->firstItem() + $loop->index }}</td>
                            <th scope="row"><span class="company-cell"><span class="avatar" aria-hidden="true">{{ $account->initials() }}</span>{{ $account->name }}</span></th>
                            <td>{{ $account->email }}</td>
                            <td><span @class(['status-pill', 'role-admin' => $account->role === 'super_admin', 'role-contractor' => $account->role === 'contractor_admin', 'role-unassigned' => !isset($roles[$account->role])])>{{ $roles[$account->role] ?? ($account->role === null ? 'Unassigned' : 'Invalid role') }}</span></td>
                            <td>
                                {{ $account->contractor?->company_name ?? '—' }}
                                @if ($account->role === 'user')
                                    <small>{{ $account->assigned_projects_count }} assigned {{ Str::plural('project', $account->assigned_projects_count) }}</small>
                                @endif
                            </td>
                            <td>
                                <span @class(['status-pill', 'status-active' => !$account->disabled_at])>{{ $account->disabled_at ? 'Disabled' : 'Active' }}</span>
                                @if ($account->role === 'contractor_admin' && ($account->contractor?->status !== 'active' || $account->contractor?->trashed()))
                                    <small class="contractor-restricted">Contractor access blocked</small>
                                @endif
                            </td>
                            <td>{{ $account->created_at?->format('j M Y') ?? '—' }}</td>
                            <td>
                                <details class="user-actions">
                                    <summary aria-label="Actions for {{ $account->name }}">Actions <flux:icon.chevron-down /></summary>
                                    @foreach (['view' => 'View', 'edit' => 'Edit', 'password' => 'Reset Password'] + ($account->is(auth()->user()) ? [] : ($account->disabled_at ? ['enable' => 'Enable Account'] : ['disable' => 'Disable Account'])) as $action => $label)
                                        <a id="{{ $action }}-{{ $account->id }}" href="{{ route('super-admin.users.show', ['user' => $account] + $filters + ['mode' => $action]) }}">{{ $label }}</a>
                                    @endforeach
                                </details>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="directory-footer">
            <div><small>{{ $users->total() }} {{ Str::plural('user', $users->total()) }} found</small><small class="delete-note">Use Disable Account to revoke access. User deletion is pending approval.</small></div>
            @if ($users->hasPages())
                <nav class="directory-pages" aria-label="Pagination">
                    @if ($users->previousPageUrl()) <a href="{{ $users->previousPageUrl() }}">Previous</a> @endif
                    <span>Page {{ $users->currentPage() }} of {{ $users->lastPage() }}</span>
                    @if ($users->nextPageUrl()) <a href="{{ $users->nextPageUrl() }}">Next</a> @endif
                </nav>
            @endif
        </div>
    </section>

    @if ($mode)
        @include('super-admin.user-dialog')
    @endif
</div>
@endsection
